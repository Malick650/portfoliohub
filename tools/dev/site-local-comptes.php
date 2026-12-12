<?php
/**
 * Site local de test (D-037) — à relancer après chaque import de la base : php tools/dev/site-local-comptes.php
 *  - crée / met à jour 3 comptes de test : gratuit@, premium@ (abonnement d'un an) et admin@portfoliohub.test ;
 *  - mots de passe aléatoires rangés dans docs/prive/COMPTES_TEST.md (jamais publié, jamais affiché ici) ;
 *  - neutralise les clés de paiement Moneroo de la COPIE locale (elles sont chiffrées avec la même clé que la production :
 *    sans cela, le site local pourrait ouvrir de vrais paiements).
 * Ne travaille QUE sur la base locale 127.0.0.1:3307 / portfoliohub_local.
 */
$root = dirname(__DIR__, 2);
$prive = $root . '/docs/prive';
$pw = trim((string) @file_get_contents($prive . '/.site-local-db'));
if ($pw === '') { fwrite(STDERR, "docs/prive/.site-local-db absent.\n"); exit(1); }
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=portfoliohub_local;charset=utf8mb4', 'ph_local', $pw, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'portfoliohub_local') { fwrite(STDERR, "ARRÊT : base inattendue.\n"); exit(1); }

$plans = $pdo->query('SELECT id, prix FROM abonnements ORDER BY prix')->fetchAll(PDO::FETCH_ASSOC);
if (! $plans) { fwrite(STDERR, "Aucune formule en base.\n"); exit(1); }
$free = (int) $plans[0]['id']; $top = (int) end($plans)['id'];

$fichier = $prive . '/COMPTES_TEST.md';
$known = [];
if (is_file($fichier) && preg_match_all('/^\| `([^`]+)` \| `([^`]+)` \|/m', (string) file_get_contents($fichier), $m, PREG_SET_ORDER)) {
    foreach ($m as $r) { $known[$r[1]] = $r[2]; }
}
$gen = static fn () => substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(18))), 0, 16);
$accounts = [
    ['gratuit@portfoliohub.test', 'Test Gratuit', 'test_gratuit', 1, $free, null],
    ['premium@portfoliohub.test', 'Test Premium', 'test_premium', 1, $top, date('Y-m-d H:i:s', strtotime('+1 year'))],
    ['admin@portfoliohub.test', 'Test Admin', 'test_admin', 0, $top, date('Y-m-d H:i:s', strtotime('+1 year'))],
];
$lines = ["# Comptes de test du site local (NON publié)", '', 'Site : http://127.0.0.1:8000 — lancé par `.\\tools\\dev\\site-local.ps1`. Base : `portfoliohub_local` (copie locale).', '',
    '| E-mail | Mot de passe | Rôle |', '|---|---|---|'];
foreach ($accounts as [$email, $name, $username, $role, $plan, $end]) {
    $pass = $known[$email] ?? $gen();
    $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
    $id = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $id->execute([$email]); $id = $id->fetchColumn();
    if ($id) {
        $pdo->prepare('UPDATE users SET fullname=?, password=?, role=?, plan=?, plan_end_date=?, is_active=1, is_blocked=0, email_verified_at=COALESCE(email_verified_at, NOW()) WHERE id=?')
            ->execute([$name, $hash, $role, $plan, $end, $id]);
    } else {
        $pdo->prepare("INSERT INTO users (fullname, email, username, password, role, plan, plan_end_date, auth_method, email_verified_at, is_active, is_blocked, created_at, updated_at)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'form', NOW(), 1, 0, NOW(), NOW())")->execute([$name, $email, $username, $hash, $role, $plan, $end]);
    }
    $lines[] = "| `$email` | `$pass` | " . ($role === 0 ? 'administrateur' : ($plan === $free ? 'formule gratuite' : 'formule la plus haute')) . ' |';
    echo "compte prêt : $email\n";
}
file_put_contents($fichier, implode("\n", $lines) . "\n");
$n = $pdo->exec("UPDATE moyens_paiements SET cle_live = NULL, cle_sandbox = NULL, mode = 'Sandbox'");
echo "clés de paiement neutralisées dans la copie locale : $n ligne(s)\n";
