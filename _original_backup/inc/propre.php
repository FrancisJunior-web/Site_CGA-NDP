<?php
/*
 * Nettoyage du texte enrichi saisi dans l'administration.
 * Seules les balises et attributs listés ici sont conservés ; tout le reste est retiré
 * (scripts, styles, événements JavaScript, liens dangereux, iframes non autorisées).
 */

const HTML_BALISES = [
  'p' => ['class', 'style'], 'br' => [], 'hr' => [],
  'h2' => ['style'], 'h3' => ['style'], 'h4' => ['style'],
  'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'sub' => [], 'sup' => [],
  'ul' => ['class'], 'ol' => ['class'], 'li' => ['style'], 'blockquote' => [],
  'a' => ['href', 'target', 'class', 'title'],
  'figure' => ['class'], 'figcaption' => [], 'img' => ['src', 'alt', 'width', 'height', 'class'],
  'table' => ['class'], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['colspan', 'rowspan', 'style'], 'td' => ['colspan', 'rowspan', 'style'],
  'div' => ['class'], 'iframe' => ['src', 'title', 'allowfullscreen'], 'video' => ['src', 'poster', 'controls', 'preload'], 'source' => ['src', 'type'],
];
const HTML_A_SUPPRIMER = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'option', 'svg', 'math', 'noscript', 'template', 'head', 'meta', 'link', 'title', 'base', 'frame', 'frameset', 'applet', 'audio', 'canvas'];
const HTML_CLASSES = [
  'p' => ['note', 'intro', 'cotis', 'sous-titre', 'etiq', 'etiq-b'],
  'ul' => ['pts'], 'ol' => ['pts'],
  'a' => ['btn', 'btn-rouge', 'btn-bleu', 'btn-clair-b'],
  'figure' => ['img-gauche', 'img-droite', 'img-centre', 'img-large'], 'img' => ['img-gauche', 'img-droite', 'img-centre', 'img-large'],
  'div' => ['video'], 'table' => ['tableau'],
];

/** Adresse d'un lien : http(s), mailto, tel ou chemin relatif au site. */
function url_sure(string $u, bool $image = false): ?string {
  $u = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $u));
  if ($u === '' || strpos($u, '//') === 0) return null;
  if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $u, $m)) {
    $sch = strtolower($m[1]);
    $ok = $image ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
    return in_array($sch, $ok, true) ? $u : null;
  }
  return $u;
}

/** Adresse de vidéo YouTube, Vimeo, Facebook ou Dailymotion → adresse d'intégration autorisée, sinon null. */
function video_integration(string $u): ?string {
  $u = trim($u);
  if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/|youtube-nocookie\.com/embed/)([A-Za-z0-9_-]{6,20})~', $u, $m))
    return 'https://www.youtube-nocookie.com/embed/' . $m[1];
  if (preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{5,12})~', $u, $m)) return 'https://player.vimeo.com/video/' . $m[1];
  if (preg_match('~^https?://(?:www\.)?dailymotion\.com/(?:embed/)?video/([A-Za-z0-9]{5,12})~', $u, $m)) return 'https://www.dailymotion.com/embed/video/' . $m[1];
  if (preg_match('~^https://www\.facebook\.com/plugins/video\.php\?~', $u)) return $u;
  if (preg_match('~^https?://(?:www\.|m\.)?facebook\.com/.+/videos/~', $u) || preg_match('~^https?://fb\.watch/~', $u))
    return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($u) . '&show_text=false';
  if (preg_match('~^https://www\.google\.com/maps/embed\?pb=[^"<>\s]+$~', $u)) return $u;
  return null;
}
function iframe_autorisee(string $src): bool {
  return (bool)preg_match('~^https://(www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{6,20}|www\.youtube\.com/embed/[A-Za-z0-9_-]{6,20}|player\.vimeo\.com/video/\d+|www\.dailymotion\.com/embed/video/[A-Za-z0-9]+|www\.facebook\.com/plugins/video\.php\?[^"<>\s]+|www\.google\.com/maps/embed\?pb=[^"<>\s]+)([?&][^"<>\s]*)?$~', $src);
}
/** Vidéo déposée sur le site (dossier uploads/medias). */
function video_locale(string $src): bool { return (bool)preg_match('~^(\.\./)?uploads/medias/[A-Za-z0-9_.-]+\.(mp4|webm|ogv|jpg|jpeg|png|webp)$~', $src); }

function html_propre(string $html): string {
  $html = trim($html);
  if ($html === '') return '';
  $d = new DOMDocument('1.0', 'UTF-8');
  $prec = libxml_use_internal_errors(true);
  $d->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
  libxml_clear_errors(); libxml_use_internal_errors($prec);
  $racine = null;
  foreach ($d->childNodes as $n) if ($n instanceof DOMElement) { $racine = $n; break; }
  if (!$racine) return '';
  propre_noeud($racine, $d);
  $out = '';
  foreach ($racine->childNodes as $c) $out .= $d->saveHTML($c);
  $out = preg_replace('~<p>(\s|\x{00A0}|&nbsp;|<br>)*</p>~u', '', $out);
  return trim($out);
}

