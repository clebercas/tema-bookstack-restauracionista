@if(isset($page) && request()->route()?->uri() === 'books/{bookSlug}/page/{pageSlug}' && \EditorBlog::ehArtigo($page) && \EditorBlog::permitido() && userCan(\BookStack\Permissions\Permission::PageUpdate, $page))
    @php
        $eb = app(\EditorBlog::class);
        $ebLigacao = $eb->ligacao($page->id);
        $ebPost = $ebLigacao ? $eb->post($ebLigacao->post_id) : null;
        $ebSituacao = $ebPost ? \EditorBlog::situacao($ebPost) : '';
        $ebMudou = $ebLigacao && $page->revision_count > $ebLigacao->revisao;
    @endphp
    @include('editor-blog.estilo')
    <div class="eb-faixa print-hidden">
        <p>
            @if(!$ebPost) Este artigo ainda não foi para o Blog.
            @elseif($ebSituacao === 'oculto') Guardado no Blog, sem publicar.
            @elseif($ebSituacao === 'agendado') Agendado para {{ date('d/m/Y \à\s H:i', strtotime($ebPost->post_date)) }}.
            @else No Blog desde {{ date('d/m/Y', strtotime($ebPost->post_date)) }}. <a href="{{ $eb->urlArtigo($ebPost->id) }}" target="_blank" rel="noopener">Ver no Blog</a>
            @endif
            @if($ebMudou) <strong>Há alterações que ainda não foram enviadas.</strong> @endif
        </p>
        <a class="button" href="{{ url('/blog/pagina/' . $page->id) }}">{{ $ebSituacao === 'publicado' ? 'Atualizar no Blog' : 'Publicar no Blog' }}</a>
    </div>
@endif
