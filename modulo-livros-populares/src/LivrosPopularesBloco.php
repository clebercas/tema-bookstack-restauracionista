<?php

use BookStack\View\ViewBlocks\BooksIndexPopular;

/** Livros mais lidos pelo público. */
class LivrosPopularesBloco extends BooksIndexPopular
{
    use ListaDoPublico;

    protected const LISTA = '/var/lib/livros-populares/lista.json';
    protected const QUANTIDADE = 4;

    public function getViewData(array $viewData): array
    {
        return $this->maisVistos('ids', $viewData);
    }
}
