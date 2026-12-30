<?php

use BookStack\Entities\Models\Book;
use BookStack\Entities\Models\Page;
use BookStack\Entities\Repos\BookRepo;
use BookStack\Entities\Repos\PageRepo;
use BookStack\Entities\Tools\PermissionsUpdater;
use BookStack\Users\Models\User;
use Illuminate\Console\Command;

/**
 * Cria o livro "Blog" e o livro "Modelos do Blog", fechados ao público. Pode ser repetido sem duplicar nada.
 * Os modelos ficam num livro próprio para não aparecerem entre os artigos; o editor os oferece do mesmo jeito.
 */
class EditorBlogPreparar extends Command
{
    protected $signature = 'editor-blog:preparar {--usuario=1 : quem fica como dono}';
    protected $description = 'Cria os livros Blog e Modelos do Blog';

    const FIM = "\n\n---\n\n**Autor:** \\\n**Tradução:** \\\n**Fonte:** \\\n**Artigo original:** [site.com](https://)\n";

    public function handle(): int
    {
        auth()->login(User::query()->findOrFail(intval($this->option('usuario'))));

        $livro = $this->livro('editor-blog-livro', 'Blog', 'Artigos do Blog da Ação Restauracionista. Só quem escreve vê este livro.');
        $deModelos = $this->livro('editor-blog-modelos', 'Modelos do Blog', 'Páginas-modelo oferecidas no editor. Altere aqui o texto de cada modelo.');

        EditorBlog::acertarModelos();

        // Até a versão 1.0.1 os modelos ficavam no livro "Blog".
        $repo = app(PageRepo::class);
        foreach (Page::query()->where('book_id', $livro->id)->where('template', true)->orderBy('priority')->get() as $pagina) {
            $repo->move($pagina, 'book:' . $deModelos->id);
            $this->info('Modelo mudou de livro: ' . $pagina->name);
        }
        if (Page::query()->where('book_id', $deModelos->id)->exists()) {
            $this->info('Os modelos já existem: ' . $deModelos->getUrl());
            return 0;
        }

        $modelos = [
            'Modelo: Artigo' => "Comece aqui. O primeiro parágrafo longo recebe a letra ornada no Blog.\n\n## Subtítulo\n\nTexto.\n\n> Citação." . self::FIM,
            'Modelo: Tradução' => "Texto traduzido.\n\n## Subtítulo\n\nTexto.\n\n## Notas\n\n1. Nota." . "\n\n---\n\n**Autor:** \\\n**Tradução:** \\\n**Data:** \\\n**Artigo original:** [site.com](https://)\n",
            'Modelo: Documento pontifício' => "*Aos Veneráveis Irmãos Patriarcas, Primazes, Arcebispos e Bispos.*\n\n## Introdução\n\n1\\. Texto.\n\n2\\. Texto.\n\n## Conclusão\n\nDado em Roma, junto de São Pedro, no dia … de … de …\n\n**PAPA**" . "\n\n---\n\n**Autor:** Papa \\\n**Data:** \\\n**Fonte:** [vatican.va](https://)\n",
        ];
        $primeiro = null;
        foreach ($modelos as $nome => $texto) {
            $pagina = $repo->publishDraft($repo->getNewDraftPage($deModelos), ['name' => $nome, 'markdown' => $texto, 'template' => 'true']);
            $primeiro ??= $pagina->id;
        }
        app(BookRepo::class)->update($livro, ['default_template_id' => $primeiro]);
        $this->info('Pronto: ' . $livro->getUrl());
        return 0;
    }

    /** O livro guardado na configuração; se não houver, cria um que só os administradores veem. */
    protected function livro(string $chave, string $nome, string $descricao): Book
    {
        $livro = Book::query()->find(intval(setting($chave, 0)));
        if (!$livro) {
            $livro = app(BookRepo::class)->create(['name' => $nome, 'description_html' => "<p>$descricao</p>"]);
            app(PermissionsUpdater::class)->updateFromApiRequestData($livro, ['fallback_permissions' => ['inheriting' => false, 'view' => false, 'create' => false, 'update' => false, 'delete' => false]]);
            setting()->put($chave, (string) $livro->id);
        }
        return $livro;
    }
}
