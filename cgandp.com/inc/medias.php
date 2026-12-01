<?php
/* Médiathèque : dépôt et contrôle des fichiers (images, vidéos, documents). */
require_once __DIR__ . '/images.php';

const MEDIAS_DIR = __DIR__ . '/../uploads/medias';
const MEDIAS_TYPES = [
  'image/jpeg' => ['image', 'jpg'], 'image/png' => ['image', 'png'], 'image/webp' => ['image', 'webp'], 'image/gif' => ['image', 'gif'],
  'video/mp4' => ['video', 'mp4'], 'video/webm' => ['video', 'webm'], 'video/ogg' => ['video', 'ogv'], 'video/quicktime' => ['video', 'mov'],
  'application/pdf' => ['document', 'pdf'],
  'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['document', 'docx'],
  'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['document', 'xlsx'],
  'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['document', 'pptx'],
  'application/msword' => ['document', 'doc'], 'application/vnd.ms-excel' => ['document', 'xls'],
];

function taille_lisible(int $o): string {
  if ($o >= 1048576) return number_format($o / 1048576, 1, ',', ' ') . ' Mo';
  return max(1, (int)round($o / 1024)) . ' Ko';
}
function limite_envoi(): int {
  $c = function ($v) { $v = trim((string)$v); $n = (int)$v; $u = strtolower(substr($v, -1)); return $u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n)); };
  return min($c(ini_get('upload_max_filesize')), $c(ini_get('post_max_size')));
}
function erreur_envoi(int $code): string {
  switch ($code) {
    case UPLOAD_ERR_INI_SIZE: case UPLOAD_ERR_FORM_SIZE: return 'fichier trop lourd pour l’hébergement (limite : ' . taille_lisible(limite_envoi()) . ')';
    case UPLOAD_ERR_PARTIAL: return 'envoi interrompu, réessayez';
    case UPLOAD_ERR_NO_FILE: return 'aucun fichier';
    default: return 'erreur du serveur (code ' . $code . ')';
  }
}

/** Enregistre un fichier envoyé. Renvoie [ligne medias] ou une chaîne d'erreur. */
function enregistrer_media(array $f) {
  if ($f['error'] !== UPLOAD_ERR_OK) return erreur_envoi((int)$f['error']);
  if (!is_uploaded_file($f['tmp_name'])) return 'fichier non reçu';
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if (!isset(MEDIAS_TYPES[$mime])) return 'format non accepté (' . $mime . '). Formats acceptés : JPG, PNG, WebP, GIF, MP4, WebM, MOV, PDF, Word, Excel, PowerPoint';
  [$type, $ext] = MEDIAS_TYPES[$mime];
  if (!is_dir(MEDIAS_DIR)) @mkdir(MEDIAS_DIR, 0755, true);
  $nomBase = preg_replace('/\.[^.]+$/', '', (string)$f['name']);
  $prefixe = substr(slugifier($nomBase), 0, 50) ?: 'fichier';
  $larg = $haut = null;
  if ($type === 'image' && $ext !== 'gif') {
    $nom = enregistrer_image($f, $prefixe, MEDIAS_DIR, 1920);
    if (!$nom) return 'image illisible';
  } else {
    $nom = $prefixe . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    $ok = move_uploaded_file($f['tmp_name'], MEDIAS_DIR . '/' . $nom);
    if (!$ok) return 'impossible d’écrire le fichier (vérifiez les droits du dossier uploads)';
  }
  $chemin = MEDIAS_DIR . '/' . $nom;
  if ($type === 'image' && ($i = @getimagesize($chemin))) { $larg = $i[0]; $haut = $i[1]; }
  $alt = mb_substr(trim(preg_replace('/[-_]+/', ' ', $nomBase)), 0, 250);
  db()->prepare('INSERT INTO medias (fichier, type, nom, alt, taille, largeur, hauteur) VALUES (?,?,?,?,?,?,?)')
    ->execute(['uploads/medias/' . $nom, $type, mb_substr((string)$f['name'], 0, 200), $alt, (int)filesize($chemin), $larg, $haut]);
  $id = (int)db()->lastInsertId();
  return ['id' => $id, 'fichier' => 'uploads/medias/' . $nom, 'type' => $type, 'nom' => $f['name'], 'alt' => $alt, 'taille' => (int)filesize($chemin), 'largeur' => $larg, 'hauteur' => $haut];
}

/** Envois multiples (champ fichiers[]). */
function enregistrer_medias(array $fs): array {
  $ok = []; $err = [];
  if (!isset($fs['name'])) return [$ok, $err];
  $n = is_array($fs['name']) ? count($fs['name']) : 1;
  for ($i = 0; $i < $n; $i++) {
    $f = is_array($fs['name']) ? ['name' => $fs['name'][$i], 'type' => $fs['type'][$i], 'tmp_name' => $fs['tmp_name'][$i], 'error' => $fs['error'][$i], 'size' => $fs['size'][$i]] : $fs;
    if ($f['error'] === UPLOAD_ERR_NO_FILE) continue;
    $r = enregistrer_media($f);
    if (is_array($r)) $ok[] = $r; else $err[] = $f['name'] . ' : ' . $r;
  }
  return [$ok, $err];
}

/** Où un fichier est-il utilisé ? (pour prévenir avant suppression) */
function media_utilisations(string $fichier): array {
  $o = []; $l = '%' . basename($fichier) . '%';
  $req = [
    "SELECT p.titre_menu AS t FROM blocs b JOIN pages p ON p.id = b.page_id WHERE b.contenu LIKE ? OR b.options LIKE ?" => 'Page « %s »',
    "SELECT titre AS t FROM services WHERE contenu LIKE ? OR image LIKE ? OR options LIKE ?" => 'Service « %s »',
    "SELECT titre AS t FROM articles WHERE contenu LIKE ? OR image LIKE ?" => 'Actualité « %s »',
    "SELECT cle AS t FROM parametres WHERE valeur LIKE ?" => 'Réglage « %s »',
  ];
  foreach ($req as $sql => $lib) {
    $q = db()->prepare($sql); $q->execute(array_fill(0, substr_count($sql, '?'), $l));
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $t) $o[] = sprintf($lib, $t);
  }
  return array_values(array_unique($o));
}
