<?php

/** Lê a lista gerada por /usr/local/lib/livros-populares/contar.py. */
trait ListaDoPublico
{
    /** "visibleForList" respeita as permissões de quem está vendo. Sem lista válida, vale a contagem do BookStack. */
    protected function maisVistos(string $chave, array $viewData): array
    {
        $dados = is_readable(static::LISTA) ? json_decode((string) file_get_contents(static::LISTA), true) : null;
        $ids = is_array($dados[$chave] ?? null) ? array_values(array_filter($dados[$chave], 'is_int')) : [];

        $itens = $ids ? $this->queries->visibleForList()->whereIn('id', $ids)->get()
            ->sortBy(fn ($item) => array_search($item->id, $ids, true))
            ->take(static::QUANTIDADE)->values() : collect();

        return $itens->isEmpty() ? parent::getViewData($viewData) : ['popular' => $itens];
    }
}
