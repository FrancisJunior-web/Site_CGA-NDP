<?php
require __DIR__ . '/../config.php';
date_default_timezone_set('Africa/Douala');
mb_internal_encoding('UTF-8');
const SCHEMA_VERSION = 2;
if (session_status() === PHP_SESSION_NONE) {
  $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
  session_name('cgandp');
  session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
  session_start();
}
// Compatibilité : valeurs de départ si config.php ne les définit pas
defined('MAIL_CGA') || define('MAIL_CGA', 'contact@cgandp.com');
defined('WHATSAPP') || define('WHATSAPP', '');
defined('ADMIN_USER') || define('ADMIN_USER', 'admin');

function db(): PDO {
  static $p;
  if (!$p) {
    $p = function_exists('cga_pdo_test') ? cga_pdo_test()
      : new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    try { $v = (int)$p->query("SELECT valeur FROM parametres WHERE cle = 'schema_version'")->fetchColumn(); } catch (Throwable $e) { $v = 0; }
    if ($v < SCHEMA_VERSION) { require_once __DIR__ . '/schema.php'; installer_schema($p); }
  }
  return $p;
}
require __DIR__ . '/reglages.php';
require __DIR__ . '/propre.php';
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok(): bool { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }
function envoyer(string $to, string $sujet, string $texte, ?string $replyTo = null): bool {
  $de = filter_var(site('email'), FILTER_VALIDATE_EMAIL) ? site('email') : MAIL_CGA;
  $en = "From: CGA NDP <" . $de . ">\r\nContent-Type: text/plain; charset=UTF-8";
  if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $en .= "\r\nReply-To: $replyTo";
  return @mail($to, '=?UTF-8?B?' . base64_encode($sujet) . '?=', $texte, $en);
}

function slugifier(string $s): string {
  $s = strtr(mb_strtolower($s, 'UTF-8'), ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe','æ'=>'ae','’'=>' ']);
  $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
  return mb_substr($s !== '' ? $s : 'article', 0, 200);
}
// Mise en forme simple et sûre : paragraphes séparés par une ligne vide, "## Titre", listes avec "- "
function rendre(string $t): string {
  $out = '';
  foreach (preg_split('/\R{2,}/', trim($t)) as $bloc) {
    $l = preg_split('/\R/', trim($bloc));
    if ($l && strpos($l[0], '## ') === 0) { $out .= '<h2>' . h(substr($l[0], 3)) . '</h2>'; array_shift($l); }
    if (!$l) continue;
    if (strpos($l[0], '- ') === 0) { $out .= '<ul>'; foreach ($l as $x) $out .= '<li>' . h(preg_replace('/^- /', '', $x)) . '</li>'; $out .= '</ul>'; }
    else $out .= '<p>' . implode('<br>', array_map('h', $l)) . '</p>';
  }
  return $out;
}
function date_fr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }

const MOIS = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
const MOIS_COURT = ['janv.','févr.','mars','avr.','mai','juin','juil.','août','sept.','oct.','nov.','déc.'];
const JOURS = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
const CATEGORIES_ECH = ['Fiscal', 'Social (CNPS)', 'Comptable', 'Autre'];
function date_longue(DateTimeInterface $d): string { return JOURS[(int)$d->format('w')] . ' ' . $d->format('j') . ' ' . MOIS[(int)$d->format('n') - 1] . ' ' . $d->format('Y'); }
function occurrences(array $e, DateTimeImmutable $debut, DateTimeImmutable $fin): array {
  $res = [];
  if ($e['type'] === 'ponctuelle' && $e['date_ref']) {
    $d = new DateTimeImmutable($e['date_ref']); if ($d >= $debut && $d <= $fin) $res[] = $d;
  } elseif ($e['type'] === 'annuelle' && $e['date_ref']) {
    $m = (int)substr($e['date_ref'], 5, 2); $j = (int)substr($e['date_ref'], 8, 2); $a = (int)$debut->format('Y');
    foreach ([$a, $a + 1] as $y) { if (!checkdate($m, $j, $y)) continue; $d = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $y, $m, $j)); if ($d >= $debut && $d <= $fin) $res[] = $d; }
  } elseif ($e['type'] === 'mensuelle' && $e['jour']) {
    $c = $debut->modify('first day of this month');
    while ($c <= $fin) {
      $j = min((int)$e['jour'], (int)$c->format('t')); $d = $c->setDate((int)$c->format('Y'), (int)$c->format('n'), $j);
      if ($d >= $debut && $d <= $fin) $res[] = $d;
      $c = $c->modify('first day of next month');
    }
  }
  return $res;
}
function echeances_a_venir(int $jours = 75): array {
  $debut = new DateTimeImmutable('today'); $fin = $debut->modify("+$jours days"); $out = [];
  foreach (db()->query('SELECT * FROM echeances WHERE actif = 1')->fetchAll(PDO::FETCH_ASSOC) as $e)
    foreach (occurrences($e, $debut, $fin) as $d) $out[] = ['date' => $d] + $e;
  usort($out, fn($a, $b) => [$a['date'], $a['titre']] <=> [$b['date'], $b['titre']]);
  return $out;
}
function ech_item(array $x): string {
  $d = $x['date']; $n = (new DateTimeImmutable('today'))->diff($d)->days;
  $delai = $n === 0 ? 'Aujourd’hui' : ($n === 1 ? 'Demain' : 'Dans ' . $n . ' jours');
  $proche = $n <= 7;
  return '<li data-cat="' . h($x['categorie']) . '"' . ($proche ? ' class="proche"' : '') . '><div class="jour"><b>' . h($d->format('j')) . '</b><span>' . h(MOIS_COURT[(int)$d->format('n') - 1]) . '</span></div>'
    . '<div class="ech-corps"><div class="ech-tete"><strong>' . h($x['titre']) . '</strong> <span class="cat cat-' . h(slugifier((string)$x['categorie'])) . '">' . h($x['categorie']) . '</span></div><small>' . h(date_longue($d)) . '</small>'
    . ($x['description'] ? '<p>' . h($x['description']) . '</p>' : '') . '</div><div class="delai' . ($proche ? ' delai-proche' : '') . '">' . ($proche ? ico('alerte') : ico('horloge')) . '<span>' . h($delai) . '</span></div></li>';
}

