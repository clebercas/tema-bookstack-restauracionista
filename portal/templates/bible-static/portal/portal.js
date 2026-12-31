/* Portal da Ação Restauracionista: artigos, temas, arquivo e busca. Sem bibliotecas externas.
   Endereços: /  ·  /post.php?id=N  ·  /#get_all  ·  /#tema?id=N  ·  /#ano?ano=N  ·  /#categoria?id=N  ·  /#busca?q=…
   Em espanhol, o mesmo depois de /es/. O idioma da página é o lang do <html>, que vem do servidor; trocar de idioma carrega outra página. */
(function () {
  'use strict';
  const API = '/api', POR_PAGINA = 12, SITE = 'https://acaorestauracionista.com.br';
  const BIBLIOTECA = 'https://biblioteca.acaorestauracionista.com.br';
  const raiz = document.documentElement, $ = (s, e = document) => e.querySelector(s), $$ = (s, e = document) => [...e.querySelectorAll(s)];
  const principal = $('#conteudo'), menu = $('#menu'), tituloInicial = 'Ação Restauracionista — Catolicismo Tradicional';
  const ES = raiz.lang === 'es', IDIOMA = ES ? 'es' : 'pt', OUTRO = ES ? 'pt' : 'es', RAIZ = ES ? '/es/' : '/', OUTRA = ES ? '/' : '/es/';
  const dizer = (pt, es) => ES ? es : pt;

  /* ---------- Utilidades ---------- */
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';');
  const limpo = s => String(s ?? '').replace(/\s+/g, ' ').trim();
  // Minúsculas sem acento, mantendo o comprimento (o grifo depende disso).
  const plano = s => Array.from(String(s ?? ''), c => (c.normalize('NFD')[0].toLowerCase() + c).slice(0, c.length)).join('');
  const linkArtigo = id => '/post.php?id=' + id, aberta = location.pathname + location.search;
  const artigos = n => n + dizer(n === 1 ? ' artigo' : ' artigos', n === 1 ? ' artículo' : ' artículos');
  const urlSegura = u => /^(https?:)?\/\/|^\//i.test(u || '') ? u : '';
  async function buscarJson(caminho) {
    const r = await fetch(API + '/' + caminho);
    if (r.status === 404) return { error: 'não encontrado', posts: [], total: 0 };
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  }

  /* ---------- Modo claro e escuro (escuro é o padrão) ---------- */
  function rotularModo() {
    const escuro = raiz.dataset.theme !== 'light';
    $$('.modo').forEach(b => { b.title = escuro ? 'Modo claro' : dizer('Modo escuro', 'Modo oscuro'); b.setAttribute('aria-label', b.title); });
  }
  $$('.modo').forEach(b => b.addEventListener('click', () => {
    raiz.dataset.theme = raiz.dataset.theme === 'light' ? 'dark' : 'light';
    try { localStorage.setItem('blog_theme', raiz.dataset.theme); } catch (e) { /* navegação privada */ }
    rotularModo();
  }));
  rotularModo();

  /* ---------- Menu do celular ---------- */
  const botaoMenu = $('#botao-menu');
  let alturaAntes = 0;
  function abrirMenu(aberto) {
    if (aberto === !menu.hidden) return;
    if (aberto) alturaAntes = scrollY;
    menu.hidden = !aberto;
    document.body.classList.toggle('com-menu', aberto);
    botaoMenu.setAttribute('aria-expanded', aberto);
    botaoMenu.textContent = aberto ? dizer('Fechar', 'Cerrar') : dizer('Menu', 'Menú');
    scrollTo(0, aberto ? 0 : alturaAntes);
  }
  botaoMenu.addEventListener('click', () => abrirMenu(menu.hidden));
  matchMedia('(min-width:901px)').addEventListener('change', e => { if (e.matches) abrirMenu(false); });

  /* ---------- Temas e arquivo ---------- */
  let meta = { temas: [], anos: [], categorias: [], anos_outro: [], totais: {} };
  const metaPronta = buscarJson('blog_meta.php?idioma=' + IDIOMA).then(m => {
    meta = Object.assign(meta, m);
    const li = (href, nome, total) => `<li><a href="${href}" data-interno><span>${esc(nome)}</span><small>${esc(total)}</small></a></li>`;
    const temas = (meta.temas || []).map(t => li(RAIZ + '#tema?id=' + t.id, t.descricao, t.total)).join('');
    const anos = (meta.anos || []).map(a => li(RAIZ + '#ano?ano=' + a.ano, a.ano, a.total)).join('');
    $$('[data-lista=temas]').forEach(u => { u.innerHTML = temas; });
    $$('[data-lista=anos]').forEach(u => { u.innerHTML = anos; });
    marcarAtual();
  }).catch(() => { $$('[data-lista]').forEach(u => { u.innerHTML = `<li class="suave">${dizer('Não foi possível carregar.', 'No se pudo cargar.')}</li>`; }); });
  function marcarAtual() {
    const aqui = RAIZ + location.hash;
    $$('[data-lista] a').forEach(a => {
      if (location.hash && a.getAttribute('href') === aqui) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
    });
  }

  /* ---------- Cartões ---------- */
  function capa(p, preguica = true) {
    const u = urlSegura(p.image_url);
    return `<span class="capa">${u ? `<img src="${esc(u)}" alt=""${preguica ? ' loading="lazy"' : ''} width="440" height="250">` : ''}</span>`;
  }
  // O cartão é um link de verdade: Ctrl+clique, botão do meio e "abrir em nova aba" funcionam.
  function cartao(p, destaque) {
    const sub = limpo(p.subtitle), titulo = limpo(p.title);
    return `<a class="cartao${destaque ? ' destaque' : ''}" href="${linkArtigo(+p.id)}" data-interno>${capa(p, !destaque)}
      <span class="miolo"><strong>${esc(titulo)}</strong>${sub && plano(sub) !== plano(titulo) ? `<span class="resumo">${esc(sub)}</span>` : ''}
      <time>${esc(p.data_br)}</time></span></a>`;
  }
  const grade = ps => `<div class="cartoes">${ps.map(p => cartao(p)).join('')}</div>`;
  const VINHETA = '<div class="vinheta" aria-hidden="true"></div>';
  const trilha = (...c) => `<nav class="trilha" aria-label="${dizer('Caminho', 'Ruta')}"><ol><li><a href="${RAIZ}" data-interno>${dizer('Início', 'Inicio')}</a></li>${c.map(x => `<li>${x}</li>`).join('')}</ol></nav>`;
  const aviso = (t, s) => `<section class="folha"><h1 class="titulo">${t}</h1><p class="sumario">${s}</p>${VINHETA}<p class="centro"><a class="botao" href="${RAIZ}" data-interno>${dizer('Voltar aos artigos', 'Volver a los artículos')}</a></p></section>`;
  const NAO_CARREGOU = dizer('Não foi possível carregar', 'No se pudo cargar'), MAIS = dizer('Carregar mais artigos', 'Cargar más artículos');
  const falha = () => `<section class="folha"><h1 class="titulo">${NAO_CARREGOU}</h1><p class="sumario">${dizer('Verifique a conexão e tente de novo.', 'Compruebe la conexión e inténtelo de nuevo.')}</p>${VINHETA}<p class="centro"><button class="botao" data-tentar>${dizer('Tentar de novo', 'Intentar de nuevo')}</button></p></section>`;
  // Imagem que não carrega dá lugar à cruz da capa.
  document.addEventListener('error', e => { if (e.target.matches?.('.capa img')) e.target.remove(); }, true);
  document.addEventListener('load', e => { if (e.target.matches?.('.capa img,.ilustracao')) e.target.classList.add('pronta'); }, true);

  function carregarMais(alvo, consulta, inicio, total, filtro) {
    if (inicio >= total) return;
    const p = document.createElement('p'); p.className = 'centro';
    p.innerHTML = `<button class="botao">${MAIS}</button>`;
    const b = p.firstChild; let desde = inicio;
    b.addEventListener('click', async () => {
      b.disabled = true; b.textContent = dizer('Carregando…', 'Cargando…');
      try {
        const d = await buscarJson('blog_posts.php?' + consulta(desde)), novos = filtro ? d.posts.filter(filtro) : d.posts;
        const antes = alvo.children.length;
        alvo.insertAdjacentHTML('beforeend', novos.map(x => cartao(x)).join(''));
        desde += POR_PAGINA;
        b.textContent = MAIS;
        if (novos.length) alvo.children[antes].focus({ preventScroll: true });
        if (desde >= total || !d.posts.length) p.remove();
      } catch (e) { b.textContent = dizer('Não carregou. Tentar de novo', 'No se cargó. Intentar de nuevo'); }
      b.disabled = false;
    });
    alvo.after(p);
  }
  const consultaDe = filtro => (desde, limite = POR_PAGINA) => new URLSearchParams({ idioma: IDIOMA, limit: limite, offset: desde, ...filtro });
  // No fim de um tema ou da busca: o que há no outro idioma.
  const TAMBEM = dizer('Também em espanhol', 'También en portugués');
  const tambem = (href, nome, resto, img, lingua) => `${VINHETA}<a class="tambem" href="${esc(href)}" hreflang="${OUTRO}">${img ? `<img src="${esc(img)}" alt="" width="440" height="250" loading="lazy">` : ''}<span><small>${TAMBEM}</small><span lang="${OUTRO}">${esc(nome)}</span>${lingua ? `<i lang="${lingua}">${esc(resto)}</i>` : esc(resto)}</span></a>`;

  /* ---------- Ano Cristão: o texto de hoje, abaixo da Bíblia ---------- */
  const MESES = ES ? ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']
    : ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
  const CAPA_ANO = '/templates/bible-static/portal/img/ano-cristao.jpg'; // a da estante, para quando a do mês faltar
  buscarJson('ano_cristao.php').catch(() => ({})).then(d => {
    const achou = !!d.url, mes = MESES[d.mes - 1], u = esc(urlSegura(d.url || d.livro) || BIBLIOTECA + '/shelves/ano-cristao');
    // Se o texto de hoje faltar (página excluída, Biblioteca fora do ar), o cartão traz um versículo e leva às outras leituras.
    const miolo = achou ? `<a href="${u}" lang="pt-BR"><span>${esc(limpo(d.titulo))}</span></a>`
      : `<q>${dizer('Este é o dia que fez o Senhor: regozijemo-nos e alegremo-nos nele.', 'Este es el día que hizo el Señor: regocijémonos y alegrémonos en él.')}</q><cite>Salmo 117, 24</cite>
      ${dizer('A leitura de hoje não está disponível no momento, mas as outras esperam por você.', 'La lectura de hoy no está disponible en este momento, pero las demás le esperan.')}`;
    const convida = achou ? dizer('Ler o texto de hoje', 'Leer el texto de hoy (en portugués)')
      : d.livro ? dizer('Ver as leituras de ', 'Ver las lecturas de ') + mes : dizer('Abrir o Ano Cristão', 'Abrir el Año Cristiano');
    $('.direita .convite').insertAdjacentHTML('afterend', `<div class="convite ano-cristao"><h2 class="versalete">${dizer('Ano Cristão', 'Año Cristiano')}</h2>
      <a href="${u}" tabindex="-1" aria-hidden="true"><img src="${esc(urlSegura(d.capa) || CAPA_ANO)}" alt="" width="440" height="250" loading="lazy"></a>
      <p>${mes ? `<time>${+d.dia} de ${mes}</time>` : ''}${miolo}</p>
      <a href="${u}"><span>${convida}</span></a></div>`);
    $('.ano-cristao img').addEventListener('error', e => { e.target.src = CAPA_ANO; }, { once: true });
  });

  /* ---------- Artigos mais lidos ---------- */
  // Primeira faixa abaixo dos artigos, com o desenho da dos vídeos. Só na página inicial; sem lista, não aparece.
  let maisLidos;
  async function mostrarArtigosLidos() {
    if (maisLidos) return;
    maisLidos = document.createElement('section'); maisLidos.className = 'videos lidos'; maisLidos.hidden = true; maisLidos.setAttribute('aria-labelledby', 't-artigos-lidos');
    $('.rodape').before(maisLidos);
    const { posts = [] } = await buscarJson('artigos_lidos.php?idioma=' + IDIOMA).catch(() => ({}));
    if (!posts.length) { maisLidos.remove(); maisLidos = null; return; }
    maisLidos.innerHTML = `<div class="topo-videos"><h2 id="t-artigos-lidos">${dizer('Artigos mais lidos', 'Artículos más leídos')}</h2><a href="${RAIZ}#get_all" data-interno>Ver todos</a></div>
      <ul>${posts.map(p => { const sub = limpo(p.subtitle), titulo = limpo(p.title); return `<li><a class="video" href="${linkArtigo(+p.id)}" data-interno data-lido="${+p.id}">${capa(p)}
      <span class="legenda-video"><strong>${esc(titulo)}</strong>${sub && plano(sub) !== plano(titulo) ? `<small>${esc(sub)}</small>` : ''}<time>${esc(p.data_br)}</time></span></a></li>`; }).join('')}</ul>`;
    maisLidos.hidden = false;
  }
  // O clique na faixa não conta como leitura (&de=lidos); senão os mesmos artigos não sairiam mais dela. Vale também para nova aba.
  ['click', 'auxclick'].forEach(t => document.addEventListener(t, e => {
    const a = e.target.closest('a[data-lido]');
    if (a && e.button < 2) try { localStorage.setItem('blog_de_lidos', a.dataset.lido + ' ' + Date.now()); } catch (x) { /* navegação privada */ }
  }, true));
  function daFaixa(id) {
    try {
      const [n, em] = (localStorage.getItem('blog_de_lidos') || '').split(' ');
      if (+n !== id) return '';
      localStorage.removeItem('blog_de_lidos');
      return Date.now() - em < 6e4 ? '&de=lidos' : '';
    } catch (x) { return ''; }
  }

  /* ---------- Últimos vídeos do canal ---------- */
  // Faixa entre as colunas e o rodapé, só na página inicial (o CSS a esconde nas outras).
  // Cada vídeo abre no YouTube, em nova aba. Sem vídeos, a faixa não aparece.
  const CANAL = 'https://www.youtube.com/@AcaoRestauracionista';
  const TOCAR = '<svg class="tocar" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="30"/><path d="M26 20.5v23L45 32z"/></svg>';
  let faixa;
  async function mostrarVideos() {
    if (faixa) return;
    faixa = document.createElement('section'); faixa.className = 'videos'; faixa.hidden = true; faixa.setAttribute('aria-labelledby', 't-videos');
    $('.rodape').before(faixa);
    const { videos = [] } = await buscarJson('blog_videos.php').catch(() => ({}));
    if (!videos.length) { faixa.remove(); faixa = null; return; }
    faixa.innerHTML = `<div class="topo-videos"><h2 id="t-videos">${dizer('Últimos vídeos', 'Últimos videos')}</h2><a href="${CANAL}" target="_blank" rel="noopener">${dizer('Ver o canal', 'Ver el canal')}</a></div>
      <ul>${videos.map(v => `<li><a class="video" href="https://www.youtube.com/watch?v=${esc(v.id)}" target="_blank" rel="noopener"><span class="capa"><img src="${esc(urlSegura(v.capa))}" alt="" width="640" height="360" loading="lazy">${TOCAR}</span>
      <span class="legenda-video"><strong lang="pt-BR">${esc(limpo(v.titulo))}</strong><time>${esc(v.data_br)}</time></span></a></li>`).join('')}</ul>`;
    faixa.hidden = false;
  }

  /* ---------- Livros mais lidos na Biblioteca ---------- */
  // Abaixo dos vídeos, com o mesmo desenho. A lista é a dos "Livros populares" da Biblioteca.
  // "noreferrer": senão os cliques daqui contariam como leitura, e os mesmos livros não sairiam mais da lista.
  const CAPA_LIVRO = '/templates/bible-static/portal/img/biblioteca.jpg'; // para livro sem capa
  let estante;
  async function mostrarLivros() {
    if (estante) return;
    estante = document.createElement('section'); estante.className = 'videos lidos'; estante.hidden = true; estante.setAttribute('aria-labelledby', 't-lidos');
    $('.rodape').before(estante);
    const { livros = [] } = await buscarJson('livros_lidos.php').catch(() => ({}));
    if (!livros.length) { estante.remove(); estante = null; return; }
    estante.innerHTML = `<div class="topo-videos"><h2 id="t-lidos">${dizer('Mais lidos na Biblioteca', 'Más leídos en la Biblioteca')}</h2><a href="${BIBLIOTECA}">${dizer('Ver a Biblioteca', 'Ver la Biblioteca')}</a></div>
      <ul>${livros.map(l => `<li><a class="video" href="${esc(urlSegura(l.url))}" rel="noreferrer" lang="pt-BR"><span class="capa"><img src="${esc(urlSegura(l.capa) || CAPA_LIVRO)}" alt="" width="440" height="250" loading="lazy"></span>
      <span class="legenda-video"><strong>${esc(limpo(l.titulo))}</strong>${l.resumo ? `<small>${esc(limpo(l.resumo))}</small>` : ''}</span></a></li>`).join('')}</ul>`;
    estante.hidden = false;
  }

  /* ---------- Páginas ---------- */
  const parar = Symbol('outra página foi pedida');
  async function pagInicio(vez) {
    const q = consultaDe({}), d = await vez(buscarJson('blog_posts.php?' + q(0, POR_PAGINA + 1))); // o destaque e a grade inteira
    const [primeiro, ...resto] = d.posts || [];
    if (!primeiro) return { titulo: tituloInicial, html: aviso(dizer('Nenhum artigo', 'Ningún artículo'), dizer('Ainda não há artigos publicados.', 'Todavía no hay artículos publicados.')) };
    return { titulo: tituloInicial, frontis: true, html: `<section class="folha"><div class="topo-lista"><h1 class="aba">${dizer('Últimos artigos', 'Últimos artículos')}</h1><a class="aba" href="${RAIZ}#get_all" data-interno>Todos</a><em>${artigos(d.total)}</em></div>
      ${cartao(primeiro, true)}${VINHETA}${grade(resto)}</section>`, depois: () => { carregarMais($('.cartoes', principal), q, POR_PAGINA + 1, d.total); mostrarArtigosLidos(); mostrarVideos(); mostrarLivros(); } };
  }
  async function pagLista(vez, nome, filtro, outro) {
    const q = consultaDe(filtro), [d] = await vez(Promise.all([buscarJson('blog_posts.php?' + q(0)), typeof nome === 'function' ? metaPronta : null]));
    if (typeof nome === 'function') nome = nome();
    await vez(metaPronta);
    const noOutro = outro?.(), fim = noOutro?.tema ? await vez(buscarJson('blog_posts.php?' + consultaDe({ ...filtro, idioma: OUTRO })(0, 1)).then(o => tambem(noOutro.url, noOutro.tema.descricao_outro, artigos(noOutro.tema.total_outro) + ' sobre este tema', urlSegura(o.posts[0]?.image_url)), () => '')) : '';
    if (!d.posts?.length) return { titulo: nome, html: trilha(esc(nome)) + aviso(esc(nome), dizer('Nenhum artigo por aqui.', 'Ningún artículo por aquí.')) };
    return { titulo: nome, outro: noOutro?.url, html: `${trilha(esc(nome))}<section class="folha"><h1 class="titulo">${esc(nome)}</h1><p class="sumario">${artigos(d.total)}</p>${VINHETA}${grade(d.posts)}${fim}</section>`,
      depois: () => carregarMais($('.cartoes', principal), q, POR_PAGINA, d.total) };
  }

  /* Artigo */
  const nomes = { wa: 'WhatsApp', tg: 'Telegram', copiar: dizer('Copiar link', 'Copiar enlace'), imprimir: 'Imprimir' };
  function acoes(p) {
    const u = SITE + linkArtigo(+p.id), t = limpo(p.title);
    return `<a href="https://wa.me/?text=${esc(encodeURIComponent(t + ' — ' + u))}" target="_blank" rel="noopener">${nomes.wa}</a>
      <a href="https://t.me/share/url?url=${esc(encodeURIComponent(u))}&amp;text=${esc(encodeURIComponent(t))}" target="_blank" rel="noopener">${nomes.tg}</a>
      <button data-copiar="${esc(u)}">${nomes.copiar}</button><button data-imprimir>${nomes.imprimir}</button>`;
  }
  // Player do YouTube guardado no texto: vira a capa do vídeo, que abre o YouTube em nova aba. Nada vem do Google antes do clique.
  // Tem de ser antes de o texto entrar na página: dentro do <template> o player não carrega.
  const CAPAS_VIDEO = '/templates/bible-static/portal/img/videos/', SAIRAM = ['NZ9Ssvs5cgY']; // SAIRAM: vídeos apagados do YouTube
  function semPlayer(html) {
    if (!/<iframe/i.test(html)) return html;
    const t = document.createElement('template'); t.innerHTML = html;
    $$('iframe', t.content).forEach(f => {
      const v = /^(?:https?:)?\/\/(?:www\.)?youtube(?:-nocookie)?\.com\/embed\/([\w-]{11})(?![\w-])/i.exec(f.getAttribute('src') || '')?.[1];
      if (!v) return;
      const g = document.createElement('figure'); g.className = 'video-artigo';
      g.innerHTML = SAIRAM.includes(v) ? `<p>${dizer('O vídeo que estava aqui foi retirado do YouTube.', 'El video que estaba aquí fue retirado de YouTube.')}</p>`
        : `<a class="video" href="https://www.youtube.com/watch?v=${v}" target="_blank" rel="noopener"><span class="capa"><img src="${CAPAS_VIDEO}${v}.jpg" alt="" width="640" height="360">${TOCAR}</span><span class="legenda-video">${dizer('Assistir no YouTube', 'Ver en YouTube')}</span></a>`;
      f.replaceWith(g);
    });
    return t.innerHTML;
  }
  async function pagArtigo(vez, id) {
    const p = await vez(buscarJson('blog_post.php?id=' + id + daFaixa(id)));
    // O servidor responde com a nao-encontrada.html; se já serviu o Portal neste endereço, fica o aviso, para não repetir sem fim.
    if ((p.error || !p.id) && aberta !== linkArtigo(id)) { location.replace(linkArtigo(id)); await new Promise(() => {}); }
    if (p.error || !p.id) { const n = dizer('Artigo não encontrado', 'Artículo no encontrado'); return { titulo: n, html: trilha(n) + aviso(n, dizer('Ele pode ter sido retirado ou o endereço está incompleto.', 'Puede haber sido retirado o la dirección está incompleta.')) }; }
    // Artigo do outro idioma aberto por um link antigo (/#post?id=N): o servidor entrega a página no idioma dele.
    if (p.idioma && p.idioma !== IDIOMA && aberta !== linkArtigo(id)) { location.replace(linkArtigo(id)); await new Promise(() => {}); }
    const titulo = limpo(p.title), sub = limpo(p.subtitle), img = urlSegura(p.image_url);
    const viz = (v, r, c) => v ? `<a class="${c}" href="${linkArtigo(+v.id)}" data-interno><span>${r}</span>${esc(limpo(v.title))}</a>` : '';
    const tr = p.traducao;
    return { titulo, outro: tr ? linkArtigo(+tr.id) : '', acoes: acoes(p), html: `${trilha(esc(titulo))}
      <article class="folha leitura"><header><p class="tema">${esc(p.temas || p.categoria_nome)}</p><h1 class="titulo">${esc(titulo)}</h1>${VINHETA}
      ${sub && plano(sub) !== plano(titulo) ? `<p class="sumario">${esc(sub)}</p>` : ''}<p class="data"><time>${esc(p.data_br)}</time></p><div class="acoes acoes-cel">${acoes(p)}</div></header>
      ${img ? `<img class="ilustracao" src="${esc(img)}" alt="">` : ''}<div class="texto">${semPlayer(p.content || '')}</div>
      ${tr ? tambem(linkArtigo(+tr.id), limpo(tr.title), limpo(tr.subtitle), urlSegura(tr.image_url), OUTRO) : ''}
      ${p.prev || p.next ? VINHETA + `<nav class="vizinhos" aria-label="${dizer('Outros artigos', 'Otros artículos')}">${viz(p.prev, dizer('Artigo anterior', 'Artículo anterior'), 'antes')}${viz(p.next, dizer('Artigo seguinte', 'Artículo siguiente'), 'depois')}</nav>` : ''}</article>`,
      depois: () => arrumarTexto($('.texto', principal), titulo) };
  }
  // Arrumação só na exibição: o texto guardado no banco não muda.
  const BLOCO = 'p,div,ul,ol,dl,table,blockquote,figure,h1,h2,h3,h4,h5,h6,hr,pre,section,article,aside,details,center';
  const MIDIA = 'img,iframe,video', FORA = '.galeria,table,pre';
  const emBranco = n => n.nodeType === 8 || (n.nodeType === 3 && !n.data.trim());
  const ehBloco = n => n.nodeType === 1 && (n.matches(BLOCO) || !!n.querySelector(BLOCO));
  const semNada = e => !e.textContent.trim() && !e.querySelector(MIDIA);
  function* folhas(e) { const w = document.createTreeWalker(e, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT); while (w.nextNode()) if (!w.currentNode.firstChild) yield w.currentNode; }
  const inteiro = (p, marcas) => [...folhas(p)].every(n => n.nodeType !== 3 || !n.data.trim() || !!n.parentElement.closest(marcas)?.closest('p')?.isSameNode(p));

  function arrumarTexto(texto, titulo) {
    paragrafos(texto);
    // O título repetido no começo do texto sai da vista.
    const h = $('h1,h2,h3', texto), so = s => plano(s).replace(/[^\p{L}\p{N}]/gu, '');
    if (h && so(h.textContent) === so(titulo) && !textoAntes(texto, h)) h.hidden = true;
    midia(texto); subtitulos(texto);
    $$('table', texto).forEach(t => { const d = document.createElement('div'); d.className = 'rolagem'; d.tabIndex = 0; t.before(d); d.append(t); });
    $$('a[target=_blank]', texto).forEach(a => { a.rel = 'noopener'; });
    capitular(texto);
  }
  function textoAntes(texto, h) { const r = document.createRange(); r.setStart(texto, 0); r.setEndBefore(h); return r.toString().trim() !== ''; }

  // Texto solto e <div> viram <p>; linha em branco feita com <br><br> vira parágrafo; <br> nas pontas e parágrafo vazio saem.
  function paragrafos(texto) {
    [texto, ...$$('div,section,article', texto)].filter(d => !d.closest('.galeria,table')).forEach(d => {
      if (d !== texto && !ehBlocoDentro(d)) {
        if (d.matches('div') && d.textContent.trim()) { const p = document.createElement('p'); for (const a of d.attributes) p.setAttribute(a.name, a.value); p.append(...d.childNodes); d.replaceWith(p); }
        return;
      }
      let p = null;
      [...d.childNodes].forEach(n => {
        if (ehBloco(n)) { p = null; return; }
        if (!p) { if (emBranco(n)) return; p = document.createElement('p'); n.before(p); }
        p.append(n);
      });
    });
    $$('p', texto).filter(p => !p.closest(FORA)).forEach(p => {
      const bs = $$('br', p);
      bs.forEach((a, i) => {
        const b = bs[i + 1]; if (!b) return;
        const r = document.createRange(); r.setStartAfter(a); r.setEndBefore(b);
        if (r.toString().trim() || r.cloneContents().querySelector(MIDIA)) return;
        r.setStart(p, 0); r.setEndBefore(a);
        const novo = p.cloneNode(false); novo.append(r.extractContents()); p.before(novo);
        for (let e = a.parentElement; e; e = e === p ? null : e.parentElement) e.removeAttribute('id'); // o id fica na primeira parte
        aparar(novo);
      });
      aparar(p);
    });
  }
  const ehBlocoDentro = e => !!e.querySelector(BLOCO);
  function aparar(p) {
    for (const fs of [[...folhas(p)], [...folhas(p)].reverse()]) for (const n of fs) {
      if (n.nodeName === 'BR') n.remove();
      else if (n.nodeType === 3) { if (n.data.trim()) break; n.data = ''; }
      else if (n.matches(MIDIA)) break;
    }
    if (semNada(p)) p.remove();
  }

  // Imagens e vídeos no centro. Ficam na linha só os sinais pequenos no meio de uma frase.
  function midia(texto) {
    $$('img', texto).forEach(i => {
      i.loading = 'lazy';
      if (i.closest('.galeria')) return;
      i.addEventListener('error', () => { i.hidden = true; const b = i.closest('p,figure'); if (b && !b.textContent.trim() && !$$(MIDIA, b).some(x => !x.hidden)) b.hidden = true; });
      if (i.closest('table')) return;
      let p = i.closest('p');
      if (p && p.textContent.trim()) {
        const vizinho = lado => { let n = i; while (n !== p && !n[lado]) n = n.parentNode; n = n === p ? null : n[lado]; while (n && emBranco(n)) n = n[lado]; return n; };
        const antes = vizinho('previousSibling'), depois = vizinho('nextSibling');
        if (antes && antes.nodeName !== 'BR') {
          const medir = () => { if (i.naturalHeight && i.naturalHeight <= 40) i.classList.add('na-linha'); };
          i.addEventListener('load', medir); if (i.complete) medir();
        }
        if (antes?.nodeName === 'BR') antes.remove();
        if (depois?.nodeName === 'BR') depois.remove();
        if (!antes) { // imagem que abre o parágrafo: vai para um próprio, para a letra ornada ficar com o texto
          const r = document.createRange(); r.setStart(p, 0); r.setEndAfter(i);
          if (!r.toString().trim() && p.textContent.trim().length > 160) { const novo = document.createElement('p'); novo.append(r.extractContents()); p.before(novo); aparar(p); p = novo; }
        }
        if (p.textContent.trim() && p.textContent.trim().length <= 160) p.classList.add('legenda');
      }
    });
    $$('p,h1,h2,h3,h4,h5,h6,div,center', texto).forEach(b => { if (!b.closest(FORA) && b.querySelector('img') && !b.textContent.trim() && !ehBlocoDentro(b)) b.classList.add('so-imagem'); });
  }

  // Em artigo sem nenhum título, a linha curta toda em negrito antes de um parágrafo comum é um subtítulo.
  function subtitulos(texto) {
    if ($$('h1,h2,h3,h4,h5,h6', texto).some(h => !h.hidden)) return;
    const negrito = p => inteiro(p, 'strong,b');
    let s = $$('p', texto).filter(p => {
      const t = p.textContent.trim(), d = p.nextElementSibling;
      return !p.closest('blockquote,li,table') && t.length > 2 && t.length < 110 && !/[,;»”"]$/.test(t) && /^[\p{Lu}\d]/u.test(t) && !p.querySelector('br,' + MIDIA)
        && negrito(p) && d && d.matches('p,ul,ol,blockquote') && d.textContent.trim().length > 60 && !(d.matches('p') && negrito(d));
    });
    const vezes = {}; s.forEach(p => { const t = p.textContent.trim(); vezes[t] = (vezes[t] || 0) + 1; }); // nome que se repete é de quem fala, não subtítulo
    s = s.filter(p => vezes[p.textContent.trim()] === 1);
    if (s.length > 1) s.forEach(p => { p.classList.add('subtitulo'); p.setAttribute('role', 'heading'); p.setAttribute('aria-level', '2'); });
  }

  // Letra ornada no primeiro parágrafo longo de texto corrido, entre os 10 primeiros sem contar linhas curtas ou centralizadas. Notas, fontes, perguntas,
  // versículos e citações iniciais são saltados; um começo em negrito, itálico ou link não impede.
  const ROTULO = /^(?:(?:notas?|resum[eo]n?|abstract|fontes?|fuentes?|postage[mn]|publica\S+|tradu\S+|observa\S+|autor|descri\S+|pergunta|resposta|pregunta|respuesta|quest\S+)(?![\p{L}])[^:]{0,40}:|(?:extra[ií]do|extra[ck]?to|publicado)\s|n\.\s?d[oe]\s|ver\.\s|[PRAQ]\s?[.:]\s|[IVXLCDM]+\s*[.)–—-])/iu;
  const NUM1 = /^\s*(1\s?[.ºª°)–—-]+\s*)(\p{Lu})/u;
  function capitular(texto) {
    const ps = $$('p', texto).filter(p => !p.closest('blockquote,table,li,figure') && p.textContent.trim().length > 40 && getComputedStyle(p).textAlign !== 'center').slice(0, 10);
    // Texto que começa por outro número (versículos) fica sem a letra; o «1.» das encíclicas sobe para a linha de cima.
    const longo = ps.find(p => p.textContent.trim().length > 130);
    if (longo && /^\d+\s?[.)]/.test(longo.textContent.trim()) && !NUM1.test(longo.textContent)) return;
    const bons = ps.map(p => {
      const no = [...folhas(p)].find(n => n.nodeType === 3 ? n.data.trim() : n.matches(MIDIA)), t = p.textContent.trim();
      const m = no?.nodeType === 3 && no.data.match(p === longo && NUM1.test(no.data) ? NUM1 : /^\s*()(\p{Lu})/u);
      if (!m || t.length <= 130 || ROTULO.test(t) || !/^[A-Z]$/.test(m[2].normalize('NFD')[0])) return null;
      for (let e = no.parentElement; e !== p; e = e.parentElement) if (!e.matches('a,b,strong,em,i,u,span,font')) return null;
      return { p, no, m };
    }).filter(Boolean);
    const c = bons.find(x => !inteiro(x.p, 'strong,b,em,i')) || bons[0];
    if (!c) return;
    const { p, no, m } = c, [base, sinal] = m[2].normalize('NFD');
    no.data = no.data.slice(m[0].length);
    const s = document.createElement('span');
    s.className = 'capitular'; s.dataset.letra = base; s.style.setProperty('--goudy', `"Goudy ${base}"`); s.textContent = m[2];
    const acento = { '\u0301': '\u00B4', '\u0300': '\u0060', '\u0302': '\u02C6', '\u0303': '\u02DC' }[sinal];
    if (acento) s.dataset.acento = acento;
    p.prepend(s); p.classList.add('com-capitular');
    if (m[1]) { const n = document.createElement('span'); n.className = 'numero'; n.textContent = m[1]; p.prepend(n); }
  }

  /* ---------- Busca ---------- */
  // Índice de títulos: a API dá até 50 por vez; é pedido quando alguém toca na busca e fica guardado na aba.
  let indice = [], indicePronto = null, indiceInteiro = false;
  const preparar = p => ({ ...p, n: plano(limpo(p.title)) });
  function carregarIndice(aoCrescer) {
    return indicePronto ??= (async () => {
      try { const g = JSON.parse(sessionStorage.getItem('indice_artigos_' + IDIOMA)); if (g && Date.now() - g.em < 36e5) { indice = g.p.map(preparar); indiceInteiro = true; return; } } catch (e) { /* sem guarda */ }
      const pag = async o => (await buscarJson('blog_posts.php?limit=50&idioma=' + IDIOMA + '&offset=' + o));
      const d = await pag(0), partes = [d.posts]; indice = d.posts.map(preparar); aoCrescer();
      const faltam = []; for (let o = 50; o < d.total; o += 50) faltam.push(o);
      const trabalhar = async () => { while (faltam.length) { const o = faltam.shift(); partes[o / 50] = (await pag(o)).posts; indice = partes.flat().map(preparar); aoCrescer(); } };
      await Promise.all([trabalhar(), trabalhar(), trabalhar()]); indiceInteiro = true;
      const campos = ({ id, title, subtitle, temas, categoria_nome, image_url, data_br }) => ({ id, title, subtitle, temas, categoria_nome, image_url, data_br });
      try { sessionStorage.setItem('indice_artigos_' + IDIOMA, JSON.stringify({ em: Date.now(), p: partes.flat().map(campos) })); } catch (e) { /* cheio */ }
    })().catch(e => { indicePronto = null; console.error('Lista de títulos:', e); throw e; });
  }
  function noTitulo(q) { const ps = plano(limpo(q)).split(' ').filter(Boolean); return { ps, posts: indice.filter(p => ps.every(x => p.n.includes(x))) }; }
  function grifo(texto, ps) {
    const a = plano(texto), partes = []; let i = 0;
    while (i < texto.length) {
      let m = -1, t = 0; ps.forEach(p => { const k = a.indexOf(p, i); if (k >= 0 && (m < 0 || k < m || (k === m && p.length > t))) { m = k; t = p.length; } });
      if (m < 0) break;
      partes.push(esc(texto.slice(i, m)), '<mark>', esc(texto.slice(m, m + t)), '</mark>'); i = m + t;
    }
    return partes.join('') + esc(texto.slice(i));
  }
  const BUSCA = dizer('Busca', 'Búsqueda');
  async function pagBusca(vez, q) {
    const c = consultaDe({ busca: q });
    const [d, , , o] = await vez(Promise.all([buscarJson('blog_posts.php?' + c(0)), carregarIndice(() => {}).catch(() => {}), metaPronta,
      buscarJson('blog_posts.php?' + new URLSearchParams({ idioma: OUTRO, limit: 1, busca: q })).catch(() => ({ total: 0, posts: [] }))]));
    const outro = OUTRA + '#busca?q=' + encodeURIComponent(q), fim = o.total ? tambem(outro, `«${q}»`, artigos(o.total), urlSegura(o.posts[0]?.image_url)) : '';
    const { posts: ts } = noTitulo(q), ids = new Set(ts.map(p => +p.id)), frase = plano(limpo(q));
    // A API procura a frase exata; os títulos com as palavras em outra ordem somam-se ao total.
    const noTexto = Math.max(0, d.total - ts.filter(p => p.n.includes(frase)).length), total = ts.length + noTexto;
    const cab = (t, s) => `${trilha(BUSCA)}<section class="folha"><h1 class="titulo">${t}</h1><p class="sumario" role="status">${s}</p>${VINHETA}`;
    if (!total) {
      const mais = [...(meta.temas || [])].sort((a, b) => b.total - a.total).slice(0, 6);
      return { titulo: BUSCA + ': ' + q, outro, html: `${cab(dizer('Nenhum artigo encontrado', 'Ningún artículo encontrado'), `${BUSCA}: «${esc(q)}»`)}<p class="centro">${dizer('Confira a grafia, tente uma só palavra ou escolha um tema.', 'Revise la ortografía, pruebe con una sola palabra o elija un tema.')}</p>
        <h2 class="versalete">${dizer('Temas com mais artigos', 'Temas con más artículos')}</h2><ul class="lista duas">${mais.map(t => `<li><a href="${RAIZ}#tema?id=${+t.id}" data-interno><span>${esc(t.descricao)}</span><small>${esc(t.total)}</small></a></li>`).join('')}</ul>
        <p class="centro"><a class="botao" href="${BIBLIOTECA}/search?term=${esc(encodeURIComponent(q))}">${dizer(`Procurar «${esc(q)}» na Biblioteca`, `Buscar «${esc(q)}» en la Biblioteca (en portugués)`)}</a></p>${fim}</section>` };
    }
    const fora = p => !ids.has(+p.id), primeiros = d.posts.filter(fora);
    const grupo = (n, t, ps, cl) => ps ? `<h2 class="versalete">${n} <small>${artigos(t)}</small></h2><div class="cartoes ${cl}">${ps.map(p => cartao(p)).join('')}</div>` : '';
    return { titulo: BUSCA + ': ' + q, outro, html: `${cab(`${BUSCA}: «${esc(q)}»`, artigos(total) + (total === 1 ? ' encontrado' : ' encontrados'))}${ts.length ? grupo(dizer('No título', 'En el título'), ts.length, ts.slice(0, 12), 'g-titulo') : ''}${noTexto ? grupo(dizer('No texto', 'En el texto'), noTexto, primeiros, 'g-texto') : ''}${fim}</section>`,
      depois: () => {
        const g = $('.g-titulo', principal), x = $('.g-texto', principal);
        if (g && ts.length > 12) {
          const p = document.createElement('p'); p.className = 'centro'; p.innerHTML = `<button class="botao">${dizer('Mostrar os', 'Mostrar los')} ${ts.length} títulos</button>`;
          p.firstChild.addEventListener('click', () => { g.insertAdjacentHTML('beforeend', ts.slice(12).map(y => cartao(y)).join('')); g.children[12].focus({ preventScroll: true }); p.remove(); }); g.after(p);
        }
        if (x) carregarMais(x, c, POR_PAGINA, d.total, fora);
      } };
  }

  $$('.busca').forEach((form, k) => {
    const campo = $('input', form), lista = $('.sugestoes', form); let sel = -1, ops = [];
    lista.id = 'sugestoes-' + k; campo.setAttribute('aria-controls', lista.id);
    const mostrar = v => { lista.hidden = !v; campo.setAttribute('aria-expanded', v); if (!v) escolher(-1); };
    function escolher(i) {
      sel = i; ops.forEach((o, j) => o.setAttribute('aria-selected', j === i));
      if (i >= 0) { campo.setAttribute('aria-activedescendant', ops[i].id); ops[i].scrollIntoView({ block: 'nearest' }); } else campo.removeAttribute('aria-activedescendant');
    }
    function sugerir() {
      const q = limpo(campo.value);
      if (q.length < 2 || document.activeElement !== campo) return mostrar(false);
      const { ps, posts } = noTitulo(q), temas = (meta.temas || []).filter(t => ps.every(x => plano(t.descricao).includes(x))).slice(0, 3);
      const op = (href, html, lado, cl) => `<a role="option" tabindex="-1" class="${cl || ''}" href="${esc(href)}" data-interno><span>${html}</span>${lado ? `<small>${esc(lado)}</small>` : ''}</a>`;
      const nada = !temas.length && !posts.length;
      lista.innerHTML = (temas.length ? '<div class="versalete" role="presentation">Temas</div>' + temas.map(t => op(RAIZ + '#tema?id=' + t.id, grifo(t.descricao, ps), artigos(t.total))).join('') : '')
        + (posts.length ? '<div class="versalete" role="presentation">Títulos</div>' + posts.slice(0, 5).map(p => op(linkArtigo(+p.id), grifo(limpo(p.title), ps), p.data_br)).join('') : '')
        + (nada ? `<div class="vazio" role="presentation">${indiceInteiro ? dizer(`Nenhum título ou tema com «${esc(q)}».`, `Ningún título o tema con «${esc(q)}».`) : dizer('Procurando nos títulos…', 'Buscando en los títulos…')}</div>` : '')
        + op(RAIZ + '#busca?q=' + encodeURIComponent(q), nada ? dizer('Procurar no texto dos artigos', 'Buscar en el texto de los artículos') : dizer('Ver todos os resultados', 'Ver todos los resultados'), '', 'todos');
      ops = $$('a', lista); ops.forEach((o, i) => { o.id = lista.id + '-' + i; });
      mostrar(true); escolher(-1);
    }
    const pedirIndice = () => { if (!indiceInteiro) carregarIndice(() => $$('.busca').forEach(f => f.sugerir())).then(() => $$('.busca').forEach(f => f.sugerir()), () => {}); };
    form.sugerir = sugerir;
    campo.addEventListener('focus', () => { pedirIndice(); sugerir(); });
    campo.addEventListener('input', () => { pedirIndice(); sugerir(); });
    campo.addEventListener('blur', () => mostrar(false));
    lista.addEventListener('mousedown', e => e.preventDefault()); // não tira o foco antes do clique
    form.addEventListener('submit', e => { e.preventDefault(); const q = limpo(campo.value); if (q) { mostrar(false); campo.blur(); ir(RAIZ + '#busca?q=' + encodeURIComponent(q)); } });
    campo.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !lista.hidden) { e.preventDefault(); e.stopPropagation(); mostrar(false); }
      else if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !lista.hidden) { e.preventDefault(); const n = ops.length; escolher(e.key === 'ArrowDown' ? (sel + 1) % n : (sel <= 0 ? n : sel) - 1); }
      else if (e.key === 'Enter' && !lista.hidden && sel >= 0) {
        e.preventDefault(); const h = ops[sel].getAttribute('href');
        if (e.ctrlKey || e.metaKey) open(h, '_blank', 'noopener'); else { mostrar(false); campo.blur(); ir(h); }
      }
    });
    $('.limpar', form).addEventListener('click', () => { campo.value = ''; mostrar(false); campo.focus(); });
  });

  /* ---------- Galeria: a imagem grande abre sobre a página ---------- */
  let visor, fotos = [], foto = 0;
  function verFoto(i) {
    foto = (i + fotos.length) % fotos.length;
    const velha = $('img', visor), img = new Image(); // imagem nova: a anterior não fica à vista enquanto esta carrega
    img.alt = $('img', fotos[foto])?.alt || ''; img.src = fotos[foto].href; velha.replaceWith(img);
    $('p', visor).textContent = `${foto + 1} de ${fotos.length}`;
    if (fotos.length > 1) new Image().src = fotos[(foto + 1) % fotos.length].href;
  }
  function abrirFoto(a) {
    if (!visor) {
      visor = document.createElement('dialog'); visor.className = 'visor'; visor.setAttribute('aria-label', dizer('Imagem ampliada', 'Imagen ampliada'));
      visor.innerHTML = `<img alt=""><p aria-live="polite"></p><button class="antes" aria-label="${dizer('Imagem anterior', 'Imagen anterior')}">‹</button><button class="depois" aria-label="${dizer('Imagem seguinte', 'Imagen siguiente')}">›</button><button class="fechar" aria-label="${dizer('Fechar', 'Cerrar')}">×</button>`;
      document.body.append(visor);
      visor.addEventListener('click', e => {
        if (e.target.matches('.antes')) verFoto(foto - 1); else if (e.target.matches('.depois')) verFoto(foto + 1);
        else if (!e.target.matches('img,p')) visor.close();
      });
      visor.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') verFoto(foto - 1); else if (e.key === 'ArrowRight') verFoto(foto + 1); });
      let x = null;
      visor.addEventListener('touchstart', e => { x = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
      visor.addEventListener('touchend', e => {
        const d = x === null || (window.visualViewport?.scale ?? 1) > 1.05 ? 0 : e.changedTouches[0].clientX - x; x = null;
        if (Math.abs(d) > 50) verFoto(foto + (d < 0 ? 1 : -1));
      });
      visor.addEventListener('close', () => { document.documentElement.style.overflow = ''; fotos[foto]?.focus(); });
    }
    fotos = $$('a[href]', a.closest('.galeria')); verFoto(fotos.indexOf(a));
    document.documentElement.style.overflow = 'hidden'; visor.showModal();
  }

  /* ---------- Navegação ---------- */
  const ROTAS = ['home', 'get_all', 'post', 'tema', 'ano', 'categoria', 'busca'];
  function rotaAtual() {
    const [r, qs] = [location.hash.slice(1).split('?')[0], new URLSearchParams(location.hash.split('?').slice(1).join('?'))];
    if (ROTAS.includes(r)) return { r, qs };
    if (/post\.php$/.test(location.pathname)) return { r: 'post', qs: new URLSearchParams(location.search) };
    return { r: 'home', qs };
  }
  history.scrollRestoration = 'manual';
  const guardadas = new Map(); let chave = history.state?.k ?? 0, proxima = Date.now(), pedido = 0, atual = null, desenhado = '';
  function guardar() { if (atual) guardadas.set(chave, { ...atual, nos: [...principal.childNodes], y: document.body.classList.contains('com-menu') ? alturaAntes : scrollY }); }
  function ir(href) { guardar(); chave = ++proxima; history.pushState({ k: chave }, '', href); desenhar(); }

  function moldura(p) {
    atual = p; desenhado = location.href;
    document.title = p.titulo === tituloInicial ? tituloInicial : p.titulo + ' — Ação Restauracionista';
    document.body.classList.toggle('na-inicial', !!p.frontis);
    $('#acoes').hidden = !p.acoes; $('#acoes div').innerHTML = p.acoes || '';
    marcarAtual();
    // O outro idioma leva à tradução, ao mesmo tema, ano ou busca; se não houver, ao início dele.
    $$('[data-idioma]').forEach(a => { a.href = a.dataset.idioma === IDIOMA ? RAIZ : p.outro || OUTRA; });
    convidar(!!p.frontis);
    const { r, qs } = rotaAtual(); $$('.busca input').forEach(i => { i.value = r === 'busca' ? qs.get('q') || '' : ''; });
  }
  // Convite discreto, na página inicial, a quem tem o navegador em espanhol. Some depois do "não" ou da primeira visita a /es/.
  const convite = $('.convite-idioma'), dispensar = () => { try { localStorage.setItem('blog_convite_es', 'visto'); } catch (e) { /* navegação privada */ } };
  let convidado = ES || !/^es\b/i.test(navigator.language || '');
  try { if (ES) dispensar(); convidado ||= localStorage.getItem('blog_convite_es') === 'visto'; } catch (e) { /* navegação privada */ }
  function convidar(inicio) {
    convite.hidden = convidado || !inicio;
    if (!convite.hidden) metaPronta.then(() => { if (meta.totais.es) $('a', convite).textContent = `Ver los ${meta.totais.es} artículos en español`; });
  }
  $('button', convite).addEventListener('click', () => { convidado = true; dispensar(); convite.hidden = true; });

  async function desenhar() {
    const meu = ++pedido, vez = async x => { const v = await x; if (meu !== pedido) throw parar; return v; };
    let { r, qs } = rotaAtual(); const id = parseInt(qs.get('id'), 10);
    abrirMenu(false);
    if (r === 'post' && !id) { r = 'home'; history.replaceState({ k: chave }, '', RAIZ); }
    // Endereço definitivo do artigo, também para os links antigos (#post?id=N).
    if (r === 'post' && (location.hash.startsWith('#post') || !/post\.php$/.test(location.pathname))) history.replaceState({ k: chave }, '', linkArtigo(id));
    if (r !== 'post' && location.pathname !== RAIZ) history.replaceState({ k: chave }, '', RAIZ + location.hash);
    atual = null; principal.setAttribute('aria-busy', 'true');
    document.body.classList.toggle('na-inicial', r === 'home');
    $('#acoes').hidden = true;
    principal.innerHTML = '<div class="folha espera" role="status"><span>' + dizer('Carregando…', 'Cargando…') + '</span></div>'; scrollTo(0, 0);
    let p;
    try {
      p = await (r === 'post' ? pagArtigo(vez, id)
        : r === 'get_all' ? pagLista(vez, dizer('Todos os artigos', 'Todos los artículos'), {}, () => ({ url: OUTRA + '#get_all' }))
        : r === 'tema' ? pagLista(vez, () => meta.temas.find(t => +t.id === id)?.descricao || 'Tema', { tema: id }, () => { const x = meta.temas.find(y => +y.id === id); return x?.total_outro ? { url: OUTRA + '#tema?id=' + id, tema: x } : null; })
        : r === 'categoria' ? pagLista(vez, () => meta.categorias.find(c => +c.id === id)?.name || 'Categoria', { categoria: id })
        : r === 'ano' ? pagLista(vez, dizer('Artigos de ', 'Artículos de ') + (qs.get('ano') || ''), { ano: qs.get('ano') || '' }, () => meta.anos_outro?.includes(+qs.get('ano')) ? { url: OUTRA + '#ano?ano=' + qs.get('ano') } : null)
        : r === 'busca' && limpo(qs.get('q')) ? pagBusca(vez, limpo(qs.get('q')))
        : pagInicio(vez));
    } catch (e) {
      if (e === parar || meu !== pedido) return;
      console.error(e); p = { titulo: NAO_CARREGOU, html: falha() };
    }
    principal.innerHTML = p.html; principal.removeAttribute('aria-busy'); moldura(p); p.depois?.();
  }
  addEventListener('popstate', e => {
    if (visor?.open) visor.close();
    if (location.href === desenhado && (e.state?.k ?? 0) === chave) return;
    guardar(); chave = e.state?.k ?? ++proxima;
    if (!e.state) history.replaceState({ k: chave }, '');
    const g = guardadas.get(chave);
    if (!g) return void desenhar();
    pedido++; abrirMenu(false); principal.replaceChildren(...g.nos); principal.removeAttribute('aria-busy'); moldura(g); scrollTo(0, g.y);
  });

  document.addEventListener('click', e => {
    const b = e.target.closest('button');
    if (b?.matches('[data-tentar]')) return void desenhar();
    if (b?.matches('[data-imprimir]')) return void print();
    if (b?.matches('[data-copiar]')) return void copiar(b);
    const a = e.target.closest('a[href]');
    // Com Ctrl, Cmd, Shift ou Alt, ou com outro botão do mouse, quem decide é o navegador: abre em nova aba ou janela.
    if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target) return;
    const h = a.getAttribute('href');
    if (a.closest('.texto .galeria')) { e.preventDefault(); return void abrirFoto(a); }
    if (a.closest('.texto') && h[0] === '#') { // nota de rodapé ou índice do próprio artigo
      e.preventDefault(); const cru = h.slice(1); let id = cru; try { id = decodeURIComponent(cru); } catch (x) { /* endereço malformado */ }
      // O editor da Biblioteca grava ids já codificados (bkmrk-m%C3%A1s): vale o endereço como está ou decodificado.
      const alvo = cru && $$('[id],a[name]', $('.texto', principal)).find(x => [x.id, x.getAttribute('name')].some(n => n && (n === cru || n === id)));
      if (alvo) { alvo.scrollIntoView({ block: 'center' }); $$('.alvo').forEach(x => x.classList.remove('alvo')); alvo.classList.add('alvo'); }
      return;
    }
    if (!a.hasAttribute('data-interno')) return;
    e.preventDefault(); document.activeElement?.blur?.(); if (a.href === location.href) { abrirMenu(false); scrollTo(0, 0); } else ir(h);
  });
  async function copiar(b) {
    const u = b.dataset.copiar;
    try { await navigator.clipboard.writeText(u); b.textContent = dizer('Link copiado', 'Enlace copiado'); setTimeout(() => { b.textContent = nomes.copiar; }, 2000); }
    catch (e) { prompt(dizer('Copie o link:', 'Copie el enlace:'), u); }
  }
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { abrirMenu(false); botaoMenu.focus(); } });
  $('#ver-temas').addEventListener('click', () => abrirMenu(true));

  /* ---------- Voltar ao topo ---------- */
  const topo = $('#topo'), anel = $('.anel rect', topo); let quadro = 0;
  function rolar() {
    quadro = 0; const m = raiz.scrollHeight - innerHeight;
    const visivel = menu.hidden && scrollY > Math.max(600, innerHeight * .8);
    topo.classList.toggle('visivel', visivel);
    anel.setAttribute('stroke-dasharray', (m > 0 ? Math.min(100, scrollY / m * 100) : 0) + ' 100');
  }
  const pedirRolar = () => { quadro ||= requestAnimationFrame(rolar); };
  addEventListener('scroll', pedirRolar, { passive: true }); addEventListener('resize', pedirRolar);
  topo.addEventListener('click', () => { topo.blur(); scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' }); });

  if (!history.state) history.replaceState({ k: chave }, '');
  desenhar();
})();
