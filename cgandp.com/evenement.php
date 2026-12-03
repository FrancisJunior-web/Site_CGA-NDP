<?php
require __DIR__ . '/inc/bootstrap.php';
$e = null;
try { $q = db()->prepare('SELECT * FROM evenements WHERE id = ? AND actif = 1'); $q->execute([(int)($_GET['id'] ?? 0)]); $e = $q->fetch(PDO::FETCH_ASSOC); } catch (Throwable $x) { header('Location: sensibilisation.php'); exit; }
if (!$e) page_introuvable();
$passe = $e['date_evt'] < date('Y-m-d');
$q = db()->prepare('SELECT fichier FROM evenement_photos WHERE evenement_id = ? ORDER BY id'); $q->execute([$e['id']]); $photos = $q->fetchAll(PDO::FETCH_COLUMN);
$v = ['nom' => '', 'entreprise' => '', 'telephone' => '', 'email' => '', 'nb' => '1']; $err = []; $ok = false; $deja = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$passe && $e['inscription']) {
  foreach ($v as $k => $_) $v[$k] = mb_substr(trim($_POST[$k] ?? ''), 0, 160);
  if (!csrf_ok()) $err[] = 'La session a expiré. Rechargez la page et réessayez.';
  elseif (($_POST['site'] ?? '') !== '') $ok = true;
  else {
    $nb = (int)$v['nb'];
    if ($v['nom'] === '') $err[] = 'Indiquez votre nom.';
    if (!preg_match('/^[0-9 +().-]{8,20}$/', $v['telephone'])) $err[] = 'Indiquez un numéro de téléphone valide.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Cette adresse e-mail n’est pas valide.';
    if ($nb < 1 || $nb > 10) $err[] = 'Indiquez un nombre de personnes entre 1 et 10.';
    if (!$err) {
      try {
        $q = db()->prepare('SELECT COALESCE(SUM(nb), 0) FROM inscriptions WHERE evenement_id = ?'); $q->execute([$e['id']]); $pris = (int)$q->fetchColumn();
        $q = db()->prepare('SELECT COUNT(*) FROM inscriptions WHERE evenement_id = ? AND telephone = ?'); $q->execute([$e['id'], $v['telephone']]);
        if ($q->fetchColumn() > 0) { $ok = true; $deja = true; }
        elseif ($e['places'] && $pris + $nb > (int)$e['places']) $err[] = 'Il ne reste pas assez de places pour ce séminaire.';
        else {
          db()->prepare('INSERT INTO inscriptions (evenement_id, nom, entreprise, telephone, email, nb) VALUES (?,?,?,?,?,?)')->execute([$e['id'], $v['nom'], $v['entreprise'] ?: null, $v['telephone'], $v['email'] ?: null, $nb]);
          envoyer(mail_cga(), 'Nouvelle inscription – ' . $e['titre'], "Événement : {$e['titre']}\nNom : {$v['nom']}\nEntreprise : {$v['entreprise']}\nTéléphone : {$v['telephone']}\nE-mail : {$v['email']}\nPersonnes : $nb", $v['email']);
          $ok = true;
        }
      } catch (Throwable $x) { $err[] = 'Le service est momentanément indisponible. Appelez-nous : +237 693 280 566.'; }
    }
  }
}
$titre = $e['titre'] . ' – CGA NDP';
$description = resume_court((string)$e['description']) ?: resume_court($e['titre'] . ' – ' . $e['type'] . ($e['lieu'] ? ' à ' . $e['lieu'] : '') . ', ' . date_longue(new DateTimeImmutable($e['date_evt'])) . '.');
if ($photos) $ogImage = url_site() . '/uploads/evenements/' . $photos[0];
require __DIR__ . '/inc/header.php';
$meta = '<ul class="meta-chips"><li><span class="pastille' . ($passe ? '' : ' pastille-or') . '">' . ($passe ? 'Terminé' : 'À venir') . '</span></li>'
  . '<li>' . ico('calendrier') . h(date_longue(new DateTimeImmutable($e['date_evt']))) . '</li>'
  . ($e['lieu'] ? '<li>' . ico('pin') . h($e['lieu']) . '</li>' : '')
  . (($passe && $e['participants']) ? '<li>' . ico('equipe') . (int)$e['participants'] . ' participants</li>' : '') . '</ul>';
echo entete_page($e['titre'], [['Sensibilisation', 'sensibilisation.php'], [$e['titre'], null]], '<p>' . h($e['type'] . ($e['lieu'] ? ' à ' . $e['lieu'] : '')) . '</p>', '', $meta);
?>
<section class="bloc"><div class="wrap<?= (!$passe && $e['inscription']) ? ' detail' : ' etroit' ?>">
  <div class="detail-corps">
    <?php if ($e['description']): ?><div class="corps"><p><?= nl2br(h($e['description'])) ?></p></div><?php endif; ?>
    <?php if ($photos): ?><div class="galerie"><?php foreach ($photos as $f): ?><a href="uploads/evenements/<?= h($f) ?>" target="_blank" rel="noopener"><img src="<?= h(miniature('uploads/evenements/' . $f, 720)) ?>" alt="Photo de <?= h($e['titre']) ?>" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
  </div>
  <?php if (!$passe && $e['inscription']): ?>
  <aside class="detail-aside"><div class="cadre aside-carte" id="inscription">
    <h2>S’inscrire</h2>
    <?php if ($ok): ?><p class="ok"><?= $deja ? 'Vous êtes déjà inscrit avec ce numéro.' : 'Votre inscription est enregistrée. Nous vous contacterons si besoin.' ?></p>
    <?php else: ?>
    <?php if ($err): ?><div class="erreur" role="alert"><?php foreach ($err as $m): ?><p><?= h($m) ?></p><?php endforeach; ?></div><?php endif; ?>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
      <div class="piege" aria-hidden="true"><label>Ne pas remplir <input name="site" tabindex="-1" autocomplete="off"></label></div>
      <label>Nom et prénom <input name="nom" value="<?= h($v['nom']) ?>" required autocomplete="name"></label>
      <label>Entreprise <input name="entreprise" value="<?= h($v['entreprise']) ?>" autocomplete="organization"></label>
      <label>Téléphone <input name="telephone" type="tel" value="<?= h($v['telephone']) ?>" required autocomplete="tel"></label>
      <label>E-mail (facultatif) <input name="email" type="email" value="<?= h($v['email']) ?>" autocomplete="email"></label>
      <label>Nombre de personnes <input name="nb" type="number" min="1" max="10" value="<?= h($v['nb']) ?>"></label>
      <button class="btn btn-rouge" type="submit">Je m’inscris</button>
    </form>
    <?php endif; ?>
  </div></aside>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/inc/footer.php'; ?>
