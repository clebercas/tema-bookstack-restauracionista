<?php

use BookStack\Activity\ActivityType;
use BookStack\Entities\Models\Book;
use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\Theming\ThemeViews;
use Illuminate\Routing\Router;

require_once __DIR__ . '/src/EditorBlog.php';
require_once __DIR__ . '/src/EditorBlogTelas.php';
require_once __DIR__ . '/src/EditorBlogPreparar.php';

// Ligação própria com o banco do Blog; os dados de acesso ficam no .env.
Theme::listen(ThemeEvents::APP_BOOT, function () {
    config(['database.connections.blog' => array_merge(config('database.connections.mysql'), [
        'host'     => env('BLOG_DB_HOST', 'localhost'),
        'database' => env('BLOG_DB_DATABASE'),
        'username' => env('BLOG_DB_USERNAME'),
        'password' => env('BLOG_DB_PASSWORD'),
        'prefix'   => '',
    ])]);
});

Theme::listen(ThemeEvents::ROUTES_REGISTER_WEB_AUTH, function (Router $rotas) {
    $rotas->get('/blog', [EditorBlogTelas::class, 'lista']);
    $rotas->get('/blog/pagina/{pagina}', [EditorBlogTelas::class, 'painel'])->whereNumber('pagina');
    $rotas->post('/blog/pagina/{pagina}', [EditorBlogTelas::class, 'gravar'])->whereNumber('pagina');
    $rotas->post('/blog/pagina/{pagina}/do-blog', [EditorBlogTelas::class, 'trazerDeNovo'])->whereNumber('pagina');
    $rotas->post('/blog/artigo/{artigo}/trazer', [EditorBlogTelas::class, 'trazer'])->whereNumber('artigo');
});

Theme::listen(ThemeEvents::THEME_REGISTER_VIEWS, function (ThemeViews $telas) {
    $telas->renderAfter('layouts.parts.header-links-start', 'editor-blog.menu');
    $telas->renderBefore('pages.parts.page-display', 'editor-blog.faixa');
});

// Mudou quem pode criar artigos no livro "Blog": os modelos acompanham.
Theme::listen(ThemeEvents::ACTIVITY_LOGGED, function (string $tipo, $detalhe) {
    if ($tipo === ActivityType::PERMISSIONS_UPDATE && $detalhe instanceof Book && $detalhe->id === EditorBlog::livroId()) {
        EditorBlog::acertarModelos();
    }
});

Theme::registerCommand(new EditorBlogPreparar());
