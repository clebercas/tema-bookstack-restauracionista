<?php
/**
 * sitemap.php — responde em /sitemap.xml (regra no .htaccess).
 * Página inicial, artigos do Blog (exceto a categoria 13, da antiga Loja) e as páginas antigas
 * que têm conteúdo ausente na Biblioteca. Artigos novos entram sozinhos.
 */
$site    = 'https://acaorestauracionista.com.br';
$paginas = ['/biblia.html', '/catena.html'];

try {
    $cfg = @include '/var/www/blog.acaorestauracionista.com.br/admin-portal-restaura/app/config/blog.php';
    if (!is_array($cfg)) throw new RuntimeException('configuração do Blog não encontrada');
    $db = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $posts = $db->query('SELECT id, post_date, idioma FROM post_visivel WHERE category_id != 13 AND id NOT IN (3, 29) ORDER BY id DESC')->fetchAll();
} catch (Throwable $e) {
    // Sem o banco, pede ao buscador que volte depois, em vez de entregar uma lista vazia.
    error_log('sitemap.php: ' . $e->getMessage());
    http_response_code(503);
    header('Retry-After: 3600');
    exit;
}

$data = function ($d) {
    $t = $d ? strtotime($d) : false;
    return $t && $t > 0 && $t <= time() ? date('Y-m-d', $t) : null;
};
$url = function ($caminho, $quando = null) use ($site) {
    echo '  <url><loc>', htmlspecialchars($site . $caminho, ENT_XML1), '</loc>',
        $quando ? "<lastmod>$quando</lastmod>" : '', "</url>\n";
};

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
$datas = array_filter(array_map(fn($p) => $data($p['post_date']), $posts));
$url('/', $datas ? max($datas) : null);
$emEspanhol = array_filter(array_map(fn($p) => $p['idioma'] === 'es' ? $data($p['post_date']) : null, $posts));
$url('/es/', $emEspanhol ? max($emEspanhol) : null);
foreach ($posts as $p) $url('/post.php?id=' . (int)$p['id'], $data($p['post_date']));
foreach ($paginas as $p) $url($p);
echo "</urlset>\n";
