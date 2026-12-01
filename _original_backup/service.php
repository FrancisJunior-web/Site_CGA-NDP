<?php
require __DIR__ . '/inc/bootstrap.php';
$s = null;
try { $q = db()->prepare('SELECT * FROM services WHERE slug = ? AND actif = 1'); $q->execute([(string)($_GET['s'] ?? '')]); $s = $q->fetch(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
if (!$s) { header('Location: services.php'); exit; }
$o = json_decode((string)$s['options'], true) ?: [];
$titre = (($o['titre_seo'] ?? '') ?: $s['titre'] . ' – CGA NDP'); $description = $s['resume'] ?: null;
require __DIR__ . '/inc/header.php';
?>
<main class="bloc"><div class="wrap etroit">
  <p><a href="services.php">← Tous les services</a></p>
  <h1><?= h($s['titre']) ?></h1>
  <?php if ($s['resume']): ?><p class="intro"><?= h($s['resume']) ?></p><?php endif; ?>
  <?php if ($s['image']): ?><figure class="img-large"><img src="<?= h($s['image']) ?>" alt="<?= h($s['titre']) ?>"></figure><?php endif; ?>
  <?= riche($s['contenu']) ?>
  <?php $gal = array_filter((array)($o['galerie'] ?? []), 'is_string'); if ($gal): ?>
  <div class="galerie"><?php foreach ($gal as $f): ?><a href="<?= h($f) ?>" target="_blank" rel="noopener"><img src="<?= h($f) ?>" alt="" loading="lazy"></a><?php endforeach; ?></div>
  <?php endif; ?>
  <p><a class="btn btn-rouge" href="<?= h(($o['lien_bouton'] ?? '') ?: 'rendez-vous.php') ?>"><?= h(($o['texte_bouton'] ?? '') ?: 'Demander un rendez-vous') ?></a></p>
</div></main>
<?php require __DIR__ . '/inc/footer.php'; ?>
