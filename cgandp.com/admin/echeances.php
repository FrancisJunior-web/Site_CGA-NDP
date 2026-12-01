<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null;
$types = ['ponctuelle' => 'Date précise', 'mensuelle' => 'Chaque mois', 'annuelle' => 'Chaque année'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  if (isset($_POST['suppr'])) { db()->prepare('DELETE FROM echeances WHERE id = ?')->execute([(int)$_POST['id']]); $msg = 'Échéance supprimée.'; }
  elseif (isset($_POST['enreg'])) {
    $i = (int)($_POST['id'] ?? 0); $titre = mb_substr(trim($_POST['titre'] ?? ''), 0, 200); $cat = $_POST['categorie'] ?? ''; $type = $_POST['type'] ?? '';
    $date = trim($_POST['date_ref'] ?? ''); $jour = (int)($_POST['jour'] ?? 0); $desc = mb_substr(trim($_POST['description'] ?? ''), 0, 400); $actif = isset($_POST['actif']) ? 1 : 0;
    $e = ['id' => $i, 'titre' => $titre, 'categorie' => $cat, 'type' => $type, 'date_ref' => $date, 'jour' => $jour ?: '', 'description' => $desc, 'actif' => $actif];
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($titre === '') $err = 'Indiquez un intitulé.';
    elseif (!in_array($cat, CATEGORIES_ECH, true) || !isset($types[$type])) $err = 'Choisissez une catégorie et un type.';
    elseif ($type === 'mensuelle' && ($jour < 1 || $jour > 31)) $err = 'Indiquez le jour du mois, de 1 à 31.';
    elseif ($type !== 'mensuelle' && (!$d || $d->format('Y-m-d') !== $date)) $err = 'Indiquez une date valide.';
    if ($err) $edit = $e;
    else {
      $dr = $type === 'mensuelle' ? null : $date; $jr = $type === 'mensuelle' ? $jour : null;
      if ($i) db()->prepare('UPDATE echeances SET titre=?, categorie=?, type=?, date_ref=?, jour=?, description=?, actif=? WHERE id=?')->execute([$titre, $cat, $type, $dr, $jr, $desc, $actif, $i]);
      else db()->prepare('INSERT INTO echeances (titre, categorie, type, date_ref, jour, description, actif) VALUES (?,?,?,?,?,?,?)')->execute([$titre, $cat, $type, $dr, $jr, $desc, $actif]);
      $msg = 'Échéance enregistrée.';
    }
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM echeances WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$e = $edit ?: ['id' => 0, 'titre' => '', 'categorie' => 'Fiscal', 'type' => 'ponctuelle', 'date_ref' => '', 'jour' => '', 'description' => '', 'actif' => 1];
$rows = db()->query('SELECT * FROM echeances ORDER BY actif DESC, type, titre')->fetchAll(PDO::FETCH_ASSOC);
function quand(array $r): string {
  if ($r['type'] === 'mensuelle') return 'Le ' . (int)$r['jour'] . ' de chaque mois';
  if (!$r['date_ref']) return '';
  $d = new DateTimeImmutable($r['date_ref']);
  return $r['type'] === 'annuelle' ? 'Chaque année le ' . $d->format('j') . ' ' . MOIS[(int)$d->format('n') - 1] : date_longue($d);
}
$titre = 'Échéances – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <?php require __DIR__ . '/../inc/admin_nav.php'; ?>
  <h1>Gérer les échéances</h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><div class="erreur" role="alert"><p><?= h($err) ?></p></div><?php endif; ?>
  <form method="post" class="form cadre">
    <h2><?= $e['id'] ? 'Modifier l’échéance' : 'Nouvelle échéance' ?></h2>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <label>Intitulé <input name="titre" value="<?= h($e['titre']) ?>" maxlength="200" required></label>
    <label>Catégorie <select name="categorie"><?php foreach (CATEGORIES_ECH as $c): ?><option<?= $e['categorie'] === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select></label>
    <label>Fréquence <select name="type" id="type"><?php foreach ($types as $k => $l): ?><option value="<?= $k ?>"<?= $e['type'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
    <label id="champ-date">Date (pour « Chaque année », seuls le jour et le mois comptent) <input type="date" name="date_ref" value="<?= h($e['date_ref']) ?>"></label>
    <label id="champ-jour">Jour du mois (de 1 à 31) <input type="number" name="jour" min="1" max="31" value="<?= h($e['jour']) ?>"></label>
    <label>Précision (facultatif) <textarea name="description" rows="2" maxlength="400"><?= h($e['description']) ?></textarea></label>
    <label class="coche"><input type="checkbox" name="actif" value="1" <?= $e['actif'] ? 'checked' : '' ?>> Afficher cette échéance sur le site</label>
    <div><button class="btn btn-bleu" type="submit">Enregistrer</button> <?php if ($e['id']): ?><a class="btn btn-clair-b" href="echeances.php">Nouvelle échéance</a><?php endif; ?></div>
  </form>
  <script>(function(){var t=document.getElementById('type'),d=document.getElementById('champ-date'),j=document.getElementById('champ-jour');function m(){var x=t.value==='mensuelle';d.hidden=x;j.hidden=!x}t.addEventListener('change',m);m()})();</script>
  <h2 class="sous">Vos échéances</h2>
  <?php if (!$rows): ?><p>Aucune échéance pour le moment.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($r['titre']) ?></strong><br><small><?= h($r['categorie']) ?> · <?= h(quand($r)) ?><?= $r['actif'] ? '' : ' · masquée' ?></small></div>
    <div class="actions"><a href="echeances.php?id=<?= (int)$r['id'] ?>">Modifier</a>
      <form method="post" onsubmit="return confirm('Supprimer cette échéance ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form></div>
  </div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
