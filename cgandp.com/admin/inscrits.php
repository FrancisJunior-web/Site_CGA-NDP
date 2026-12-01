<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$q = db()->prepare('SELECT * FROM evenements WHERE id = ?'); $q->execute([(int)($_GET['id'] ?? 0)]); $e = $q->fetch(PDO::FETCH_ASSOC);
if (!$e) { header('Location: evenements.php'); exit; }
$q = db()->prepare('SELECT * FROM inscriptions WHERE evenement_id = ? ORDER BY id'); $q->execute([$e['id']]); $rows = $q->fetchAll(PDO::FETCH_ASSOC);
function cellule(string $s): string { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }
if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="inscrits-' . (int)$e['id'] . '.csv"');
  echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
  fputcsv($o, ['Nom', 'Entreprise', 'Téléphone', 'E-mail', 'Personnes', 'Inscrit le'], ';');
  foreach ($rows as $r) fputcsv($o, [cellule($r['nom']), cellule((string)$r['entreprise']), $r['telephone'], cellule((string)$r['email']), $r['nb'], $r['cree_le']], ';');
  exit;
}
$total = array_sum(array_column($rows, 'nb'));
$titre = 'Inscrits – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <p><a href="evenements.php">← Séminaires</a></p>
  <h1>Inscrits : <?= h($e['titre']) ?></h1>
  <p><?= count($rows) ?> inscription(s), <?= (int)$total ?> personne(s)<?= $e['places'] ? ' sur ' . (int)$e['places'] . ' places' : '' ?>.
  <?php if ($rows): ?> <a class="btn btn-bleu" href="inscrits.php?id=<?= (int)$e['id'] ?>&amp;csv=1">Télécharger la liste (Excel)</a><?php endif; ?></p>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art"><div><strong><?= h($r['nom']) ?></strong><?= $r['entreprise'] ? ' – ' . h($r['entreprise']) : '' ?><br><small><?= h($r['telephone']) ?><?= $r['email'] ? ' · ' . h($r['email']) : '' ?> · <?= (int)$r['nb'] ?> personne(s)</small></div></div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
