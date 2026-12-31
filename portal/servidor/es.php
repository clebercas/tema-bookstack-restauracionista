<?php
/** O Blog em espanhol, em /es/: o mesmo index.html, com as trocas do es.json. As listas vêm do portal.js, que segue o lang do <html>. */
$pagina = @file_get_contents(__DIR__ . '/index.html');
$trocas = json_decode((string)@file_get_contents(__DIR__ . '/es.json'), true);
if ($pagina === false || !$trocas) {
    header('Location: /', true, 302);
    exit;
}
header('Content-Type: text/html; charset=UTF-8');
echo strtr($pagina, $trocas);
