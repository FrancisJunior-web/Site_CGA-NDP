<?php
require __DIR__ . '/../inc/admin.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  if (isset($_POST['suppr'])) { db()->prepare('DELETE FROM temoignages WHERE id = ?')->execute([(int)$_POST['id']]); $msg = 'Témoignage supprimé.'; }
  elseif (isset($_POST['enreg'])) {
    $i = (int)($_POST['id'] ?? 0); $nom = mb_substr(trim($_POST['nom'] ?? ''), 0, 120); $ent = mb_substr(trim($_POST['entreprise'] ?? ''), 0, 160);
    $ville = mb_substr(trim($_POST['ville'] ?? ''), 0, 80); $fonc = mb_substr(trim($_POST['fonction'] ?? ''), 0, 120); $sect = mb_substr(trim($_POST['secteur'] ?? ''), 0, 120); $texte = mb_substr(trim($_POST['texte'] ?? ''), 0, 700);
    $accord = isset($_POST['accord']) ? 1 : 0; $actif = isset($_POST['actif']) ? 1 : 0;
    $e = ['id' => $i, 'nom' => $nom, 'entreprise' => $ent, 'fonction' => $fonc, 'secteur' => $sect, 'ville' => $ville, 'texte' => $texte, 'accord' => $accord, 'actif' => $actif];
    if ($nom === '' || $texte === '') $err = 'Le nom et le témoignage sont obligatoires.';
    elseif ($actif && !$accord) $err = 'Cochez l’accord de l’adhérent avant d’afficher ce témoignage.';
    if ($err) $edit = $e;
    elseif ($i) { db()->prepare('UPDATE temoignages SET nom=?, fonction=?, entreprise=?, secteur=?, ville=?, texte=?, accord=?, actif=? WHERE id=?')->execute([$nom, $fonc, $ent, $sect, $ville, $texte, $accord, $actif, $i]); $msg = 'Témoignage enregistré.'; }
    else { db()->prepare('INSERT INTO temoignages (nom, fonction, entreprise, secteur, ville, texte, accord, actif) VALUES (?,?,?,?,?,?,?,?)')->execute([$nom, $fonc, $ent, $sect, $ville, $texte, $accord, $actif]); $msg = 'Témoignage ajouté.'; }
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM temoignages WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$e = $edit ?: ['id' => 0, 'nom' => '', 'entreprise' => '', 'fonction' => '', 'secteur' => '', 'ville' => '', 'texte' => '', 'accord' => 0, 'actif' => 0];
$rows = db()->query('SELECT * FROM temoignages ORDER BY id DESC LIMIT 200')->fetchAll(PDO::FETCH_ASSOC);
$titre = 'Témoignages – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <?php require __DIR__ . '/../inc/admin_nav.php'; ?>
  <h1>Gérer les témoignages</h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><div class="erreur" role="alert"><p><?= h($err) ?></p></div><?php endif; ?>
  <form method="post" class="form cadre">
    <h2><?= $e['id'] ? 'Modifier le témoignage' : 'Nouveau témoignage' ?></h2>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <label>Prénom et nom du dirigeant <input name="nom" value="<?= h($e['nom']) ?>" maxlength="120" required></label>
    <label>Entreprise (facultatif) <input name="entreprise" value="<?= h($e['entreprise']) ?>" maxlength="160"></label>
    <label>Fonction (ex. gérant, directrice générale) <input name="fonction" value="<?= h($e['fonction'] ?? '') ?>" maxlength="120"></label>
    <label>Secteur d’activité (ex. restauration, services) <input name="secteur" value="<?= h($e['secteur'] ?? '') ?>" maxlength="120"></label>
    <label>Ville (facultatif) <input name="ville" value="<?= h($e['ville']) ?>" maxlength="80"></label>
    <label>Témoignage <textarea name="texte" rows="5" maxlength="700" required><?= h($e['texte']) ?></textarea></label>
    <label class="coche"><input type="checkbox" name="accord" value="1" <?= $e['accord'] ? 'checked' : '' ?>> J’ai l’accord de l’adhérent pour publier ce témoignage et son nom</label>
    <label class="coche"><input type="checkbox" name="actif" value="1" <?= $e['actif'] ? 'checked' : '' ?>> Afficher sur le site</label>
    <div><button class="btn btn-bleu" type="submit">Enregistrer</button> <?php if ($e['id']): ?><a class="btn btn-clair-b" href="temoignages.php">Nouveau témoignage</a><?php endif; ?></div>
  </form>
  <h2 class="sous">Vos témoignages</h2>
  <?php if (!$rows): ?><p>Aucun témoignage pour le moment.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($r['nom']) ?></strong><?= $r['entreprise'] ? ' – ' . h($r['entreprise']) : '' ?><br><small><?= ($r['actif'] && $r['accord']) ? 'Affiché sur le site' : 'Masqué' ?><?= $r['accord'] ? '' : ', accord non confirmé' ?></small></div>
    <div class="actions"><a href="temoignages.php?id=<?= (int)$r['id'] ?>">Modifier</a>
      <form method="post" onsubmit="return confirm('Supprimer ce témoignage ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form></div>
  </div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
