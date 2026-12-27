<?php

$pageTitle  = 'Paramètres';
$activePage = 'settings';
require_once app_path('Legacy/admin_layout.php');

// Raccourcis locaux
$isSuperAdmin = $GLOBALS['adminHasAllPerms'] ?? false;

$success = $error = '';
// Onglet affiché : celui du formulaire qui vient d'être envoyé (la page est relue sans rechargement)
$onglet = match ($_POST['action'] ?? '') {
    'save_identite' => 'identite',
    'save_service' => 'services',
    'add_admin', 'update_permissions', 'change_admin_password' => 'admins',
    'change_own_name' => 'password',
    'change_password' => 'securite',
    default => $isSuperAdmin ? 'general' : 'password',
};
$ongletActif = fn (string $o) => $o === $onglet ? ' active' : '';

// Récupérer le message de succès depuis la redirection
if (!empty($_GET['success'])) {
    if ($_GET['success'] === 'password_changed') $success = 'Mot de passe modifié avec succès.';
    if ($_GET['success'] === 'admin_password_changed') $success = 'Mot de passe de l\'administrateur modifié avec succès.';
    if ($_GET['success'] === 'name_changed') $success = 'Votre nom a été modifié avec succès.';
    $onglet = ['password_changed' => 'securite', 'admin_password_changed' => 'admins', 'name_changed' => 'password'][$_GET['success']] ?? $onglet;
}
$pdo = getDB();

