<?php
/** Feed RSS, um por idioma (/rss.xml e /es/rss.xml): os 50 artigos mais recentes que o público pode ver. Sempre atual, sem arquivo gravado nem tabela própria. */
$site = 'https://acaorestauracionista.com.br';
require __DIR__ . '/api/db_connect_blog.php';
$es = ($_GET['idioma'] ?? '') === 'es';
$x = fn ($s) => htmlspecialchars(trim((string) $s), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$data = fn ($d) => (new DateTime($d, new DateTimeZone('America/Sao_Paulo')))->format(DATE_RSS);
$ps = $db_blog->query('SELECT id,title,subtitle,post_date,image FROM post_visivel WHERE idioma = ' . ($es ? "'es'" : "'pt'") . ' AND category_id != 13 AND id NOT IN (3, 29) ORDER BY post_date DESC, id DESC LIMIT 50')->fetchAll();
header('Content-Type: application/rss+xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n<rss version=\"2.0\"><channel><title>Ação Restauracionista</title><link>$site/" . ($es ? 'es/' : '') . '</link><description>' . ($es ? 'Artículos y reflexiones sobre el Catolicismo Tradicional</description><language>es' : 'Artigos e reflexões sobre o Catolicismo Tradicional</description><language>pt-br') . "</language>\n";
foreach ($ps as $p) {
    $u = "$site/post.php?id={$p['id']}"; $img = $p['image'] ? 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $p['image'] : '';
    $tipo = ['png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'][strtolower(pathinfo($img, PATHINFO_EXTENSION))] ?? 'image/jpeg';
    echo "<item><title>{$x($p['title'])}</title><link>$u</link><guid>$u</guid><description>{$x($p['subtitle'])}</description><pubDate>{$data($p['post_date'])}</pubDate>",
        $img ? "<enclosure url=\"{$x(str_replace(' ', '%20', $img))}\" length=\"0\" type=\"$tipo\"/>" : '', "</item>\n";
}
echo "</channel></rss>\n";
