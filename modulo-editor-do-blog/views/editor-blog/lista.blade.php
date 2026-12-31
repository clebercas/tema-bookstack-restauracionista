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

            @php $filtrando = $busca !== '' || $ver !== '' || $idioma !== ''; @endphp
            <form class="eb-filtro" id="eb-filtro" method="get" action="{{ url('/blog') }}">
                <div class="busca">
                    <label for="eb-f-busca">Título</label>
                    <input type="text" id="eb-f-busca" name="busca" value="{{ $busca }}" placeholder="Procurar no título">
                </div>
                <div>
                    <label for="eb-f-idioma">Idioma</label>
                    <select id="eb-f-idioma" name="idioma">
                        <option value="">Todos</option>
                        @foreach(\EditorBlog::IDIOMAS as $sigla => $nome)<option value="{{ $sigla }}" lang="{{ $sigla }}" @selected($idioma === $sigla)>{{ $nome }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="eb-f-ver">Mostrar</label>
                    <select id="eb-f-ver" name="ver">
                        <option value="">Todos</option>
                        @foreach(['sem-traducao' => 'Sem tradução', 'agendado' => 'Agendados', 'oculto' => 'Ocultos'] as $valor => $nome)<option value="{{ $valor }}" @selected($ver === $valor)>{{ $nome }}</option>@endforeach
                    </select>
                </div>
                <button class="button outline">Procurar</button>
            </form>
            <p class="eb-total">{{ $artigos->total() === 1 ? '1 artigo' : $artigos->total() . ' artigos' }}@if($filtrando) · <a href="{{ url('/blog') }}">Limpar filtros</a>@endif</p>

            @forelse($artigos as $a)
                @php
                    $pagina = $existentes[$a->page_id ?? 0] ?? null; $situacao = \EditorBlog::situacao($a);
                    // A outra versão: no Blog, se o leitor já a vê; senão, a página dela no editor.
                    $par = $a->par_id ? (object) ['situacao' => $a->par_situacao, 'post_date' => $a->par_data] : null;
                    $parNoBlog = $par && \EditorBlog::situacao($par) === 'publicado';
                    $parUrl = $parNoBlog ? $blog->urlArtigo($a->par_id) : (($existentes[$a->par_pagina ?? 0] ?? null)?->getUrl());
                    $parTexto = 'Também em ' . ($a->par_idioma === 'es' ? 'espanhol' : 'português');
                @endphp
                <div class="eb-linha">
                    @if($a->image)<img src="{{ $blog->urlMidia($a->image) }}" alt="" loading="lazy">@else<span class="vazia"></span>@endif
                    <div>
                        <strong>
                            @if($pagina)<a href="{{ $pagina->getUrl() }}">{{ $a->title }}</a>@else{{ $a->title }}@endif
                        </strong>
                        <small>
                            {{ date($situacao === 'agendado' ? 'd/m/Y H:i' : 'd/m/Y', strtotime($a->post_date)) }}
                            · {{ \EditorBlog::IDIOMAS[$a->idioma] }}
                            @if($situacao !== 'publicado') · {{ $situacao === 'agendado' ? 'Agendado' : 'Oculto' }}
                            @else · <a href="{{ $blog->urlArtigo($a->id) }}" target="_blank" rel="noopener">Ver no Blog</a>@endif
                            @if($par) · @if($parUrl)<a class="eb-par" href="{{ $parUrl }}" title="{{ trim($a->par_titulo) }}" @if($parNoBlog) target="_blank" rel="noopener" @endif>{{ $parTexto }}</a>@else<span class="eb-par">{{ $parTexto }}</span>@endif{{ $parNoBlog ? '' : ' (ainda não publicado)' }}@endif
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
    <script nonce="{{ $cspNonce }}">
        // Escolher na lista já filtra; campo vazio não vai para o endereço.
        const filtro = document.getElementById('eb-filtro');
        const filtrar = () => {
            const q = new URLSearchParams([...new FormData(filtro)].map(([k, v]) => [k, v.trim()]).filter(([, v]) => v)).toString();
            location.href = filtro.action + (q ? '?' + q : '');
        };
        filtro.addEventListener('submit', e => { e.preventDefault(); filtrar(); });
        filtro.querySelectorAll('select').forEach(x => x.addEventListener('change', filtrar));
    </script>
@stop
