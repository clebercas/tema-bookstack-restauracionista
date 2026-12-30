<?php

use BookStack\Entities\Models\Book;
use BookStack\Entities\Repos\BookRepo;
use BookStack\Entities\Repos\PageRepo;
use BookStack\Entities\Tools\PermissionsUpdater;
use BookStack\Users\Models\User;
use Illuminate\Console\Command;

/** Cria o livro "Blog", fechado ao público, e as páginas-modelo. Pode ser repetido sem duplicar nada. */
class EditorBlogPreparar extends Command
{
    protected $signature = 'editor-blog:preparar {--usuario=1 : quem fica como dono}';
    protected $description = 'Cria o livro Blog e as páginas-modelo';

    const FIM = "\n\n---\n\n**Autor:** \\\n**Tradução:** \\\n**Fonte:** \\\n**Artigo original:** [site.com](https://)\n";

    public function handle(): int
    {
        if (EditorBlog::livro()) {
            $this->info('O livro já existe: ' . EditorBlog::livro()->getUrl());
            return 0;
        }
        auth()->login(User::query()->findOrFail(intval($this->option('usuario'))));

        $livro = app(BookRepo::class)->create(['name' => 'Blog', 'description_html' => '<p>Artigos do Blog da Ação Restauracionista. Só quem escreve vê este livro.</p>']);
        app(PermissionsUpdater::class)->updateFromApiRequestData($livro, ['fallback_permissions' => ['inheriting' => false, 'view' => false, 'create' => false, 'update' => false, 'delete' => false]]);
        setting()->put('editor-blog-livro', (string) $livro->id);

        $modelos = [
            'Modelo: Artigo' => "Comece aqui. O primeiro parágrafo longo recebe a letra ornada no Blog.\n\n## Subtítulo\n\nTexto.\n\n> Citação." . self::FIM,
            'Modelo: Tradução' => "Texto traduzido.\n\n## Subtítulo\n\nTexto.\n\n## Notas\n\n1. Nota." . "\n\n---\n\n**Autor:** \\\n**Tradução:** \\\n**Data:** \\\n**Artigo original:** [site.com](https://)\n",
            'Modelo: Documento pontifício' => "*Aos Veneráveis Irmãos Patriarcas, Primazes, Arcebispos e Bispos.*\n\n## Introdução\n\n1\\. Texto.\n\n2\\. Texto.\n\n## Conclusão\n\nDado em Roma, junto de São Pedro, no dia … de … de …\n\n**PAPA**" . "\n\n---\n\n**Autor:** Papa \\\n**Data:** \\\n**Fonte:** [vatican.va](https://)\n",
        ];
        $repo = app(PageRepo::class);
        $primeiro = null;
        foreach ($modelos as $nome => $texto) {
            $pagina = $repo->publishDraft($repo->getNewDraftPage($livro), ['name' => $nome, 'markdown' => $texto, 'template' => 'true']);
            $primeiro ??= $pagina->id;
        }
        app(BookRepo::class)->update($livro, ['default_template_id' => $primeiro]);
        $this->info('Livro criado: ' . $livro->getUrl());
        return 0;
    }
}
