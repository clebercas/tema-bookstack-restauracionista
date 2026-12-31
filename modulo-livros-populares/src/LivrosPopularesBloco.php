<?php

use BookStack\View\ViewBlocks\BooksIndexPopular;

/** Livros mais lidos pelo público, segundo a lista gerada por /usr/local/lib/livros-populares/contar.py. */
class LivrosPopularesBloco extends BooksIndexPopular
{
    protected const LISTA = '/var/lib/livros-populares/lista.json';
    protected const QUANTIDADE = 4;

    public function getViewData(array $viewData): array
    {
        $dados = is_readable(static::LISTA) ? json_decode((string) file_get_contents(static::LISTA), true) : null;
        $ids = is_array($dados['ids'] ?? null) ? array_values(array_filter($dados['ids'], 'is_int')) : [];

        // "visibleForList" respeita as permissões de quem está vendo.
        $livros = $ids ? $this->queries->visibleForList()->whereIn('id', $ids)->get()
            ->sortBy(fn ($livro) => array_search($livro->id, $ids, true))
            ->take(self::QUANTIDADE)->values() : collect();

        return $livros->isEmpty() ? parent::getViewData($viewData) : ['popular' => $livros];
    }
}
