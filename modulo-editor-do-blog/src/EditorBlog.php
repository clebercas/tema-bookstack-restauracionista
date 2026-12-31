<?php

use BookStack\Entities\Models\Book;
use BookStack\Entities\Models\Page;
use BookStack\Entities\Queries\PageQueries;
use BookStack\Entities\Repos\PageRepo;
use BookStack\Entities\Tools\PageContent;
use BookStack\Entities\Tools\PermissionsUpdater;
use BookStack\Permissions\Permission;
use BookStack\Uploads\ImageService;
use BookStack\Uploads\ImageStorage;
use BookStack\Util\HtmlDocument;
use Illuminate\Database\Connection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/** Leva artigos entre a Biblioteca (onde se escreve) e o banco do Blog (que o Portal lê). */
class EditorBlog
{
    const FUSO = 'America/Sao_Paulo';        // o post_date do Blog é a hora de Brasília
    const FORA = [3, 29];                    // páginas vazias "Home" e "Loja da Ação"
    const CATEGORIA_LOJA = 13;
    const CATEGORIA_ESPANHOL = 14;           // sem uso: o idioma tem campo próprio
    const IDIOMAS = ['pt' => 'Português', 'es' => 'Español'];
    const CAMPOS_MARCA = ['title', 'subtitle', 'content', 'post_date', 'tags', 'image', 'category_id'];

    public function __construct(
        protected PageRepo $paginas,
        protected PageQueries $consulta,
        protected ImageStorage $imagens,
    ) {
    }

    public function banco(): Connection
    {
        return DB::connection('blog');
    }

    /* ---------- Livro e permissão ---------- */

    public static function livroId(): int
    {
        return intval(setting('editor-blog-livro', 0));
    }

    public static function livro(): ?Book
    {
        return static::livroId() ? Book::query()->find(static::livroId()) : null;
    }

    /** Quem pode alterar o livro "Blog" pode publicar. */
    public static function permitido(): bool
    {
        if (user()->isGuest()) {
            return false;
        }
        $livro = static::livro();
        return $livro && userCan(Permission::BookUpdate, $livro);
    }

    /** Vê os modelos quem pode criar artigos no livro "Blog", e mais ninguém. Os administradores veem tudo. */
    public static function acertarModelos(): void
    {
        $modelos = Book::query()->find(intval(setting('editor-blog-modelos', 0)));
        $livro = static::livro();
        if (!$modelos || !$livro) {
            return;
        }
        $funcoes = $livro->permissions()->where('role_id', '<>', 0)->where('view', true)->where('create', true)->pluck('role_id');
        app(PermissionsUpdater::class)->updateFromApiRequestData($modelos, [
            'role_permissions'     => $funcoes->map(fn ($id) => ['role_id' => $id, 'view' => true])->all(),
            'fallback_permissions' => ['inheriting' => false, 'view' => false, 'create' => false, 'update' => false, 'delete' => false],
        ]);
    }

    public static function ehArtigo($pagina): bool
    {
        return $pagina instanceof Page && $pagina->book_id === static::livroId() && !$pagina->draft && !$pagina->template;
    }

    public function pagina(int $id): Page
    {
        $pagina = $this->consulta->findVisibleByIdOrFail($id);
        if (!static::ehArtigo($pagina) || !userCan(Permission::PageUpdate, $pagina)) {
            abort(404);
        }
        return $pagina;
    }

    /* ---------- Leitura ---------- */

    public function ligacao(int $paginaId): ?object
    {
        return $this->banco()->table('post_bookstack')->where('page_id', $paginaId)->first();
    }

    public function post(int $id): ?object
    {
        return $this->banco()->table('post')->where('id', $id)->first();
    }

    /** Impressão digital do artigo: diz se ele mudou por fora (no painel antigo) desde o último envio. */
    public function marca(object $post): string
    {
        return sha1(json_encode(array_map(fn ($c) => (string) $post->$c, self::CAMPOS_MARCA)));
    }

    public function temasDe(int $postId): array
    {
        return $this->banco()->table('tema_post')->where('post_id', $postId)->pluck('tema_id')->all();
    }

