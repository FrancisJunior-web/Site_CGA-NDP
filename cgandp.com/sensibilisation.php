<?php
require __DIR__ . '/inc/bootstrap.php';
$pg = preparer_page('sensibilisation', 'Sensibilisation et séminaires – CGA NDP', $titre, $description);
require __DIR__ . '/inc/header.php';
echo $pg ? afficher_blocs((int)$pg['id']) : '';
require __DIR__ . '/inc/footer.php';
