<?php

use BookStack\View\ViewBlocks\ShelvesIndexPopular;

/** Estantes mais visitadas pelo público. */
class EstantesPopularesBloco extends ShelvesIndexPopular
{
    use ListaDoPublico;

    protected const LISTA = '/var/lib/livros-populares/lista.json';
    protected const QUANTIDADE = 4;

    public function getViewData(array $viewData): array
    {
        return $this->maisVistos('estantes', $viewData);
    }
}
