<?php
require __DIR__ . '/../inc/admin.php';
if (isset($_GET['sortie'])) { $_SESSION = []; session_destroy(); header('Location: index.php'); exit; }
$erreur = ''; $msg = '';
if (isset($_POST['login'])) {
  if (connexion_bloquee()) $erreur = 'Trop d’essais incorrects. Réessayez dans 15 minutes.';
  elseif (csrf_ok() && hash_equals(ADMIN_USER, (string)($_POST['u'] ?? '')) && admin_mot_de_passe_ok((string)($_POST['p'] ?? ''))) {
    session_regenerate_id(true); $_SESSION['admin'] = true; $_SESSION['admin_vu'] = time(); $_SESSION['csrf'] = bin2hex(random_bytes(16)); header('Location: index.php'); exit;
  } else { noter_echec(); $erreur = 'Identifiant ou mot de passe incorrect.'; sleep(1); }
}
if (!empty($_SESSION['admin'])) exiger_admin();
$admin = !empty($_SESSION['admin']);
if (isset($_GET['expire'])) $erreur = 'Session fermée après deux heures d’inactivité. Reconnectez-vous.';
$labels = ['en_attente' => 'En attente', 'confirme' => 'Confirmé', 'refuse' => 'Refusé'];
if ($admin && isset($_POST['maj']) && csrf_ok()) {
  $id = (int)($_POST['id'] ?? 0); $st = $_POST['statut'] ?? ''; $cr = mb_substr(trim($_POST['creneau'] ?? ''), 0, 120);
  if (isset($labels[$st])) {
    $q = db()->prepare('SELECT * FROM rendez_vous WHERE id = ?'); $q->execute([$id]); $r = $q->fetch(PDO::FETCH_ASSOC);
    if ($r) {
      db()->prepare('UPDATE rendez_vous SET statut = ?, creneau = ? WHERE id = ?')->execute([$st, $cr ?: null, $id]);
      $tel = agences()[$r['agence']]['tels'][0] ?? '';
      if ($r['email'] && $st !== $r['statut'] && $st === 'confirme')
        envoyer($r['email'], 'Votre rendez-vous au CGA NDP est confirmé', "Bonjour {$r['nom']},\n\nVotre rendez-vous à l’agence de {$r['agence']} est confirmé : " . ($cr ?: 'nous vous appellerons pour fixer l’heure') . ".\n\nCordialement,\nCGA NDP\n$tel");
      if ($r['email'] && $st !== $r['statut'] && $st === 'refuse')
        envoyer($r['email'], 'Votre demande de rendez-vous au CGA NDP', "Bonjour {$r['nom']},\n\nNous ne pouvons pas retenir le créneau demandé. Appelez-nous pour convenir d’un autre moment : $tel.\n\nCordialement,\nCGA NDP");
      $msg = 'Demande mise à jour.';
    }
  }
}
$titre = 'Administration – CGA NDP'; $base = '../'; $sansFlottant = true;
require __DIR__ . '/../inc/header.php';
?>
<section class="bloc"><div class="wrap">
<?php if (!$admin): ?>
  <div class="etroit"><h1>Espace administration</h1>
  <?php if ($erreur): ?><div class="erreur" role="alert"><p><?= h($erreur) ?></p></div><?php endif; ?>
  <form method="post" class="form"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="login" value="1">
    <label>Identifiant <input name="u" required autocomplete="username"></label>
    <label>Mot de passe <input name="p" type="password" required autocomplete="current-password"></label>
    <button class="btn btn-bleu" type="submit">Se connecter</button></form></div>
<?php else:
  $rows = db()->query("SELECT * FROM rendez_vous ORDER BY statut = 'en_attente' DESC, id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); ?>
  <?php require __DIR__ . '/../inc/admin_nav.php';
  $nbAtt = (int)db()->query("SELECT COUNT(*) FROM rendez_vous WHERE statut = 'en_attente'")->fetchColumn(); ?>
  <div class="tableau-bord">
    <a href="pages.php"><b>Pages et rubriques</b>Textes, images et vidéos de toutes les pages, menu</a>
    <a href="services.php"><b>Services</b>Ajouter, rédiger et illustrer vos services</a>
    <a href="blog.php"><b>Actualités</b>Articles avec images et vidéos</a>
    <a href="medias.php"><b>Médiathèque</b>Toutes vos images, vidéos et documents</a>
    <a href="simulateur.php"><b>Simulateur IGS</b>Barème, abattement, droit de licence, textes</a>
    <a href="parametres.php"><b>Paramètres du site</b>Coordonnées, agences, logo, document offert</a>
  </div>
  <h1>Demandes de rendez-vous<?= $nbAtt ? ' <span class="etiquette rouge">' . $nbAtt . ' en attente</span>' : '' ?></h1>
  <?php if ($msg): ?><p class="ok"><?= h($msg) ?></p><?php endif; ?>
  <?php if (!$rows): ?><p>Aucune demande pour le moment. Les nouvelles demandes apparaissent ici.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <form method="post" class="cadre demande st-<?= h($r['statut']) ?>">
    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="maj" value="1"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
    <h3><?= h($r['nom']) ?><?= $r['entreprise'] ? ' – ' . h($r['entreprise']) : '' ?> <small><?= h($labels[$r['statut']]) ?></small></h3>
    <p><?= h($r['motif']) ?> · agence de <?= h($r['agence']) ?><?= $r['date_souhaitee'] ? ' · souhaité le ' . h(date('d/m/Y', strtotime($r['date_souhaitee']))) : '' ?></p>
    <p><a href="tel:<?= h(preg_replace('/\s+/', '', $r['telephone'])) ?>"><?= h($r['telephone']) ?></a><?= $r['email'] ? ' · <a href="mailto:' . h($r['email']) . '">' . h($r['email']) . '</a>' : '' ?></p>
    <?php if ($r['message']): ?><p><?= nl2br(h($r['message'])) ?></p><?php endif; ?>
    <div class="ligne">
      <label>Statut <select name="statut"><?php foreach ($labels as $k => $l): ?><option value="<?= $k ?>"<?= $r['statut'] === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
      <label>Créneau confirmé <input name="creneau" value="<?= h($r['creneau']) ?>" placeholder="ex. mardi 18 novembre à 10 h"></label>
      <button class="btn btn-bleu" type="submit">Enregistrer</button>
    </div>
  </form>
  <?php endforeach; ?>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/../inc/footer.php'; ?>
