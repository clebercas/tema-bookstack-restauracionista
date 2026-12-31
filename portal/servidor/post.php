<?php
/**
 * post.php — Meta tags Open Graph para compartilhamento no WhatsApp/Telegram
 * URL: acaorestauracionista.com.br/post.php?id=123
 */

// ── Credenciais: reaproveita o config do blog (sem senha no código) ──
$cfg = @include '/var/www/blog.acaorestauracionista.com.br/admin-portal-restaura/app/config/blog.php';
$host     = $cfg['host'] ?? 'localhost';
$db_name  = $cfg['name'] ?? 'acao_site';
$username = $cfg['user'] ?? '';
$password = $cfg['pass'] ?? '';

$title = 'Ação Restauracionista';
$desc  = 'Artigos e reflexões sobre o Catolicismo Tradicional';
$image = 'https://biblioteca.acaorestauracionista.com.br/uploads/images/system/2024-07/logob.png';
$id    = (int)($_GET['id'] ?? 0);
$url   = $id
    ? 'https://acaorestauracionista.com.br/post.php?id=' . $id
    : 'https://acaorestauracionista.com.br/';

$idioma = 'pt';
$traducao = 0; // número do mesmo artigo no outro idioma
$status = 200; // 404: artigo inexistente; 503: banco fora do ar

if ($id) {
    try {
        $db = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8mb4", $username, $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

        $stmt = $db->prepare("SELECT p.title, p.subtitle, p.image, p.idioma, t.id AS traducao FROM post_visivel p
            LEFT JOIN post_visivel t ON t.id = p.traducao_id AND t.category_id != 13 WHERE p.id = :id");
        $stmt->execute([':id' => $id]);
        $post = $stmt->fetch();

        if ($post) {
            $idioma = $post['idioma'];
            $traducao = (int)$post['traducao'];
            $title = htmlspecialchars($post['title'], ENT_QUOTES);
            if ($post['subtitle']) {
                $desc = htmlspecialchars(mb_substr($post['subtitle'], 0, 200), ENT_QUOTES);
            }
            $imgFile = '/var/www/blog.acaorestauracionista.com.br/admin-portal-restaura/' . ltrim((string)$post['image'], '/');
            if ($post['image'] && is_file($imgFile)) {
                // Codifica cada parte do caminho (espaços, acentos, &) sem quebrar as "/"
                $path  = implode('/', array_map('rawurlencode', explode('/', ltrim($post['image'], '/'))));
                $image = 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $path;
            }
        } else {
            $status = 404;
            $title  = 'Artigo não encontrado — Ação Restauracionista';
        }
    } catch (PDOException $e) {
        // usa valores padrão; o buscador volta depois, sem descartar o artigo
        error_log('post.php: ' . $e->getMessage());
        $status = 503;
    }
}

// ?id=abc, ?id=0: endereço que não leva a artigo nenhum
if (!$id && isset($_GET['id'])) $status = 404;

// Artigo inexistente: página própria, a mesma do ErrorDocument no .htaccess
if ($status === 404 && ($aviso = @file_get_contents(__DIR__ . '/nao-encontrada.html')) !== false) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo $aviso;
    exit;
}

$image = htmlspecialchars($image, ENT_QUOTES);

// Lê o index.html (o Blog) e injeta as meta tags Open Graph no <head>.
// O blog (SPA) continua sendo servido neste endereço: blog.js lê ?id=N e abre o post.
$page = @file_get_contents(__DIR__ . '/index.html');
if ($page === false) {
    header('Location: /' . ($id ? "#post?id={$id}" : ''), true, 302);
    exit;
}

// Em espanhol, a moldura da página também: o portal.js segue o lang do <html>.
if ($idioma === 'es') $page = strtr($page, json_decode((string)@file_get_contents(__DIR__ . '/es.json'), true) ?: []);

// Artigo existente: endereço oficial, sem ?fbclid= e afins. Inexistente: fora dos buscadores.
$indexar = $status === 404
    ? '<meta name="robots" content="noindex">'
    : '<link rel="canonical" href="' . $url . '">';

$local = $idioma === 'es' ? 'es_ES' : 'pt_BR';
if ($traducao) {
    $lang = ['pt' => 'pt-BR', 'es' => 'es'];
    $indexar .= "\n    <link rel=\"alternate\" hreflang=\"{$lang[$idioma]}\" href=\"$url\">"
        . "\n    <link rel=\"alternate\" hreflang=\"{$lang[$idioma === 'es' ? 'pt' : 'es']}\" href=\"https://acaorestauracionista.com.br/post.php?id=$traducao\">";
}

$meta = <<<HTML
    <title>{$title}</title>
    <meta name="description" content="{$desc}">
    {$indexar}
    <meta property="og:type"        content="article">
    <meta property="og:title"       content="{$title}">
    <meta property="og:description" content="{$desc}">
    <meta property="og:image"       content="{$image}">
    <meta property="og:url"         content="{$url}">
    <meta property="og:site_name"   content="Ação Restauracionista">
    <meta property="og:locale"      content="{$local}">
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:title"       content="{$title}">
    <meta name="twitter:description" content="{$desc}">
    <meta name="twitter:image"       content="{$image}">

HTML;

// Remove <title> e description originais do index.html para não duplicar
$page = preg_replace('#<title>.*?</title>\s*#s', '', $page, 1);
$page = preg_replace('#<!-- home-meta.*?/home-meta -->\s*#s', '', $page, 1);
$page = preg_replace('#<meta name="description"[^>]*>\s*#', '', $page, 1);
$page = preg_replace_callback('#</head>#', fn() => $meta . '</head>', $page, 1); // "$" no título não é interpretado

http_response_code($status);
if ($status === 503) header('Retry-After: 3600');
header('Content-Type: text/html; charset=UTF-8');
echo $page;
