@php
$l = [$c['titre'], ''];
foreach (['intro', 'texte'] as $k) { if (! empty($c[$k])) { array_push($l, trim((string) $c[$k]), ''); } }
if (! empty($c['code'])) { array_push($l, $c['code'], ''); }
foreach ($c['cites'] ?? [] as [$q, $m]) { array_push($l, $q . ' :', $m, ''); }
foreach ($c['champs'] ?? [] as $k => $v) { if (trim((string) $v) !== '') { $l[] = $k . ' : ' . $v; } }
foreach ($c['liste'] ?? [] as $v) { $l[] = '- ' . $v; }
if (! empty($c['bouton'])) { array_push($l, '', $c['bouton'][0] . ' : ' . $c['bouton'][1]); }
if (! empty($c['note'])) { array_push($l, '', $c['note']); }
array_push($l, '', '--', 'L’équipe ' . $c['nom'], $c['site']);
if ($c['contact']) { $l[] = $c['contact']; }
array_push($l, '', $c['prudence']);
if (! empty($c['sortie'])) { array_push($l, '', 'Ne plus recevoir ces e-mails : ' . $c['sortie']); }
@endphp
{!! implode("\n", $l) !!}