function propre_noeud(DOMNode $n, DOMDocument $d): void {
  foreach (iterator_to_array($n->childNodes) as $c) {
    if ($c instanceof DOMText) continue;
    if (!$c instanceof DOMElement) { $n->removeChild($c); continue; }
    $t = strtolower($c->nodeName);
    if (in_array($t, HTML_A_SUPPRIMER, true)) { $n->removeChild($c); continue; }
    if ($t === 'iframe') {
      $src = $c->getAttribute('src');
      if (!iframe_autorisee($src)) { $n->removeChild($c); continue; }
    }
    if (in_array($t, ['video', 'source'], true) && !video_locale(preg_replace('~^\.\./~', '', $c->getAttribute('src'))) && $c->getAttribute('src') !== '') { $n->removeChild($c); continue; }
    // une <div> qui n'est pas un cadre vidéo devient un paragraphe
    if ($t === 'div' && !in_array('video', preg_split('/\s+/', $c->getAttribute('class')), true)) {
      $p = $d->createElement('p'); while ($c->firstChild) $p->appendChild($c->firstChild);
      $n->replaceChild($p, $c); $c = $p; $t = 'p';
    }
    if (!isset(HTML_BALISES[$t])) {
      // balise inconnue (span, font, section…) : on garde seulement son contenu
      propre_noeud($c, $d);
      while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
      $n->removeChild($c); continue;
    }
    // légende hors de sa figure : devient une note ; figure sans image : retirée
    if ($t === 'figcaption' && strtolower($n->nodeName) !== 'figure') {
      $p = $d->createElement('p'); $p->setAttribute('class', 'note'); while ($c->firstChild) $p->appendChild($c->firstChild);
      $n->replaceChild($p, $c); propre_noeud($p, $d); continue;
    }
    propre_attributs($c, $t);
    propre_noeud($c, $d);
    if ($t === 'figure' && !$c->getElementsByTagName('img')->length) { $n->removeChild($c); continue; }
  }
}

function propre_attributs(DOMElement $e, string $t): void {
  $ok = HTML_BALISES[$t];
  foreach (iterator_to_array($e->attributes) as $a) {
    $nom = strtolower($a->nodeName); $v = $a->nodeValue;
    if (!in_array($nom, $ok, true)) { $e->removeAttribute($a->nodeName); continue; }
    $garde = $v;
    if ($nom === 'href') $garde = url_sure($v);
    elseif ($nom === 'src') $garde = $t === 'iframe' ? $v : (in_array($t, ['video', 'source'], true) ? $v : url_sure($v, true));
    elseif ($nom === 'poster') $garde = video_locale(preg_replace('~^\.\./~', '', $v)) ? $v : null;
    elseif ($nom === 'target') $garde = $v === '_blank' ? '_blank' : null;
    elseif (in_array($nom, ['width', 'height', 'colspan', 'rowspan'], true)) $garde = ctype_digit($v) && (int)$v > 0 && (int)$v < 5000 ? $v : null;
    elseif ($nom === 'class') { $cl = array_intersect(preg_split('/\s+/', trim($v)), HTML_CLASSES[$t] ?? []); $garde = $cl ? implode(' ', $cl) : null; }
    elseif ($nom === 'style') $garde = preg_match('/text-align\s*:\s*(left|center|right|justify)/i', $v, $m) ? 'text-align:' . strtolower($m[1]) : null;
    elseif ($nom === 'preload') $garde = in_array($v, ['none', 'metadata'], true) ? $v : 'metadata';
    elseif ($nom === 'type') $garde = preg_match('~^video/(mp4|webm|ogg)$~', $v) ? $v : null;
    elseif (in_array($nom, ['controls', 'allowfullscreen'], true)) $garde = $nom;
    elseif (in_array($nom, ['alt', 'title'], true)) $garde = mb_substr($v, 0, 250);
    if ($garde === null) $e->removeAttribute($a->nodeName); elseif ($garde !== $v) $e->setAttribute($nom, $garde);
  }
  if ($t === 'a' && $e->getAttribute('target') === '_blank') $e->setAttribute('rel', 'noopener noreferrer');
  if ($t === 'img') { $e->setAttribute('loading', 'lazy'); if (!$e->hasAttribute('alt')) $e->setAttribute('alt', ''); }
  if ($t === 'video') { $e->setAttribute('controls', 'controls'); if (!$e->hasAttribute('preload')) $e->setAttribute('preload', 'metadata'); }
  if ($t === 'iframe') {
    $e->setAttribute('loading', 'lazy'); $e->setAttribute('allowfullscreen', 'allowfullscreen');
    $e->setAttribute('allow', 'accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
    $e->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    if (!$e->hasAttribute('title')) $e->setAttribute('title', 'Vidéo');
  }
}

/** Texte court autorisant seulement le gras, l'italique et le retour à la ligne (libellés du simulateur). */
function html_court(string $s): string {
  $s = strip_tags($s, '<strong><b><em><i><br>');
  return preg_replace('/<(strong|b|em|i|br)\b[^>]*>/i', '<$1>', $s);
}
