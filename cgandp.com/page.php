<?php
require __DIR__ . '/inc/bootstrap.php';
$pg = page_par_slug((string)($_GET['p'] ?? ''));
if (!$pg || !$pg['actif']) page_introuvable();
if ($pg['systeme'] || $pg['lien']) { header('Location: index.php'); exit; }
page_courante($pg);
$titre = $pg['titre_seo'] ?: $pg['titre_menu'] . ' – CGA NDP'; $description = $pg['description'] ?: null;
require __DIR__ . '/inc/header.php';
echo afficher_blocs((int)$pg['id']);
require __DIR__ . '/inc/footer.php';
