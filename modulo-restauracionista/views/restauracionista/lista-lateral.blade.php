@if(count($itensLista) > 0)
    <nav class="r9a-lista mb-xl" aria-label="{{ $tituloLista }}">
        <h5>{{ $tituloLista }}</h5>
        <ul>
            @foreach($itensLista as $item)
                <li><a href="{{ $item->getUrl($sufixoLink) }}" @if($item->id === $itemAtual) aria-current="page" @endif>{{ $item->name }}</a></li>
            @endforeach
        </ul>
    </nav>
@endif
