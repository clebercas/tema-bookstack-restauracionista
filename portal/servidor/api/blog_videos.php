<?php
/**
 * blog_videos.php
 * GET → os 4 vídeos mais recentes do canal no YouTube, sem os Shorts.
 * Vem da lista pública do canal (RSS, sem chave). Guarda uma cópia por 1 hora; se o YouTube falhar, vale a última cópia.
 */
const CANAL = 'UCxGnygfg6rLpHqLUjDRCDPg', QUANTOS = 4, VALIDADE = 3600, NOVA_TENTATIVA = 600;
const COPIA = __DIR__ . '/cache/videos.json';

header('Content-Type: application/json; charset=utf-8');

function pedir(string $url, bool $soCabecalho = false): ?string {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 6, CURLOPT_NOBODY => $soCabecalho, CURLOPT_USERAGENT => 'Mozilla/5.0']);
    $r = curl_exec($c);
    return $r !== false && curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200 ? $r : null;
}

function lerCanal(): ?array {
    $texto = pedir('https://www.youtube.com/feeds/videos.xml?channel_id=' . CANAL);
    $xml = $texto ? @simplexml_load_string($texto, SimpleXMLElement::class, LIBXML_NONET) : false;
    if (!$xml) return null;
    $videos = [];
    foreach ($xml->entry as $e) {
        $id = (string)$e->children('yt', true)->videoId;
        if (!preg_match('/^[\w-]{11}$/', $id) || str_contains((string)$e->link['href'], '/shorts/')) continue;
        $data = new DateTime((string)$e->published);
        // A capa grande não existe em todos os vídeos.
        $grande = "https://i.ytimg.com/vi/$id/maxresdefault.jpg";
        $videos[] = ['id' => $id, 'titulo' => trim((string)$e->title), 'data_br' => $data->setTimezone(new DateTimeZone('America/Sao_Paulo'))->format('d/m/Y'),
            'capa' => pedir($grande, true) !== null ? $grande : "https://i.ytimg.com/vi/$id/hqdefault.jpg"];
        if (count($videos) === QUANTOS) break;
    }
    return $videos ?: null;
}

clearstatcache();
if (!is_file(COPIA) || time() - filemtime(COPIA) > VALIDADE) {
    // Só um visitante por vez consulta o YouTube; os outros recebem a cópia.
    $trava = @fopen(COPIA . '.trava', 'c');
    if ($trava && flock($trava, LOCK_EX | LOCK_NB)) {
        if ($novos = lerCanal()) {
            file_put_contents(COPIA . '.novo', json_encode(['videos' => $novos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            rename(COPIA . '.novo', COPIA);
        } else {
            if (!is_file(COPIA)) file_put_contents(COPIA, '{"videos":[]}');
            touch(COPIA, time() - VALIDADE + NOVA_TENTATIVA);
        }
        flock($trava, LOCK_UN);
    }
}
echo @file_get_contents(COPIA) ?: '{"videos":[]}';
