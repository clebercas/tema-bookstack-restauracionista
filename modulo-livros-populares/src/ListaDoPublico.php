<?php

/** Lê as listas geradas por /usr/local/lib/livros-populares/contar.py. */
trait ListaDoPublico
{
    /** @return int[] Números, do mais visto ao menos visto; vazio se não houver lista válida. */
    protected function idsDaLista(string $chave): array
    {
        $dados = is_readable(static::LISTA) ? json_decode((string) file_get_contents(static::LISTA), true) : null;

        return is_array($dados[$chave] ?? null) ? array_values(array_filter($dados[$chave], 'is_int')) : [];
    }

    /** "visibleForList" respeita as permissões de quem está vendo. Sem lista válida, vale a contagem do BookStack. */
    protected function maisVistos(string $chave, array $viewData): array
    {
        $ids = $this->idsDaLista($chave);
        $itens = $ids ? $this->queries->visibleForList()->whereIn('id', $ids)->get()
            ->sortBy(fn ($item) => array_search($item->id, $ids, true))
            ->take(static::QUANTIDADE)->values() : collect();

        return $itens->isEmpty() ? parent::getViewData($viewData) : ['popular' => $itens];
    }
}
