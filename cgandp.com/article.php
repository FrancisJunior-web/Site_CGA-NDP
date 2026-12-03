<?php
require __DIR__ . '/inc/bootstrap.php';
$a = null;
try { $q = db()->prepare('SELECT * FROM articles WHERE slug = ? AND publie = 1'); $q->execute([$_GET['s'] ?? '']); $a = $q->fetch(PDO::FETCH_ASSOC); } catch (Throwable $e) { header('Location: blog.php'); exit; }
if (!$a) page_introuvable();
$titre = $a['titre'] . ' – CGA NDP'; $description = resume_court((string)$a['resume']) ?: null;
if (!empty($a['image'])) $ogImage = url_site() . '/' . ltrim($a['image'], '/');
require __DIR__ . '/inc/header.php';
$autres = [];
try { $q = db()->prepare('SELECT titre, slug, resume, publie_le, image FROM articles WHERE publie = 1 AND slug <> ? ORDER BY publie_le DESC, id DESC LIMIT 3'); $q->execute([$a['slug']]); $autres = $q->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
echo entete_page($a['titre'], [['Actualités', 'blog.php'], [$a['titre'], null]], $a['resume'] ? '<p>' . h($a['resume']) . '</p>' : '', '', '<p class="meta-date">' . ico('calendrier') . '<time datetime="' . h(substr((string)$a['publie_le'], 0, 10)) . '">' . h(date_fr($a['publie_le'])) . '</time></p>');
?>
<section class="bloc"><div class="wrap etroit">
  <?php if (!empty($a['image'])): ?><figure class="img-large"><img src="<?= h(miniature($a['image'], 1200)) ?>" alt="<?= h($a['titre']) ?>" width="1200" height="675"></figure><?php endif; ?>
  <div class="corps riche"><?= ($a['format'] ?? 'texte') === 'html' ? jetons($a['contenu']) : rendre($a['contenu']) ?></div>
  <p class="detail-cta"><a class="btn btn-rouge" href="rendez-vous.php">Demander un rendez-vous</a> <a class="btn btn-clair-b" href="blog.php">Toutes les actualités</a></p>
</div></section>
<?php if ($autres): ?><section class="bloc gris"><div class="wrap"><h2>Autres actualités</h2><div class="articles"><?= implode('', array_map(function ($x) { return carte_article($x); }, $autres)) ?></div></div></section><?php endif; ?>
<?php require __DIR__ . '/inc/footer.php'; ?>
