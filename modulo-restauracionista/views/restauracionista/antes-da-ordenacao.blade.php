@php $r9aTipo = $type ?? ''; @endphp
@if(in_array($r9aTipo, ['bookshelves', 'books']) && request()->is('/', 'shelves', 'books'))
    @php $r9aInicio = setting('app-homepage-type') === 'bookshelves' ? url('/') : url('/shelves'); @endphp
    <nav class="r9a-abas" aria-label="{{ trans('entities.shelves') }}, {{ trans('entities.books') }}">
        <a href="{{ $r9aInicio }}" @if($r9aTipo === 'bookshelves') aria-current="page" @endif>{{ trans('entities.shelves') }}</a>
        <a href="{{ url('/books') }}" @if($r9aTipo === 'books') aria-current="page" @endif>Todos os livros</a>
    </nav>
@elseif($r9aTipo === 'shelf_books' && isset($shelf))
    @if($shelf->coverInfo()->exists())
        <img class="r9a-capa" src="{{ $shelf->coverInfo()->getUrl() }}" alt="">
    @endif
    <span class="r9a-vinheta" aria-hidden="true"></span>
@endif
