<?php

use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\View\ViewBlocks\BooksIndexPopular;
use BookStack\View\ViewBlocks\ShelvesIndexPopular;

require_once __DIR__ . '/src/ListaDoPublico.php';
require_once __DIR__ . '/src/LivrosPopularesBloco.php';
require_once __DIR__ . '/src/EstantesPopularesBloco.php';

// Troca só os dados dos blocos originais; as telas continuam as do BookStack.
Theme::listen(ThemeEvents::APP_BOOT, function ($app) {
    $app->bind(BooksIndexPopular::class, LivrosPopularesBloco::class);
    $app->bind(ShelvesIndexPopular::class, EstantesPopularesBloco::class);
});
