<?php

use BookStack\Entities\Models\Page;
use BookStack\Http\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EditorBlogTelas extends Controller
{
    public function __construct(protected EditorBlog $blog)
    {
    }

    protected function exigir(): void
    {
        if (!EditorBlog::permitido()) {
            $this->showPermissionError();
        }
    }

    public function lista(Request $pedido)
    {
        $this->exigir();
        $busca = trim((string) $pedido->query('busca', ''));
        $ver = in_array($pedido->query('ver'), ['agendado', 'oculto', 'sem-traducao']) ? $pedido->query('ver') : '';
        $idioma = array_key_exists($pedido->query('idioma', ''), EditorBlog::IDIOMAS) ? $pedido->query('idioma') : '';
        $agora = EditorBlog::agora()->format('Y-m-d H:i:s');

        $artigos = $this->blog->banco()->table('post as p')->leftJoin('post_bookstack as b', 'b.post_id', '=', 'p.id')
            ->leftJoin('post as t', 't.id', '=', 'p.traducao_id')->leftJoin('post_bookstack as tb', 'tb.post_id', '=', 't.id')
            ->where('p.category_id', '<>', EditorBlog::CATEGORIA_LOJA)->whereNotIn('p.id', EditorBlog::FORA)
            ->when($busca !== '', fn ($q) => $q->where('p.title', 'like', '%' . addcslashes($busca, '%_\\') . '%'))
            ->when($idioma !== '', fn ($q) => $q->where('p.idioma', $idioma))
            ->when($ver === 'sem-traducao', fn ($q) => $q->whereNull('p.traducao_id'))
            ->when($ver === 'oculto', fn ($q) => $q->where('p.situacao', 'oculto'))
            ->when($ver === 'agendado', fn ($q) => $q->where('p.situacao', 'agendado')->where('p.post_date', '>', $agora))
            ->orderByDesc('p.post_date')->orderByDesc('p.id')
            ->paginate(20, ['p.id', 'p.title', 'p.subtitle', 'p.post_date', 'p.image', 'p.situacao', 'p.idioma', 'b.page_id',
                't.id as par_id', 't.idioma as par_idioma', 't.title as par_titulo', 't.situacao as par_situacao', 't.post_date as par_data', 'tb.page_id as par_pagina'])->withPath(url('/blog'))->withQueryString();

        $livro = EditorBlog::livro();
        $existentes = Page::query()->where('book_id', $livro->id)->whereIn('id', array_filter([...$artigos->pluck('page_id'), ...$artigos->pluck('par_pagina')]))->get()->keyBy('id');
        $ligadas = $this->blog->banco()->table('post_bookstack')->pluck('page_id')->all();
        $emPreparo = Page::query()->where('book_id', $livro->id)->where('draft', false)->where('template', false)
            ->whereNotIn('id', $ligadas ?: [0])->orderByDesc('updated_at')->get();

        $this->setPageTitle('Blog');
        return view('editor-blog.lista', ['blog' => $this->blog] + compact('artigos', 'existentes', 'emPreparo', 'livro', 'busca', 'ver', 'idioma'));
    }

    public function painel(int $pagina)
    {
        $this->exigir();
        $pagina = $this->blog->pagina($pagina);
        $ligacao = $this->blog->ligacao($pagina->id);
        $post = $ligacao ? $this->blog->post($ligacao->post_id) : null;

        $this->setPageTitle('Publicar no Blog');
        return view('editor-blog.painel', [
            'blog'       => $this->blog,
            'pagina'     => $pagina,
            'ligacao'    => $ligacao,
            'post'       => $post,
            'mudouFora'  => $post && $ligacao->marca !== $this->blog->marca($post),
            // Título longo do Blog não cabe no nome da página: vale o do Blog enquanto o começo for igual.
            'titulo'     => $post && mb_strlen($post->title) > 191 && str_starts_with($post->title, $pagina->name) ? $post->title : $pagina->name,
            'temas'      => $this->blog->temas(),
            'marcados'   => $post ? $this->blog->temasDe($post->id) : [],
            'categorias' => $this->blog->categorias(),
            'traducoes'  => $this->blog->paraTraducao($post->id ?? null),
            'imagens'    => $this->blog->imagensDaPagina($pagina),
        ]);
    }

    public function gravar(Request $pedido, int $pagina)
    {
        $this->exigir();
        $pagina = $this->blog->pagina($pagina);
        $acao = $pedido->input('acao');
        if ($acao === 'ocultar') {
            $this->blog->ocultar($pagina);
            $this->showSuccessNotification('O artigo saiu do Blog. O texto continua aqui.');
            return redirect('/blog');
        }

        $ligacao = $this->blog->ligacao($pagina->id);
        $post = $ligacao ? $this->blog->post($ligacao->post_id) : null;
        if ($post && $ligacao->marca !== $this->blog->marca($post) && !$pedido->boolean('substituir')) {
            return redirect("/blog/pagina/{$pagina->id}")->withInput()->withErrors(['substituir' => 'O artigo foi alterado no Blog por fora deste editor. Escolha o que fazer no aviso acima.']);
        }

        $imagens = $this->blog->imagensDaPagina($pagina);
        $oculto = $acao === 'guardar';
        // Só vale como tradução um artigo do outro idioma que não seja par de um terceiro.
        $traducoes = array_keys(array_filter($this->blog->paraTraducao($post->id ?? null), fn ($t) => $t->idioma !== $pedido->input('idioma')));
        $d = $this->validate($pedido, [
            'titulo'      => ['required', 'string', 'max:300'],
            'descricao'   => [$oculto ? 'nullable' : 'required', 'string', 'max:300'],
            'idioma'      => ['required', Rule::in(array_keys(EditorBlog::IDIOMAS))],
            'traducao'    => ['nullable', Rule::in($traducoes)],
            'categoria'   => ['required', Rule::in(array_keys($this->blog->categorias()))],
            'temas'       => [$oculto ? 'nullable' : 'required', 'array'],
            'temas.*'     => [Rule::in(array_keys($this->blog->temas()))],
            'tags'        => ['nullable', 'string', 'max:100'],
            'data'        => ['required', 'date_format:Y-m-d\TH:i'],
            'capa'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,avif', 'max:20000'],
            'capa_pagina' => ['nullable', Rule::in(array_keys($imagens))],
        ], [
            'descricao.required' => 'Escreva a descrição: é o texto do cartão e da prévia no WhatsApp.',
            'idioma.*'           => 'Escolha o idioma do artigo.',
            'traducao.*'         => 'Escolha um artigo do outro idioma que ainda não tenha tradução ligada.',
            'temas.required'     => 'Marque ao menos um tema.',
            'capa.*'             => 'A capa deve ser uma imagem JPG, PNG, GIF, WEBP ou AVIF de até 20 MB.',
            'capa_pagina.*'      => 'A imagem escolhida para a capa não está mais no texto.',
        ]);
        if (!$oculto && !$pedido->hasFile('capa') && empty($d['capa_pagina']) && !($post->image ?? '')) {
            return redirect("/blog/pagina/{$pagina->id}")->withInput()->withErrors(['capa' => 'Escolha uma capa.']);
        }

        if (!$oculto && $this->blog->restosDoModelo($pagina)) {
            return redirect("/blog/pagina/{$pagina->id}")->withInput()->withErrors(['geral' => 'Ainda há frases do modelo no texto, como "Comece aqui" ou "Texto.". Troque ou apague essas frases antes de publicar.']);
        }

        try {
            $gravado = $this->blog->enviar($pagina, [
                'titulo'     => trim($d['titulo']),
                'descricao'  => trim($d['descricao'] ?? ''),
                'idioma'     => $d['idioma'],
                'traducao'   => intval($d['traducao'] ?? 0) ?: null,
                'categoria'  => intval($d['categoria']),
                'temas'      => array_values(array_unique(array_map('intval', $d['temas'] ?? []))),
                'tags'       => trim($d['tags'] ?? '') ?: null,
                'data'       => $this->data($d['data'], $post),
                'oculto'     => $oculto,
                'capa'       => $pedido->file('capa'),
                'capaPagina' => $d['capa_pagina'] ?? null,
            ]);
        } catch (EditorBlogErro $e) {
            return redirect("/blog/pagina/{$pagina->id}")->withInput()->withErrors(['geral' => $e->getMessage()]);
        }

        $this->showSuccessNotification(match ($gravado->situacao) {
            'oculto'   => 'Guardado sem publicar.',
            'agendado' => 'Agendado para ' . date('d/m/Y \à\s H:i', strtotime($gravado->post_date)) . '.',
            default    => $post && $post->situacao !== 'oculto' ? 'Artigo atualizado no Blog.' : 'Artigo publicado no Blog.',
        });
        return redirect('/blog');
    }

    /** O campo da tela não mostra segundos: sem mudança, fica a data exata que já estava gravada. */
    protected function data(string $campo, ?object $post): DateTime
    {
        $fuso = new DateTimeZone(EditorBlog::FUSO);
        if ($post && $post->post_date && date('Y-m-d\TH:i', strtotime($post->post_date)) === $campo) {
            return new DateTime($post->post_date, $fuso);
        }
        return DateTime::createFromFormat('!Y-m-d\TH:i', $campo, $fuso);
    }

    public function trazer(int $artigo)
    {
        $this->exigir();
        $pagina = $this->blog->trazer($artigo);
        return redirect($pagina->getUrl('/edit'));
    }

    public function trazerDeNovo(int $pagina)
    {
        $this->exigir();
        $pagina = $this->blog->pagina($pagina);
        $this->blog->trazerDeNovo($pagina);
        $this->showSuccessNotification('O texto do Blog está na página. A versão anterior ficou no histórico.');
        return redirect("/blog/pagina/{$pagina->id}");
    }
}
