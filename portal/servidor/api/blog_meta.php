<?php
/**
 * blog_meta.php
 * GET → retorna temas, categorias e anos disponíveis
 * GET ?idioma=pt|es → só o que há nesse idioma, com os totais do outro (total_outro, anos_outro, totais)
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/db_connect_blog.php';

$idioma = in_array($_GET['idioma'] ?? '', ['pt', 'es'], true) ? $_GET['idioma'] : '';

try {
    if ($idioma) {
        $es = 'COALESCE(t.descricao_es, t.descricao)';
        [$nome, $outro] = $idioma === 'es' ? [$es, 't.descricao'] : ['t.descricao', $es];
        $q = $db_blog->prepare("
            SELECT t.id, $nome AS descricao, $outro AS descricao_outro,
                   CAST(SUM(v.idioma = :l) AS SIGNED) AS total, CAST(SUM(v.idioma <> :m) AS SIGNED) AS total_outro
            FROM tema t JOIN tema_post tp ON tp.tema_id = t.id
            JOIN post_visivel v ON v.id = tp.post_id AND v.category_id != 13 AND v.id NOT IN (3, 29)
            GROUP BY t.id HAVING total > 0 ORDER BY descricao");
        $q->execute([':l' => $idioma, ':m' => $idioma]);
        $temas = $q->fetchAll(PDO::FETCH_ASSOC);
        $anos = $anosOutro = []; $totais = ['pt' => 0, 'es' => 0];
        foreach ($db_blog->query("SELECT YEAR(post_date) AS ano, idioma, COUNT(*) AS total FROM post_visivel
            WHERE id NOT IN (3, 29) AND category_id != 13 GROUP BY ano, idioma ORDER BY ano DESC") as $a) {
            $totais[$a['idioma']] += (int)$a['total'];
            if ($a['ano'] === null) continue;
            if ($a['idioma'] === $idioma) $anos[] = ['ano' => (int)$a['ano'], 'total' => (int)$a['total']]; else $anosOutro[] = (int)$a['ano'];
        }
        echo json_encode(['temas' => $temas, 'categorias' => $db_blog->query("SELECT id, name, description, image FROM category WHERE show_menu = 'Y' ORDER BY position")->fetchAll(PDO::FETCH_ASSOC), 'anos' => $anos, 'anos_outro' => $anosOutro, 'totais' => $totais], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Temas
    $temas = $db_blog->query("
        SELECT t.id, t.descricao,
               COUNT(tp.post_id) AS total
        FROM tema t
        LEFT JOIN (SELECT tp.* FROM tema_post tp JOIN post_visivel v ON v.id = tp.post_id AND v.category_id != 13 AND v.id NOT IN (3, 29)) tp ON tp.tema_id = t.id
        GROUP BY t.id
        ORDER BY t.descricao
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Categorias
    $cats = $db_blog->query("
        SELECT id, name, description, image
        FROM category
        WHERE show_menu = 'Y'
        ORDER BY position
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Anos
    $anos = $db_blog->query("
        SELECT YEAR(post_date) AS ano,
               COUNT(*) AS total
        FROM post_visivel
        WHERE post_date IS NOT NULL AND id NOT IN (3, 29) AND category_id != 13
        GROUP BY ano
        ORDER BY ano DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'temas'      => $temas,
        'categorias' => $cats,
        'anos'       => $anos,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
