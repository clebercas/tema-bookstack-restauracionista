<?php
/**
 * livros_lidos.php
 * GET → os 4 livros mais lidos na Biblioteca: titulo, resumo, url e capa.
 * Lê a lista "Livros populares" da página pública /books, que o módulo livros-populares mantém, e a página de cada livro.
 * Guarda uma cópia por 1 hora; se a Biblioteca falhar, vale a última cópia.
 */
const BIBLIOTECA = 'https://biblioteca.acaorestauracionista.com.br';
const VALIDADE = 3600, NOVA_TENTATIVA = 600;
const COPIA = __DIR__ . '/cache/livros-lidos.json';

header('Content-Type: application/json; charset=utf-8');

function abrir(string $url): ?DOMXPath {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6]);
    $html = curl_exec($c);
    if (!$html || curl_getinfo($c, CURLINFO_RESPONSE_CODE) !== 200) return null;
    $doc = new DOMDocument();
    return @$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET) ? new DOMXPath($doc) : null;
}

function lerLivros(): ?array {
    $livros = [];
    foreach (abrir(BIBLIOTECA . '/books')?->query('//*[@id="popular"]//a[@data-entity-type="book"]') ?? [] as $a) {
        $url = $a->getAttribute('href');
        if (!str_starts_with($url, BIBLIOTECA . '/books/') || !($x = abrir($url))) continue;
        $texto = fn(string $q) => trim(preg_replace('/\s+/u', ' ', $x->evaluate("string($q)")));
        // Os parágrafos da descrição, separados por espaço; o corte não parte palavras.
        $partes = array_map(fn($n) => $n->textContent, iterator_to_array($x->query('//*[contains(@class,"book-content")]/*[contains(@class,"text-muted")][1]//text()')));
        $resumo = trim(preg_replace('/\s+/u', ' ', implode(' ', $partes)));
        if (mb_strlen($resumo) > 220) $resumo = preg_replace('/[\s,;:.]+\S*$/u', '', mb_substr($resumo, 0, 220)) . '…';
        $livros[] = ['titulo' => $texto('//main//h1'), 'resumo' => $resumo,
            'url' => $url, 'capa' => $texto('//meta[@property="og:image"]/@content')];
    }
    return $livros ?: null;
}

clearstatcache();
if (!is_file(COPIA) || time() - filemtime(COPIA) > VALIDADE) {
    // Só um visitante por vez consulta a Biblioteca; os outros recebem a cópia.
    $trava = @fopen(COPIA . '.trava', 'c');
    if ($trava && flock($trava, LOCK_EX | LOCK_NB)) {
        if ($novos = lerLivros()) {
            file_put_contents(COPIA . '.novo', json_encode(['livros' => $novos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            rename(COPIA . '.novo', COPIA);
        } else {
            if (!is_file(COPIA)) file_put_contents(COPIA, '{"livros":[]}');
            touch(COPIA, time() - VALIDADE + NOVA_TENTATIVA);
        }
        flock($trava, LOCK_UN);
    }
}
echo @file_get_contents(COPIA) ?: '{"livros":[]}';
