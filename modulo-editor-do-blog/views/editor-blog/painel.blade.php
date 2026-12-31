@extends('layouts.simple')

@section('body')
    @php
        $situacao = $post ? \EditorBlog::situacao($post) : '';
        $noAr = in_array($situacao, ['publicado', 'agendado']);
        $data = old('data', $post && $post->post_date ? date('Y-m-d\TH:i', strtotime($post->post_date)) : \EditorBlog::agora()->format('Y-m-d\TH:i'));
        $temasMarcados = array_map('intval', old('_token') ? (array) old('temas', []) : $marcados);
        $categoria = intval(old('categoria', $post->category_id ?? 2));
        $idioma = old('idioma', $post->idioma ?? 'pt');
        $traducao = intval(old('traducao', $post->traducao_id ?? 0));
        $capaAtual = $post ? $blog->urlMidia($post->image) : '';
    @endphp
    @include('editor-blog.estilo')
    <div class="container pt-xl">
        <main class="card content-wrap">
            <div class="eb-topo">
                <h1 class="list-heading">{{ $noAr ? 'Atualizar no Blog' : 'Publicar no Blog' }}</h1>
                <span><a href="{{ $pagina->getUrl() }}">Voltar ao texto</a> · <a href="{{ $pagina->getUrl('/edit') }}">Editar</a>@if($situacao === 'publicado') · <a href="{{ $blog->urlArtigo($post->id) }}" target="_blank" rel="noopener">Ver no Blog</a>@endif</span>
            </div>

            @if($mudouFora)
                <div class="eb-aviso">
                    <p><strong>Este artigo foi alterado no Blog por fora deste editor.</strong> Escolha qual versão vale.</p>
                    <form method="post" action="{{ url("/blog/pagina/{$pagina->id}/do-blog") }}">{{ csrf_field() }}<button class="button outline">Trazer a versão do Blog para cá</button></form>
                    <label><input type="checkbox" name="substituir" value="1" form="eb-form"> Substituir a do Blog pela deste editor</label>
                </div>
            @endif
            @error('geral')<p class="eb-aviso" role="alert">{{ $message }}</p>@enderror
            @error('substituir')<p class="eb-erro" role="alert">{{ $message }}</p>@enderror

            <form id="eb-form" method="post" enctype="multipart/form-data" action="{{ url("/blog/pagina/{$pagina->id}") }}">
                {{ csrf_field() }}
                <div class="eb-grade">
                    <div>
                        <div class="eb-campo">
                            <label for="eb-titulo">Título</label>
                            <input id="eb-titulo" type="text" name="titulo" maxlength="300" value="{{ old('titulo', $titulo) }}">
                            @error('titulo')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo">
                            <label for="eb-descricao">Descrição</label>
                            <textarea id="eb-descricao" name="descricao" maxlength="300">{{ old('descricao', $post->subtitle ?? '') }}</textarea>
                            <p class="eb-ajuda"><span id="eb-conta"></span> Aparece no cartão e na prévia do WhatsApp; até 80 letras cabe inteira no cartão.</p>
                            @error('descricao')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo" role="group" aria-labelledby="eb-r-idioma">
                            <span class="eb-rotulo" id="eb-r-idioma">Idioma</span>
                            <div class="eb-temas">
                                @foreach(\EditorBlog::IDIOMAS as $sigla => $nome)
                                    <label><input type="radio" name="idioma" value="{{ $sigla }}" @checked($sigla === $idioma)><span lang="{{ $sigla }}">{{ $nome }}</span></label>
                                @endforeach
                            </div>
                            <p class="eb-ajuda" id="eb-a-idioma"></p>
                            @error('idioma')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo">
                            <label for="eb-traducao">Tradução de</label>
                            <select id="eb-traducao" name="traducao">
                                <option value="">Nenhum: só existe neste idioma</option>
                                @foreach($traducoes as $t)<option value="{{ $t->id }}" data-idioma="{{ $t->idioma }}" @selected($t->id === $traducao)>{{ \Illuminate\Support\Str::limit(trim($t->title), 110) }}</option>@endforeach
                            </select>
                            <p class="eb-ajuda">Opcional. Liga as duas versões: cada uma passa a indicar a outra no Blog.</p>
                            @error('traducao')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo" role="group" aria-labelledby="eb-r-capa">
                            <span class="eb-rotulo" id="eb-r-capa">Capa</span>
                            @if($imagens)
                                <p class="eb-ajuda mb-s">Escolha uma imagem do texto ou envie outra.</p>
                                <div class="eb-capas">
                                    @foreach($imagens as $caminho => $url)
                                        <label><input type="radio" name="capa_pagina" value="{{ $caminho }}" @checked(old('capa_pagina') === $caminho)><img src="{{ $url }}" alt="Imagem {{ $loop->iteration }} do texto"></label>
                                    @endforeach
                                </div>
                            @endif
                            <input id="eb-capa" type="file" name="capa" accept="image/jpeg,image/png,image/gif,image/webp,image/avif" aria-label="Enviar capa">
                            @error('capa')<p class="eb-erro">{{ $message }}</p>@enderror
                            @error('capa_pagina')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo" role="group" aria-labelledby="eb-r-temas">
                            <span class="eb-rotulo" id="eb-r-temas">Temas</span>
                            <div class="eb-temas">
                                @foreach($temas as $id => $nome)
                                    <label><input type="checkbox" name="temas[]" value="{{ $id }}" @checked(in_array($id, $temasMarcados))><span>{{ $nome }}</span></label>
                                @endforeach
                            </div>
                            <p class="eb-ajuda" id="eb-a-temas">Escolha pelos nomes em português; o leitor os vê em espanhol.</p>
                            @error('temas')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo">
                            <label for="eb-categoria">Categoria</label>
                            <select id="eb-categoria" name="categoria">
                                @foreach($categorias as $id => $nome)<option value="{{ $id }}" @selected($id === $categoria)>{{ $nome }}</option>@endforeach
                            </select>
                            @error('categoria')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo">
                            <label for="eb-tags">Palavras-chave</label>
                            <input id="eb-tags" type="text" name="tags" maxlength="100" value="{{ old('tags', $post->tags ?? '') }}">
                            <p class="eb-ajuda">Opcional. Separe por vírgulas.</p>
                            @error('tags')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                        <div class="eb-campo">
                            <label for="eb-data">Data e hora (Brasília)</label>
                            <input id="eb-data" type="datetime-local" name="data" value="{{ $data }}">
                            <p class="eb-ajuda">Com data futura, o artigo só aparece no Blog nesse dia e hora.</p>
                            @error('data')<p class="eb-erro">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <aside aria-label="Prévia do cartão">
                        <span class="eb-rotulo">Como fica o cartão</span>
                        <div class="eb-cartao">
                            <img class="capa" id="eb-v-capa" src="{{ $capaAtual ?: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=' }}" data-atual="{{ $capaAtual }}" alt="">
                            <div><strong id="eb-v-titulo"></strong><p id="eb-v-descricao"></p><small id="eb-v-data"></small></div>
                        </div>
                    </aside>
                </div>
                <div class="eb-acoes">
                    <button class="button" name="acao" value="publicar" id="eb-publicar" data-texto="{{ $situacao === 'publicado' ? 'Atualizar' : 'Publicar' }}">{{ $situacao === 'publicado' ? 'Atualizar' : 'Publicar' }}</button>
                    @if($noAr)
                        <button class="button outline" name="acao" value="ocultar">Tirar do Blog</button>
                    @else
                        <button class="button outline" name="acao" value="guardar">Guardar sem publicar</button>
                    @endif
                </div>
            </form>
        </main>
    </div>
    <script nonce="{{ $cspNonce }}">
    (function () {
        const e = id => document.getElementById('eb-' + id), agora = '{{ \EditorBlog::agora()->format('Y-m-d\TH:i') }}';
        const capa = e('v-capa'), arquivo = e('capa'), opcoes = [...document.querySelectorAll('[name=capa_pagina]')];
        function mostrar() {
            const d = e('data').value;
            e('v-titulo').textContent = e('titulo').value;
            e('v-descricao').textContent = e('descricao').value;
            e('v-data').textContent = d.slice(0, 10).split('-').reverse().join('/');
            e('conta').textContent = e('descricao').value.length + ' letras.';
            e('publicar').textContent = d > agora ? 'Agendar' : e('publicar').dataset.texto;
        }
        function verCapa() {
            const o = opcoes.find(x => x.checked), f = arquivo.files[0];
            capa.src = f ? URL.createObjectURL(f) : o ? o.nextElementSibling.src : capa.dataset.atual || 'data:image/gif;base64,R0lGODlhAQABAAAAACw=';
        }
        // "Tradução de" só oferece os artigos do outro idioma.
        const idiomas = [...document.querySelectorAll('[name=idioma]')], lista = e('traducao'), todas = [...lista.options];
        function verIdioma() {
            const es = idiomas.find(x => x.checked)?.value === 'es', antes = lista.value;
            const servem = todas.filter(o => !o.value || (o.dataset.idioma === 'es') !== es);
            lista.replaceChildren(...servem);
            lista.value = servem.some(o => o.value === antes) ? antes : '';
            e('a-idioma').textContent = es ? 'Aparece só na versão em espanhol do Blog.' : 'Aparece só na versão em português do Blog.';
            e('a-temas').hidden = !es;
        }
        idiomas.forEach(x => x.addEventListener('change', verIdioma));
        verIdioma();
        ['titulo', 'descricao', 'data'].forEach(c => e(c).addEventListener('input', mostrar));
        arquivo.addEventListener('change', () => { if (arquivo.files[0]) opcoes.forEach(o => { o.checked = false; }); verCapa(); });
        opcoes.forEach(o => o.addEventListener('change', () => { arquivo.value = ''; verCapa(); }));
        mostrar(); verCapa();
    })();
    </script>
@stop
