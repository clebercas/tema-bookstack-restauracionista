<?php
/**
 * Idiomas do Blog: post.idioma, post.traducao_id (nos dois lados do par) e tema.descricao_es.
 *   php idiomas.php BANCO             ensaia, sem gravar
 *   php idiomas.php BANCO gravar      grava (guarda o estado anterior em guardado-BANCO/idiomas-antes.json)
 *   php idiomas.php BANCO desfazer    volta ao estado anterior; repor antes os arquivos do Portal e do editor
 * Rodar como root do servidor, depois do migrar.php.
 */
[, $banco] = $argv + [null, ''];
$acao = $argv[2] ?? 'ensaiar';
if (!preg_match('/^\w+$/', $banco) || !in_array($acao, ['ensaiar', 'gravar', 'desfazer'])) exit("Uso: php idiomas.php BANCO [gravar|desfazer]\n");
const ESPANHOL = 14, ARTIGOS = 2; // categorias: a "Espanhol" era o que marcava o idioma
$db = new PDO("mysql:unix_socket=/var/run/mysqld/mysqld.sock;dbname=$banco;charset=utf8mb4", 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$guarda = __DIR__ . "/guardado-$banco/idiomas-antes.json";
$coluna = fn ($t, $c) => (bool) $db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='$banco' AND table_name='$t' AND column_name='$c'")->fetchColumn();
// O SELECT * da visão é fixado quando ela é criada: coluna nova só aparece ao recriá-la. A mesma definição do migrar.php.
$visao = "CREATE OR REPLACE SQL SECURITY INVOKER VIEW post_visivel AS
    SELECT * FROM post WHERE situacao='publicado' OR (situacao='agendado' AND post_date <= UTC_TIMESTAMP() - INTERVAL 3 HOUR)";

if ($acao === 'desfazer') {
    $ids = json_decode(file_get_contents($guarda), true)['espanhol'];
    $n = $db->exec('UPDATE post SET category_id=' . ESPANHOL . ', atualizado_em=atualizado_em WHERE id IN (' . implode(',', array_map('intval', $ids)) . ') AND category_id=' . ARTIGOS);
    $db->exec('ALTER TABLE post DROP INDEX traducao_unica, DROP COLUMN traducao_id, DROP COLUMN idioma');
    $db->exec($visao);
    $db->exec('ALTER TABLE tema DROP COLUMN descricao_es');
    rename($guarda, $guarda . '.' . date('YmdHis'));
    exit("Desfeito: $n artigos voltaram à categoria Espanhol.\n");
}

// espanhol => português: o mesmo texto nos dois idiomas, conferido pelo conteúdo em 31/12/2026.
$pares = [37 => 290, 38 => 293, 39 => 295, 41 => 274, 42 => 281, 46 => 275, 47 => 273, 48 => 271, 49 => 303, 50 => 306, 54 => 312,
    78 => 280, 79 => 313, 85 => 316, 86 => 285, 87 => 291, 91 => 279, 92 => 283, 236 => 235, 375 => 276];
$temas = [1 => 'Sedevacantismo', 2 => 'Arte y Cultura', 3 => 'Doctrina Católica', 4 => 'Filosofía', 5 => 'Gnosis', 6 => 'Herejías', 7 => 'Historia',
    8 => 'Liberalismo', 9 => 'Modernismo', 10 => 'Nuestra Señora', 11 => 'Protestantismo', 12 => 'SSPV', 13 => 'FSSPX', 14 => 'FSSP', 15 => 'Economía',
    16 => 'Iconografía', 17 => 'Santos', 18 => 'Bautismo', 19 => 'Semana Santa', 20 => 'Política y Sociedad', 21 => 'Judaísmo', 22 => 'Documentos Pontificios',
    23 => 'Ecumenismo', 24 => 'Oraciones y Devociones', 25 => 'Tesis de Cassiciacum', 26 => 'Usura', 27 => 'Masonería y Sociedades Secretas',
    28 => 'Liturgia y Misa', 29 => 'Consagraciones y Validez de los Sacramentos', 30 => 'Concilio Vaticano II', 31 => 'Papado e Infalibilidad',
    32 => 'Historia de América Latina', 33 => 'Abusos y Escándalos en el Clero', 34 => 'Conclavismo'];

if ($coluna('post', 'idioma')) exit("O banco já tem idiomas.\n");
$espanhol = $db->query('SELECT id FROM post WHERE category_id=' . ESPANHOL)->fetchAll(PDO::FETCH_COLUMN);
$todos = $db->query('SELECT id FROM post')->fetchAll(PDO::FETCH_COLUMN);
foreach ($pares as $es => $pt) if (!in_array($es, $espanhol) || !in_array($pt, $todos) || in_array($pt, $espanhol)) exit("Par $es/$pt não confere com o banco.\n");
$ligados = $db->query('SELECT COUNT(*) FROM post_bookstack b JOIN post p ON p.id=b.post_id WHERE p.category_id=' . ESPANHOL)->fetchColumn();
if ($ligados) exit("$ligados artigos da categoria Espanhol já estão no editor: trocar a categoria mudaria a marca deles. Resolver antes.\n");
$semNome = array_diff($db->query('SELECT id FROM tema')->fetchAll(PDO::FETCH_COLUMN), array_keys($temas));
echo count($espanhol) . ' artigos em espanhol, ' . count($pares) . ' pares de tradução, ' . count($temas) . ' temas com nome em espanhol' . ($semNome ? '; sem nome: ' . implode(', ', $semNome) : '') . "\n";
if ($acao !== 'gravar') exit("Ensaio: nada foi gravado.\n");

if (is_file($guarda)) exit("Já existe $guarda; confira antes de gravar de novo.\n");
@mkdir(dirname($guarda), 0700);
file_put_contents($guarda, json_encode(['espanhol' => array_map('intval', $espanhol)], JSON_THROW_ON_ERROR));
$db->exec("ALTER TABLE post ADD idioma ENUM('pt','es') NOT NULL DEFAULT 'pt',
    ADD traducao_id INT NULL COMMENT 'o mesmo artigo no outro idioma; gravado nos dois lados', ADD UNIQUE KEY traducao_unica (traducao_id)");
$db->exec('ALTER TABLE tema ADD descricao_es VARCHAR(200) NULL');
$db->beginTransaction();
$db->exec("UPDATE post SET idioma='es', category_id=" . ARTIGOS . ', atualizado_em=atualizado_em WHERE category_id=' . ESPANHOL);
$par = $db->prepare('UPDATE post SET traducao_id=?, atualizado_em=atualizado_em WHERE id=?');
foreach ($pares as $es => $pt) { $par->execute([$pt, $es]); $par->execute([$es, $pt]); }
$nome = $db->prepare('UPDATE tema SET descricao_es=? WHERE id=?');
foreach ($temas as $id => $t) $nome->execute([$t, $id]);
$db->commit();
$db->exec($visao);
echo "Gravado.\n";
