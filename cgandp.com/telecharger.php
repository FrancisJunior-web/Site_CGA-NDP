<?php
require __DIR__ . '/inc/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php#ressource'); exit; }
if (($_POST['site'] ?? '') !== '') { header('Location: index.php'); exit; }
$err = [];
$nom = mb_substr(trim($_POST['nom'] ?? ''), 0, 160); $wa = mb_substr(trim($_POST['whatsapp'] ?? ''), 0, 40); $mail = mb_substr(trim($_POST['email'] ?? ''), 0, 160);
$src = in_array($_POST['source'] ?? '', ['accueil', 'echeances', 'blog'], true) ? $_POST['source'] : 'accueil';
if (!csrf_ok()) $err[] = 'La session a expiré. Retournez à l’accueil et réessayez.';
if ($nom === '') $err[] = 'Indiquez votre nom ou celui de votre entreprise.';
if (!preg_match('/^[0-9 +().-]{8,20}$/', $wa)) $err[] = 'Indiquez un numéro WhatsApp valide.';
if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) $err[] = 'Cette adresse e-mail n’est pas valide.';
if (!$err) {
  try {
    db()->prepare('INSERT INTO leads_telechargements (nom, whatsapp, email, source) VALUES (?,?,?,?)')->execute([$nom, $wa, $mail ?: null, $src]);
    envoyer(mail_cga(), 'Nouveau téléchargement – ' . $nom, "Nom : $nom\nWhatsApp : $wa\nE-mail : $mail\nSource : $src", $mail);
  } catch (Throwable $e) { /* ne jamais bloquer le visiteur */ }
  $doc = (array)site('document'); $pdf = __DIR__ . '/' . ltrim(str_replace('..', '', (string)($doc['fichier'] ?? '')), '/');
  if (($doc['fichier'] ?? '') !== '' && is_file($pdf)) {
    $ct = function_exists('mime_content_type') ? (mime_content_type($pdf) ?: 'application/octet-stream') : 'application/pdf';
    header('Content-Type: ' . $ct); header('Content-Disposition: attachment; filename="' . (($doc['nom'] ?? '') !== '' ? preg_replace('/[^A-Za-z0-9._-]/', '-', $doc['nom']) : basename($pdf)) . '"'); header('Content-Length: ' . filesize($pdf));
    readfile($pdf); exit;
  }
  header('Location: https://wa.me/' . preg_replace('/[^0-9]/', '', (string)site('whatsapp')) . '?text=' . rawurlencode(trim(($doc['message_whatsapp'] ?? '') . ' Nom : ' . $nom)));
  exit;
}
$titre = 'Télécharger – CGA NDP'; require __DIR__ . '/inc/header.php';
?>
<?= entete_page('Téléchargement', [['Téléchargement', null]]) ?>
<section class="bloc"><div class="wrap etroit">
  <div class="erreur" role="alert"><?php foreach ($err as $m): ?><p><?= h($m) ?></p><?php endforeach; ?></div>
  <p><a class="btn btn-bleu" href="index.php#ressource">Retour</a></p>
</div></section>
<?php require __DIR__ . '/inc/footer.php'; ?>
