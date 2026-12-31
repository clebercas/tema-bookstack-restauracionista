<?php

use BookStack\Entities\Queries\QueryPopular;
use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\View\ViewBlocks\BooksIndexPopular;
use BookStack\View\ViewBlocks\ShelvesIndexPopular;

require_once __DIR__ . '/src/ListaDoPublico.php';
require_once __DIR__ . '/src/LivrosPopularesBloco.php';
require_once __DIR__ . '/src/EstantesPopularesBloco.php';
require_once __DIR__ . '/src/PopularesDaPagina404.php';

// Troca só os dados dos blocos e da página 404; as telas continuam as do BookStack.
Theme::listen(ThemeEvents::APP_BOOT, function ($app) {
    $app->bind(BooksIndexPopular::class, LivrosPopularesBloco::class);
    $app->bind(ShelvesIndexPopular::class, EstantesPopularesBloco::class);
    $app->bind(QueryPopular::class, PopularesDaPagina404::class);
});
