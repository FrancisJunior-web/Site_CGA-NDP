<?php
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = ['/'];
try { foreach (db()->query('SELECT * FROM pages WHERE actif = 1 AND (lien IS NULL OR lien = \'\') ORDER BY ordre')->fetchAll(PDO::FETCH_ASSOC) as $pg) if ($pg['slug'] !== 'accueil') $urls[] = '/' . url_page($pg);
  foreach (db()->query('SELECT slug FROM services WHERE actif = 1')->fetchAll(PDO::FETCH_COLUMN) as $s) $urls[] = '/service.php?s=' . rawurlencode($s); } catch (Throwable $e) {}
try {
  foreach (db()->query('SELECT slug FROM articles WHERE publie = 1')->fetchAll(PDO::FETCH_COLUMN) as $s) $urls[] = '/article.php?s=' . rawurlencode($s);
  foreach (db()->query('SELECT id FROM evenements WHERE actif = 1')->fetchAll(PDO::FETCH_COLUMN) as $i) $urls[] = '/evenement.php?id=' . (int)$i;
} catch (Throwable $e) {}
echo '<' . '?xml version="1.0" encoding="UTF-8"?' . ">\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '<url><loc>' . h(rtrim((string)site('site_url'), '/') . $u) . '</loc></url>' . "\n";
echo '</urlset>';
