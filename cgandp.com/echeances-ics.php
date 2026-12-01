<?php
require __DIR__ . '/inc/bootstrap.php';
try { $liste = echeances_a_venir(365); } catch (Throwable $e) { $liste = []; }
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="echeances-cga-ndp.ics"');
function ics(string $s): string { return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s); }
echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//CGA NDP//Echeances//FR\r\nCALSCALE:GREGORIAN\r\n";
foreach ($liste as $x) {
  $d = $x['date']; $f = $d->modify('+1 day');
  echo "BEGIN:VEVENT\r\nUID:" . md5($x['id'] . $d->format('Ymd')) . "@cgandp.com\r\nDTSTAMP:" . gmdate('Ymd\THis\Z') . "\r\n";
  echo "DTSTART;VALUE=DATE:" . $d->format('Ymd') . "\r\nDTEND;VALUE=DATE:" . $f->format('Ymd') . "\r\nSUMMARY:" . ics($x['titre']) . "\r\n";
  if ($x['description']) echo "DESCRIPTION:" . ics($x['description']) . "\r\n";
  echo "END:VEVENT\r\n";
}
echo "END:VCALENDAR\r\n";
