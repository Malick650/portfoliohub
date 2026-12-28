<?php
// ── Garde sécurité permission ────────────────────────────────
call_user_func(function() {

    if (!isset($_SESSION['user_id'])) {
        ph_header('Content-Type: application/json'); ph_status(401);
        echo json_encode(['success'=>false,'message'=>'Non authentifié.']); ph_exit();
    }
    if (!isset($GLOBALS['adminPermissionsLoaded'])) {
        try {
            if (!function_exists('getDB')) require_once __DIR__ . '/../../../config/database.php';
            $pdo_ = getDB();
            $ps = $pdo_->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
            $ps->execute([(int)$_SESSION['user_id']]);
            $rows = $ps->fetchAll(PDO::FETCH_COLUMN);
            $GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = false; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('offres-emploi', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['success'=>false,'message'=>'Accès refusé — permission « offres d\'emploi » requise.']); ph_exit();
    }
});

/**
 * API admin — Offres d'emploi
 * POST /api/admin/offres-emploi/{action}
 *   offerSave, offerDelete, offerStatus, sourceSave, sourceDelete, sourceToggle, sourceImport
 *   détecteur (lot 6, § 14.1) : detecteur, aVerifier, waSecret, waPasserelle, waExpediteur, waExpediteurActif, waDeconnecter
 *   (aucun secret ni numéro en clair n'est renvoyé)
 */

ph_header('Content-Type: application/json; charset=utf-8');

function jOut(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    ph_exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') jOut(false, 'Méthode non autorisée.');

$adminId = (int)($_SESSION['user_id'] ?? 0);
if (!$adminId) jOut(false, 'Non autorisé.');

$action = (string)($_GET['action'] ?? '');

function jDate(?string $s): ?string {
    $s = trim((string)$s);
    if ($s === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : null;
}
function jUrl(?string $s): string|false|null {
    $s = trim((string)$s);
    if ($s === '') return null;
    if (!preg_match('#^https?://[^\s]+$#i', $s)) return false;
    return mb_substr($s, 0, 600);
}

try {
    $pdo = getDB();
    jobsEnsureTables($pdo);

    switch ($action) {

        // ───────────── OFFRES ─────────────
        case 'offerSave': {
            $id        = (int)($_POST['id'] ?? 0);
            $titre     = trim((string)($_POST['titre'] ?? ''));
            $employeur = trim((string)($_POST['employeur'] ?? ''));
            $lieu      = trim((string)($_POST['lieu'] ?? ''));
            $contrat   = trim((string)($_POST['type_contrat'] ?? ''));
            $domaine   = trim((string)($_POST['domaine'] ?? ''));
            $desc      = trim((string)($_POST['description'] ?? ''));
            $statut    = ($_POST['statut'] ?? 'actif') === 'masque' ? 'masque' : 'actif';
            $tele      = !empty($_POST['teletravail']) ? 1 : 0;

            $paysSaisi = \App\Services\Jobs\JobSearchEngine::resolveCountry((string)($_POST['pays'] ?? ''));
            $mail = trim((string)($_POST['contact_email'] ?? ''));
            if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) jOut(false, 'Adresse e-mail non valide.');
            $rangement = ['pays' => $paysSaisi ?? '', 'service' => (string)($_POST['service'] ?? ''), 'contact_email' => mb_substr($mail, 0, 190),
                'contact_tel' => mb_substr((string)preg_replace('/[^0-9+ ]/', '', (string)($_POST['contact_tel'] ?? '')), 0, 40)];
            if ($titre === '' || mb_strlen($titre) > 255) jOut(false, 'Le titre est obligatoire (255 caractères max).');
            if ($contrat !== '' && !in_array($contrat, JOBS_CONTRATS, true)) jOut(false, 'Type de contrat invalide.');

            $niveau = ($_POST['niveau_etudes'] ?? '') === '' ? null : (int)$_POST['niveau_etudes'];
            if ($niveau !== null && ($niveau < 0 || $niveau > 6)) jOut(false, 'Niveau d\'études invalide.');
            $xp = ($_POST['experience_min'] ?? '') === '' ? null : (int)$_POST['experience_min'];
            if ($xp !== null && ($xp < 0 || $xp > 40)) jOut(false, 'Expérience minimale invalide.');

            $lien = jUrl($_POST['lien_source'] ?? '');
            if ($lien === false) jOut(false, 'Le lien de candidature doit commencer par http:// ou https://.');

            $dPub = jDate($_POST['date_publication'] ?? '');
            $dLim = jDate($_POST['date_limite'] ?? '');
            if ($dPub && $dLim && $dLim < $dPub) jOut(false, 'La date limite ne peut pas être avant la date de publication.');

            $comp  = jobsCsvToList((string)($_POST['competences'] ?? ''));
            $langs = jobsCsvToList((string)($_POST['langues'] ?? ''));
            $empreinte = jobsEmpreinte($titre, $employeur, $lieu);

            // Doublon ?
            $dup = $pdo->prepare("SELECT id FROM job_offers WHERE empreinte = ? AND id <> ? LIMIT 1");
            $dup->execute([$empreinte, $id]);
            if ($dup->fetchColumn()) jOut(false, 'Une offre avec le même titre, le même employeur et le même lieu existe déjà.');

            $vals = [
                $titre, $employeur ?: null, $lieu ?: null, $contrat ?: null, $domaine ?: null,
                $niveau, $xp,
                $comp ? json_encode($comp, JSON_UNESCAPED_UNICODE) : null,
                $langs ? json_encode($langs, JSON_UNESCAPED_UNICODE) : null,
                $desc !== '' ? mb_substr($desc, 0, 8000) : null,
                $lien, $tele, $dPub, $dLim, $statut, $empreinte,
            ];
            if ($id > 0) {
                $st = $pdo->prepare("UPDATE job_offers SET titre=?, employeur=?, lieu=?, type_contrat=?, domaine=?, niveau_etudes=?, experience_min=?,
                                     competences=?, langues=?, description=?, lien_source=?, teletravail=?, date_publication=?, date_limite=?, statut=?, empreinte=?
                                     WHERE id=?");
                $st->execute(array_merge($vals, [$id]));
                \App\Services\Opportunites\Relation\AnalyseAnnonce::ranger($id, $rangement);
                jOut(true, 'Offre mise à jour.', ['id' => $id]);
            }
            $st = $pdo->prepare("INSERT INTO job_offers (titre, employeur, lieu, type_contrat, domaine, niveau_etudes, experience_min,
                                 competences, langues, description, lien_source, teletravail, date_publication, date_limite, statut, empreinte, created_by)
                                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $st->execute(array_merge($vals, [$adminId]));
            $neuf = (int)$pdo->lastInsertId();
            // pays, ville, métier, note, contacts et alertes : l'offre entre dans le même moteur que les autres (D-089)
            \App\Services\Opportunites\Relation\AnalyseAnnonce::ranger($neuf, $rangement);
            jOut(true, 'Offre ajoutée. Les personnes concernées seront prévenues.', ['id' => $neuf]);
        }

        case 'offerLire': {
            $connu = json_decode((string)($_POST['connu'] ?? ''), true);
            $r = \App\Services\Opportunites\Relation\AnalyseAnnonce::lire((string)($_POST['texte'] ?? ''), array_filter(is_array($connu) ? $connu : [], 'is_scalar'));
            $r['doublon'] = \App\Services\Opportunites\Relation\AnalyseAnnonce::doublon($r['champs'], (int)($_POST['id'] ?? 0));
            jOut(true, '', $r);
        }

        case 'offerRead': {
            $st = $pdo->prepare("SELECT o.*, s.nom AS source_nom FROM job_offers o LEFT JOIN job_sources s ON s.id = o.source_id WHERE o.id = ?");
            $st->execute([(int)($_POST['id'] ?? 0)]);
            $o = $st->fetch(PDO::FETCH_ASSOC);
            if (!$o) jOut(false, 'Cette offre n\'existe plus.');
            try { $vue = \App\Services\Jobs\JobSearchEngine::presenter((object) $o); } catch (\Throwable) { $vue = null; }
            jOut(true, '', ['description' => (string) $o['description'], 'vue' => $vue,
                'rangement' => ['pays' => $o['pays'] ?? '', 'service' => $o['service'] ?? '', 'contact_email' => $o['contact_email'] ?? '', 'contact_tel' => $o['contact_tel'] ?? '']]);
        }

        case 'offerDelete': {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jOut(false, 'ID invalide.');
            $pdo->prepare("DELETE FROM job_user_actions WHERE offer_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM job_offers WHERE id = ?")->execute([$id]);
            jOut(true, 'Offre supprimée.');
        }

        case 'offerStatus': {
            $id = (int)($_POST['id'] ?? 0);
            $statut = ($_POST['statut'] ?? '') === 'masque' ? 'masque' : 'actif';
            if (!$id) jOut(false, 'ID invalide.');
            $pdo->prepare("UPDATE job_offers SET statut = ? WHERE id = ?")->execute([$statut, $id]);
            jOut(true, $statut === 'actif' ? 'Offre visible.' : 'Offre masquée.', ['statut' => $statut]);
        }

        // ───────────── SOURCES ─────────────
        case 'sourceSave': {
            $id   = (int)($_POST['id'] ?? 0);
            $nom  = trim((string)($_POST['nom'] ?? ''));
            $url  = jUrl($_POST['url'] ?? '');
            $type = ($_POST['type'] ?? 'rss') === 'lien' ? 'lien' : 'rss';
            $freq = max(1, min(168, (int)($_POST['frequence_heures'] ?? 12)));
            $actif = !empty($_POST['actif']) ? 1 : 0;
            // Lecture immédiate : plus besoin de cliquer sur « Vérifier maintenant »
            $importNow = function (int $sid) use ($pdo): string {
                $st = $pdo->prepare("SELECT * FROM job_sources WHERE id = ?");
                $st->execute([$sid]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row || $row['type'] !== 'rss' || !(int)$row['actif']) return '';
                @set_time_limit(60);
                $r = jobsImportSource($pdo, $row);
                return ' ' . $r['message'];
            };
            if ($nom === '' || mb_strlen($nom) > 150) jOut(false, 'Le nom de la source est obligatoire.');
            if (!$url) jOut(false, 'Indique une URL valide commençant par http:// ou https://.');
            if ($id > 0) {
                $pdo->prepare("UPDATE job_sources SET nom=?, url=?, type=?, frequence_heures=?, actif=? WHERE id=?")
                    ->execute([$nom, $url, $type, $freq, $actif, $id]);
                jOut(true, 'Source mise à jour.' . $importNow($id), ['id' => $id]);
            }
            $pdo->prepare("INSERT INTO job_sources (nom, url, type, frequence_heures, actif) VALUES (?,?,?,?,?)")
                ->execute([$nom, $url, $type, $freq, $actif]);
            $newId = (int)$pdo->lastInsertId();
            jOut(true, 'Source ajoutée.' . $importNow($newId), ['id' => $newId]);
        }

        case 'sourceDelete': {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jOut(false, 'ID invalide.');
            // Les offres déjà importées sont conservées (détachées de la source)
            $pdo->prepare("UPDATE job_offers SET source_id = NULL WHERE source_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM job_import_log WHERE source_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM job_sources WHERE id = ?")->execute([$id]);
            jOut(true, 'Source supprimée. Les offres déjà importées sont conservées.');
        }

        case 'sourceToggle': {
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) jOut(false, 'ID invalide.');
            $pdo->prepare("UPDATE job_sources SET actif = 1 - actif WHERE id = ?")->execute([$id]);
            $st = $pdo->prepare("SELECT actif FROM job_sources WHERE id = ?");
            $st->execute([$id]);
            $actif = (int)$st->fetchColumn();
            $extraMsg = '';
            if ($actif) {
                $st2 = $pdo->prepare("SELECT * FROM job_sources WHERE id = ?");
                $st2->execute([$id]);
                $row2 = $st2->fetch(PDO::FETCH_ASSOC);
                if ($row2 && $row2['type'] === 'rss') { @set_time_limit(60); $extraMsg = ' ' . jobsImportSource($pdo, $row2)['message']; }
            }
            jOut(true, ($actif ? 'Source activée.' : 'Source désactivée.') . $extraMsg, ['actif' => $actif]);
        }

        case 'sourceImport': {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare("SELECT * FROM job_sources WHERE id = ? LIMIT 1");
            $st->execute([$id]);
            $src = $st->fetch(PDO::FETCH_ASSOC);
            if (!$src) jOut(false, 'Source introuvable.');
            $r = jobsImportSource($pdo, $src);
            jOut($r['ok'], $r['message'], ['trouvees' => $r['trouvees'], 'nouvelles' => $r['nouvelles']]);
        }

        // ───────────── DÉTECTEUR (lot 6) ─────────────
        case 'detecteur': {
            jOut(true, 'OK', ['donnees' => \App\Services\Opportunites\Administration\Detecteur::donnees()]);
        }
        case 'aVerifier': {
            $ok = \App\Services\Opportunites\Administration\Detecteur::decider((int) ($_POST['id'] ?? 0), ($_POST['decision'] ?? '') === 'publier');
            jOut($ok, $ok ? (($_POST['decision'] ?? '') === 'publier' ? 'Offre publiée.' : 'Offre rejetée.') : 'Cette offre n\'est plus à vérifier.');
        }
        case 'pageOffre': {   // page publique d'une offre de recruteur (D-126)
            $ouvrir = ($_POST['decision'] ?? '') === 'ouvrir';
            $ok = \App\Services\Seo\OffrePublique::decider((int) ($_POST['id'] ?? 0), $ouvrir);
            jOut($ok, $ok ? ($ouvrir ? 'Page publique ouverte.' : 'Page publique retirée.') : 'Cette offre a changé entre-temps. Rechargez la liste.');
        }
        case 'detSection': {
            $nom = (string) ($_POST['nom'] ?? '');
            if (! in_array($nom, \App\Services\Opportunites\Administration\Sections::NOMS, true)) jOut(false, 'Section inconnue.');
            $filtres = json_decode((string) ($_POST['filtres'] ?? '{}'), true);
            jOut(true, '', ['section' => \App\Services\Opportunites\Administration\Sections::donnees($nom, is_array($filtres) ? $filtres : [])]);
        }
        case 'detAgir': {
            $p = json_decode((string) ($_POST['params'] ?? '{}'), true);
            $r = \App\Services\Opportunites\Administration\Sections::agir((string) ($_POST['quoi'] ?? ''), is_array($p) ? $p : []);
            jOut($r['ok'], $r['message']);
        }
        case 'waSecret': {
            $nom = (string) ($_POST['nom'] ?? '');
            $valeur = trim((string) ($_POST['valeur'] ?? ''));
            if ($valeur !== '' && (strlen($valeur) < 16 || strlen($valeur) > 512)) jOut(false, 'La valeur doit faire entre 16 et 512 caractères.');
            $ok = \App\Services\Opportunites\WhatsApp\WhatsApp::definirSecret($nom, $valeur);
            jOut($ok, $ok ? ($valeur === '' ? 'Valeur effacée.' : 'Valeur enregistrée (elle ne sera plus affichée).') : 'Réglage inconnu.');
        }
        case 'waPasserelle': {
            $p = ($_POST['passerelle'] ?? '') === 'cloud' ? 'cloud' : 'qr';
            $e = \App\Services\Opportunites\WhatsApp\WhatsApp::etat();
            if ($e->id) \Illuminate\Support\Facades\DB::table('whatsapp_etat')->where('id', $e->id)->update(['passerelle' => $p]);
            jOut(true, $p === 'cloud' ? 'Passerelle officielle WhatsApp Cloud choisie.' : 'Passerelle par code QR choisie.');
        }
        case 'waExpediteur': {
            $id = \App\Services\Opportunites\WhatsApp\WhatsApp::ajouterExpediteur((string) ($_POST['numero'] ?? ''), (string) ($_POST['libelle'] ?? ''));
            jOut($id !== null, $id !== null ? 'Expéditeur autorisé.' : 'Numéro non valide (indicatif du pays compris, 8 à 15 chiffres).');
        }
        case 'waExpediteurActif': {
            $id = (int) ($_POST['id'] ?? 0);
            \Illuminate\Support\Facades\DB::table('whatsapp_expediteurs')->where('id', $id)->update(['actif' => ($_POST['actif'] ?? '') === '1']);
            jOut(true, ($_POST['actif'] ?? '') === '1' ? 'Expéditeur réactivé.' : 'Expéditeur désactivé.');
        }
        case 'waDeconnecter': {
            \App\Services\Opportunites\WhatsApp\WhatsApp::majEtat(['etat' => 'deconnecte']);
            \App\Services\Opportunites\WhatsApp\WhatsApp::commandePont('deconnecter');   // le pont ferme la session à son prochain battement
            jOut(true, 'Numéro délié dans la plateforme. Pense à fermer aussi la session depuis le téléphone (Appareils connectés).');
        }

        default:
            jOut(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    jOut(false, phErreur($e));
}
