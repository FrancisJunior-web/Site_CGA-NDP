<?php
/* Outils communs aux écrans d'administration. */
require_once __DIR__ . '/bootstrap.php';

function exiger_admin(): void {
  if (empty($_SESSION['admin'])) { header('Location: index.php'); exit; }
  // déconnexion automatique après 2 heures d'inactivité
  if (!empty($_SESSION['admin_vu']) && time() - $_SESSION['admin_vu'] > 7200) { $_SESSION = []; session_destroy(); header('Location: index.php?expire=1'); exit; }
  $_SESSION['admin_vu'] = time();
}

/** En-tête commun : $titrePage, et liste des scripts d'administration à charger. */
function admin_debut(string $titrePage, array $js = []): void {
  global $titre, $base, $sansFlottant, $admin_css, $admin_js;
  $titre = $titrePage . ' – Administration'; $base = '../'; $sansFlottant = true; $admin_css = true; $admin_js = $js;
  require __DIR__ . '/header.php';
  echo '<section class="bloc"><div class="wrap">';
  require __DIR__ . '/admin_nav.php';
}
function admin_fin(): void {
  global $base, $sansFlottant, $admin_js;
  echo '</div></section>';
  require __DIR__ . '/footer.php';
}
function messages(string $msg = '', string $err = ''): string {
  return ($msg ? '<p class="ok" role="status">' . h($msg) . '</p>' : '') . ($err ? '<div class="erreur" role="alert"><p>' . h($err) . '</p></div>' : '');
}
function champ_csrf(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }

/** Zone de texte enrichi (éditeur visuel). */
function champ_riche(string $nom, ?string $valeur, string $libelle, int $hauteur = 220, string $aide = ''): string {
  return '<div class="champ"><span class="lib">' . h($libelle) . '</span>' . ($aide ? '<small class="aide">' . h($aide) . '</small>' : '')
    . '<textarea name="' . h($nom) . '" class="editeur" data-hauteur="' . $hauteur . '" rows="8">' . h((string)$valeur) . '</textarea></div>';
}
/** Choix d'une image (ou d'une vidéo) dans la médiathèque. */
function champ_media(string $nom, ?string $valeur, string $libelle, string $type = 'image'): string {
  $v = (string)$valeur;
  return '<div class="champ champ-media" data-type="' . h($type) . '"><span class="lib">' . h($libelle) . '</span>'
    . '<input type="hidden" name="' . h($nom) . '" value="' . h($v) . '">'
    . '<div class="apercu-media">' . ($v ? '<img src="../' . h($v) . '" alt="">' : '<span>Aucune image</span>') . '</div>'
    . '<div class="actions-media"><button type="button" class="btn btn-clair-b btn-petit choisir">Choisir ou envoyer une image</button> <button type="button" class="lien retirer"' . ($v ? '' : ' hidden') . '>Retirer</button></div></div>';
}
/** Galerie : liste d'images de la médiathèque. */
function champ_galerie(string $nom, array $images, string $libelle): string {
  $h = '<div class="champ champ-galerie"><span class="lib">' . h($libelle) . '</span><input type="hidden" name="' . h($nom) . '" value="' . h(json_encode(array_values($images))) . '"><div class="vignettes-gal">';
  foreach ($images as $f) $h .= '<figure data-f="' . h($f) . '"><img src="../' . h($f) . '" alt=""><button type="button" class="lien retirer-img" aria-label="Retirer">Retirer</button></figure>';
  return $h . '</div><button type="button" class="btn btn-clair-b btn-petit ajouter-img">Ajouter des images</button></div>';
}
function champ_texte(string $nom, ?string $v, string $lib, int $max = 250, string $aide = '', bool $requis = false, string $type = 'text'): string {
  return '<label>' . h($lib) . ($aide ? ' <small class="aide">' . h($aide) . '</small>' : '') . '<input type="' . $type . '" name="' . h($nom) . '" value="' . h((string)$v) . '"' . ($type === 'text' ? ' maxlength="' . $max . '"' : '') . ($requis ? ' required' : '') . '></label>';
}
function champ_case(string $nom, $coche, string $lib): string {
  return '<label class="coche"><input type="checkbox" name="' . h($nom) . '" value="1"' . ($coche ? ' checked' : '') . '> ' . h($lib) . '</label>';
}
function champ_choix(string $nom, ?string $v, array $choix, string $lib): string {
  $h = '<label>' . h($lib) . ' <select name="' . h($nom) . '">';
  foreach ($choix as $k => $l) $h .= '<option value="' . h($k) . '"' . ((string)$v === (string)$k ? ' selected' : '') . '>' . h($l) . '</option>';
  return $h . '</select></label>';
}

/** Lecture des champs envoyés. */
function post_txt(string $k, int $max = 250, array $src = null): string { $src = $src ?? $_POST; return mb_substr(trim((string)($src[$k] ?? '')), 0, $max); }
function post_riche(string $k, array $src = null): string { $src = $src ?? $_POST; return html_propre((string)($src[$k] ?? '')); }
function post_media(string $k, array $src = null): string {
  $src = $src ?? $_POST; $v = trim((string)($src[$k] ?? ''));
  return preg_match('~^(uploads/(medias|equipe|evenements)/[A-Za-z0-9_.-]+|assets/[A-Za-z0-9_./-]+\.(jpg|jpeg|png|webp|gif))$~', $v) && strpos($v, '..') === false ? $v : '';
}
function post_galerie(string $k, array $src = null): array {
  $src = $src ?? $_POST; $l = json_decode((string)($src[$k] ?? '[]'), true); $o = [];
  foreach ((array)$l as $f) { $f = post_media('x', ['x' => $f]); if ($f) $o[] = $f; }
  return array_values(array_unique($o));
}
/** Lignes répétées (tableaux options[...][i][...]) remises en ordre. */
function lignes(array $l): array { return array_values(array_filter($l, 'is_array')); }

function slug_unique(string $table, string $base, int $saufId = 0): string {
  $base = slugifier($base); $s = $base; $n = 2;
  while (true) { $q = db()->prepare("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?"); $q->execute([$s, $saufId]); if (!$q->fetchColumn()) return $s; $s = $base . '-' . $n++; }
}

// ------------------------------------------------------------------ connexion
function admin_mot_de_passe_ok(string $p): bool {
  $a = reglage('admin');
  if (!empty($a['hash'])) return password_verify($p, (string)$a['hash']);
  return defined('ADMIN_PASS') && hash_equals((string)ADMIN_PASS, $p);
}
function ip_client(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '?'), 0, 64); }
/** 5 essais ratés en 15 minutes depuis la même adresse bloquent la connexion pendant 15 minutes. */
function connexion_bloquee(): bool {
  $q = db()->prepare('SELECT COUNT(*) FROM connexions_echouees WHERE ip = ? AND cree_le > ?'); $q->execute([ip_client(), date('Y-m-d H:i:s', time() - 900)]);
  return (int)$q->fetchColumn() >= 5;
}
function noter_echec(): void {
  db()->prepare('INSERT INTO connexions_echouees (ip, cree_le) VALUES (?, ?)')->execute([ip_client(), date('Y-m-d H:i:s')]);
  db()->prepare('DELETE FROM connexions_echouees WHERE cree_le < ?')->execute([date('Y-m-d H:i:s', time() - 86400)]);
}
