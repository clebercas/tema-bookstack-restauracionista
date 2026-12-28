{{-- O BookStack já envia título e endereço; estantes e livros já têm imagem e descrição. --}}
@if(request()->path() === '/' && user()->hasAppAccess())
    <meta property="og:type" content="website">
    <meta property="og:description" content="Livros católicos tradicionais para ler online: Sagrada Escritura, doutrina, vidas dos santos e espiritualidade.">
    <meta property="og:image" content="{{ url('/theme/' . \BookStack\Facades\Theme::getTheme() . '/previa-social/biblioteca.jpg') }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="675">
    <meta name="twitter:card" content="summary_large_image">
@else
    @php
        // Páginas e capítulos usam a capa do livro, se o visitante puder ver o livro.
        $psItem = $page ?? $chapter ?? null;
        $psLivro = ($psItem instanceof \BookStack\Entities\Models\BookChild && $psItem->exists)
            ? $psItem->book()->scopes('visible')->first() : null;
        $psCapa = $psLivro?->coverInfo()->getUrl(440, 250, null);
    @endphp
    @if($psCapa)
        <meta property="og:image" content="{{ $psCapa }}">
    @endif
@endif
