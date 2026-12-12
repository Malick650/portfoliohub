<?php
/**
 * Contrôle avant publication : aucune valeur secrète du .env ni clé reconnaissable dans les fichiers à publier.
 *   php tools/dev/scan-secrets.php            fichiers indexés (git add) — usage normal avant un commit
 *   php tools/dev/scan-secrets.php --all      tous les fichiers suivis ou à suivre
 * N'affiche JAMAIS une valeur secrète : seulement le nom de la variable et le fichier concerné. Code de sortie 1 si alerte.
 */
$root = dirname(__DIR__, 2);
chdir($root);
$secrets = [];
if (is_file("$root/.env")) {
    foreach (file("$root/.env", FILE_IGNORE_NEW_LINES) as $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=\s*(.*)$/', $line, $m) && preg_match('/PASSWORD|SECRET|KEY|TOKEN/', $m[1])) {
            $v = trim(trim($m[2]), "\"'");
            if (strlen($v) >= 8) {
                $secrets[$m[1]] = $v;
                if (str_starts_with($v, 'base64:')) { $secrets[$m[1] . ' (base64)'] = substr($v, 7); }
            }
        }
    }
}
$patterns = [
    'clé privée' => '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
    'jeton GitHub' => '/\bgh[pousr]_[A-Za-z0-9]{30,}\b/',
    'clé OpenRouter / OpenAI' => '/\bsk-(or-v1-)?[A-Za-z0-9]{30,}\b/',
    'clé Moneroo' => '/\bpvk_[A-Za-z0-9_]{16,}\b/',
    'clé AWS' => '/\bAKIA[0-9A-Z]{16}\b/',
];
$cmd = in_array('--all', $argv, true) ? 'git -c core.quotepath=off ls-files --cached --others --exclude-standard' : 'git -c core.quotepath=off diff --cached --name-only --diff-filter=ACMR';
$files = array_filter(array_map('trim', explode("\n", (string) shell_exec($cmd))));
$alerts = 0; $n = 0;
foreach ($files as $rel) {
    if (! is_file($rel) || filesize($rel) > 20 * 1024 * 1024) { continue; }
    $c = file_get_contents($rel); $n++;
    foreach ($secrets as $name => $val) { if (str_contains($c, $val)) { echo "ALERTE : valeur de $name dans $rel\n"; $alerts++; } }
    foreach ($patterns as $label => $re) { if (preg_match($re, $c)) { echo "ALERTE : motif « $label » dans $rel\n"; $alerts++; } }
}
echo "Secrets : $n fichier(s) analysé(s), " . count($secrets) . " valeur(s) du .env recherchée(s), $alerts alerte(s)\n";
exit($alerts ? 1 : 0);
