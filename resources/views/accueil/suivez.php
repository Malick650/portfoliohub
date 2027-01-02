<?php
/* Accueil › « Suivez-nous » (D-066). Contenu : Administration › Paramètres › Logo et réseaux. Rien ne s'affiche tant qu'aucun lien n'est renseigné. */
use App\Support\Ui\Plateforme;

$phSuivez = Plateforme::suivez();
if ($phSuivez):
    $phWa = Plateforme::whatsapp();
    $phRes = Plateforme::reseaux();
    $phMail = Plateforme::email();
?>
<style>
#suivez{background:#173dff;color:#fff;padding:clamp(3rem,6vw,4.75rem) 0}
#suivez .sv-t{display:flex;align-items:center;gap:1.625rem}
#suivez .sv-t::before,#suivez .sv-t::after{content:"";flex:1;height:.125rem;background:rgba(255,255,255,.35)}
#suivez h2{max-width:80%;font-size:clamp(1.6rem,3.4vw,2.5rem);font-weight:800;line-height:1.1;letter-spacing:-.02em;text-align:center;text-transform:uppercase;overflow-wrap:anywhere;color:#fff}
#suivez .sv-p{margin:1.25rem 0 1.625rem;font-size:1.05rem;font-style:italic;line-height:1.6;color:#fff}
#suivez .sv-g{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,18.75rem),1fr));gap:1rem}
#suivez .sv-c{display:flex;align-items:center;gap:1.125rem;padding:1.375rem;border:1px solid rgba(255,255,255,.75);border-radius:1rem;color:#fff;text-decoration:none;transition:background .2s}
#suivez a.sv-c:hover{background:rgba(255,255,255,.12)}
#suivez .sv-i{width:3.25rem;height:3.25rem;border-radius:50%;background:#fff;color:#173dff;display:grid;place-items:center;flex-shrink:0}
#suivez .sv-c b{display:block;margin-bottom:.375rem;font-size:.88rem;font-weight:600}
#suivez .sv-c strong{font-size:1.15rem;font-weight:700}
#suivez a:focus-visible{outline:3px solid #fff;outline-offset:3px}
@media(max-width:560px){#suivez .sv-t{gap:.875rem}#suivez .sv-c{padding:1.125rem 1rem;gap:.875rem}}
</style>
<section id="suivez" aria-labelledby="suivezTitre">
    <div class="container">
        <div class="sv-t"><h2 id="suivezTitre"><?= htmlspecialchars($phSuivez['titre']) ?></h2></div>
        <p class="sv-p"><?= nl2br(htmlspecialchars($phSuivez['texte'])) ?></p>
        <div class="sv-g">
            <?php if ($phWa): ?><a class="sv-c" href="<?= htmlspecialchars($phWa) ?>" target="_blank" rel="noopener"><span class="sv-i"><?= Plateforme::icone('whatsapp', 24) ?></span><span><b>WhatsApp</b><strong>Nous écrire sur WhatsApp</strong></span></a><?php endif; ?>
            <?php if ($phMail): ?><a class="sv-c" href="mailto:<?= htmlspecialchars($phMail) ?>"><span class="sv-i"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg></span><span style="min-width:0"><b>E-mail</b><strong style="overflow-wrap:anywhere"><?= htmlspecialchars($phMail) ?></strong></span></a><?php endif; ?>
            <?php if ($phRes): ?><div class="sv-c"><span class="sv-i"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20 15.3 15.3 0 010-20z"/></svg></span><div><b>Réseaux sociaux</b><?= Plateforme::rangee() ?></div></div><?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
