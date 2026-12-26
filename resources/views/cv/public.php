<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $metaTitle ?> · <?= htmlspecialchars($appDisplayName) ?></title>
<meta property="og:site_name" content="<?= htmlspecialchars($appDisplayName) ?>">
<meta name="description" content="<?= $metaDescription ?>">
<meta property="og:title"       content="<?= $metaTitle ?>">
<meta property="og:description" content="<?= $metaDescription ?>">
<meta property="og:url"         content="<?= $metaUrl ?>">
<meta property="og:type"        content="profile">
<?php if ($cvPhotoFull): ?><meta property="og:image" content="<?= htmlspecialchars($cvPhotoFull) ?>"><?php endif; ?>
<meta name="twitter:card"        content="summary">
<meta name="twitter:title"       content="<?= $metaTitle ?>">
<meta name="twitter:description" content="<?= $metaDescription ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-buttons.css">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/cv-public.css?v=<?= (int) @filemtime(public_path('css/cv-public.css')) ?>">
<style>
/* ── RESET (l'habillage de la page est dans public/css/cv-public.css) ── */
*{box-sizing:border-box}
html,body{height:100%;}
body{display:flex;flex-direction:column;min-height:100vh;min-height:100dvh;font-family:'Inter',system-ui,-apple-system,'Segoe UI',sans-serif;}

