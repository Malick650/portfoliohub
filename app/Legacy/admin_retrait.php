<?php

$pageTitle  = 'Retrait';
$activePage = 'retrait';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('retrait');

$modeStats = [
    'sandbox' => ['revenue' => 0.0, 'retire' => 0.0, 'attente' => 0.0, 'nbAttente' => 0],
    'live'    => ['revenue' => 0.0, 'retire' => 0.0, 'attente' => 0.0, 'nbAttente' => 0],
];
$retraits = [];

try {
    $pdo = getDB();
    ensureRetraitsTable($pdo);
    ensurePaiementModeColumn($pdo, 'paiement');
    ensurePaiementModeColumn($pdo, 'paiement_cv');

    // ── D-060 : soldes calculés comme partout ailleurs (App\Support\Paiement\Soldes) : montants reçus des paiements
    // vérifiés auprès de Moneroo, moins les retraits réussis et en cours. ─────
    $soldes = \App\Support\Paiement\Soldes::parMode();
    foreach (['sandbox', 'live'] as $m) {
        $modeStats[$m] = [
            'revenue' => $soldes[$m]['recu'], 'paye' => $soldes[$m]['paye'], 'frais' => $soldes[$m]['frais'], 'nb' => $soldes[$m]['nb'],
            'non_verifies' => $soldes[$m]['non_verifies'], 'retire' => $soldes[$m]['retire'], 'attente' => $soldes[$m]['en_cours'],
            'nbAttente' => $soldes[$m]['nb_en_cours'], 'retirable' => $soldes[$m]['retirable'],
        ];
    }

    // ── Liste des retraits (historique) ─────────────────────────────
    $retraits = $pdo->query("SELECT * FROM retraits ORDER BY created_at DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($retraits as $i => &$r) {
        $r['mode']     = strtolower(trim($r['mode'] ?? ''));
        $r['date_fmt'] = \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['created_at']));
        $r['_idx']     = $i;
        [$r['statut'], $r['motif_echec']] = \App\Support\Paiement\RetraitSuivi::vu($r);   // D-158 : statut de la passerelle, contradictions comprises
    }
    unset($r);

} catch (Exception $e) { $retraits = []; }

$soldeDisponible = [
    'sandbox' => (float)($modeStats['sandbox']['retirable'] ?? 0),
    'live'    => (float)($modeStats['live']['retirable'] ?? 0),
];

/** D-153 : nom du réseau comme on le dit (« MTN MoMo, Bénin »), pastille, et raison d'un refus en clair. */
$reseauNom = function (string $m): string {
    $p = \App\Support\Paiement\ReseauxRetrait::pastille($m);
    return $p ? $p['nom'] . ($p['pays'] !== '' ? ', ' . $p['pays'] : '') : $m;
};
$reseauPastille = function (string $m): string {
    $p = \App\Support\Paiement\ReseauxRetrait::pastille($m) ?? ['court' => '?', 'fond' => '#64748b', 'encre' => '#ffffff'];
    return '<span class="rt-logo" style="background:' . $p['fond'] . ';color:' . $p['encre'] . '" aria-hidden="true">' . htmlspecialchars($p['court']) . '</span>';
};
$raison = function (array $r): string {
    $m = trim((string) ($r['motif_echec'] ?? ''));
    if ($m === '' || (! in_array($r['statut'] ?? '', ['failed', 'doute'], true) && ! empty($r['moneroo_payout_id']))) { return ''; }
    return \App\Support\Paiement\ErreursPasserelle::expliquer($m . ' ' . (string) ($r['erreur_technique'] ?? ''))['cause'] ?? $m;
};

/** D-060 : contenu du volet « Détail » d'un retrait (même présentation que les transactions). */
$voletRetrait = function (array $r) use ($reseauNom): array {
    $n = fn ($v) => \App\Support\Paiement\Devises::montant($v, $r['devise'] ?? '');
    $st = (string)($r['statut'] ?? 'pending');
    [$lib, $ton] = \App\Support\Paiement\RetraitSuivi::libelle($st);
    $brut = (string)($r['moneroo_statut'] ?? '');
    $sections = [
        ['titre' => 'Destinataire', 'lignes' => [
            ['Nom', (string)($r['destinataire_nom'] ?? ''), false], ['Numéro', \App\Support\Paiement\ReseauxRetrait::lisible((string)($r['destinataire_msisdn'] ?? '')), true],
            ['E-mail', (string)($r['destinataire_email'] ?? ''), false], ['Réseau', $reseauNom((string)($r['methode'] ?? '')), false],
        ]],
        ['titre' => 'Statut', 'lignes' => [
            ['Statut sur le site', $lib, false],
            ['Statut chez Moneroo', $brut !== '' ? \App\Support\Paiement\PaiementAffichage::statutMoneroo($brut) : (empty($r['moneroo_payout_id']) ? ($st === 'pending' ? 'Réponse non reçue, à vérifier' : 'Refusé avant création chez Moneroo') : 'Pas encore lu'), false],
            ['Message de la passerelle', (string)($r['motif_echec'] ?? ''), false],
            ['Explication', in_array($st, ['failed', 'doute'], true) ? \App\Support\Paiement\ErreursPasserelle::phrase((string)($r['motif_echec'] ?? '') . ' ' . (string)($r['erreur_technique'] ?? '')) : '', false],
            ['Erreur technique', (string)($r['erreur_technique'] ?? ''), true],
            ['Environnement', ($r['mode'] ?? '') === 'live' ? 'Live (réel)' : 'Sandbox (test)', false],
        ]],
        ['titre' => 'Dates', 'lignes' => [
            ['Demandé le', (string)($r['date_fmt'] ?? ''), false],
            ['Traité le', !empty($r['processed_at']) ? \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['processed_at'])) : '', false],
            ['Dernière vérification', !empty($r['verifie_le']) ? \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $r['verifie_le'])) : '', false],
        ]],
        ['titre' => 'Références', 'lignes' => [
            ['Référence Moneroo', (string)($r['moneroo_payout_id'] ?? ''), true], ['Référence interne', (string)($r['reference'] ?? ''), true],
            ['Description', (string)($r['description'] ?? ''), false], ['Initié par', (string)($r['admin_nom'] ?? ''), false],
            ['Adresse IP', (string)($r['ip_admin'] ?? ''), true],
        ]],
    ];
    foreach ($sections as &$sec) { $sec['lignes'] = array_values(array_filter($sec['lignes'], fn ($l) => trim((string)$l[1]) !== '')); }
    unset($sec);
    return ['titre' => 'Retrait #' . ($r['id'] ?? ''), 'montant' => $n($r['montant'] ?? 0), 'sous_montant' => '', 'statut' => $lib,
        'ton' => $ton, 'copier' => (string)(($r['moneroo_payout_id'] ?? '') ?: ($r['reference'] ?? '')),
        'sections' => array_values(array_filter($sections, fn ($x) => $x['lignes'] !== []))];
};