function temoignages_actifs(int $limite = 50): array {
  return db()->query('SELECT nom, fonction, entreprise, secteur, ville, texte FROM temoignages WHERE actif = 1 AND accord = 1 ORDER BY id DESC LIMIT ' . (int)$limite)->fetchAll(PDO::FETCH_ASSOC);
}
function temoignage_carte(array $t): string {
  $qui = array_filter([$t['entreprise'] ?? '', $t['secteur'] ?? '', $t['ville'] ?? '']);
  $ini = implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(array_values(array_filter(explode(' ', (string)$t['nom']))), 0, 2)));
  return '<figure class="temoin">' . ico('quote', 'ico temoin-quote') . '<blockquote>' . nl2br(h($t['texte'])) . '</blockquote><figcaption><span class="temoin-ini" aria-hidden="true">' . h(mb_strtoupper($ini)) . '</span><span class="temoin-qui"><strong>' . h($t['nom']) . '</strong>'
    . (!empty($t['fonction']) ? '<span>' . h($t['fonction']) . '</span>' : '')
    . ($qui ? '<span>' . h(implode(', ', $qui)) . '</span>' : '') . '</span></figcaption></figure>';
}

const TYPES_EVT = ['Séminaire', 'Descente de sensibilisation'];
function evenements(string $quand, int $limite = 50): array {
  $avenir = $quand === 'avenir';
  $q = db()->prepare('SELECT e.*, (SELECT fichier FROM evenement_photos p WHERE p.evenement_id = e.id ORDER BY p.id LIMIT 1) AS photo FROM evenements e WHERE e.actif = 1 AND e.date_evt ' . ($avenir ? '>=' : '<') . ' ? ORDER BY e.date_evt ' . ($avenir ? 'ASC' : 'DESC') . ' LIMIT ' . (int)$limite);
  $q->execute([date('Y-m-d')]);
  return $q->fetchAll(PDO::FETCH_ASSOC);
}
function bilan_terrain(): array {
  $q = db()->prepare('SELECT COUNT(*) AS actions, COALESCE(SUM(participants), 0) AS personnes FROM evenements WHERE actif = 1 AND date_evt < ?');
  $q->execute([date('Y-m-d')]); return $q->fetch(PDO::FETCH_ASSOC);
}
function evt_carte(array $e): string {
  $passe = $e['date_evt'] < date('Y-m-d');
  $img = !empty($e['photo']) ? '<span class="evt-media"><img src="' . h(miniature('uploads/evenements/' . $e['photo'], 720)) . '" alt="" loading="lazy" width="720" height="540"></span>' : '';
  return '<a class="evt ' . ($passe ? 'evt-passe' : 'evt-avenir') . '" href="evenement.php?id=' . (int)$e['id'] . '">' . $img . '<div class="corps-evt"><span class="pastille' . ($passe ? '' : ' pastille-or') . '">' . ($passe ? 'Terminé' : 'À venir') . '</span><time datetime="' . h($e['date_evt']) . '">' . h(date_longue(new DateTimeImmutable($e['date_evt']))) . '</time><b>' . h($e['titre']) . '</b>'
    . '<span>' . h($e['type'] . ($e['lieu'] ? ' à ' . $e['lieu'] : '')) . '</span>'
    . ($passe && $e['participants'] ? '<span class="evt-part">' . ico('equipe') . (int)$e['participants'] . ' participants</span>' : '')
    . (!$passe && $e['inscription'] ? '<span class="insc">Inscription ouverte</span>' : '') . '</div></a>';
}
function bilan_html(array $bi): string {
  if ((int)$bi['actions'] < 1) return '';
  return '<div class="bilan"><div><b>' . (int)$bi['actions'] . '</b><span>actions menées</span></div>'
    . ((int)$bi['personnes'] > 0 ? '<div><b>' . number_format((int)$bi['personnes'], 0, ',', ' ') . '</b><span>personnes sensibilisées</span></div>' : '') . '</div>';
}

function tel_href(string $t): string { return 'tel:' . preg_replace('/[^0-9+]/', '', $t); }
function mail_cga(): string { $m = (string)site('email'); return filter_var($m, FILTER_VALIDATE_EMAIL) ? $m : MAIL_CGA; }
function cotisation_min(): string { return number_format((float)site('cotisation_min'), 0, ',', ' '); }
require __DIR__ . '/visuels.php';
require __DIR__ . '/blocs.php';
