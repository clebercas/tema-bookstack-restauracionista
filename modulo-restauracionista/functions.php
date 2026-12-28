<?php

use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\Theming\ThemeViews;
use BookStack\View\ViewBlockManager;

require_once __DIR__ . '/blocos.php';

// Trechos inseridos junto das telas originais, sem substituí-las.
Theme::listen(ThemeEvents::THEME_REGISTER_VIEWS, function (ThemeViews $views) {
    $views->renderAfter('layouts.parts.custom-styles', 'restauracionista.estilos');
    $views->renderAfter('layouts.parts.header', 'restauracionista.frontispicio');
    $views->renderAfter('layouts.parts.header-links', 'restauracionista.alternar-modo');
    $views->renderBefore('common.sort', 'restauracionista.antes-da-ordenacao');
});

// Listas das colunas laterais.
Theme::listen(ThemeEvents::VIEW_BLOCKS_REGISTER, function (ViewBlockManager $blocos) {
    $blocos->register('shelves-show', 'left', RestauracionistaBlocoEstantes::class);
    $blocos->register('books-show', 'left', RestauracionistaBlocoMesmaEstante::class);
});