$retraitsJson = json_encode(array_map(fn($r) => [
    'idx'                 => $r['_idx'],
    'id'                  => $r['id'],
    'reference'           => $r['reference'] ?? '',
    'montant'             => $r['montant'] ?? 0,
    'devise'              => $r['devise'] ?? 'XOF',
    'mode'                => $r['mode'] ?? '',
    'methode'             => $r['methode'] ?? '',
    'statut'              => $r['statut'] ?? 'pending',
    'destinataire_nom'    => $r['destinataire_nom'] ?? '',
    'destinataire_email'  => $r['destinataire_email'] ?? '',
    'destinataire_msisdn' => $r['destinataire_msisdn'] ?? '',
    'description'         => $r['description'] ?? '',
    'motif_echec'         => $r['motif_echec'] ?? '',
    'admin_nom'           => $r['admin_nom'] ?? '',
    'date_fmt'            => $r['date_fmt'] ?? '',
    'moneroo_payout_id'   => $r['moneroo_payout_id'] ?? '',
    'erreur_technique'    => $r['erreur_technique'] ?? '',
    'volet'               => $voletRetrait($r),
], $retraits), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP);

$nbTotal   = count($retraits);
$nbSucces  = count(array_filter($retraits, fn($r) => $r['statut']==='success'));
$nbAttente = count(array_filter($retraits, fn($r) => in_array($r['statut'], ['pending','processing'], true)));
$nbEchec   = count(array_filter($retraits, fn($r) => $r['statut']==='failed'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Retrait — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>

.rt-calcul{margin:0 0 .625rem;color:var(--text)}
/* ── STATS ────────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:.875rem;margin-bottom:1.25rem}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){.stats-row{grid-template-columns:1fr 1fr}}

/* ── TOOLBAR / NEW WITHDRAWAL BUTTON ─────────────── */
.toolbar{display:flex;gap:.625rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:11.25rem}
.search-wrap svg{position:absolute;left:.6875rem;top:50%;transform:translateY(-50%);width:.9375rem;height:.9375rem;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:.5625rem .75rem .5625rem 2.125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:.5625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);cursor:pointer;outline:none;flex-shrink:0}
.btn-new-retrait{display:inline-flex;align-items:center;gap:.4375rem;padding:.625rem 1.125rem;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;white-space:nowrap;box-shadow:0 1px 2px rgba(16,24,40,.08);transition:transform .15s}
.btn-new-retrait:hover{transform:none}
.btn-new-retrait svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.4}

