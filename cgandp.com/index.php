<?php
require __DIR__ . '/inc/bootstrap.php';
// Le serveur renvoie les adresses inconnues vers index.php : répondre 404 plutôt que de répéter l'accueil.
$chemin = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
if (!in_array($chemin, ['', $script, rtrim(str_replace('\\', '/', dirname($script)), '/') . '/'], true)) page_introuvable();
$pg = preparer_page('accueil', 'CGA NDP', $titre, $description);
require __DIR__ . '/inc/header.php';
echo $pg ? afficher_blocs((int)$pg['id']) : '';
require __DIR__ . '/inc/footer.php';
