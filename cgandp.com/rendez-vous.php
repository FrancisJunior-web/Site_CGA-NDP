<?php
require __DIR__ . '/inc/bootstrap.php';
$motifs = array_values(array_filter((array)site('motifs_rdv'), 'strlen')) ?: ['Autre demande'];
$ag = agences();
$v = ['nom' => '', 'entreprise' => '', 'telephone' => '', 'email' => '', 'agence' => (string)array_key_first($ag), 'motif' => $motifs[0], 'date_souhaitee' => '', 'message' => ''];
$err = []; $ok = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($v as $k => $_) $v[$k] = mb_substr(trim($_POST[$k] ?? ''), 0, $k === 'message' ? 1000 : 160);
  if (!csrf_ok()) $err[] = 'La session a expiré. Rechargez la page et réessayez.';
  elseif (($_POST['site'] ?? '') !== '') $ok = true; // anti-spam : champ caché rempli par un robot
  else {
    if ($v['nom'] === '') $err[] = 'Indiquez votre nom.';
    if (!preg_match('/^[0-9 +().-]{8,20}$/', $v['telephone'])) $err[] = 'Indiquez un numéro de téléphone valide.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Cette adresse e-mail n’est pas valide.';
    if (!isset($ag[$v['agence']])) $err[] = 'Choisissez une agence.';
    if (!in_array($v['motif'], $motifs, true)) $err[] = 'Choisissez un motif.';
    if ($v['date_souhaitee'] !== '') {
      $d = DateTime::createFromFormat('Y-m-d', $v['date_souhaitee']);
      if (!$d || $d->format('Y-m-d') !== $v['date_souhaitee'] || $d < new DateTime('today')) $err[] = 'Choisissez une date à venir.';
    }
    if (!$err) {
      try {
        db()->prepare('INSERT INTO rendez_vous (nom, entreprise, telephone, email, agence, motif, date_souhaitee, message) VALUES (?,?,?,?,?,?,?,?)')
          ->execute([$v['nom'], $v['entreprise'], $v['telephone'], $v['email'] ?: null, $v['agence'], $v['motif'], $v['date_souhaitee'] ?: null, $v['message']]);
        envoyer(mail_cga(), 'Nouvelle demande de rendez-vous – ' . $v['nom'],
          "Nom : {$v['nom']}\nEntreprise : {$v['entreprise']}\nTéléphone : {$v['telephone']}\nE-mail : {$v['email']}\nAgence : {$v['agence']}\nMotif : {$v['motif']}\nDate souhaitée : {$v['date_souhaitee']}\n\n{$v['message']}", $v['email']);
        $ok = true;
      } catch (Throwable $e) {
        $tel = ($ag ? (array_values($ag)[0]['tels'][0] ?? '') : '');
        $err[] = 'Le service est momentanément indisponible.' . ($tel ? ' Appelez-nous directement : ' . $tel . '.' : '');
      }
    }
  }
}
$pg = preparer_page('rendez-vous', 'Demander un rendez-vous – CGA NDP', $titre, $description);
require __DIR__ . '/inc/header.php';
if ($ok) {
  $mod = []; foreach ($pg ? blocs_de_page((int)$pg['id']) : [] as $b) { $o = options_bloc($b); if (($o['module'] ?? '') === 'formulaire_rdv') { $mod = $o; break; } }
  echo entete_page(($mod['titre_ok'] ?? '') ?: 'Demande envoyée', [['Rendez-vous', 'rendez-vous.php'], ['Demande envoyée', null]], '<p>' . h(($mod['texte_ok'] ?? '') ?: 'Merci. Nous examinons votre demande et nous vous contactons pour confirmer le rendez-vous.') . '</p>')
    . '<section class="bloc"><div class="wrap etroit"><p class="ok confirmation">' . ico('check-cercle') . 'Votre demande a bien été enregistrée.</p><p><a class="btn btn-bleu" href="index.php">Retour à l’accueil</a></p></div></section>';
} elseif ($pg) {
  echo afficher_blocs((int)$pg['id'], ['rdv' => ['v' => $v, 'err' => $err]]);
} else {
  echo entete_page('Demander un rendez-vous', [['Rendez-vous', null]]) . '<section class="bloc"><div class="wrap etroit"><div class="cadre rdv-form">' . formulaire_rdv_html(['v' => $v, 'err' => $err]) . '</div></div></section>';
}
require __DIR__ . '/inc/footer.php';