/* ── TABLE (desktop) ──────────────────────────── */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse}.rt-vers .rt-somme{color:var(--text-2);font-weight:600;font-variant-numeric:tabular-nums}
.tx-table th{padding:.625rem .875rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:.6875rem .875rem;border-bottom:1px solid var(--border);font-size:.875rem;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.statut-pill{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.statut-pill.doute{background:var(--warning-soft,rgba(245,158,11,.14));color:var(--warning-texte,#b45309)}[data-theme=dark] .statut-pill.doute{color:#fbbf24}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending,.statut-pill.processing{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed{background:var(--danger-soft);color:var(--danger)}
/* Destinataire d'un retrait : réseau et numéro entier (D-153) */
.rt-vers{display:flex;align-items:center;gap:.75rem;min-width:0}.rt-vers>span:last-child{min-width:0}.rt-vers b{display:block;font-size:.9375rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums;white-space:nowrap}.rt-vers small{display:block;font-size:.875rem;color:var(--text-3)}
.motif-echec-inline{display:block;font-size:.875rem;color:var(--danger);margin-top:.25rem;max-width:22rem;white-space:normal;line-height:1.4}
.tx-table .rt-quand{white-space:nowrap;color:var(--text-2)}.rt-quand small{display:block;font-size:.875rem;color:var(--text-3)}
.empty-tx{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.3125rem .75rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.btn-detail svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.btn-detail.verify:hover{border-color:var(--warning);color:var(--warning);background:var(--warning-soft)}

/* ── MOBILE CARDS ─────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:.625rem}
.m-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:.875rem}
.m-card-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:.5rem;gap:.5rem}
.m-card-amount{font-size:1.1875rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-top:.625rem}.m-card .motif-echec-inline{max-width:none;min-width:0;margin-top:.5rem}
.m-card-date{font-size:.875rem;color:var(--text-3)}
.m-card-btn{min-height:2.5rem;display:inline-flex;align-items:center;gap:.3125rem;padding:.375rem .75rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer}
.m-card-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}
@media(max-width:900px){.table-card{display:none}.mobile-list{display:flex}}

/* ── DETAIL / NEW WITHDRAWAL MODAL (shared bottom-sheet style) ── */
.rt-voile{display:none;position:fixed;inset:0;z-index:9999;background:rgba(10,14,36,.6);align-items:center;justify-content:center}
.rt-voile.open{display:flex;animation:fadeIn .18s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.rt-fenetre{color:var(--text);display:flex;flex-direction:column;background:var(--surface);width:100%;height:100vh;height:100dvh;overflow:hidden}
.rt-haut{flex:none;display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;padding-top:calc(.75rem + env(safe-area-inset-top,0px));border-bottom:1px solid var(--border)}
.rt-titre-f{flex:1;min-width:0;font-size:1.125rem;font-weight:600;color:var(--text)}
.rt-fermer{flex:none;width:2.75rem;height:2.75rem;margin-right:-.5rem;border-radius:.625rem;border:none;background:none;color:var(--text-2);display:flex;align-items:center;justify-content:center;cursor:pointer}
.rt-fermer:hover{background:var(--bg);color:var(--text)}
.rt-fermer svg{width:1.25rem;height:1.25rem;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round}
/* Téléphone : plein écran, le récapitulatif et le bouton restent sous le pouce. Ordinateur : la saisie à gauche, ce qui va partir à droite. */
.rt-form{flex:1;min-height:0;display:grid;grid-template:minmax(0,1fr) auto/minmax(0,1fr)}
.rt-saisie{min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:1.25rem 1rem;display:grid;gap:1.5rem;align-content:start;grid-template-columns:minmax(0,1fr)}
.rt-recap{border-top:1px solid var(--border);background:var(--surface);padding:.75rem 1rem calc(.75rem + env(safe-area-inset-bottom,0px));display:grid;gap:.75rem;grid-template-columns:minmax(0,1fr)}
.rt-recap-t,.rt-recap dl{display:none}
.rt-part{display:flex;align-items:center;justify-content:space-between;gap:.75rem;font-variant-numeric:tabular-nums;color:var(--text)}
.rt-part strong{font-size:1.0625rem;white-space:nowrap}.rt-part span{font-size:.9375rem;text-align:right}.rt-part.vide{display:none}
@media(min-width:760px){
.rt-voile{padding:1.5rem}
.rt-fenetre{max-width:56rem;height:auto;max-height:min(52rem,calc(100vh - 3rem));border-radius:1rem;border:1px solid var(--border)}
.rt-haut{padding:1rem 1.5rem}
.rt-form{grid-template:minmax(0,1fr)/minmax(0,1fr) 20rem}
.rt-saisie{padding:1.5rem}
.rt-recap{border-top:0;border-left:1px solid var(--border);background:var(--bg);padding:1.5rem;gap:1rem;align-content:start;overflow-y:auto}
.rt-recap-t{display:block;margin:0;font-size:1rem;font-weight:600;color:var(--text)}
.rt-part,.rt-part.vide{display:grid;justify-content:stretch;gap:.25rem;padding-bottom:1rem;border-bottom:1px solid var(--border)}
.rt-part strong{font-size:1.75rem;line-height:1.2;white-space:normal}.rt-part span{text-align:left;font-size:1.0625rem;font-weight:600}
.rt-recap dl{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.625rem 1rem;margin:0;font-size:.875rem}.rt-recap dt{color:var(--text-3)}.rt-recap dd{margin:0;text-align:right;color:var(--text);font-weight:600;font-variant-numeric:tabular-nums}
}

/* Form (new withdrawal) */
.form-inp{padding:.6875rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font:inherit;font-size:1rem;color:var(--text);background:var(--bg);outline:none;width:100%}
.form-inp:focus,.rt-form :is(.rt-montant,.rt-tel):focus-within,.rt-form select:focus{border-color:var(--accent);outline:none}
#rtBlocNouveau,#rtBlocGarde,.rt-numeros{grid-template-columns:minmax(0,1fr)}.rt-form>*,#rtBlocNouveau>*{min-width:0}
.rt-form [hidden]{display:none!important}
.rt-form button{font:inherit;cursor:pointer}.rt-form button:focus-visible,.rt-garder input:focus-visible{outline:2px solid var(--accent);outline-offset:2px}
/* Passerelle du retrait (D-156) */
.rt-pass{border:1.5px solid var(--border);border-radius:.875rem;background:var(--surface);overflow:hidden}
.rt-pass button{display:flex;align-items:center;gap:.75rem;width:100%;min-width:0;padding:.75rem .875rem;border:0;background:none;color:var(--text);text-align:left}
.rt-pass img{flex:none;border-radius:.5625rem}.rt-pass button>span{min-width:0;flex:1}.rt-pass :is(b,strong,small){display:block}
.rt-pass small{font-size:.875rem;line-height:1.35;color:var(--text-3)}.rt-pass b{font-size:.9375rem;font-weight:600}
.rt-pass .rt-pass-s{flex:none;text-align:right}.rt-pass-s strong{font-size:1.0625rem;font-variant-numeric:tabular-nums;white-space:nowrap}
.rt-pass-b svg{flex:none;width:1.125rem;height:1.125rem;fill:none;stroke:var(--text-3);stroke-width:2;transition:transform .18s}.rt-pass-b[aria-expanded=true] svg{transform:rotate(180deg)}
.rt-pass-l{border-top:1px solid var(--border);padding:.375rem}.rt-pass-l button{padding:.625rem .5rem;border-radius:.625rem}.rt-pass-l button:not(:disabled):hover,.rt-pass-l button[aria-checked=true]{background:var(--accent-soft)}
.rt-pass-l button:disabled{cursor:default}.rt-pass-l button:disabled :is(img,b){opacity:.5}
.rt-mode{display:flex;background:var(--bg);border:1px solid var(--border);border-radius:.625rem;padding:.1875rem}
.rt-mode button{border:0;background:none;color:var(--text-2);min-height:2.5rem;padding:0 .875rem;border-radius:.4375rem;font-size:.875rem;font-weight:600}
.rt-mode button[aria-pressed=true]{background:var(--accent);color:#fff}
.rt-note{font-size:.875rem;line-height:1.5;color:var(--text-3);margin:0}
.rt-titre{display:block;font-size:.875rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.rt-montant{display:flex;align-items:baseline;gap:.5rem;border:1.5px solid var(--border);border-radius:.75rem;background:var(--bg);padding:.625rem .875rem}
.rt-montant input{flex:1;min-width:0;border:0;background:none;outline:none;font:inherit;font-size:1.75rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums;appearance:textfield;-moz-appearance:textfield}
.rt-montant input::-webkit-inner-spin-button{display:none}.rt-montant input[aria-invalid=true]{color:#c62828}.rt-montant span{color:var(--text-3);font-weight:600}
.rt-parts{display:flex;gap:.5rem;margin-top:.5rem}.rt-parts button{flex:1;min-height:2.75rem;border:1px solid var(--border);border-radius:.5625rem;background:var(--surface);color:var(--text-2);font-size:.875rem;font-weight:600}
.rt-parts button[aria-pressed=true]{border-color:var(--accent);background:var(--accent-soft);color:var(--text)}.rt-parts+.rt-note{margin-top:.5rem}
.rt-numeros{display:grid;gap:.5rem}
.rt-num{display:flex;align-items:center;border:1.5px solid var(--border);border-radius:.75rem;background:var(--surface)}
.rt-num.est{border-color:var(--accent);background:var(--accent-soft)}
.rt-num-c{flex:1;min-width:0;display:flex;align-items:center;gap:.75rem;padding:.6875rem .75rem;border:0;background:none;text-align:left;color:var(--text)}
.rt-num-t{min-width:0}.rt-num-t b{display:block;font-size:.9375rem;font-variant-numeric:tabular-nums}.rt-num-t small{display:block;font-size:.875rem;color:var(--text-3)}
.rt-num-x{flex:none;min-width:2.75rem;min-height:2.75rem;border:0;background:none;color:var(--text-3);font-size:.875rem;padding:0 .625rem}.rt-num-x.sur{color:#c62828;font-weight:600}
.rt-num-x svg{width:.9375rem;height:.9375rem;stroke:currentColor;stroke-width:2;fill:none}
.rt-logo{flex:none;display:grid;place-items:center;width:2.625rem;height:2.625rem;border-radius:.75rem;font-size:.875rem;font-weight:600;letter-spacing:-.02em}
.rt-lien{justify-self:start;border:0;background:none;color:var(--accent-texte,var(--accent));font-size:.875rem;font-weight:600;padding:.5rem 0}
.rt-ligne{display:flex;align-items:center;justify-content:space-between;gap:.625rem;margin-bottom:.5rem}.rt-ligne .rt-titre{margin:0}
.rt-ligne select{border:1px solid var(--border);border-radius:.5625rem;background:var(--surface);color:var(--text);font:inherit;font-size:.875rem;padding:.4375rem .625rem;max-width:60%;min-height:2.5rem}
.rt-reseaux{display:grid;grid-template-columns:repeat(auto-fit,minmax(6.5rem,1fr));gap:.5rem}
.rt-res{display:grid;justify-items:center;gap:.4375rem;padding:.75rem .375rem;border:1.5px solid var(--border);border-radius:.75rem;background:var(--surface);color:var(--text);font-size:.875rem!important;font-weight:600;line-height:1.25;text-align:center}
.rt-res.est{border-color:var(--accent);background:var(--accent-soft)}
#rtBlocNouveau{display:grid;gap:1.125rem}#rtBlocGarde{display:grid;gap:.875rem}
.rt-tel{display:flex;align-items:center;border:1.5px solid var(--border);border-radius:.75rem;background:var(--bg);overflow:hidden}
.rt-tel span{padding:0 .25rem 0 .875rem;color:var(--text-2);font-weight:600}.rt-tel input{flex:1;min-width:0;border:0;background:none;outline:none;font:inherit;font-size:1.125rem;color:var(--text);padding:.8125rem .75rem .8125rem .375rem;letter-spacing:.02em}
.rt-garder{display:flex;align-items:center;gap:.625rem;font-size:.875rem;color:var(--text);cursor:pointer}.rt-garder input{width:1.1875rem;height:1.1875rem;accent-color:var(--accent);flex:none}
.rt-erreur{margin:0;padding:.6875rem .8125rem;border-radius:.625rem;background:rgba(198,40,40,.1);color:#c62828;font-size:.875rem;line-height:1.45}
[data-theme=dark] .rt-erreur,html.dark .rt-erreur{color:#ff9d9d}
.rt-envoyer{justify-content:center;width:100%;min-height:3.125rem;font-size:.9375rem!important}
.rt-manque{margin:0;font-size:.9375rem;line-height:1.4;color:var(--text-2);text-align:center}.rt-manque.appel{color:var(--danger);font-weight:600}
.rt-code{margin:auto;width:calc(100% - 2rem);max-width:26rem;padding:1.5rem;border:1px solid var(--border);border-radius:1rem;background:var(--surface);color:var(--text)}
.rt-code::backdrop{background:rgba(0,0,0,.6)}
.rt-suite{text-align:center}.rt-suite-i{display:grid;place-items:center;width:3.5rem;height:3.5rem;margin:0 auto 1rem;border-radius:50%;background:rgba(245,158,11,.16);color:#b45309}[data-theme=dark] .rt-suite-i{color:#fbbf24}
.rt-suite-i svg{width:1.75rem;height:1.75rem;fill:none;stroke:currentColor;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round}.rt-suite-i path{display:none}.rt-suite-i[data-ton=ok] .ok,.rt-suite-i[data-ton=ko] .ko,.rt-suite-i[data-ton=attente] .attente{display:block}
.rt-suite-i[data-ton=ok]{background:var(--success-soft);color:var(--success)}.rt-suite-i[data-ton=ko]{background:var(--danger-soft,rgba(239,68,68,.14));color:var(--danger)}
.rt-suite-i[data-ton=cours]{background:none;border:3px solid var(--border);border-top-color:var(--accent);animation:rtTour .8s linear infinite}@keyframes rtTour{to{transform:rotate(360deg)}}
.rt-suite blockquote{margin:0 0 .75rem;padding:.75rem .875rem;border-radius:.625rem;background:var(--bg);font-size:.9375rem;line-height:1.45;color:var(--text);overflow-wrap:anywhere}.rt-suite-x{margin:0 0 1.25rem;font-size:.9375rem;line-height:1.5;color:var(--text-2)}.rt-suite .rt-envoyer{width:100%;justify-content:center}
.rt-code h2{margin:0;font-size:1.125rem;font-weight:600}
.rt-code-quoi{display:grid;gap:.125rem;margin:1rem 0 1.25rem;font-variant-numeric:tabular-nums}.rt-code-quoi strong{font-size:1.5rem;line-height:1.25}.rt-code-quoi span{font-size:.9375rem;color:var(--text-2)}
.rt-code .rt-erreur{margin-top:.75rem}.rt-code [hidden]{display:none}
.rt-code-pied{display:grid;grid-template-columns:1fr 1fr;gap:.625rem;margin-top:1.25rem}.rt-code-pied button{min-height:2.875rem;justify-content:center;font-size:.9375rem}
.btn-submit{padding:.625rem 1.25rem;border-radius:var(--radius-sm);border:none;background:var(--grad);color:#fff;font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4375rem}
.btn-submit:disabled{opacity:.6;cursor:not-allowed}
</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-tx-volet.css?v=<?= (int) @filemtime(public_path('css/ph-tx-volet.css')) ?>">
<script src="<?= BASE_PATH ?>/js/ph-tx-volet.js?v=<?= (int) @filemtime(public_path('js/ph-tx-volet.js')) ?>"></script>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('Retrait','Administration &rsaquo; Retrait',$totalNotifs,$adminInitials,$adminAvatar,$adminName,true); ?>

<div class="content">

    <?= \App\Support\Paiement\Devises::script() ?>
    <?php require app_path('Legacy/admin__soldes.php'); ?>

    <!-- STATS -->
    <div class="ph-devise-ligne"><h2 class="rt-calcul">Calculé par le site</h2><div><?php include app_path('Legacy/admin__choix_devise.php'); ?></div></div>
    <div class="stats-row">
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v" id="statRevenue">0</div><div class="scard-lbl ph-l" title="Montants des achats crédités par Moneroo (paiements réussis et vérifiés), hors frais payés par les clients">Montants reçus</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v" id="statRetire">0</div><div class="scard-lbl ph-l">Retrait effectué</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v green" id="statSolde">0</div><div class="scard-lbl ph-l">Retirable d’après nos paiements</div></div>
        </div>
        <div class="scard ph-kpi ph-ok">
            <div class="scard-content"><div class="scard-val ph-v orange" id="statAttente">0</div><div class="scard-lbl ph-l">En attente (<span id="statAttenteNb">0</span>)</div></div>
        </div>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-inp" id="rtSearch" placeholder="Référence, destinataire, méthode…">
        </div>
        <select class="fsel" id="rtStatutFilter">
            <option value="">Tous les statuts</option>
            <option value="success">Réussis</option>
            <option value="pending">En attente</option>
            <option value="failed">Échoués</option>
        </select>
        <span class="tx-count" id="rtCount" style="font-size:.875rem;color:var(--text-3);font-weight:600;white-space:nowrap"><?= $nbTotal ?> retrait<?= $nbTotal>1?'s':'' ?></span>
        <button class="btn-new-retrait" onclick="openNewRetrait()">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nouveau retrait
        </button>
    </div>

    <!-- TABLE (desktop) -->
    <div class="table-card">
        <div class="table-scroll">
            <table class="tx-table">
                <thead>
                    <tr>
                        <th>Versé à</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="rtTableBody">
                <?php if(empty($retraits)): ?>
                    <tr><td colspan="4"><div class="empty-tx">Aucun retrait effectué pour le moment</div></td></tr>
                <?php else: foreach($retraits as $r): ?>
                    <tr class="tx-row" tabindex="0" data-tx-idx="<?= $r['_idx'] ?>"
                        data-idx="<?= $r['_idx'] ?>"
                        data-search="<?= strtolower(htmlspecialchars(($r['reference']??'').($r['destinataire_nom']??'').($r['destinataire_msisdn']??'').' '.\App\Support\Paiement\ReseauxRetrait::lisible((string)($r['destinataire_msisdn']??'')).' '.$reseauNom((string)($r['methode']??'')))) ?>"
                        data-statut="<?= htmlspecialchars($r['statut']) ?>"
                        data-mode="<?= htmlspecialchars($r['mode']) ?>"
                        data-montant="<?= (float)($r['montant']??0) ?>">
                        <td>
                            <div class="rt-vers"><?= $reseauPastille((string) $r['methode']) ?>
                                <span><b><?= htmlspecialchars(\App\Support\Paiement\ReseauxRetrait::lisible((string) $r['destinataire_msisdn']) ?: '—') ?></b><small><?= htmlspecialchars($reseauNom((string) $r['methode']) . ($r['destinataire_nom'] ? ' (' . $r['destinataire_nom'] . ')' : '')) ?></small><small class="rt-somme"><?= htmlspecialchars(\App\Support\Paiement\Devises::montant($r['montant'], $r['devise'])) ?></small></span>
                            </div>
                        </td>
                        <td>
                            <span class="statut-pill <?= htmlspecialchars($r['statut']) ?>"><?= htmlspecialchars(\App\Support\Paiement\RetraitSuivi::libelle($r['statut'])[0]) ?></span>
                            <?php if (($pq = $raison($r)) !== ''): ?><span class="motif-echec-inline"><?= htmlspecialchars($pq) ?></span><?php endif; ?>
                        </td>
                        <td class="rt-quand"><?= htmlspecialchars($r['date_fmt']) ?><small><?= htmlspecialchars($r['reference']) ?></small></td>
                        <td>
<div style="display:flex;gap:.375rem;flex-wrap:nowrap;align-items:center">
                            <button class="btn-detail" onclick="openDetail(<?= $r['_idx'] ?>)">
                                Détail
                                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                            </button>
                            <?php if (in_array($r['statut'], ['pending','processing'], true)): ?>
                            <button class="btn-detail verify" onclick="verifyRetrait(<?= $r['id'] ?>, this)">
                                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg>
                                Vérifier
                            </button>
                            <?php endif; ?>
                        </div>
</td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MOBILE CARDS -->
    <div class="mobile-list" id="rtMobileList">
        <?php foreach($retraits as $r): ?>
        <div class="m-card tx-row" tabindex="0" data-tx-idx="<?= $r['_idx'] ?>"
             data-idx="<?= $r['_idx'] ?>"
             data-search="<?= strtolower(htmlspecialchars(($r['reference']??'').($r['destinataire_nom']??'').($r['destinataire_msisdn']??'').' '.\App\Support\Paiement\ReseauxRetrait::lisible((string)($r['destinataire_msisdn']??'')).' '.$reseauNom((string)($r['methode']??'')))) ?>"
             data-statut="<?= htmlspecialchars($r['statut']) ?>"
             data-mode="<?= htmlspecialchars($r['mode']) ?>"
             data-montant="<?= (float)($r['montant']??0) ?>">
            <div class="m-card-top">
                <span class="m-card-amount"><?= htmlspecialchars(\App\Support\Paiement\Devises::montant($r['montant'], $r['devise'])) ?></span>
                <span class="statut-pill <?= htmlspecialchars($r['statut']) ?>"><?= htmlspecialchars(\App\Support\Paiement\RetraitSuivi::libelle($r['statut'])[0]) ?></span>
            </div>
            <div class="rt-vers"><?= $reseauPastille((string) $r['methode']) ?>
                <span><b><?= htmlspecialchars(\App\Support\Paiement\ReseauxRetrait::lisible((string) $r['destinataire_msisdn']) ?: '—') ?></b><small><?= htmlspecialchars($reseauNom((string) $r['methode']) . ($r['destinataire_nom'] ? ' (' . $r['destinataire_nom'] . ')' : '')) ?></small></span>
            </div>
            <?php if (($pq = $raison($r)) !== ''): ?><span class="motif-echec-inline"><?= htmlspecialchars($pq) ?></span><?php endif; ?>
            <div class="m-card-foot">
                <span class="m-card-date"><?= htmlspecialchars($r['date_fmt']) ?></span>
                <div style="display:flex;gap:.375rem">
                    <?php if (in_array($r['statut'], ['pending','processing'], true)): ?>
                    <button class="m-card-btn" onclick="verifyRetrait(<?= $r['id'] ?>, this)">Vérifier</button>
                    <?php endif; ?>
                    <button class="m-card-btn" onclick="openDetail(<?= $r['_idx'] ?>)">Détail</button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($retraits)): ?>
        <div class="empty-tx">Aucun retrait effectué pour le moment</div>
        <?php endif; ?>
    </div>

</div>
</div>

<!-- NEW WITHDRAWAL MODAL -->
<div class="rt-voile" id="newRetraitOverlay" onclick="if(event.target===this) closeNewRetrait()">
    <div class="rt-fenetre" role="dialog" aria-modal="true" aria-labelledby="rtTitre">
        <div class="rt-haut">
            <div class="rt-titre-f" id="rtTitre">Nouveau retrait</div>
            <div class="rt-mode" id="rtMode" role="group" aria-label="Argent réel ou essai">
                <button type="button" data-mode="live" aria-pressed="true">Réel</button><button type="button" data-mode="sandbox" aria-pressed="false">Essai</button>
            </div>
            <button type="button" class="rt-fermer" onclick="closeNewRetrait()" aria-label="Fermer">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
            <form id="retraitForm" class="rt-form" autocomplete="off" novalidate>
              <div class="rt-saisie">
                <?php $rtPass = \App\Services\Payment\SoldesPasserelles::LISTE; $rtPeut = \App\Services\Payment\SoldesPasserelles::RETRAITS; uksort($rtPass, fn ($a, $b) => in_array($b, $rtPeut, true) <=> in_array($a, $rtPeut, true)); ?>
                <div class="rt-pass">
                    <button type="button" class="rt-pass-b" id="rtPassB" aria-expanded="false" aria-controls="rtPassL">
                        <img id="rtPassI" src="<?= BASE_PATH ?>/img/passerelles/<?= $rtPeut[0] ?>.png" alt="" width="40" height="40">
                        <span><small>Retirer par</small><b id="rtPassN"><?= $rtPass[$rtPeut[0]]['nom'] ?></b></span>
                        <span class="rt-pass-s"><small>Solde à retirer</small><strong id="rtSolde">0 FCFA</strong></span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                    <div class="rt-pass-l" id="rtPassL" role="radiogroup" aria-label="Passerelle du retrait" hidden>
                    <?php foreach ($rtPass as $rtPc => $rtPp): $rtOk = in_array($rtPc, $rtPeut, true); ?>
                        <button type="button" role="radio" data-pass="<?= $rtPc ?>" data-nom="<?= htmlspecialchars($rtPp['nom']) ?>" aria-checked="<?= $rtPc === $rtPeut[0] ? 'true' : 'false' ?>"<?= $rtOk ? '' : ' disabled' ?>><img src="<?= BASE_PATH ?>/img/passerelles/<?= $rtPc ?>.png" alt="" width="32" height="32"><span><b><?= htmlspecialchars($rtPp['nom']) ?></b><small><?= $rtOk ? 'Envoie vers les réseaux reliés à votre compte' : 'Pas encore disponible pour les retraits' ?></small></span></button>
                    <?php endforeach; ?>
                    </div>
                </div>
                <p class="rt-note" id="rtModeNote" hidden>Mode essai : aucun argent n'est envoyé.</p>

                <div class="rt-champ">
                    <label class="rt-titre" for="rtMontant">Montant</label>
                    <div class="rt-montant"><input type="number" inputmode="decimal" min="0" step="any" id="rtMontant" placeholder="0"><span id="rtUnite">FCFA</span></div>
                    <p class="rt-note" id="rtEnvoi" aria-live="polite" hidden></p>
                </div>

                <div class="rt-champ" id="rtBlocNumeros" hidden>
                    <span class="rt-titre">Vers quel numéro ?</span>
                    <div id="rtNumeros" class="rt-numeros"></div>
                </div>

                <div id="rtBlocNouveau" hidden>
                    <div class="rt-champ">
                        <div class="rt-ligne"><span class="rt-titre">Réseau</span>
                            <select id="rtPays" aria-label="Pays"><?php foreach (\App\Support\Paiement\ReseauxRetrait::tous() as $rtc => $rtp): ?><option value="<?= $rtc ?>"><?= htmlspecialchars($rtp['nom']) ?></option><?php endforeach; ?></select></div>
                        <div class="rt-reseaux" id="rtReseaux" role="radiogroup" aria-label="Réseau"></div>
                    </div>
                    <div class="rt-champ" id="rtBlocEssais" hidden>
                        <span class="rt-titre">Résultat à essayer</span>
                        <div class="rt-parts" id="rtEssais"></div>
                        <p class="rt-note" id="rtEssaisNote"></p>
                    </div>
                    <div class="rt-champ">
                        <label class="rt-titre" for="rtMsisdn">Numéro</label>
                        <div class="rt-tel"><span id="rtIndicatif">+229</span><input type="tel" inputmode="tel" id="rtMsisdn" autocomplete="off"></div>
                    </div>
                    <div id="rtBlocGarde">
                        <label class="rt-garder"><input type="checkbox" id="rtGarder" checked><span>Enregistrer ce numéro pour la prochaine fois</span></label>
                    </div>
                </div>

              </div>
              <div class="rt-recap">
                <p class="rt-recap-t">Ce qui va partir</p>
                <div class="rt-part vide" id="rtPart" aria-live="polite"><strong id="rtRecapMontant"></strong><span id="rtRecapNumero"></span></div>
                <dl><dt>Passerelle</dt><dd id="rtRecapPass"><?= $rtPass[$rtPeut[0]]['nom'] ?></dd><dt>Réseau</dt><dd id="rtRecapReseau"></dd><dt>Il restera</dt><dd id="rtRecapReste"></dd></dl>
                <p class="rt-erreur" id="rtErreur" role="alert" hidden></p>
                <p class="rt-manque" id="rtManque" aria-live="polite"></p>
                <button type="submit" class="btn-submit rt-envoyer" id="rtSubmitBtn">Retirer</button>
              </div>
            </form>
    </div>
</div>

<!-- D-153 : mot de passe de l'administrateur, demandé au moment d'envoyer l'argent -->
<dialog class="rt-code" id="rtCode" aria-labelledby="rtCodeT">
    <form id="rtCodeForm" autocomplete="off" novalidate>
        <h2 id="rtCodeT">Confirmer le retrait</h2>
        <p class="rt-code-quoi"><strong id="rtCodeMontant"></strong><span id="rtCodeVers"></span></p>
        <label class="rt-titre" for="rtMdp">Votre mot de passe administrateur</label>
        <input class="form-inp" type="password" id="rtMdp" autocomplete="current-password">
        <p class="rt-erreur" id="rtCodeErreur" role="alert" hidden></p>
        <div class="rt-code-pied"><button type="button" class="btn-detail" id="rtCodeNon">Annuler</button><button type="submit" class="btn-submit" id="rtCodeOui">Confirmer</button></div>
    </form>
</dialog>
<!-- D-158 : la fenêtre attend la réponse de la passerelle et la montre telle quelle -->
<dialog class="rt-code rt-suite" id="rtSuite" aria-labelledby="rtSuiteT">
    <div class="rt-suite-i" id="rtSuiteI" data-ton="cours" aria-hidden="true"><svg viewBox="0 0 24 24"><path class="ok" d="M5 12.5l4.5 4.5L19 7.5"/><path class="ko" d="M7 7l10 10M17 7L7 17"/><path class="attente" d="M12 7v5.5l3.5 2"/></svg></div>
    <h2 id="rtSuiteT" aria-live="polite"></h2>
    <p class="rt-code-quoi"><strong id="rtSuiteM"></strong><span id="rtSuiteV"></span></p>
    <blockquote id="rtSuiteP" hidden></blockquote>
    <p class="rt-suite-x" id="rtSuiteX"></p>
    <button type="button" class="btn-submit rt-envoyer" id="rtSuiteF">Fermer</button>
</dialog>

<?php adminFooterScripts(); ?>
<script>
const RT_DATA = <?= $retraitsJson ?>;
const MODE_STATS = <?= json_encode($modeStats, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const SOLDE_DISPONIBLE = <?= json_encode($soldeDisponible, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

function fmtMontant(n) {
    return phArgent(n);
}
function escHtml(s) {
    if (!s && s!==0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Interrupteur Sandbox / Live de l'en-tête (état partagé avec le Tableau de bord / Historique paiements) ──
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';
let currentRevMode = 'live';
// Mise à jour sur place : tableau, liste mobile, compteurs et soldes (sans rechargement).
document.addEventListener('ph:devise', function () { applyRevMode(currentRevMode, false); phRefreshRetraits(); });
function phRefreshRetraits() {
    return phLiveSwap(['#rtTableBody', '#rtMobileList']).then(function (r) {
        try {
            var ms = r && r.html && r.html.match(/const MODE_STATS = (\{[\s\S]*?\});\n/);
            var sd = r && r.html && r.html.match(/const SOLDE_DISPONIBLE = (\{[\s\S]*?\});\n/);
            if (ms) { var a = JSON.parse(ms[1]); Object.keys(MODE_STATS).forEach(function (k) { delete MODE_STATS[k]; }); Object.assign(MODE_STATS, a); }
            if (sd) { var b = JSON.parse(sd[1]); Object.keys(SOLDE_DISPONIBLE).forEach(function (k) { delete SOLDE_DISPONIBLE[k]; }); Object.assign(SOLDE_DISPONIBLE, b); }
            if (typeof applyRevMode === 'function') applyRevMode(currentRevMode, false);
            if (typeof filterRt === 'function') filterRt();
        } catch (e) {}
    });
}

function applyRevMode(mode, save) {
    currentRevMode = (mode === 'sandbox' || mode === 'live') ? mode : 'live';
    const switchEl = document.getElementById('revModeSwitch');
    if (switchEl) switchEl.querySelectorAll('.topbar-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === currentRevMode));

    const stats = MODE_STATS[currentRevMode] || {revenue:0,retire:0,attente:0,nbAttente:0};
    const solde = SOLDE_DISPONIBLE[currentRevMode] || 0;
    document.getElementById('statRevenue').textContent    = fmtMontant(stats.revenue);
    document.getElementById('statRetire').textContent     = fmtMontant(stats.retire);
    document.getElementById('statSolde').textContent      = fmtMontant(solde);
    document.getElementById('statAttente').textContent    = fmtMontant(stats.attente);
    document.getElementById('statAttenteNb').textContent  = stats.nbAttente;

    filterRt();
    window.PH_SOLDES_MODE = currentRevMode;
    if (window.phSoldesMode) phSoldesMode(currentRevMode);
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, currentRevMode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }
(function initRevMode(){
    let saved = phModeGarde();   // dernier choix fait sur cet appareil
    applyRevMode(saved, false);
})();

// ── FILTER TABLE ─────────────────────────────────
function filterRt() {
    const s  = document.getElementById('rtSearch').value.toLowerCase().trim();
    const st = document.getElementById('rtStatutFilter').value.toLowerCase();
    const md = currentRevMode;
    let count = 0;

    document.querySelectorAll('#rtTableBody .tx-row').forEach(row => {
        const ms  = !s || row.dataset.search.includes(s);
        const stt = row.dataset.statut === 'processing' ? 'pending' : row.dataset.statut;
        const mst = !st || stt === st;
        const mmd = !md || row.dataset.mode === md;
        const show = ms && mst && mmd;
        row.style.display = show ? '' : 'none';
        if (show) count++;
    });
    document.querySelectorAll('#rtMobileList .tx-row').forEach(card => {
        const ms  = !s || card.dataset.search.includes(s);
        const stt = card.dataset.statut === 'processing' ? 'pending' : card.dataset.statut;
        const mst = !st || stt === st;
        const mmd = !md || card.dataset.mode === md;
        card.style.display = (ms && mst && mmd) ? '' : 'none';
    });

    document.getElementById('rtCount').textContent = count + ' retrait' + (count>1?'s':'');
}
document.getElementById('rtSearch').addEventListener('input', filterRt);
document.getElementById('rtStatutFilter').addEventListener('change', filterRt);

function rtDemander() {
    return new Promise(function (ok) {
        const f = document.createElement('dialog');
        f.setAttribute('aria-labelledby', 'rtDemT');
        f.style.cssText = 'margin:auto;border:1px solid var(--border);border-radius:12px;padding:24px;max-width:420px;width:calc(100% - 32px);background:var(--surface);color:var(--text)';
        f.innerHTML = '<h2 id="rtDemT" style="margin:0 0 .625rem;font-size:1.0625rem;font-weight:600">Ce retrait est-il parti ?</h2><p style="margin:0 0 1.125rem;line-height:1.6;color:var(--text-2)">Moneroo n’avait pas répondu. Ouvrez votre compte Moneroo et cherchez ce retrait. S’il y est, ne faites rien : la liste se mettra à jour. S’il n’y est pas, le montant redevient disponible.</p>'
            + '<div style="display:flex;gap:.625rem;flex-wrap:wrap"><button type="button" data-n style="flex:1;min-height:2.75rem;border:0;border-radius:.5rem;background:#173dff;color:#fff;font-family:inherit;font-weight:600;font-size:.875rem;cursor:pointer">Il n’y est pas</button><button type="button" data-o class="btn-detail" style="flex:1;min-height:2.75rem">Je ne sais pas encore</button></div>';
        const fin = v => { f.close(); f.remove(); ok(v); };
        f.querySelector('[data-n]').onclick = () => fin(true); f.querySelector('[data-o]').onclick = () => fin(false);
        f.addEventListener('cancel', e => { e.preventDefault(); fin(false); });
        document.body.appendChild(f); f.showModal();
        f.style.boxShadow = '0 0 0 100vmax rgba(0,0,0,.6)';   // fond assombri
    });
}

async function verifyRetrait(id, btn, pasParti) {
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Vérification…';
    try {
        const r = await fetch('<?= BASE_PATH ?>/api/admin/retraits/verify', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id: id, csrf_token: CSRF_TOKEN, pas_parti: pasParti === true}),
        });
        const d = await r.json();
        if (d.sans_reponse) {   // Moneroo n'a pas répondu à l'envoi (D-096) : seul un regard sur Moneroo tranche
            btn.disabled = false; btn.innerHTML = originalHtml;
            if (await rtDemander()) verifyRetrait(id, btn, true);
            return;
        }
        if (d.success) {
            if (d.statut === 'pending') {
                showToast('Toujours en attente chez la passerelle.', 'error');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            } else {
                const e = d.ecran || {};
                showToast((e.titre || 'Statut mis à jour') + (e.passerelle ? ' : ' + e.passerelle : '.'), e.ton === 'ok' ? 'success' : 'error');
                phRefreshRetraits();
            }
        } else {
            showToast((d.message || 'Erreur de vérification') + (d.technique && (d.message || '').indexOf(d.technique) < 0 ? ' — ' + d.technique : ''), 'error');
            if (d.technique) console.error('[Retrait] ' + d.technique);
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    } catch (err) {
        showToast('Erreur réseau', 'error');
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    }
}

// ── D-060 : détail d'un retrait dans le volet latéral commun (comme les transactions et les offres d'emploi) ──
function openDetail(idx) { const r = RT_DATA[idx]; if (r && window.PHTxVolet) PHTxVolet.ouvrir(r.volet); }
function closeDetail() { if (window.PHTxVolet) PHTxVolet.fermer(); }
if (window.PHTxVolet) PHTxVolet.brancher(function (idx) { const r = RT_DATA[idx]; return r ? r.volet : null; });

// ── D-060 : suivi automatique des retraits en attente (toutes les 20 s, page visible) : Moneroo est relu côté serveur ──
(function () {
  let enCours = false;
  function suivre() {
    if (enCours || document.hidden) return;
    const ids = RT_DATA.filter(r => (r.statut === 'pending' || r.statut === 'processing') && r.moneroo_payout_id).map(r => r.id).slice(0, 5);
    if (!ids.length) return;
    enCours = true;
    Promise.all(ids.map(id => fetch('<?= BASE_PATH ?>/api/admin/retraits/verify', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id: id, csrf_token: CSRF_TOKEN}) })
      .then(r => r.json()).catch(() => null)))
      .then(res => { if (res.some(d => d && d.success && d.statut !== 'pending')) phRefreshRetraits(); })
      .then(() => { enCours = false; }, () => { enCours = false; });
  }
  setInterval(suivre, 20000);
  setTimeout(suivre, 3000);
})();

document.addEventListener('keydown', e => { if(e.key==='Escape'){ closeNewRetrait(); } });
</script>
<script>window.PH_RETRAIT = <?= json_encode(['pays' => \App\Support\Paiement\ReseauxRetrait::tous(), 'essai' => \App\Support\Paiement\ReseauxRetrait::ESSAI, 'essais' => \App\Support\Paiement\ReseauxRetrait::ESSAIS,
    'numeros' => \App\Services\Payment\NumerosRetrait::liste((int) $adminId), 'jeton' => csrf_token(), 'base' => BASE_PATH], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="<?= BASE_PATH ?>/js/ph-retrait.js?v=<?= (int) @filemtime(public_path('js/ph-retrait.js')) ?>"></script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
