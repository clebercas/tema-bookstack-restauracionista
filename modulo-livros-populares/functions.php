<?php

use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\View\ViewBlocks\BooksIndexPopular;

require_once __DIR__ . '/src/LivrosPopularesBloco.php';

// Troca só os dados do bloco original; a tela continua a do BookStack.
Theme::listen(ThemeEvents::APP_BOOT, function ($app) {
    $app->bind(BooksIndexPopular::class, LivrosPopularesBloco::class);
});