// ── Toutes les permissions disponibles ────────────────────────
$allPermissions = [
    'dashboard'       => ['label' => 'Tableau de bord',      'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
    'users'           => ['label' => 'Utilisateurs',          'icon' => '<path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>'],
    'portfolios'      => ['label' => 'CV & Portfolios',       'icon' => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><path d="M8 21h8M12 17v4"/>'],
    'payment-methods' => ['label' => 'Moyens de paiement',   'icon' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>'],
    'payment-history' => ['label' => 'Historique paiements', 'icon' => '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/>'],
    'retrait'         => ['label' => 'Retrait',              'icon' => '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/><line x1="5" y1="21" x2="19" y2="21"/>'],
    'subscriptions'   => ['label' => 'Abonnements',          'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'],
    'templates'       => ['label' => 'Templates',            'icon' => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>'],
    'offres-emploi'   => ['label' => 'Offres d\'emploi',      'icon' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>'],
    'support'         => ['label' => 'Support',              'icon' => '<path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>'],
    'diffusion'       => ['label' => 'Diffusion',            'icon' => '<path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/>'],
    'settings'        => ['label' => 'Parametres',           'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/>'],
];

// ── Gestion des actions POST ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['action'])) {
    $action = $_POST['action'];

    // Domaine et moteurs de recherche (D-097) — super-admin seulement
    if ($action === 'save_domaine' && $isSuperAdmin) {
        $hote = strtolower(request()->getHost());
        $choix = (string) ($_POST['choix'] ?? '');
        if ($choix === 'activer') {
            // Seulement depuis le nouveau domaine, en https : s'il ne marchait pas, cette page ne s'ouvrirait pas. Aucun blocage possible.
            if (! request()->isSecure() || $hote === 'localhost' || filter_var($hote, FILTER_VALIDATE_IP) || ! str_contains($hote, '.')) {
                $error = 'Ouvrez d’abord cette page avec le nouveau domaine, en https, puis appuyez de nouveau.';
            } else {
                \App\Models\Setting::put('domaine_principal', $hote);
                \App\Services\JournalSecurite::noter('reglage', 2, 'domaine principal : ' . $hote, (int) ($_SESSION['user_id'] ?? 0));
                $success = 'Le site utilise maintenant ' . $hote . '. Les autres adresses y renvoient.';
            }
        } elseif ($choix === 'retirer') {
            \App\Models\Setting::put('domaine_principal', '');
            $success = 'Redirection arrêtée. Le site répond de nouveau sur toutes ses adresses.';
        } else {
            foreach (['google', 'bing'] as $m) {
                // accepte la balise entière copiée depuis le moteur, ou le code seul
                $v = trim((string) ($_POST['verification_' . $m] ?? ''));
                if (preg_match('/content="([^"]+)"/', $v, $x)) { $v = $x[1]; }
                \App\Models\Setting::put('verification_' . $m, mb_substr((string) preg_replace('/[^A-Za-z0-9_-]/', '', $v), 0, 120));
            }
            $success = 'Codes enregistrés.';
        }
        $settings = \App\Models\Setting::query()->pluck('setting_value', 'setting_key')->all();
    }

    // Essai d'e-mail et contrôle du domaine d'envoi (D-096), au plus une fois par minute
    if ($action === 'verif_courriels' && $isSuperAdmin) {
        if (! \Illuminate\Support\Facades\Cache::add('ph:courriels:essai', 1, 60)) {
            $error = 'Un essai vient de partir. Patientez une minute avant d’en refaire un.';
        } else {
            $moi = auth()->user();
            $points = \App\Services\ControleCourriel::etat((string) config('mail.from.address'), \App\Support\Seo\Referencement::domaine());
            try {
                \App\Services\Courriel::envoyer((string) $moi->email, (string) $moi->fullname, 'Essai des e-mails du site', ['titre' => 'Les e-mails partent bien',
                    'texte' => 'Si vous lisez ceci dans votre boîte de réception, vos utilisateurs recevront aussi leurs codes et leurs reçus.', 'pourquoi' => 'Vous avez demandé cet essai dans l’administration.']);
                array_unshift($points, ['nom' => 'Dernier essai', 'ok' => true, 'texte' => 'Parti le ' . date('d/m/Y à H:i')]);
                $success = 'E-mail d’essai envoyé à ' . $moi->email . '.';
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('[courriel] essai : ' . $e->getMessage());
                array_unshift($points, ['nom' => 'Dernier essai', 'ok' => false, 'texte' => 'Refusé par le serveur d’envoi, le ' . date('d/m/Y à H:i')]);
                $error = 'Le serveur d’envoi a refusé l’e-mail. Vérifiez l’adresse et le mot de passe d’envoi chez l’hébergeur.';
            }
            \Illuminate\Support\Facades\Cache::forever('ph:courriels:verif', ['points' => $points]);
        }
    }

    // Paramètres généraux — super-admin seulement
    if ($action === 'save_settings' && $isSuperAdmin) {
        try {
            $toSave = [
                'app_name'         => trim($_POST['app_name'] ?? APP_NAME),
                'app_tagline'      => trim($_POST['app_tagline'] ?? ''),
                'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
                'annonce_site'     => mb_substr(trim(strip_tags((string) ($_POST['annonce_site'] ?? ''))), 0, 200),
                // « Premier CV / portfolio gratuit » : réglés dans Abonnements depuis le 19/12/2026 (D-048), plus enregistrés ici
            ];
            foreach ($toSave as $key => $val) {
                $pdo->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$key,$val,$val]);
            }
            \Illuminate\Support\Facades\Cache::forget('ph.settings');   // le nom de la plateforme et les autres réglages s'appliquent tout de suite partout
            $error = \App\Support\Ui\Plateforme::enregistrerLogo(request()->file('logo'), ! empty($_POST['logo_retirer']));
            if ($error === '') { $success = 'Paramètres enregistrés.'; }
        } catch(Exception $e) { $error = phErreur($e); }
    }

    // WhatsApp, réseaux sociaux et section « Suivez-nous » — super-admin seulement (D-066)
    if ($action === 'save_identite' && $isSuperAdmin) {
        try {
            $idErr = \App\Support\Ui\Plateforme::enregistrer($_POST);
            $idErr ? $error = implode(' · ', $idErr) : $success = 'Réseaux et contact enregistrés.';
        } catch (Exception $e) { $error = phErreur($e); }
    }

    // Carnet des services extérieurs — super-admin seulement (D-099)
    if ($action === 'save_service' && $isSuperAdmin) {
        try {
            $error = \App\Support\Ui\ServicesExterieurs::enregistrer($_POST);
            if ($error === '') { $success = 'Fiche enregistrée : ' . \App\Support\Ui\ServicesExterieurs::LISTE[$_POST['service']]['nom'] . '.'; }
        } catch (Exception $e) { $error = phErreur($e); }
    }

    // Ajout admin — super-admin seulement
    if ($action === 'add_admin') {
        if (!$isSuperAdmin) {
            $error = 'Action non autorisée. Seul le super-administrateur peut ajouter un admin.';
        } else {
            $fullname = trim(strip_tags((string) ($_POST['fullname'] ?? '')));
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $perms    = $_POST['permissions'] ?? [];
            if (!array_intersect((array) $perms, array_keys($allPermissions))) {
                $error = 'Cochez au moins un droit : un administrateur sans aucun droit coché aurait tous les droits.';
            } elseif (!$fullname || !$email || !$password) {
                $error = 'Tous les champs obligatoires doivent être remplis.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Adresse email invalide.';
            } elseif (strlen($password) < 10) {
                $error = 'Le mot de passe doit contenir au moins 10 caractères.';
            } else {
                try {
                    $chk = $pdo->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
                    $chk->execute([$email]);
                    if ($chk->fetchColumn()) {
                        $error = 'Cette adresse email est déjà utilisée.';
                    } else {
                        $hashed   = password_hash($password, PASSWORD_DEFAULT);
                        $username = strtolower(explode('@',$email)[0]) . '_' . rand(100,999);

                        $pdo->prepare("INSERT INTO users (fullname,email,username,password,role,is_active,auth_method,created_at) VALUES (?,?,?,?,0,1,'email',NOW())")->execute([$fullname,$email,$username,$hashed]);
                        $newAdminId = (int)$pdo->lastInsertId();
                        if (!empty($perms) && count($perms) < count($allPermissions)) {
                            foreach ($perms as $perm) {
                                if (array_key_exists($perm, $allPermissions)) {
                                    $pdo->prepare("INSERT IGNORE INTO admin_permissions (admin_id,permission) VALUES (?,?)")->execute([$newAdminId,$perm]);
                                }
                            }
                        }
                        $success = 'Administrateur créé avec succès.';
                    }
                } catch(Exception $e) { $error = phErreur($e); }
            }
        }
    }

    // Mise à jour permissions — super-admin seulement
    if ($action === 'update_permissions') {
        if (!$isSuperAdmin) {
            $error = 'Action non autorisée.';
        } else {
            $targetId = (int)($_POST['admin_id'] ?? 0);
            $perms    = $_POST['permissions'] ?? [];
            if (!array_intersect((array) $perms, array_keys($allPermissions))) {
                $error = 'Cochez au moins un droit. Pour retirer tout accès, bloquez ou supprimez le compte.';
            } elseif ($targetId && $targetId !== $adminId) {
                try {
                    $pdo->beginTransaction();   // jamais d'instant « sans aucun droit » (qui vaudrait tous les droits)
                    $pdo->prepare("DELETE FROM admin_permissions WHERE admin_id=?")->execute([$targetId]);
                    if (!empty($perms) && count($perms) < count($allPermissions)) {
                        foreach ($perms as $perm) {
                            if (array_key_exists($perm, $allPermissions)) {
                                $pdo->prepare("INSERT IGNORE INTO admin_permissions (admin_id,permission) VALUES (?,?)")->execute([$targetId,$perm]);
                            }
                        }
                    }
                    $pdo->commit();
                    \App\Services\JournalSecurite::noter('admin_droits', 1, 'droits du compte n° ' . $targetId);
                    $success = 'Droits mis à jour avec succès.';
                } catch(Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = phErreur($e); }
            } else { $error = 'Action non autorisée.'; }
        }
    }

    // Modifier son propre nom — tous les admins
    if ($action === 'change_own_name') {
        try {
            $newName = trim(strip_tags((string) ($_POST['fullname'] ?? '')));
            if (!$newName) {
                $error = 'Le nom ne peut pas être vide.';
            } else {
                $pdo->prepare("UPDATE users SET fullname=? WHERE id=?")->execute([$newName, $adminId]);
                $_SESSION['user_name'] = $newName;
                ph_header('Location: ' . BASE_PATH . '/admin/settings?success=name_changed#password');
                ph_exit();
            }
        } catch(Exception $e) { $error = phErreur($e); }
    }

    // Changement mot de passe — tous les admins
    if ($action === 'change_password') {
        try {
            $authRow = $pdo->prepare("SELECT auth_method,password FROM users WHERE id=? LIMIT 1");
            $authRow->execute([$adminId]);
            $authData   = $authRow->fetch(PDO::FETCH_ASSOC);
            $authMethod = $authData['auth_method'] ?? 'email';
            if (in_array($authMethod, ['google', 'facebook'], true)) {
                $error = 'Compte OAuth (' . ucfirst($authMethod) . ') — changement de mot de passe non disponible.';
            } else {
                $old = $_POST['old_password'] ?? ''; $new = $_POST['new_password'] ?? ''; $confirm = $_POST['confirm_password'] ?? '';
                if (!$old||!$new||!$confirm) { $error = 'Tous les champs sont requis.'; }
                elseif ($new !== $confirm)   { $error = 'Les mots de passe ne correspondent pas.'; }
                elseif (strlen($new) < 10)   { $error = 'Le nouveau mot de passe doit contenir au moins 10 caractères.'; }
                elseif (!password_verify($old, $authData['password']??'')) { $error = 'Mot de passe actuel incorrect.'; }
                else {
                    $pdo->prepare("UPDATE users SET password=?, admin_temp_password=NULL WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT), $adminId]);
                    motDePasseChange((int) $adminId);
                    // Rediriger vers l'onglet mot de passe avec message de succès
                    ph_header('Location: ' . BASE_PATH . '/admin/settings?success=password_changed#securite');
                    ph_exit();
                }
            }
        } catch(Exception $e) { $error = phErreur($e); }
    }

    // Modifier mot de passe d'un admin — super-admin seulement
    if ($action === 'change_admin_password' && $isSuperAdmin) {
        try {
            $targetId  = (int)($_POST['target_admin_id'] ?? 0);
            $newPwd    = $_POST['new_admin_password'] ?? '';
            $confirmPwd = $_POST['confirm_admin_password'] ?? '';
            if (!$targetId) {
                $error = 'Administrateur cible invalide.';
            } elseif (!$newPwd || !$confirmPwd) {
                $error = 'Tous les champs sont requis.';
            } elseif ($newPwd !== $confirmPwd) {
                $error = 'Les mots de passe ne correspondent pas.';
            } elseif (strlen($newPwd) < 10) {
                $error = 'Le mot de passe doit contenir au moins 10 caractères.';
            } else {
                // Vérifier que la cible est bien un admin (role=0)
                $checkStmt = $pdo->prepare("SELECT id, auth_method FROM users WHERE id=? AND role=0 LIMIT 1");
                $checkStmt->execute([$targetId]);
                $targetAdmin = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$targetAdmin) {
                    $error = 'Administrateur introuvable.';
                } else {
                    $pdo->prepare("UPDATE users SET password=?, admin_temp_password=NULL WHERE id=?")->execute([password_hash($newPwd, PASSWORD_DEFAULT), $targetId]);
                    motDePasseChange($targetId);
                    ph_header('Location: ' . BASE_PATH . '/admin/settings?success=admin_password_changed#admins');
                    ph_exit();
                }
            }
        } catch(Exception $e) { $error = phErreur($e); }
    }
}

// ── Tables ────────────────────────────────────────────────────
try {
    /* DDL gere par les migrations */
    /* DDL gere par les migrations */
    try { /* DDL gere par les migrations */ } catch(Exception $e){}
} catch(Exception $e) {}

// ── Chargement des paramètres ─────────────────────────────────
$settings = [];
try {
    $stmt = $pdo->query("SELECT setting_key,setting_value FROM settings");
    while ($r = $stmt->fetch()) $settings[$r['setting_key']] = $r['setting_value'];
} catch(Exception $e) {}

function cfg(array $s, string $k, string $d=''): string { return htmlspecialchars($s[$k] ?? $d); }
function cfgBool(array $s, string $k, bool $d=false): bool { return isset($s[$k]) ? (bool)$s[$k] : $d; }

// ── Auth method admin connecté ────────────────────────────────
$currentAuthMethod = 'email';
try { $r=$pdo->prepare("SELECT auth_method FROM users WHERE id=? LIMIT 1"); $r->execute([$adminId]); $currentAuthMethod=$r->fetchColumn()?:'email'; } catch(Exception $e) {}

// ── Liste des admins (super-admin uniquement) ─────────────────
$adminsList = [];
if ($isSuperAdmin) {
    try {
        $adminsList = $pdo->query("SELECT id,fullname,email,avatar_url,is_active,auth_method,created_at FROM users WHERE role=0 ORDER BY created_at ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($adminsList as &$a) {
            $a['initials'] = mb_strtoupper(mb_substr($a['fullname']?:$a['email'],0,1));
            $pr = $pdo->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
            $pr->execute([$a['id']]);
            $a['permissions'] = $pr->fetchAll(PDO::FETCH_COLUMN);
            $a['has_all']     = empty($a['permissions']);
        }
        unset($a);
    } catch(Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paramètres &mdash; <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<?php adminCSS(); ?>
<style>
.settings-tabs{display:flex;gap:6px;margin-bottom:22px;flex-wrap:wrap;border-bottom:2px solid var(--border);padding-bottom:0}
.stab{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;font-size:.8125rem;font-weight:600;cursor:pointer;border:none;background:none;color:var(--text-3);font-family:var(--font-body);border-bottom:3px solid transparent;margin-bottom:-2px;transition:all .18s}
.stab:hover{color:var(--accent-texte, var(--accent))}.stab.active{color:var(--accent-texte, var(--accent));border-bottom-color:var(--accent)}
.stab svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-panel{display:none}.tab-panel.active{display:block}
.settings-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:20px}
.card-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.card-icon{width:36px;height:36px;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.card-icon svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
.card-icon.blue{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}.card-icon.green{background:var(--success-soft);color:var(--success)}
.card-icon.orange{background:var(--warning-soft);color:var(--warning)}.card-icon.red{background:var(--danger-soft);color:var(--danger)}
.card-icon.purple{background:rgba(138,43,226,.1);color:#8a2be2}
.card-title{font-family:var(--font-display-alt);font-size:.875rem;font-weight:600;color:var(--text)}
.card-sub{font-size:.8125rem;color:var(--text-3);margin-top:1px}
.card-body{padding:20px}
.form-group{margin-bottom:16px}
.form-group label{display:block;font-size:.8125rem;font-weight:600;color:var(--text-2);margin-bottom:6px}
.form-group input[type=text],.form-group input[type=email],.form-group input[type=password]{width:100%;padding:9px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.form-group input:focus{border-color:var(--accent)}
.form-hint{font-size:.8125rem;color:var(--text-3);margin-top:5px}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.toggle-row{display:flex;align-items:center;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border)}
.toggle-row:last-child{border-bottom:none}
.toggle-row-info{flex:1;min-width:0;padding-right:16px}
.toggle-row-label{font-size:.8125rem;font-weight:600;color:var(--text)}
.toggle-row-desc{font-size:.8125rem;color:var(--text-3);margin-top:2px}
.toggle{position:relative;width:42px;height:24px;flex-shrink:0}
.toggle input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;inset:0;background:var(--border);border-radius:50px;cursor:pointer;transition:.28s}
.toggle-slider::before{content:'';position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.28s;box-shadow:0 2px 4px rgba(0,0,0,.2)}
.toggle input:checked+.toggle-slider{background:var(--accent)}
.toggle input:checked+.toggle-slider::before{transform:translateX(18px)}
.btn-save{display:inline-flex;align-items:center;gap:7px;padding:10px 22px;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;transition:background .18s}
.btn-save:hover{background:#3250d4}
.btn-save svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5}
.btn-secondary{display:inline-flex;align-items:center;gap:7px;padding:9px 16px;background:var(--bg);color:var(--text-2);border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.8125rem;font-weight:600;cursor:pointer;transition:all .18s}
.btn-secondary:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.form-actions{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap}
.alert{padding:12px 16px;border-radius:var(--radius-sm);font-size:.8125rem;font-weight:600;margin-bottom:18px;display:flex;align-items:center;gap:10px}
.alert svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.alert.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(6,214,160,.3)}
.alert.error{background:var(--danger-soft);color:var(--danger);border:1px solid rgba(239,35,60,.3)}

/* Admin cards */
.admin-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px;overflow:hidden}
.admin-card-header{display:flex;align-items:center;gap:12px;padding:14px 18px;border-bottom:1px solid var(--border)}
.al-av{width:40px;height:40px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display-alt);font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.al-av img{width:100%;height:100%;object-fit:cover}
.al-info{flex:1;min-width:0}
.al-name{font-size:.8125rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.al-meta{font-size:.8125rem;color:var(--text-3);margin-top:2px}
.al-badge{font-size:.8125rem;font-weight:600;padding:2px 9px;border-radius:8px;flex-shrink:0}
.al-badge.you{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.al-badge.super{background:rgba(138,43,226,.1);color:#8a2be2}

/* Credentials reveal */
.cred-section{padding:12px 18px;background:rgba(23,61,255,.03);border-top:1px solid var(--border)}
.cred-title{font-size:.8125rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:8px;display:flex;align-items:center;gap:6px}
.cred-title svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}
.cred-row{display:flex;align-items:center;gap:8px;margin-bottom:6px}
.cred-label{font-size:.8125rem;font-weight:600;color:var(--text-2);width:72px;flex-shrink:0}
.cred-value{flex:1;font-size:.8125rem;font-family:inherit;font-variant-numeric:tabular-nums;color:var(--text);background:var(--bg);border:1px solid var(--border);border-radius:6px;padding:5px 10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cred-eye{width:28px;height:28px;border-radius:6px;border:1px solid var(--border);background:var(--bg);display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;transition:all .18s;color:var(--text-3)}
.cred-eye:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.cred-eye svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2}
.cred-copy{width:28px;height:28px;border-radius:6px;border:1px solid var(--border);background:var(--bg);display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0;transition:all .18s;color:var(--text-3)}
.cred-copy:hover{border-color:var(--success);color:var(--success);background:var(--success-soft)}
.cred-copy svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2}
.no-pwd-note{font-size:.8125rem;color:var(--text-3);font-style:italic;padding:4px 0}

/* Perm grid */
.perm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:8px;padding:14px 18px}
.perm-item{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1.5px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;transition:all .18s;user-select:none}
.perm-item:hover{border-color:var(--accent);background:var(--accent-soft)}
.perm-item input{display:none}
.perm-item.checked{border-color:var(--accent);background:var(--accent-soft)}
.perm-item svg{width:14px;height:14px;stroke:var(--text-3);fill:none;stroke-width:2;flex-shrink:0}
.perm-item.checked svg{stroke:var(--accent)}
.perm-label{font-size:.8125rem;font-weight:600;color:var(--text-2);flex:1}
.perm-item.checked .perm-label{color:var(--accent-texte, var(--accent))}
.perm-check{width:16px;height:16px;border-radius:4px;border:2px solid var(--border);background:var(--surface);display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all .18s}
.perm-item.checked .perm-check{background:var(--accent);border-color:var(--accent)}
.perm-check-icon{width:10px;height:10px;stroke:#fff;fill:none;stroke-width:3;opacity:0;transition:opacity .18s}
.perm-item.checked .perm-check-icon{opacity:1}
.perm-actions{padding:10px 18px 14px;display:flex;justify-content:flex-end;border-top:1px solid var(--border)}
.perm-note{font-size:.8125rem;color:var(--text-3);padding:10px 18px;border-top:1px solid var(--border);display:flex;align-items:center;gap:6px}
.perm-note svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* Password strength */
.pwd-strength{height:4px;background:var(--border);border-radius:4px;margin-top:6px;overflow:hidden}
.pwd-bar{height:100%;border-radius:4px;transition:all .3s;width:0}
.pwd-bar.weak{background:var(--danger);width:33%}.pwd-bar.medium{background:var(--warning);width:66%}.pwd-bar.strong{background:var(--success);width:100%}

/* OAuth notice */
.oauth-notice{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;background:var(--info-soft);border:1px solid rgba(76,201,240,.3);border-radius:var(--radius-sm);margin-bottom:16px}
.oauth-notice svg{width:18px;height:18px;stroke:var(--info);fill:none;stroke-width:2;flex-shrink:0;margin-top:2px}
.oauth-notice p{font-size:.8125rem;color:var(--text-2);line-height:1.6}

/* System info */
.sysrow{display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)}
.sysrow:last-child{border-bottom:none}
.sysrow-l{font-size:.8125rem;font-weight:600;color:var(--text-2)}
.sysrow-r{font-size:.8125rem;font-weight:600;color:var(--text)}
.section-title{font-family:var(--font-display-alt);font-size:.9375rem;font-weight:600;color:var(--text);margin-bottom:14px}

/* Restricted notice for non-super-admin */
.access-restricted{display:flex;align-items:flex-start;gap:12px;padding:16px 18px;background:rgba(248,150,30,.07);border:1px solid rgba(248,150,30,.25);border-radius:var(--radius);margin-bottom:20px}
.access-restricted svg{width:18px;height:18px;stroke:var(--warning);fill:none;stroke-width:2;flex-shrink:0;margin-top:1px}
.access-restricted p{font-size:.8125rem;color:var(--text-2);line-height:1.6}

@media(max-width:900px){.settings-grid{grid-template-columns:1fr}}
@media(max-width:600px){.form-row{grid-template-columns:1fr}.settings-tabs{flex-wrap:nowrap;overflow-x:auto;scrollbar-width:none}.stab{flex:0 0 auto;padding:10px 12px;white-space:nowrap}.perm-grid{grid-template-columns:1fr 1fr}}
</style>
</head>
<body>
<?php adminSidebar($activePage, [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('Paramètres', 'Administration &rsaquo; Paramètres', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content">

<?php if($success): ?>
<div class="alert success"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if($error): ?>
<div class="alert error"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Onglets : super-admin voit tout, admin normal voit seulement mot de passe -->
<div class="settings-tabs">
    <?php if ($isSuperAdmin): ?>
    <button class="stab<?= $ongletActif('general') ?>" onclick="switchTab('general',this)">
        <span>Général</span>
    </button>
    <button class="stab<?= $ongletActif('identite') ?>" onclick="switchTab('identite',this)">
        <span>Réseaux et contact</span>
    </button>
    <button class="stab<?= $ongletActif('services') ?>" onclick="switchTab('services',this)">
        <span>Services extérieurs</span>
    </button>
    <button class="stab<?= $ongletActif('admins') ?>" onclick="switchTab('admins',this)">
        <span>Administrateurs</span>
    </button>
    <?php endif; ?>
    <button class="stab<?= $ongletActif('password') ?>" onclick="switchTab('password',this)">
        <span>Mon compte</span>
    </button>
    <button class="stab<?= $ongletActif('securite') ?>" onclick="switchTab('securite',this)">
        <span>Mot de passe</span>
    </button>
</div>

<!-- TAB GÉNÉRAL — super-admin uniquement -->
<?php if ($isSuperAdmin): ?>
<div class="tab-panel<?= $ongletActif('general') ?>" id="tab-general">
<div class="settings-grid">
    <div class="card">
        <div class="card-header">
            <div class="card-icon blue"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg></div>
            <div><div class="card-title">Application</div><div class="card-sub">Logo, nom et réglages de la plateforme</div></div>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
                <input type="hidden" name="action" value="save_settings">
                <?php include app_path('Legacy/admin__logo.php'); ?>
                <div class="form-group">
                    <label>Nom de l'application</label>
                    <input type="text" name="app_name" value="<?= cfg($settings,'app_name',APP_NAME) ?>" placeholder="<?= htmlspecialchars(APP_NAME) ?>">
                    <div class="form-hint">Ce nom s'affichera partout sur la plateforme.</div>
                </div>
                <div class="form-group">
                    <label>Tagline / Slogan</label>
                    <input type="text" name="app_tagline" value="<?= cfg($settings,'app_tagline', defined('APP_TAGLINE')?APP_TAGLINE:'') ?>" placeholder="Votre portfolio professionnel...">
                </div>
                <div class="toggle-row" style="margin-top:4px">
                    <div class="toggle-row-info">
                        <div class="toggle-row-label">Mode maintenance</div>
                        <div class="toggle-row-desc">Les visiteurs verront la page de maintenance (les admins continuent d'accéder)</div>
                    </div>
                    <label class="toggle"><input type="checkbox" name="maintenance_mode" <?= cfgBool($settings,'maintenance_mode')?'checked':'' ?>><span class="toggle-slider"></span></label>
                </div>
                <div class="form-group">
                    <label for="annonceSite">Annonce aux utilisateurs</label>
                    <input type="text" id="annonceSite" name="annonce_site" maxlength="200" value="<?= cfg($settings,'annonce_site','') ?>" placeholder="Maintenance prévue ce soir de 22 h à 23 h. Enregistrez votre travail.">
                    <div class="form-hint">Affichée tout de suite sur les pages ouvertes. Laissez vide pour la retirer.</div>
                </div>
                <p class="toggle-row-desc" style="margin:4px 0 12px">La gratuité du premier CV et du premier portfolio se règle désormais dans <a href="<?= $__base ?? '' ?>/admin/subscriptions">Abonnements</a>.</p>
                <div class="form-actions">
                    <button type="submit" class="btn-save">
                        <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Sauvegarder
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            <div class="card-icon orange"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
            <div><div class="card-title">Informations système</div><div class="card-sub">Configuration actuelle du serveur</div></div>
        </div>
        <div class="card-body">
            <div class="sysrow"><span class="sysrow-l">Version PHP</span><span class="sysrow-r"><?= PHP_VERSION ?></span></div>
            <div class="sysrow"><span class="sysrow-l">Environnement</span><span class="sysrow-r" style="color:var(--accent-texte, var(--accent))"><?= APP_ENV ?></span></div>
            <div class="sysrow"><span class="sysrow-l">URL de base</span><span class="sysrow-r" style="font-size:.8125rem"><?= APP_URL ?></span></div>
            <div class="sysrow"><span class="sysrow-l">Fuseau horaire</span><span class="sysrow-r">UTC</span></div>
            <div class="sysrow"><span class="sysrow-l">Date/Heure serveur</span><span class="sysrow-r"><?= date('d/m/Y H:i:s') ?></span></div>
            <div class="sysrow">
                <span class="sysrow-l">Mode maintenance</span>
                <span class="sysrow-r" style="color:<?= cfgBool($settings,'maintenance_mode')?'var(--warning)':'var(--success)' ?>">
                    <?= cfgBool($settings,'maintenance_mode') ? 'Actif' : 'Inactif' ?>
                </span>
            </div>
        </div>
    </div>
</div>
<?php include app_path('Legacy/admin__domaine.php'); include app_path('Legacy/admin__courriels.php'); ?>
</div>
<?php else: ?>

<?php endif; ?>

<!-- TAB LOGO ET RÉSEAUX, ADMINISTRATEURS — super-admin uniquement -->
<?php if ($isSuperAdmin): ?>
<div class="tab-panel<?= $ongletActif('identite') ?>" id="tab-identite"><?php include app_path('Legacy/admin__identite.php'); ?></div>
<div class="tab-panel<?= $ongletActif('services') ?>" id="tab-services"><?php include app_path('Legacy/admin__services.php'); ?></div>
<div class="tab-panel<?= $ongletActif('admins') ?>" id="tab-admins">

    <!-- Ajouter un admin -->
    <div class="card" style="margin-bottom:28px">
        <div class="card-header">
            <div class="card-icon green"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg></div>
            <div><div class="card-title">Ajouter un administrateur</div><div class="card-sub">Définissez ses droits d'accès aux sections du panneau</div></div>
        </div>
        <div class="card-body" style="padding-bottom:0">
            <form method="POST" data-ph-ajax data-ph-regions=".content" id="addAdminForm"><?= csrf_field() ?>
                <input type="hidden" name="action" value="add_admin">
                <div class="form-row">
                    <div class="form-group"><label>Nom complet *</label><input type="text" name="fullname" placeholder="Jean Dupont" required></div>
                    <div class="form-group"><label>Adresse email *</label><input type="email" name="email" placeholder="email@exemple.com" required></div>
                </div>
                <div class="form-group">
                    <label>Mot de passe *</label>
                    <input type="password" name="password" id="newAdminPwd" placeholder="Minimum 10 caractères" minlength="10" required onkeyup="checkPwdStrength(this.value,'pwdBar1')">
                    <div class="pwd-strength"><div class="pwd-bar" id="pwdBar1"></div></div>
                    <div class="form-hint">⚠️ Notez ce mot de passe — vous pourrez le consulter ensuite depuis la liste ci-dessous.</div>
                </div>
                <div class="form-group" style="margin-bottom:4px">
                    <label>Droits d'accès</label>
                    <div class="form-hint">Cochez les sections accessibles. Si tout est coché, il aura un accès complet.</div>
                </div>
            </form>
        </div>
        <div class="perm-grid">
            <?php foreach ($allPermissions as $key => $p): ?>
            <label class="perm-item checked" onclick="togglePerm(this)">
                <input type="checkbox" name="permissions[]" value="<?= $key ?>" form="addAdminForm" checked>
                <svg viewBox="0 0 24 24"><?= $p['icon'] ?></svg>
                <span class="perm-label"><?= $p['label'] ?></span>
                <div class="perm-check"><svg class="perm-check-icon" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
            </label>
            <?php endforeach; ?>
        </div>
        <div class="perm-note"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>Si toutes les cases sont cochées, l'administrateur aura un accès complet (super-admin).</div>
        <div class="perm-actions">
            <button type="submit" form="addAdminForm" class="btn-save">
                <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                Créer l'administrateur
            </button>
        </div>
    </div>

    <!-- Liste des admins existants -->
    <div class="section-title">Administrateurs existants (<?= count($adminsList) ?>)</div>

    <?php foreach ($adminsList as $a): ?>
    <div class="admin-card">
        <div class="admin-card-header">
            <div class="al-av">
                <?php if(!empty($a['avatar_url'])): ?><img src="<?= htmlspecialchars($a['avatar_url']) ?>" alt=""><?php else: ?><?= htmlspecialchars($a['initials']) ?><?php endif; ?>
            </div>
            <div class="al-info">
                <div class="al-name"><?= htmlspecialchars($a['fullname']?:'—') ?></div>
                <div class="al-meta"><?= htmlspecialchars($a['email']) ?> &middot; <?= ucfirst($a['auth_method']??'email') ?> &middot; <?= date('d/m/Y',strtotime($a['created_at'])) ?></div>
            </div>
            <?php if ($a['id']==$adminId): ?><span class="al-badge you">Vous</span><?php endif; ?>
            <?php if ($a['has_all']): ?><span class="al-badge super">👑 Super-Admin</span><?php endif; ?>
        </div>

        <!-- Section identifiants visibles par le super-admin -->
        <div class="cred-section">
            <div class="cred-title">
                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Identifiants de connexion
            </div>
            <div class="cred-row">
                <span class="cred-label">Email</span>
                <span class="cred-value" id="email-<?= $a['id'] ?>"><?= htmlspecialchars($a['email']) ?></span>
                <button class="cred-copy" title="Copier l'email" onclick="copyText('email-<?= $a['id'] ?>', this)">
                    <svg viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg>
                </button>
            </div>
        </div>

        <!-- Modifier les droits -->
        <?php if ($a['id'] != $adminId): ?>
        <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
            <input type="hidden" name="action" value="update_permissions">
            <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
            <div class="perm-grid">
                <?php foreach ($allPermissions as $key => $p): ?>
                <?php $checked = $a['has_all'] || in_array($key,$a['permissions']); ?>
                <label class="perm-item <?= $checked?'checked':'' ?>" onclick="togglePerm(this)">
                    <input type="checkbox" name="permissions[]" value="<?= $key ?>" <?= $checked?'checked':'' ?>>
                    <svg viewBox="0 0 24 24"><?= $p['icon'] ?></svg>
                    <span class="perm-label"><?= $p['label'] ?></span>
                    <div class="perm-check"><svg class="perm-check-icon" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                </label>
                <?php endforeach; ?>
            </div>
            <div class="perm-actions">
                <button type="submit" class="btn-secondary" style="font-size:.8125rem;padding:8px 14px">
                    <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/></svg>
                    Enregistrer les droits
                </button>
            </div>
        </form>

        <!-- Modifier le mot de passe de cet admin (super-admin seulement) -->
        <div style="padding:0 18px 14px">
            <div style="margin-bottom:8px;font-size:.8125rem;font-weight:600;color:var(--text-2);display:flex;align-items:center;gap:6px;cursor:pointer" onclick="toggleChangePwdForm(<?= $a['id'] ?>)">
                <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Modifier le mot de passe
                <svg viewBox="0 0 24 24" id="chevron-<?= $a['id'] ?>" style="width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;transition:transform .2s"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div id="change-pwd-form-<?= $a['id'] ?>" style="display:none">
                <form method="POST" data-ph-ajax data-ph-regions=".content" style="display:flex;flex-direction:column;gap:10px;background:var(--bg);border-radius:var(--radius-sm);padding:14px"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_admin_password">
                    <input type="hidden" name="target_admin_id" value="<?= $a['id'] ?>">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
                        <div class="form-group" style="margin:0">
                            <label style="font-size:.8125rem">Nouveau mot de passe *</label>
                            <input type="password" name="new_admin_password" placeholder="Min. 10 caractères" minlength="10" required style="font-size:.8125rem;padding:8px 11px" onkeyup="checkPwdStrength(this.value,'pwdBar-<?= $a['id'] ?>')">
                            <div class="pwd-strength"><div class="pwd-bar" id="pwdBar-<?= $a['id'] ?>"></div></div>
                        </div>
                        <div class="form-group" style="margin:0">
                            <label style="font-size:.8125rem">Confirmer *</label>
                            <input type="password" name="confirm_admin_password" placeholder="Répéter" required style="font-size:.8125rem;padding:8px 11px">
                        </div>
                    </div>
                    <div style="display:flex;justify-content:flex-end">
                        <button type="submit" class="btn-secondary" style="font-size:.8125rem;padding:8px 14px;color:var(--accent-texte, var(--accent));border-color:var(--accent)">
                            <svg viewBox="0 0 24 24" style="width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                            Enregistrer le mot de passe
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php else: ?>
        <div class="perm-note"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>Votre propre compte &mdash; droits non modifiables ici</div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="tab-panel" id="tab-admins" style="display:none"></div>
<?php endif; ?>

<!-- TAB MON COMPTE — tous les admins -->
<div class="tab-panel<?= $ongletActif('password') ?>" id="tab-password">
<?php if (!$isSuperAdmin): ?>
<div class="access-restricted">
    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    <p>En tant qu'administrateur avec accès restreint, vous pouvez uniquement modifier votre nom, votre thème et votre mot de passe depuis cette page. Pour toute autre configuration, contactez le super-administrateur.</p>
</div>
<?php endif; ?>
<div class="card" style="max-width:480px;margin-bottom:20px">
    <div class="card-header">
        <div class="card-icon blue"><svg viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg></div>
        <div><div class="card-title">Thème</div><div class="card-sub">Apparence des panneaux. « Système » suit le réglage clair ou sombre de votre appareil.</div></div>
    </div>
    <div class="card-body"><?= \App\Support\Ui\Theme::picker() ?></div>
</div>

<div class="card" style="max-width:480px;margin-bottom:20px">
    <div class="card-header">
        <div class="card-icon blue"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
        <div><div class="card-title">Mon nom</div><div class="card-sub">Modifier le nom affiché sur votre compte administrateur</div></div>
    </div>
    <div class="card-body">
        <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
            <input type="hidden" name="action" value="change_own_name">
            <div class="form-group"><label>Nom complet *</label><input type="text" name="fullname" value="<?= htmlspecialchars($adminName) ?>" placeholder="Jean Dupont" required></div>
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Enregistrer
                </button>
            </div>
        </form>
    </div>
</div>
</div>

<!-- TAB MOT DE PASSE — tous les admins -->
<div class="tab-panel<?= $ongletActif('securite') ?>" id="tab-securite">
<div class="card" style="max-width:480px">
    <div class="card-header">
        <div class="card-icon blue"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg></div>
        <div><div class="card-title">Changer le mot de passe</div><div class="card-sub">Sécurisez votre accès administrateur</div></div>
    </div>
    <div class="card-body">
        <?php if ($currentAuthMethod !== 'email'): ?>
        <div class="oauth-notice">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <p>Votre compte est connecté via <strong><?= ucfirst(htmlspecialchars($currentAuthMethod)) ?></strong> (OAuth). Le changement de mot de passe n'est pas disponible pour ce type de compte.</p>
        </div>
        <?php else: ?>
        <form method="POST" data-ph-ajax data-ph-regions=".content"><?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-group"><label>Mot de passe actuel *</label><input type="password" name="old_password" placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;" required></div>
            <div class="form-group">
                <label>Nouveau mot de passe *</label>
                <input type="password" name="new_password" placeholder="Min. 10 caractères" minlength="10" required onkeyup="checkPwdStrength(this.value,'pwdBar2')">
                <div class="pwd-strength"><div class="pwd-bar" id="pwdBar2"></div></div>
            </div>
            <div class="form-group"><label>Confirmer le mot de passe *</label><input type="password" name="confirm_password" placeholder="Répéter le mot de passe" required></div>
            <div class="form-actions">
                <button type="submit" class="btn-save">
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    Changer le mot de passe
                </button>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>
</div>

</div></div>
<?php adminFooterScripts(); ?>
<script>
function switchTab(name,btn){
    document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.stab').forEach(t=>t.classList.remove('active'));
    document.getElementById('tab-'+name).classList.add('active');
    btn.classList.add('active');
}

// Logo : aperçu avant l'enregistrement, retrait
function idVoirLogo(i){
    const f=i.files&&i.files[0],v=document.getElementById('idLogoV'),a=document.getElementById('idLogoAide');if(!f)return;
    if(f.size>3*1024*1024){i.value='';a.textContent='Image trop lourde : 3 Mo au maximum.';a.style.color='var(--danger)';return;}
    const m=document.createElement('img');m.src=URL.createObjectURL(f);m.alt='';m.style.cssText='width:100%;height:100%;object-fit:contain;background:#fff';
    v.replaceChildren(m);document.getElementById('idRetirer').value='';a.style.color='';a.textContent=f.name+' — enregistrez pour l\'appliquer.';
}
function idRetirerLogo(b){
    const v=document.getElementById('idLogoV');v.innerHTML=v.dataset.origine;document.getElementById('idLogo').value='';document.getElementById('idRetirer').value='1';
    document.getElementById('idLogoAide').textContent='Logo retiré — enregistrez pour l\'appliquer.';b.remove();
}

function checkPwdStrength(val,barId){
    const bar=document.getElementById(barId);if(!bar)return;
    if(!val){bar.className='pwd-bar';return;}
    const s=val.length>=10&&/[A-Z]/.test(val)&&/[0-9]/.test(val);
    const m=val.length>=6;
    bar.className='pwd-bar '+(s?'strong':m?'medium':'weak');
}

function togglePerm(el){
    const cb=el.querySelector('input[type=checkbox]');if(!cb)return;
    setTimeout(()=>el.classList.toggle('checked',cb.checked),0);
}

// Copier dans le presse-papier
function copyText(elemId, btn, usePwdAttr=false){
    const el = document.getElementById(elemId);
    if (!el) return;
    const text = usePwdAttr && el.getAttribute('data-pwd') ? el.getAttribute('data-pwd') : el.textContent;
    navigator.clipboard.writeText(text).then(()=>{
        const orig = btn.innerHTML;
        btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#06d6a0;fill:none;stroke-width:2"><polyline points="20 6 9 17 4 12"/></svg>';
        btn.style.borderColor='var(--success)';btn.style.color='var(--success)';btn.style.background='var(--success-soft)';
        setTimeout(()=>{btn.innerHTML=orig;btn.style='';},1500);
    }).catch(()=>{});
}

// Activation onglet depuis hash URL
const hash=window.location.hash.replace('#','');
if(hash){
    const b=document.querySelector(`.stab[onclick*="'${hash}'"]`);
    if(b) switchTab(hash,b);
}

function toggleChangePwdForm(adminId){
    const form = document.getElementById('change-pwd-form-'+adminId);
    const chevron = document.getElementById('chevron-'+adminId);
    if(!form) return;
    const isVisible = form.style.display !== 'none';
    form.style.display = isVisible ? 'none' : 'block';
    if(chevron) chevron.style.transform = isVisible ? '' : 'rotate(180deg)';
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