/* ── BANNIÈRE CV NON PUBLIÉ ──────────────────────────────── */
.cv-unpaid-banner{
    background:linear-gradient(135deg,rgba(248,150,30,.12),rgba(239,35,60,.08));
    border-bottom:1px solid rgba(248,150,30,.22);
    padding:9px 20px;text-align:center;
    font-family:'Nunito',sans-serif;font-size:.8rem;font-weight:700;
    color:rgba(255,200,100,.9);display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap;
}
.cv-unpaid-banner svg{flex-shrink:0;}
.cv-unpaid-banner a{color:#fbbf24;text-decoration:underline;}
.cv-unpaid-banner a:hover{color:#f59e0b;}

/* ── BANNIÈRE LIMITE DE MODIFICATION (propriétaire / collaborateur) ── */
.cv-modiflimit-banner{
    background:linear-gradient(135deg,rgba(220,38,38,.14),rgba(23,61,255,.08));
    border-bottom:1px solid rgba(220,38,38,.28);
    padding:12px 20px;
    display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;
    font-family:'Nunito',sans-serif;
}
.cv-modiflimit-text{
    color:rgba(255,215,215,.94);font-size:.8rem;font-weight:700;line-height:1.4;
    display:flex;align-items:center;gap:8px;flex:1 1 260px;min-width:0;
}
.cv-modiflimit-text svg{flex-shrink:0;}
.cv-modiflimit-actions{display:flex;gap:10px;flex-wrap:wrap;flex:0 0 auto;}
.cv-modiflimit-btn{
    display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:50px;
    font-size:.78rem;font-weight:800;text-decoration:none;white-space:nowrap;
    transition:.2s;font-family:'Nunito',sans-serif;border:none;
}
.cv-modiflimit-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0;}
.cv-modiflimit-btn.pay{background:linear-gradient(135deg,#f59e0b,#dc2626);color:#fff;box-shadow:0 4px 14px rgba(220,38,38,.35)}
.cv-modiflimit-btn.pay:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(220,38,38,.45)}
.cv-modiflimit-btn.upgrade{background:linear-gradient(135deg,#3a5bff,#173dff);color:#fff;box-shadow:0 4px 14px rgba(23,61,255,.35)}
.cv-modiflimit-btn.upgrade:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(23,61,255,.45)}
@media(max-width:768px){
    .cv-modiflimit-banner{padding:10px 14px;gap:10px;}
    .cv-modiflimit-text{font-size:.74rem;flex-basis:100%;justify-content:center;text-align:center;}
    .cv-modiflimit-actions{flex-basis:100%;justify-content:center;}
    .cv-modiflimit-btn{flex:1 1 auto;justify-content:center;font-size:.72rem;padding:8px 10px;}
}
@media(max-width:380px){
    .cv-modiflimit-actions{flex-direction:column;width:100%;}
    .cv-modiflimit-btn{width:100%;}
}

/* ── WRAPPER & FOOTER ────────────────────────────────────── */
.cv-public-wrapper{background:#eceef4;flex:0 0 auto;padding:32px 16px 60px;}

/* ── CV SCALE ────────────────────────────────────────────── */
html,body{overflow-x:hidden;}
.cv-public-wrapper{overflow:hidden;padding:0 0 36px;}
@media(min-width:769px){.cv-public-wrapper{padding-top:28px}}
#cv-scale-root{transform-origin:top left;width:960px;position:relative;}
#cv-scale-root .cv-wrap{grid-template-columns:280px 1fr!important;min-height:1400px;}
#cv-scale-root .cv-side{display:flex!important;flex-direction:column!important;}
#cv-scale-root .cv-page{padding:40px 48px!important;}
#cv-scale-root .cv-body{grid-template-columns:1fr 1fr!important;}
#cv-scale-root .cv-header{flex-direction:row!important;align-items:flex-start!important;text-align:left!important;}
#cv-scale-root .cv-header-contacts{justify-content:flex-start!important;}
#cv-scale-root .cv-header-photo,
#cv-scale-root .cv-header-photo-placeholder{width:100px!important;height:100px!important;}
#cv-scale-root .cv-photo,
#cv-scale-root .cv-photo-placeholder{width:110px!important;height:110px!important;}

/* ── PRINT ───────────────────────────────────────────────── */
@media print {
    .cvp-top,.cvp-foot,.cv-unpaid-banner,.cv-modiflimit-banner{display:none!important;}
    .cv-public-wrapper{padding:0;background:white;}
    body{background:white;}
    #cv-scale-root{transform:none!important;width:100%!important;}
    .cv-watermark{display:block!important;}
}

/* ── FILIGRANE (CV non publié) ──────────────────────────────── */
.cv-watermark{
    position:absolute;inset:0;z-index:500;pointer-events:none;
    background-repeat:repeat;background-size:280px 120px;
}

/* ── TOAST ───────────────────────────────────────────────── */
#shareToast{
    position:fixed;bottom:24px;right:24px;z-index:9999;
    background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#86efac;
    padding:10px 18px;border-radius:50px;font-size:.82rem;font-weight:700;font-family:'Nunito',sans-serif;
    opacity:0;transform:translateY(8px);transition:.3s;pointer-events:none;
}
#shareToast.show{opacity:1;transform:translateY(0)}

/* ── MODAL PAIEMENT REQUIS (visiteur) ───────────────────── */
#payGateModal{
    position:fixed;inset:0;z-index:500;background:rgba(15,12,41,.75);
    backdrop-filter:blur(8px);display:none;align-items:center;justify-content:center;padding:20px;
}
#payGateModal.open{display:flex;}
.paygate-box{
    background:rgba(15,12,41,.97);border:1px solid rgba(255,255,255,.1);
    border-radius:20px;padding:40px 32px;text-align:center;max-width:420px;width:100%;
    animation:pgPop .22s ease;
}
@keyframes pgPop{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:translateY(0)}}
.paygate-icon{font-size:2.2rem;margin-bottom:16px;}
.paygate-title{font-family:'Syne',sans-serif;font-size:1.2rem;font-weight:800;color:#fff;margin-bottom:10px;}
.paygate-msg{font-size:.86rem;color:rgba(255,255,255,.58);line-height:1.65;margin-bottom:24px;}
.paygate-close{
    display:inline-flex;align-items:center;gap:7px;padding:10px 22px;border-radius:50px;
    font-size:.85rem;font-weight:700;font-family:'Nunito',sans-serif;
    background:rgba(255,255,255,.07);color:rgba(255,255,255,.7);border:1px solid rgba(255,255,255,.12);
    cursor:pointer;transition:.2s;
}
.paygate-close:hover{background:rgba(255,255,255,.13);}
</style>
</head>
<body data-phb-theme="blue" style="margin:0;background:#eceef4;">

<!-- ══ EN-TÊTE : marque (nom de la plateforme lu en base) + actions — styles : public/css/cv-public.css, boutons : ph-buttons.css ══ -->
<header class="cvp-top">
  <div class="cvp-top-in">
    <a href="<?= htmlspecialchars(BASE_PATH) ?>/" class="cvp-brand" title="<?= htmlspecialchars($appDisplayName) ?>">
      <span class="cvp-logo" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg></span>
      <span class="cvp-brand-tx">
        <span class="cvp-brand-name"><?= htmlspecialchars($appDisplayName) ?></span>
        <?php if (!empty($appTagline)): ?><span class="cvp-brand-tag"><?= htmlspecialchars($appTagline) ?></span><?php endif; ?>
      </span>
    </a>

    <nav class="cvp-actions" aria-label="Actions du CV">
      <button type="button" class="phb phb--glass" id="cvBtnShare" onclick="shareCV()" title="Partager ce CV" aria-label="Partager ce CV">
        <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>
        <span class="cvp-lbl-hide">Partager</span>
      </button>
      <?php if ($isPaid): ?>
      <button type="button" class="phb phb--glass" id="cvBtnDownload" onclick="handleDownloadPdf()" title="Télécharger le CV en PDF (format A4)" aria-label="Télécharger le CV en PDF">
        <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        <span class="btn-label cvp-lbl-hide">Télécharger</span>
      </button>
      <?php elseif ($isOwner): ?>
      <a href="<?= htmlspecialchars(BASE_PATH) ?>/utilisateur/payer_cv/<?= htmlspecialchars($slug) ?>" class="phb phb--primary" title="Payer pour télécharger ce CV">
        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
        <span class="cvp-lbl-hide">Payer pour télécharger</span>
      </a>
      <a href="<?= htmlspecialchars(BASE_PATH) ?>/utilisateur/abonnement" class="phb phb--glass" title="Passer à un plan supérieur">
        <svg viewBox="0 0 24 24"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
        <span class="cvp-lbl-hide">Plan supérieur</span>
      </a>
      <?php endif; /* CV non payé + visiteur non-propriétaire : aucun bouton, la bannière suffit à informer */ ?>
      <a href="<?= htmlspecialchars(BASE_PATH) ?>/<?= $isOwner ? 'utilisateur/cv' : 'register' ?>" class="phb phb--primary" title="Créer votre propre CV avec <?= htmlspecialchars($appDisplayName) ?>">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span>Créer</span>
      </a>
    </nav>
  </div>
</header>

<?php if (!empty($isAdminDisabled) && $isAdminViewer): ?>
<!-- ══ BANNIÈRE ADMIN (CV désactivé) ═══════════════ -->
<div class="cv-unpaid-banner" style="background:#7f1d1d;color:#fff">
  <span>&#9940; CV désactivé par l'administration — son contenu n'est visible que par les administrateurs.</span>
</div>
<?php endif; ?>

<?php if (!$isPaid): ?>
<!-- ══ BANNIÈRE AVERTISSEMENT (CV non payé) ═══════════════ -->
<div class="cv-unpaid-banner">
  <svg viewBox="0 0 24 24" width="15" height="15" style="stroke:currentColor;fill:none;stroke-width:2.5"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
  <span>Ce CV n'est pas encore publié — l'impression PDF est désactivée.<?php if ($isOwner): ?> <a href="<?= htmlspecialchars(BASE_PATH) ?>/utilisateur/payer_cv/<?= htmlspecialchars($slug) ?>">Effectuez le paiement</a> pour activer l'impression.<?php endif; ?></span>
</div>
<?php endif; ?>

<?php /* La bannière "limite de modifications / payer" n'est plus affichée sur le
        lien public, même pour le propriétaire connecté — le lien public doit
        toujours refléter exactement ce que voient les visiteurs. Ce rappel
        reste visible dans le tableau de bord (pages/utilisateur/cv.php). */ ?>

<!-- ══ CONTENU DU CV ══════════════════════════════════════ -->
<div class="cv-public-wrapper cvp-desk">
<div id="cv-scale-root" class="cvp-sheet">
<?php $cv = $cvRow; echo view($templateView, ['cv' => $cv])->render(); ?>
<?php if (!$isPaid): ?>
<div class="cv-watermark" style="background-image:url('<?= $wmDataUri ?>')"></div>
<?php endif; ?>
</div>
</div>

<!-- ══ PIED DE PAGE ══════════════════════════════════════ -->
<footer class="cvp-foot">
  <div class="cvp-foot-in">
    <span>CV créé avec <a href="<?= htmlspecialchars(BASE_PATH) ?>/"><?= htmlspecialchars($appDisplayName) ?></a></span>
    <span class="cvp-foot-sep" aria-hidden="true"></span>
    <a href="<?= htmlspecialchars(BASE_PATH) ?>/register" class="phb phb--primary phb--sm">Créer mon CV gratuitement →</a>
  </div>
</footer>

<!-- ══ TOAST PARTAGE ════════════════════════════════════ -->
<div id="shareToast">✓ Lien copié dans le presse-papiers !</div>

<!-- ══ MODAL : visiteur essaie d'imprimer un CV non payé ═ -->
<div id="payGateModal" onclick="if(event.target===this)closePayGate()">
  <div class="paygate-box">
    <div class="paygate-icon">🔒</div>
    <div class="paygate-title">Impression non disponible</div>
    <p class="paygate-msg">Ce CV n'a pas encore été publié. L'impression et le téléchargement PDF seront disponibles dès que le propriétaire aura effectué le paiement.</p>
    <button class="paygate-close" onclick="closePayGate()">Fermer</button>
  </div>
</div>

<script>
// ── Variables depuis PHP ──────────────────────────────────
var CV_IS_PAID  = <?= $isPaid  ? 'true' : 'false' ?>;
var CV_IS_OWNER = <?= $isOwner ? 'true' : 'false' ?>;
var CV_SLUG     = '<?= addslashes(htmlspecialchars($slug, ENT_QUOTES)) ?>';
var CV_FILENAME = '<?= addslashes(htmlspecialchars(trim(($cvRow['prenom'] ?? '').'-'.($cvRow['nom'] ?? '')), ENT_QUOTES)) ?>';
var BASE        = '<?= addslashes(BASE_PATH) ?>';
var AUTO_PRINT  = <?= $autoPrint ? 'true' : 'false' ?>;

function closePayGate() {
    document.getElementById('payGateModal').classList.remove('open');
}

// ── Téléchargement PDF (format A4, une seule page, toutes couleurs) ──
// NOTE : capture html2canvas → PDF image, téléchargement automatique en 1
// clic. Choix explicite de l'utilisateur : ce PDF n'est pas lisible par les
// ATS (aucun texte extractible), au profit d'un téléchargement instantané
// sans passer par la boîte de dialogue d'impression du navigateur.
function loadScriptOnce(src) {
    return new Promise(function(resolve, reject) {
        var existing = document.querySelector('script[src="' + src + '"]');
        if (existing) { existing.dataset.loaded === '1' ? resolve() : existing.addEventListener('load', resolve); return; }
        var s = document.createElement('script');
        s.src = src;
        s.onload = function() { s.dataset.loaded = '1'; resolve(); };
        s.onerror = reject;
        document.head.appendChild(s);
    });
}
function loadPdfLibs() {
    var jobs = [];
    if (typeof window.html2canvas === 'undefined') {
        jobs.push(loadScriptOnce('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js'));
    }
    if (typeof window.jspdf === 'undefined') {
        jobs.push(loadScriptOnce('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'));
    }
    return Promise.all(jobs);
}

async function handleDownloadPdf() {
    // Même logique de droits que l'impression
    if (!CV_IS_PAID) {
        if (CV_IS_OWNER) {
            window.location.href = BASE + '/utilisateur/payer_cv/' + encodeURIComponent(CV_SLUG) + '?from_cv_print=1';
        } else {
            document.getElementById('payGateModal').classList.add('open');
        }
        return;
    }

    var btn = document.getElementById('cvBtnDownload');
    var label = btn ? btn.querySelector('.btn-label') : null;
    var originalLabel = label ? label.textContent : '';
    if (btn) btn.disabled = true;
    if (label) label.textContent = 'Génération…';

    var root = document.getElementById('cv-scale-root');
    var prevTransform = root ? root.style.transform : '';
    var prevWidth = root ? root.style.width : '';
    var prevMargin = root ? root.style.marginLeft : '';

    try {
        await loadPdfLibs();

        // Capture toujours à la largeur native (960px), sans le scale mobile,
        // pour un rendu identique et net quel que soit l'appareil utilisé.
        if (root) {
            root.style.transform = 'none';
            root.style.width = '960px';
            root.style.marginLeft = '0';
        }
        var onePage = window.cvFitOnePage(root, 960);
    await new Promise(function(r) { setTimeout(r, 60); });

        const canvas = await html2canvas(root, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#ffffff',
            logging: false,
            windowWidth: 960,
            onclone: function(clonedDoc) {
                // Correctif : html2canvas éclate les mots en majuscules quand
                // un letter-spacing est appliqué (ex. "PROFIL PROFESSIONNEL"
                // devenait "P ROFILP ROFESSIONNEL" dans le PDF téléchargé).
                // On neutralise le letter-spacing uniquement sur le clone
                // utilisé pour la capture, sans changer l'affichage à l'écran.
                var all = clonedDoc.querySelectorAll('*');
                for (var i = 0; i < all.length; i++) {
                    all[i].style.letterSpacing = 'normal';
                }
            }
        });

        if (root) {
            root.style.transform = prevTransform;
            root.style.width = prevWidth;
            root.style.marginLeft = prevMargin;
        }

        const imgData = canvas.toDataURL('image/jpeg', 0.95);
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');

        // « Tenir sur 1 page » : une seule feuille. Sinon : découpage en pages A4, en coupant dans un espace vide.
    if (onePage) {
      var h1 = Math.min(297, 210 * canvas.height / canvas.width);
      pdf.addImage(imgData, 'JPEG', 0, 0, 297 * canvas.width / canvas.height < 210 && h1 === 297 ? 297 * canvas.width / canvas.height : 210, h1);
      ['zoom','width','min-height'].forEach(function(p){ root.style.removeProperty(p); });
      delete root.dataset.cvFit; window.dispatchEvent(new Event('resize'));
    } else {
      var pageHpx = Math.floor(canvas.width * 297 / 210), ctx = canvas.getContext('2d'), y = 0, first = true;
      var busy = function (row) {
        var d = ctx.getImageData(0, row, canvas.width, 1).data, n = 0;
        for (var i = 16; i < d.length; i += 16) { if (Math.abs(d[i] - d[i-16]) + Math.abs(d[i+1] - d[i-15]) > 40) n++; }
        return n;
      };
      while (canvas.height - y > 8) {
        var cut = Math.min(pageHpx, canvas.height - y);
        if (y + pageHpx < canvas.height) {
          var best = Infinity;
          for (var r = pageHpx; r > pageHpx * 0.85; r -= 3) { var b = busy(y + r); if (b < best) { best = b; cut = r; } }
        }
        var part = document.createElement('canvas');
        part.width = canvas.width; part.height = cut;
        part.getContext('2d').drawImage(canvas, 0, y, canvas.width, cut, 0, 0, canvas.width, cut);
        if (!first) pdf.addPage();
        pdf.addImage(part.toDataURL('image/jpeg', 0.95), 'JPEG', 0, 0, 210, 210 * cut / canvas.width);
        y += cut; first = false;
      }
    }
    pdf.save('CV-' + (CV_FILENAME || 'document') + '.pdf');
    } catch (err) {
        if (root) {
            root.style.transform = prevTransform;
            root.style.width = prevWidth;
            root.style.marginLeft = prevMargin;
        }
        console.error('Erreur génération PDF :', err);
        alert('Une erreur est survenue lors de la génération du PDF. Merci de réessayer.');
    } finally {
        if (btn) btn.disabled = false;
        if (label) label.textContent = originalLabel;
    }
}

// ── Auto-impression après retour paiement ─────────────────
if (AUTO_PRINT) {
    // Nettoyer l'URL (retirer ?print=1)
    history.replaceState(null, '', BASE + '/cv/' + encodeURIComponent(CV_SLUG));
    // Déclencher l'impression après chargement complet
    window.addEventListener('load', function() {
        setTimeout(function() { window.print(); }, 900);
    });
}

// ── Fermer modal avec Escape ──────────────────────────────
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePayGate();
});

