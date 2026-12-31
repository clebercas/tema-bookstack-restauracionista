@extends('layouts.simple')

@section('body')
    @include('editor-blog.estilo')
    <div class="container small pt-xl">
        <main class="card content-wrap">
            <div class="eb-topo">
                <h1 class="list-heading">Artigos do Blog</h1>
                <a class="button" href="{{ $livro->getUrl('/create-page') }}">Escrever artigo</a>
            </div>

            @if($emPreparo->isNotEmpty() && $busca === '' && $ver === '' && $idioma === '' && $artigos->currentPage() === 1)
                <h2 class="list-heading">Em preparo</h2>
                @foreach($emPreparo as $p)
                    <div class="eb-linha sem-capa">
                        <div><strong><a href="{{ $p->getUrl() }}">{{ $p->name }}</a></strong><small>Alterado em {{ $p->updated_at->timezone(\EditorBlog::FUSO)->format('d/m/Y H:i') }}</small></div>
                        <a class="button outline" href="{{ url('/blog/pagina/' . $p->id) }}">Publicar</a>
                    </div>
                @endforeach
                <h2 class="list-heading mt-xl">Já no Blog</h2>
            @endif

            <form class="eb-filtro" method="get" action="{{ url('/blog') }}">
                <input type="text" name="busca" value="{{ $busca }}" placeholder="Procurar no título" aria-label="Procurar no título">
                @if($idioma !== '')<input type="hidden" name="idioma" value="{{ $idioma }}">@endif
                <button class="button outline">Procurar</button>
                <a href="{{ url('/blog') }}" @if($ver === '' && $idioma === '') aria-current="page" @endif>Todos</a>
                @foreach(\EditorBlog::IDIOMAS as $sigla => $nome)<a href="{{ url('/blog?idioma=' . $sigla) }}" lang="{{ $sigla }}" @if($idioma === $sigla) aria-current="page" @endif>{{ $nome }}</a>@endforeach
                <a href="{{ url('/blog?ver=agendado') }}" @if($ver === 'agendado') aria-current="page" @endif>Agendados</a>
                <a href="{{ url('/blog?ver=oculto') }}" @if($ver === 'oculto') aria-current="page" @endif>Ocultos</a>
            </form>

            @forelse($artigos as $a)
                @php $pagina = $existentes[$a->page_id ?? 0] ?? null; $situacao = \EditorBlog::situacao($a); @endphp
                <div class="eb-linha">
                    @if($a->image)<img src="{{ $blog->urlMidia($a->image) }}" alt="" loading="lazy">@else<span class="vazia"></span>@endif
                    <div>
                        <strong>
                            @if($pagina)<a href="{{ $pagina->getUrl() }}">{{ $a->title }}</a>@else{{ $a->title }}@endif
                        </strong>
                        <small>
                            {{ date($situacao === 'agendado' ? 'd/m/Y H:i' : 'd/m/Y', strtotime($a->post_date)) }}
                            @if($a->idioma !== 'pt') · {{ \EditorBlog::IDIOMAS[$a->idioma] }} @endif
                            @if($situacao !== 'publicado') · {{ $situacao === 'agendado' ? 'Agendado' : 'Oculto' }}
                            @else · <a href="{{ $blog->urlArtigo($a->id) }}" target="_blank" rel="noopener">Ver no Blog</a>@endif
                        </small>
                    </div>
                    @if($pagina)
                        <a class="button outline" href="{{ $pagina->getUrl('/edit') }}">Editar</a>
                    @else
                        <form method="post" action="{{ url("/blog/artigo/{$a->id}/trazer") }}">{{ csrf_field() }}<button class="button outline">Trazer para o editor</button></form>
                    @endif
                </div>
            @empty
                <p>Nenhum artigo encontrado.</p>
            @endforelse
            <div class="py-m">{!! $artigos->links() !!}</div>
        </main>
    </div>
@stop
