@php
    $r9aBase = url('/theme/' . \BookStack\Facades\Theme::getTheme() . '/restauracionista');
    // Muda sozinha quando o arquivo muda, para o navegador não guardar estilo antigo.
    $r9aVersao = filemtime(\BookStack\Facades\Theme::findFirstFile('public/restauracionista/tema.css'));
    $r9aLogo = setting('app-logo', '');
    $r9aLogo = $r9aLogo === '' ? url('/logo.png') : ($r9aLogo === 'none' ? '' : $r9aLogo);
    // Marcador "Capitular" da página: "não" retira a letra ornada, "sim" força.
    $r9aMarca = isset($page) && $page instanceof \BookStack\Entities\Models\Page
        ? $page->tags->first(fn ($t) => mb_strtolower(trim($t->name)) === 'capitular') : null;
    $r9aCapitular = $r9aMarca ? (['s' => 'sim', 'n' => 'nao'][mb_strtolower(mb_substr(trim($r9aMarca->value), 0, 1))] ?? '') : '';
@endphp
<link rel="preload" href="{{ $r9aBase }}/fontes/garamond.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $r9aBase }}/tema.css?v={{ $r9aVersao }}">
@if($r9aLogo)<style>:root{--r9a-logo:url("{{ $r9aLogo }}")}</style>@endif

<script nonce="{{ $cspNonce ?? '' }}">
// Capitular ornada e sumário nas páginas de leitura. Sem JavaScript a página continua legível.
document.addEventListener('DOMContentLoaded', function () {
    const titulo = document.getElementById('bkmrk-page-title');
    const texto = titulo && titulo.closest('.page-content');
    if (!texto) return;

    texto.querySelectorAll('blockquote').forEach(b => {
        if (/^\s*sum[áa]rio\b/i.test(b.textContent)) b.classList.add('r9a-sumario');
    });

    const data = texto.querySelector('.r9a-sumario + p');
    if (data && data.textContent.length < 60 && data.children.length === 1 && data.firstElementChild.tagName === 'EM' &&
        data.firstElementChild.textContent.trim() === data.textContent.trim()) data.classList.add('r9a-data');

    const marca = '{{ $r9aCapitular }}';
    if (marca === 'nao') return;
    // Páginas que não são capítulos: o título inteiro precisa coincidir.
    const avulsa = /^(sobre (esta|a) (edição|tradução|obra)|ficha( .+)?|índice( .+)?|sumário|notas( (do tradutor|do editor|de rodapé|finais))?|bibliografia|referências( .+)?|créditos|errata|abreviaturas|siglas)$/i;
    if (marca !== 'sim' && avulsa.test(titulo.textContent.trim())) return;

    const paragrafos = [...texto.querySelectorAll('p')].filter(p =>
        !p.closest('blockquote, table, li, .callout, details') && p.textContent.trim());
    // O texto principal começa no primeiro parágrafo longo, que deve estar entre os 8 primeiros.
    let paragrafo = paragrafos.slice(0, 8).find(p => p.textContent.trim().length > 130);
    if (marca === 'sim') paragrafo ??= paragrafos.find(p => p.textContent.trim().length > 60) ?? paragrafos[0];
    if (!paragrafo) return;

    let no = paragrafo.firstChild;
    if (marca === 'sim') {
        const nos = document.createTreeWalker(paragrafo, NodeFilter.SHOW_TEXT);
        do { no = nos.nextNode(); } while (no && !no.data.trim());
    }
    // Com "sim", aspas de abertura ficam guardadas junto da capitular, como é costume nos impressos.
    const inicio = no && no.nodeType === Node.TEXT_NODE &&
        no.data.match(marca === 'sim' ? /^\s*([«“‘"'—–-]?\s*)(\p{L})/u : /^\s*()(\p{Lu})/u);
    if (!inicio) return;
    // "VI. — ...": é número de seção, não começo de frase.
    if (/^\s*[IVXLCDM]+\s*[.)–—-]/.test(no.data)) return;
    const letra = inicio[2].toUpperCase();
    const [base, sinal] = letra.normalize('NFD');
    if (!/^[A-Z]$/.test(base)) return;
    no.data = no.data.slice(inicio[0].length);
    const capitular = document.createElement('span');
    capitular.className = 'r9a-capitular';
    capitular.dataset.letra = base;
    // A fonte não tem acentos: o sinal vai acima do quadro, para "É" não virar "E".
    const acento = {'\u0301': '\u00B4', '\u0300': '\u0060', '\u0302': '\u02C6', '\u0303': '\u02DC'}[sinal];
    if (acento) capitular.dataset.acento = acento;
    capitular.textContent = inicio[1] + letra;
    paragrafo.prepend(capitular);
    paragrafo.classList.add('r9a-com-capitular');
});
</script>
