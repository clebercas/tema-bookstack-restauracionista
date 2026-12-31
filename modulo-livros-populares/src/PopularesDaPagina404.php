<?php

use BookStack\Activity\Models\View;
use BookStack\Entities\Queries\QueryPopular;
use Illuminate\Support\Collection;

/** Páginas, livros e capítulos mais vistos pelo público, na página de erro 404. */
class PopularesDaPagina404 extends QueryPopular
{
    use ListaDoPublico;

    protected const LISTA = '/var/lib/livros-populares/lista.json';
    protected const CHAVES = ['page' => 'paginas', 'book' => 'ids', 'chapter' => 'capitulos'];

    public function run(int $count, int $page, array $filterModels): Collection
    {
        $tipo = count($filterModels) === 1 ? reset($filterModels) : '';

        // A janela de escolher links, no editor, usa a mesma consulta e fica com a contagem de quem tem login.
        $ids = isset(self::CHAVES[$tipo]) && $page <= 1 && !request()->is('search/entity-selector')
            ? $this->idsDaLista(self::CHAVES[$tipo]) : [];

        $vistos = array_map(fn (int $id) => (new View())->forceFill(['viewable_id' => $id, 'viewable_type' => $tipo]), $ids);
        // Só traz o que quem está vendo tem permissão de ver.
        $this->listLoader->loadIntoRelations($vistos, 'viewable', true);
        $itens = collect($vistos)->filter(fn (View $visto) => $visto->relationLoaded('viewable'))
            ->pluck('viewable')->filter()->take($count)->values();

        return $itens->isEmpty() ? parent::run($count, $page, $filterModels) : $itens;
    }
}