    public function temas(): array
    {
        return $this->banco()->table('tema')->orderBy('descricao')->pluck('descricao', 'id')->all();
    }

    public function categorias(): array
    {
        return $this->banco()->table('category')->whereNotIn('id', [self::CATEGORIA_LOJA, self::CATEGORIA_ESPANHOL])->orderBy('name')->pluck('name', 'id')->all();
    }

    /** Artigos que podem ser a outra versão deste: os que ainda não têm par, e o par atual. */
    public function paraTraducao(?int $postId): array
    {
        return $this->banco()->table('post')->where('category_id', '<>', self::CATEGORIA_LOJA)->whereNotIn('id', [...self::FORA, $postId ?? 0])
            ->where(fn ($q) => $q->whereNull('traducao_id')->when($postId, fn ($q) => $q->orWhere('traducao_id', $postId)))
            ->orderBy('title')->get(['id', 'title', 'idioma'])->keyBy('id')->all();
    }

    /** Liga o artigo à sua versão no outro idioma, nos dois lados, e solta os pares antigos. */
    protected function parear(int $id, ?int $traducao): void
    {
        // Mexer no par não é editar o texto: a data da última alteração do outro artigo fica como está.
        $manter = ['atualizado_em' => $this->banco()->raw('atualizado_em')];
        $posts = fn () => $this->banco()->table('post');
        $posts()->whereIn('traducao_id', array_filter([$id, $traducao]))->update(['traducao_id' => null] + $manter);
        $posts()->where('id', $id)->update(['traducao_id' => $traducao] + $manter);
        if ($traducao) {
            $posts()->where('id', $traducao)->update(['traducao_id' => $id] + $manter);
        }
    }

    public function urlArtigo(int $id): string
    {
        return rtrim(env('BLOG_SITE_URL', ''), '/') . '/post.php?id=' . $id;
    }

