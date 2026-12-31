<?php

use BookStack\Facades\Theme;
use BookStack\Theming\ThemeEvents;
use BookStack\Theming\ThemeViews;
use Illuminate\Http\Request;

// Só as sugestões do campo de busca (/search/suggest). A busca completa (/search) não muda.
Theme::listen(ThemeEvents::WEB_MIDDLEWARE_BEFORE, function (Request $request) {
    if (!$request->is('search/suggest')) {
        return null;
    }

    $termo = $request->input('term', '');
    $termo = is_string($termo) ? $termo : '';

    // Mantém "frases exatas", [marcadores] e {filtros}; tira palavras soltas com menos de 3 letras.
    $partes = [];
    preg_match_all('/-?"(?:\\\\.|[^"\\\\])*"|-?\[.*?\]|-?\{.*?\}|\S+/u', $termo, $partes);
    $mantidas = array_filter($partes[0] ?? [], function (string $parte) {
        return preg_match('/^-?["\[{].*["\]}]$/us', $parte) || mb_strlen($parte) >= 3;
    });

    if (!$mantidas) {
        return response('', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    $request->merge(['term' => implode(' ', $mantidas)]);
    return null;
});

Theme::listen(ThemeEvents::THEME_REGISTER_VIEWS, function (ThemeViews $views) {
    $views->renderAfter('layouts.parts.base-body-end', 'busca-leve.script');
});
