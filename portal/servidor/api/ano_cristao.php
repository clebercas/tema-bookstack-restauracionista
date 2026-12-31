<?php
/**
 * ano_cristao.php
 * GET → o texto de hoje do Ano Cristão, na Biblioteca: dia, mes, titulo, url e capa (a do livro do mês).
 * Lê a página pública do livro do mês, onde cada página se chama "Dia N — Título". Guarda o mês por 1 hora;
 * se a Biblioteca falhar, vale a última cópia do mesmo mês. O dia é o de Brasília.
 * Se o texto de hoje não existir, vêm só dia e mes, com livro (o endereço do mês) e capa quando o mês foi lido:
 * o portal.js mostra então uma mensagem. Enquanto faltar, procura de novo a cada 10 minutos.
 */
const BIBLIOTECA = 'https://biblioteca.acaorestauracionista.com.br';
const LIVROS = ['janeiro', 'fevereiro', 'marco', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
const VALIDADE = 3600, NOVA_TENTATIVA = 600;

function lerMes(int $mes): ?array {
    $c = curl_init(BIBLIOTECA . '/books/' . LIVROS[$mes - 1]);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8]);
    $html = curl_exec($c);
    if (!$html || curl_getinfo($c, CURLINFO_RESPONSE_CODE) !== 200) return null;
    $doc = new DOMDocument();
    if (!@$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET)) return null;
    $x = new DOMXPath($doc); $dias = [];
    foreach ($x->query('//a[@data-entity-type="page"]') as $a) {
        $nome = trim($x->evaluate('string(.//h4)', $a));
        if (preg_match('/^Dia (\d{1,2})\s*[—–-]\s*(.+)$/us', $nome, $m)) $dias[(int)$m[1]] ??= ['titulo' => $m[2], 'url' => $a->getAttribute('href')];
    }
    return $dias ? ['mes' => $mes, 'capa' => $x->evaluate('string(//meta[@property="og:image"]/@content)'), 'dias' => $dias] : null;
}

function textoDoDia(DateTimeInterface $hoje, string $pasta): array {
    $mes = (int)$hoje->format('n'); $dia = (int)$hoje->format('j');
    $copia = "$pasta/ano-cristao-$mes.json";
    clearstatcache();
    $ler = fn() => json_decode((string)@file_get_contents($copia), true) ?: [];
    $idade = is_file($copia) ? time() - filemtime($copia) : PHP_INT_MAX; $d = $ler();
    if ($idade > VALIDADE || ($idade > NOVA_TENTATIVA && !isset($d['dias'][$dia]))) {
        if ($novo = lerMes($mes)) {
            $parte = $copia . '.' . getmypid();
            file_put_contents($parte, json_encode($novo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            rename($parte, $copia);
            $d = $ler();
        } else { // a Biblioteca não respondeu: nova tentativa só daqui a 10 minutos
            if (!is_file($copia)) file_put_contents($copia, '{}');
            touch($copia, isset($d['dias'][$dia]) ? time() - VALIDADE + NOVA_TENTATIVA : time());
        }
    }
    // A obra não tem 29 de fevereiro: nos anos bissextos, repete o dia 28.
    if ($mes === 2 && $dia === 29 && !isset($d['dias'][29])) $dia = 28;
    return ['dia' => $dia, 'mes' => $mes] + ($d ? ['capa' => $d['capa'], 'livro' => BIBLIOTECA . '/books/' . LIVROS[$mes - 1]] : []) + ($d['dias'][$dia] ?? []);
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache');
    echo json_encode(textoDoDia(new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')), __DIR__ . '/cache'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
