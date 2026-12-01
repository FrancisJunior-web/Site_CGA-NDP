<?php
require __DIR__ . '/inc/bootstrap.php';
$a = null;
try { $q = db()->prepare('SELECT * FROM articles WHERE slug = ? AND publie = 1'); $q->execute([$_GET['s'] ?? '']); $a = $q->fetch(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
if (!$a) { header('Location: blog.php'); exit; }
$titre = $a['titre'] . ' – CGA NDP'; $description = $a['resume'] ?: null;
require __DIR__ . '/inc/header.php';
?>
<main class="bloc"><div class="wrap etroit">
  <p><a href="blog.php">← Toutes les actualités</a></p>
  <p class="date"><?= h(date_fr($a['publie_le'])) ?></p>
  <h1><?= h($a['titre']) ?></h1>
  <?php if ($a['resume']): ?><p class="intro"><?= h($a['resume']) ?></p><?php endif; ?>
  <?php if (!empty($a['image'])): ?><figure class="img-large"><img src="<?= h($a['image']) ?>" alt=""></figure><?php endif; ?>
  <div class="corps riche"><?= ($a['format'] ?? 'texte') === 'html' ? jetons($a['contenu']) : rendre($a['contenu']) ?></div>
  <p><a class="btn btn-rouge" href="rendez-vous.php">Demander un rendez-vous</a></p>
</div></main>
<?php require __DIR__ . '/inc/footer.php'; ?>
