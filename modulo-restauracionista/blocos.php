<?php

use BookStack\Entities\Queries\BookshelfQueries;
use BookStack\Entities\Tools\ShelfContext;
use BookStack\View\BaseViewBlock;

/** Lista de todas as estantes, na página de uma estante. */
class RestauracionistaBlocoEstantes extends BaseViewBlock
{
    public function __construct(protected BookshelfQueries $estantes)
    {
    }

    public static function getId(): string
    {
        return 'restauracionista_estantes';
    }

    public static function getLabel(): string
    {
        return 'Lista de estantes';
    }

    public function getView(array $viewData): string
    {
        return 'restauracionista.lista-lateral';
    }

    public function getViewData(array $viewData): array
    {
        return [
            'tituloLista' => trans('entities.shelves'),
            'itensLista'  => $this->estantes->visibleForList()->orderBy('name')->get(),
            'itemAtual'   => $viewData['shelf']->id ?? 0,
            'sufixoLink'  => '',
        ];
    }
}

/** Livros da mesma estante, na página de um livro. */
class RestauracionistaBlocoMesmaEstante extends BaseViewBlock
{
    public function __construct(protected ShelfContext $contexto)
    {
    }

    public static function getId(): string
    {
        return 'restauracionista_mesma_estante';
    }

    public static function getLabel(): string
    {
        return 'Livros da mesma estante';
    }

    public function getView(array $viewData): string
    {
        return 'restauracionista.lista-lateral';
    }

    public function getViewData(array $viewData): array
    {
        $livro = $viewData['book'];
        $estante = $this->contexto->getContextualShelfForBook($livro)
            ?? $livro->shelves()->scopes('visible')->first();

        return [
            'tituloLista' => 'Na mesma estante',
            'itensLista'  => $estante ? $estante->visibleBooks()->get() : collect(),
            'itemAtual'   => $livro->id,
            'sufixoLink'  => $estante ? '?shelf=' . $estante->id : '',
        ];
    }
}
