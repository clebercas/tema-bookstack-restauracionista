{{-- Substitui a linha original de marcadores: nome, linha pontilhada e só as contagens que não são zero. --}}
{{-- O marcador de controle "Capitular" não aparece no índice. --}}
@if(mb_strtolower(trim($tag->name)) !== 'capitular')
@php
    $r9aValor = isset($tag->value);
    $r9aLink = $r9aValor ? $tag->valueUrl() : $tag->nameUrl();
    $r9aTipos = array_filter([
        'page'      => [$tag->page_count, 'entities.x_pages'],
        'chapter'   => [$tag->chapter_count, 'entities.x_chapters'],
        'book'      => [$tag->book_count, 'entities.x_books'],
        'bookshelf' => [$tag->shelf_count, 'entities.x_shelves'],
    ], fn ($t) => $t[0] > 0);
@endphp
<div class="item-list-row r9a-marcador">
    <a class="r9a-marcador-nome" href="{{ $r9aLink }}">{{ $r9aValor ? $tag->value : $tag->name }}</a>
    <span class="r9a-pontilhado" aria-hidden="true"></span>
    <span class="r9a-marcador-usos">
        @foreach($r9aTipos as $r9aTipo => [$r9aN, $r9aChave])
            <a href="{{ $r9aLink }}{{ $r9aValor ? '' : '+{type:' . $r9aTipo . '}' }}">{{ mb_strtolower(trans_choice($r9aChave, $r9aN, ['count' => $r9aN])) }}</a>
        @endforeach
    </span>
    @if(empty($nameFilter))
        <a class="r9a-marcador-valores" href="{{ url('/tags?name=' . urlencode($tag->name)) }}">{{ ($tag->values ?? 0) == 1 ? '1 valor' : ($tag->values ?? 0) . ' valores' }}</a>
    @endif
</div>
@endif
