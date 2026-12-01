<?php
// Enregistre une image envoyée (JPG, PNG ou WebP), la redresse et la réduit si GD est disponible. Retourne le nom du fichier ou null.
function enregistrer_image(array $f, string $prefixe, string $dir, int $largeurMax = 1200): ?string {
  if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) return null;
  $info = @getimagesize($f['tmp_name']); if (!$info) return null;
  $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null; if (!$ext) return null;
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  $nom = $prefixe . '-' . bin2hex(random_bytes(6)) . '.' . $ext; $dest = $dir . '/' . $nom;
  if (function_exists('imagecreatetruecolor')) {
    $src = $ext === 'jpg' ? @imagecreatefromjpeg($f['tmp_name']) : ($ext === 'png' ? @imagecreatefrompng($f['tmp_name']) : (function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : false));
    if ($src) {
      if ($ext === 'jpg' && function_exists('exif_read_data')) { $ex = @exif_read_data($f['tmp_name']); $ang = [3 => 180, 6 => -90, 8 => 90][$ex['Orientation'] ?? 1] ?? 0; if ($ang) $src = imagerotate($src, $ang, 0); }
      $sw = imagesx($src); $sh = imagesy($src); $w = min($sw, $largeurMax); $hh = (int)round($sh * $w / $sw);
      $dst = imagecreatetruecolor($w, $hh); imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $hh, $sw, $sh);
      $ok = $ext === 'jpg' ? imagejpeg($dst, $dest, 85) : ($ext === 'png' ? imagepng($dst, $dest) : imagewebp($dst, $dest, 85));
      if ($ok) return $nom;
    }
  }
  return move_uploaded_file($f['tmp_name'], $dest) ? $nom : null;
}