    public function urlMidia(?string $caminho): string
    {
        if (!$caminho) {
            return '';
        }
        $base = is_file($this->pastaMidia($caminho)) ? env('BLOG_MIDIA_URL') : env('BLOG_ORIGEM_URL', env('BLOG_MIDIA_URL'));
        return rtrim($base, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', $caminho)));
    }

    protected function pastaMidia(string $caminho = ''): string
    {
        return rtrim(env('BLOG_MIDIA_DIR', ''), '/') . '/' . $caminho;
    }

    public static function agora(): DateTime
    {
        return new DateTime('now', new DateTimeZone(self::FUSO));
    }

    /** O que o leitor vê: publicado, agendado ou oculto (agendado cuja hora chegou conta como publicado). */
    public static function situacao(object $post): string
    {
        return $post->situacao === 'agendado' && $post->post_date <= static::agora()->format('Y-m-d H:i:s') ? 'publicado' : $post->situacao;
    }

    /** Imagens da Biblioteca usadas na página, para escolher a capa. */
    public function imagensDaPagina(Page $pagina): array
    {
        $achadas = [];
        foreach ((new HtmlDocument($pagina->html ?: '<p></p>'))->queryXPath('//img[@src]') as $img) {
            $caminho = $this->caminhoLocal($img->getAttribute('src'));
            if ($caminho) {
                $achadas[$caminho] = $img->getAttribute('src');
            }
        }
        return $achadas;
    }

    /* ---------- Biblioteca -> Blog ---------- */

    /**
     * Grava a página no Blog. $dados: titulo, descricao, idioma, traducao (número|null), categoria, temas[], tags, data (DateTime), oculto (bool),
     * capa (UploadedFile|null), capaPagina (caminho|null).
     */
    public function enviar(Page $pagina, array $dados): object
    {
        return $this->banco()->transaction(function () use ($pagina, $dados) {
            $ligacao = $this->banco()->table('post_bookstack')->where('page_id', $pagina->id)->lockForUpdate()->first();
            $campos = [
                'title'       => $dados['titulo'],
                'subtitle'    => $dados['descricao'],
                'idioma'      => $dados['idioma'],
                'category_id' => $dados['categoria'],
                'tags'        => $dados['tags'],
                'post_date'   => $dados['data']->format('Y-m-d H:i:s'),
                'situacao'    => $dados['oculto'] ? 'oculto' : ($dados['data'] > static::agora() ? 'agendado' : 'publicado'),
            ];
            // O número do artigo vem primeiro: as imagens ficam na pasta dele.
            $id = $ligacao->post_id ?? $this->banco()->table('post')->insertGetId($campos + ['login' => env('BLOG_LOGIN', 'admin'), 'content' => '']);
            $campos['content'] = $this->paraBlog($pagina, $id);
            if (!empty($dados['capa'])) {
                $campos['image'] = $this->guardar(file_get_contents($dados['capa']->getRealPath()), $id, 'capa', 1600);
            } elseif (!empty($dados['capaPagina'])) {
                $campos['image'] = $this->guardar($this->imagens->getDisk('gallery')->get($dados['capaPagina']), $id, 'capa', 1600);
            }
            $this->banco()->table('post')->where('id', $id)->update($campos);
            $this->parear($id, $dados['traducao']);

            $this->banco()->table('tema_post')->where('post_id', $id)->whereNotIn('tema_id', $dados['temas'] ?: [0])->delete();
            $novos = array_diff($dados['temas'], $this->temasDe($id));
            $this->banco()->table('tema_post')->insert(array_map(fn ($t) => ['post_id' => $id, 'tema_id' => $t], array_values($novos)));

            $post = $this->post($id);
            $this->ligar($post, $pagina, !$ligacao);
            return $post;
        });
    }

    public function ocultar(Page $pagina): object
    {
        return $this->banco()->transaction(function () use ($pagina) {
            $ligacao = $this->ligacao($pagina->id) ?? abort(404);
            $this->banco()->table('post')->where('id', $ligacao->post_id)->update(['situacao' => 'oculto']);
            return $this->post($ligacao->post_id);
        });
    }

    protected function ligar(object $post, Page $pagina, bool $nova): void
    {
        $dados = ['marca' => $this->marca($post), 'revisao' => $pagina->revision_count, 'enviado_em' => gmdate('Y-m-d H:i:s'), 'enviado_por' => user()->name];
        $tabela = $this->banco()->table('post_bookstack');
        $nova ? $tabela->insert($dados + ['post_id' => $post->id, 'page_id' => $pagina->id]) : $tabela->where('post_id', $post->id)->update($dados);
    }

    /** O HTML da página, pronto para o Portal: sem marcas internas e com as imagens copiadas para o Blog. */
    public function paraBlog(Page $pagina, int $postId): string
    {
        $doc = new HtmlDocument((new PageContent($pagina))->render() ?: '<p></p>');

        $destinos = [];
        foreach ($doc->queryXPath('//a[starts-with(@href, "#")]') as $a) {
            $ancora = substr($a->getAttribute('href'), 1);
            $destinos[$ancora] = $destinos[rawurldecode($ancora)] = true;
        }
        foreach ($doc->queryXPath('//*[starts-with(@id, "bkmrk")]') as $e) {
            if (!isset($destinos[$e->getAttribute('id')])) {
                $e->removeAttribute('id');
            }
        }

        $this->semAutoriaVazia($doc);

        foreach ($doc->queryXPath('//img[@src] | //a[@href]') as $e) {
            $atributo = $e->nodeName === 'img' ? 'src' : 'href';
            $valor = $e->getAttribute($atributo);
            if ($caminho = $this->caminhoLocal($valor)) {
                $dados = $this->imagens->getDisk('gallery')->get($caminho);
                if (!$dados) {
                    throw new EditorBlogErro('Uma imagem do texto não foi encontrada na Biblioteca: ' . basename($caminho));
                }
                $e->setAttribute($atributo, rtrim(env('BLOG_MIDIA_URL'), '/') . '/' . $this->guardar($dados, $postId, 'texto', 0));
            } elseif ($e->nodeName === 'a' && ($artigo = $this->artigoDoLink($valor))) {
                $e->setAttribute('href', $this->urlArtigo($artigo));
            }
        }
        return trim($doc->getBodyInnerHtml());
    }

    /** Tira do bloco final as linhas do modelo que ficaram sem preencher, como "Tradução:". */
    protected function semAutoriaVazia(HtmlDocument $doc): void
    {
        foreach ([...$doc->queryXPath('//hr[last()]/following-sibling::p')] as $p) {
            foreach ([...$p->getElementsByTagName('strong')] as $rotulo) {
                if (!preg_match('/^(Autor|Tradução|Revisão|Data|Fonte|Publicado por|Publicação original|Artigo original):$/u', trim($rotulo->textContent))) {
                    continue;
                }
                $linha = [$rotulo];
                $cheia = false;
                for ($n = $rotulo->nextSibling; $n; $n = $n->nextSibling) {
                    $linha[] = $n;
                    if ($n->nodeName === 'br') {
                        break;
                    }
                    $modelo = $n instanceof DOMElement && $n->nodeName === 'a' && in_array($n->getAttribute('href'), ['', 'https://']); // o filtro da Biblioteca tira o endereço vazio
                    $cheia = $cheia || (!$modelo && trim($n->textContent, " \n\r\t\u{a0}") !== '');
                }
                if (!$cheia) {
                    array_map(fn ($x) => $x->parentNode->removeChild($x), $linha);
                }
            }
            // A última linha preenchida não precisa de quebra depois dela.
            while ($p->lastChild && ($p->lastChild->nodeName === 'br' || trim($p->lastChild->textContent, " \n\r\t\u{a0}") === '') && !($p->lastChild instanceof DOMElement && $p->lastChild->nodeName === 'img')) {
                $p->removeChild($p->lastChild);
            }
            if (!$p->firstChild) {
                $regua = $p->previousSibling;
                while ($regua && $regua->nodeType === XML_TEXT_NODE) {
                    $regua = $regua->previousSibling;
                }
                $p->parentNode->removeChild($p);
                if ($regua && $regua->nodeName === 'hr') {
                    $regua->parentNode->removeChild($regua);
                }
            }
        }
    }

    /** Frases do modelo esquecidas no texto. */
    public function restosDoModelo(Page $pagina): bool
    {
        return (bool) preg_match('~<p[^>]*>\s*(Comece aqui\. O primeiro parágrafo longo|Texto\.\s*</p>|Texto traduzido\.\s*</p>|Citação\.\s*</p>)~u', $pagina->html ?? '');
    }

    /** Link para outra página do livro "Blog", que o público não vê: vira link para o artigo. */
    protected function artigoDoLink(string $url): ?int
    {
        $base = url('/books/' . static::livro()?->slug . '/page/');
        if (!str_starts_with($url, $base . '/')) {
            return null;
        }
        $slug = rawurldecode(strtok(substr($url, strlen($base) + 1), '#?/'));
        $id = Page::query()->where('book_id', static::livroId())->where('slug', $slug)->value('id');
        return $id ? $this->ligacao($id)?->post_id : null;
    }

    /** Caminho em uploads/images, se o endereço for de uma imagem desta Biblioteca. */
    protected function caminhoLocal(string $url): ?string
    {
        $caminho = $this->imagens->urlToPath(strtok(rawurldecode($url), '?#') ?: '');
        $ext = strtolower(pathinfo((string) $caminho, PATHINFO_EXTENSION));
        return $caminho && preg_match('~^uploads/images/(gallery|drawio)/~', $caminho) && !str_contains($caminho, '..') && ImageService::isExtensionSupported($ext) ? $caminho : null;
    }

    /** Guarda a imagem na pasta do artigo. O nome vem do conteúdo: reenviar não duplica o arquivo. */
    protected function guardar(?string $dados, int $postId, string $prefixo, int $larguraMax): string
    {
        $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp', IMAGETYPE_AVIF => 'avif'];
        $info = $dados ? @getimagesizefromstring($dados) : false;
        if (!$info || !isset($tipos[$info[2]])) {
            throw new EditorBlogErro('Uma das imagens não está em formato aceito (JPG, PNG, GIF, WEBP ou AVIF).');
        }
        $ext = $tipos[$info[2]];
        if ($larguraMax && $info[0] > $larguraMax && $info[0] * $info[1] < 60_000_000 && ($img = @imagecreatefromstring($dados))) {
            $menor = imagescale($img, $larguraMax);
            $fundo = imagecreatetruecolor(imagesx($menor), imagesy($menor));
            imagefill($fundo, 0, 0, imagecolorallocate($fundo, 255, 255, 255));
            imagecopy($fundo, $menor, 0, 0, 0, 0, imagesx($menor), imagesy($menor));
            ob_start();
            imagejpeg($fundo, null, 85);
            [$dados, $ext] = [ob_get_clean(), 'jpg'];
        }
        $rel = "app/images/posts/$postId/{$prefixo}_" . substr(sha1($dados), 0, 12) . '.' . $ext;
        $arquivo = $this->pastaMidia($rel);
        if (!is_file($arquivo)) {
            if (!is_dir(dirname($arquivo))) {
                @mkdir(dirname($arquivo), 0775, true);
            }
            if (@file_put_contents($arquivo, $dados) !== strlen($dados)) {
                throw new EditorBlogErro('Não foi possível guardar uma imagem na pasta do Blog.');
            }
        }
        return $rel;
    }

    /* ---------- Blog -> Biblioteca ---------- */

    public function trazer(int $postId): Page
    {
        $post = $this->post($postId);
        if (!$post || $post->category_id == self::CATEGORIA_LOJA || in_array($postId, self::FORA)) {
            abort(404);
        }
        $ligacao = $this->banco()->table('post_bookstack')->where('post_id', $postId)->first();
        if ($ligacao && ($pagina = Page::query()->find($ligacao->page_id))) {
            return $pagina;
        }
        $pagina = $this->paginas->getNewDraftPage(static::livro());
        $pagina = $this->paginas->publishDraft($pagina, $this->paraPagina($post) + ['changelog' => "Trazido do Blog (artigo $postId)"]);
        // A página ligada antes pode ter sido apagada da Biblioteca.
        if ($ligacao) {
            $this->banco()->table('post_bookstack')->where('post_id', $postId)->update(['page_id' => $pagina->id]);
        }
        $this->ligar($post, $pagina, !$ligacao);
        return $pagina;
    }

    /** Põe na página o texto que está no Blog. A versão da Biblioteca continua no histórico. */
    public function trazerDeNovo(Page $pagina): void
    {
        $ligacao = $this->ligacao($pagina->id) ?? abort(404);
        $post = $this->post($ligacao->post_id);
        $pagina = $this->paginas->update($pagina, $this->paraPagina($post) + ['changelog' => 'Texto trazido do Blog']);
        $this->ligar($post, $pagina, false);
    }

    /** Conserta o que o editor descartaria: listas com parágrafos vazios entre os itens e links "javascript:". */
    public static function arrumar(string $html): string
    {
        $doc = new HtmlDocument($html);
        foreach ([...$doc->queryXPath('//ul/p | //ol/p')] as $p) {
            if (trim($p->textContent, " \n\r\t\u{a0}") === '' && !$p->getElementsByTagName('*')->length) {
                $p->parentNode->removeChild($p);
            }
        }
        foreach ([...$doc->queryXPath('//a[starts-with(normalize-space(@href), "javascript:")]')] as $a) {
            while ($a->firstChild) {
                $a->parentNode->insertBefore($a->firstChild, $a);
            }
            $a->parentNode->removeChild($a);
        }
        return $doc->getBodyInnerHtml();
    }

    protected function paraPagina(object $post): array
    {
        return ['name' => mb_substr(trim($post->title), 0, 191), 'html' => static::arrumar($post->content ?: '<p></p>'), 'editor' => 'wysiwyg'];
    }
}

/** Problema que a pessoa pode entender e resolver; a mensagem aparece na tela. */
class EditorBlogErro extends RuntimeException
{
}
