<?php
/**
 * artigos_lidos.php
 * GET ?idioma=pt ou es → os 4 artigos mais lidos do Blog, na ordem da lista que o contar_artigos.py grava uma vez por dia.
 * Sem lista, ou com poucas leituras no idioma, vem vazio e a faixa não aparece.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect_blog.php';
const LISTA = '/var/lib/artigos-lidos/lista.json', QUANTOS = 4;

$idioma = ($_GET['idioma'] ?? '') === 'es' ? 'es' : 'pt';
$ids = array_map('intval', json_decode((string)@file_get_contents(LISTA), true)[$idioma] ?? []);
$posts = [];
if ($ids) {
    try {
        // A visão deixa de fora o que foi ocultado depois da contagem; o seguinte da lista ocupa o lugar.
        $em = implode(',', $ids);
        $posts = $db_blog->query("SELECT id, title, subtitle, image, post_date FROM post_visivel
            WHERE id IN ($em) AND idioma = '$idioma' AND category_id != 13 ORDER BY FIELD(id, $em) LIMIT " . QUANTOS)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($posts as &$p) {
            $p['image_url'] = $p['image'] ? 'https://blog.acaorestauracionista.com.br/admin-portal-restaura/' . $p['image'] : null;
            $p['data_br'] = $p['post_date'] ? date('d/m/Y', strtotime($p['post_date'])) : null;
            unset($p['image'], $p['post_date']);
        }
        unset($p);
    } catch (PDOException $e) {
        error_log('artigos_lidos.php: ' . $e->getMessage());
        $posts = [];
    }
}
echo json_encode(['posts' => $posts], JSON_UNESCAPED_UNICODE);
