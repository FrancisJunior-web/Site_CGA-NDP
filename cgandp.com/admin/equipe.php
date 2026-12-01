<?php
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/images.php';
exiger_admin();
$msg = ''; $err = ''; $edit = null; $dir = __DIR__ . '/../uploads/equipe';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
  $id = (int)($_POST['id'] ?? 0);
  if (isset($_POST['suppr'])) {
    $q = db()->prepare('SELECT photo FROM equipe WHERE id = ?'); $q->execute([$id]); if ($f = $q->fetchColumn()) @unlink($dir . '/' . basename($f));
    db()->prepare('DELETE FROM equipe WHERE id = ?')->execute([$id]); $msg = 'Membre supprimé.';
  } elseif (isset($_POST['enreg'])) {
    $nom = mb_substr(trim($_POST['nom'] ?? ''), 0, 120); $role = mb_substr(trim($_POST['role'] ?? ''), 0, 200); $desc = mb_substr(trim($_POST['description'] ?? ''), 0, 500);
    $ordre = (int)($_POST['ordre'] ?? 0); $actif = isset($_POST['actif']) ? 1 : 0;
    $e = ['id' => $id, 'nom' => $nom, 'role' => $role, 'description' => $desc, 'ordre' => $ordre, 'actif' => $actif, 'photo' => null];
    if ($nom === '' || $role === '') $err = 'Le nom et la fonction sont obligatoires.';
    else {
      $old = null; if ($id) { $q = db()->prepare('SELECT photo FROM equipe WHERE id = ?'); $q->execute([$id]); $old = $q->fetchColumn() ?: null; }
      $photo = $old; $up = $_FILES['photo'] ?? null;
      if ($up && $up['error'] !== UPLOAD_ERR_NO_FILE) {
        $nouv = enregistrer_image($up, 'm' . ($id ?: 'new'), $dir, 800);
        if ($nouv) { if ($old) @unlink($dir . '/' . basename($old)); $photo = $nouv; }
        else $err = 'Photo refusée. Utilisez un fichier JPG, PNG ou WebP de 10 Mo maximum.';
      } elseif (isset($_POST['retirer_photo']) && $old) { @unlink($dir . '/' . basename($old)); $photo = null; }
      if (!$err) {
        if ($id) db()->prepare('UPDATE equipe SET nom=?, role=?, description=?, photo=?, ordre=?, actif=? WHERE id=?')->execute([$nom, $role, $desc, $photo, $ordre, $actif, $id]);
        else db()->prepare('INSERT INTO equipe (nom, role, description, photo, ordre, actif) VALUES (?,?,?,?,?,?)')->execute([$nom, $role, $desc, $photo, $ordre, $actif]);
        $msg = 'Membre enregistré.';
      }
    }
    if ($err) $edit = $e;
  }
}
if (!$edit && !empty($_GET['id'])) { $q = db()->prepare('SELECT * FROM equipe WHERE id = ?'); $q->execute([(int)$_GET['id']]); $edit = $q->fetch(PDO::FETCH_ASSOC) ?: null; }
$e = $edit ?: ['id' => 0, 'nom' => '', 'role' => '', 'description' => '', 'photo' => null, 'ordre' => 100, 'actif' => 1];
$rows = db()->query('SELECT * FROM equipe ORDER BY ordre, id')->fetchAll(PDO::FETCH_ASSOC);
$titre = 'Équipe – Administration'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
  <?php require __DIR__ . '/../inc/admin_nav.php'; ?>
  <h1>Gérer l’équipe dirigeante</h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if ($err): ?><div class="erreur" role="alert"><p><?= h($err) ?></p></div><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form cadre">
    <h2><?= $e['id'] ? 'Modifier le membre' : 'Nouveau membre' ?></h2>
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="enreg" value="1"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
    <label>Prénom et nom <input name="nom" value="<?= h($e['nom']) ?>" maxlength="120" required></label>
    <label>Fonction (ex. Directrice exécutive) <input name="role" value="<?= h($e['role']) ?>" maxlength="200" required></label>
    <label>Présentation (ses responsabilités) <textarea name="description" rows="3" maxlength="500"><?= h($e['description']) ?></textarea></label>
    <label>Ordre d’affichage (le plus petit en premier) <input type="number" name="ordre" value="<?= (int)$e['ordre'] ?>"></label>
    <?php if (!empty($e['photo'])): ?><div class="vignettes"><figure><img src="../uploads/equipe/<?= h($e['photo']) ?>" alt=""></figure></div>
    <label class="coche"><input type="checkbox" name="retirer_photo" value="1"> Retirer la photo actuelle</label><?php endif; ?>
    <label>Photo (facultatif, JPG, PNG ou WebP, carrée de préférence) <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <label class="coche"><input type="checkbox" name="actif" value="1" <?= $e['actif'] ? 'checked' : '' ?>> Afficher sur le site</label>
    <div><button class="btn btn-bleu" type="submit">Enregistrer</button> <?php if ($e['id']): ?><a class="btn btn-clair-b" href="equipe.php">Nouveau membre</a><?php endif; ?></div>
  </form>
  <h2 class="sous">Vos membres</h2>
  <?php foreach ($rows as $r): ?>
  <div class="cadre ligne-art">
    <div><strong><?= h($r['nom']) ?></strong><br><small><?= h($r['role']) ?><?= $r['actif'] ? '' : ' · masqué' ?></small></div>
    <div class="actions"><a href="equipe.php?id=<?= (int)$r['id'] ?>">Modifier</a>
      <form method="post" onsubmit="return confirm('Supprimer ce membre ?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="lien" name="suppr" value="1" type="submit">Supprimer</button></form></div>
  </div>
  <?php endforeach; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