// ── Partage ───────────────────────────────────────────────
function shareCV() {
    var url = '<?= addslashes($metaUrl) ?>';
    if (navigator.share) {
        navigator.share({ title: '<?= addslashes(htmlspecialchars_decode($metaTitle)) ?>', url: url })
            .catch(function() { copyToClipboard(url); });
    } else {
        copyToClipboard(url);
    }
}
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(showToast).catch(function() { fallbackCopy(text); });
    } else { fallbackCopy(text); }
}
function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); showToast(); } catch(e){}
    document.body.removeChild(ta);
}
function showToast() {
    var t = document.getElementById('shareToast');
    t.classList.add('show');
    setTimeout(function() { t.classList.remove('show'); }, 2500);
}
</script>

<script>
// ── Scale CV pour mobile (préserve la mise en page) ───────
(function(){
    var CV_W = 960, PAD = 36;
    var root = document.getElementById('cv-scale-root');
    var wrapper = root ? root.parentElement : null;
    function applyScale(){
        if(!root||!wrapper) return;
        var vw = window.innerWidth;
        if(vw < CV_W){
            var sc = vw / CV_W;
            root.style.transform = 'scale('+sc+')';
            root.style.width = CV_W + 'px';
            root.style.marginLeft = '0';
            root.style.marginRight = '0';
            wrapper.style.height = Math.ceil(root.offsetHeight * sc) + PAD + 'px';
        } else {
            root.style.transform = '';
            root.style.width = CV_W + 'px';
            root.style.marginLeft = 'auto';
            root.style.marginRight = 'auto';
            wrapper.style.height = '';
        }
    }
    if(document.readyState !== 'loading') applyScale();
    else document.addEventListener('DOMContentLoaded', applyScale);
    window.addEventListener('resize', applyScale);
    window.addEventListener('load', applyScale);
})();
</script>
<style>
@media print{
  @page{margin:0}
  html,body{height:auto!important;min-height:0!important;display:block!important}
  .cv-public-wrapper{height:auto!important;padding:0!important;margin:0!important;overflow:visible!important}
  #cv-scale-root{transform:none!important;width:100%;max-width:none!important;margin:0!important}
}
</style>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/cv-studio/cv-fit.js?v=<?= (int) @filemtime(public_path('js/cv-studio/cv-fit.js')) ?>"></script>
<script>
(function(){
  var root = document.getElementById('cv-scale-root');
  window.addEventListener('beforeprint', function(){ window.cvFitOnePage(root, 793); });
  window.addEventListener('afterprint', function(){
    ['zoom','width','min-height'].forEach(function(p){ if (root.dataset.cvFit) root.style.removeProperty(p); });
    delete root.dataset.cvFit; window.dispatchEvent(new Event('resize'));
  });
})();
</script>
<?php include resource_path('views/user/partials/popups-assets.php'); ?>
</body>
</html>
