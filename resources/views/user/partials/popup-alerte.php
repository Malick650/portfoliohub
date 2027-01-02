<?php /* Avis de vigilance : accepté une seule fois par compte avant d'utiliser la page Offres d'emploi. */
try { $ojaOk = \Illuminate\Support\Facades\DB::table('consentements_alerte')->where('user_id', (int) auth()->id())->exists(); }
catch (\Throwable $e) { $ojaOk = false; }
$ojaOk = $ojaOk || (\App\Support\Visiteur::is(auth()->user()) && request()->cookie('ph_avis_offres') === '1');   // visiteur : accord gardé sur l'appareil
if ($ojaOk) { return; } ?>
<style>
.oja{position:fixed;inset:0;z-index:10020;display:flex;padding:1rem;overflow-y:auto;background:rgba(15,16,40,.7)}
.oja-box{margin:auto;width:100%;max-width:32.5rem;padding:1.5rem 1.25rem;border-radius:.875rem;background:var(--bg-card,#fff);color:var(--text,#111827);font-size:.9rem;line-height:1.55}
.oja h2{margin:0 0 .75rem;font-size:1.3rem;text-align:center;color:#dc2626}
.oja h2 svg{display:block;width:3.25rem;height:3.25rem;margin:0 auto .375rem}
.oja p strong{color:#dc2626;font-size:1.05rem}
.oja p{margin:0 0 .625rem}.oja ul{margin:0 0 .875rem;padding-left:1.25rem}.oja li{margin-bottom:.5rem}
.oja label{display:flex;gap:.625rem;align-items:flex-start;margin:0 0 .875rem;font-weight:600;cursor:pointer}
.oja input{width:1.125rem;height:1.125rem;margin-top:.125rem;flex:0 0 auto}
.oja button{width:100%;min-height:2.875rem;border:0;border-radius:.625rem;background:#173dff;color:#fff;font:inherit;font-weight:700;cursor:pointer}
.oja button:disabled{opacity:.45;cursor:default}
/* Téléphone : le menu du bas reste visible et utilisable, on peut partir vers un autre onglet. */
@media(max-width:900px){body:has(#phsBar) .oja{z-index:299;bottom:calc(var(--phs-bar-h,4rem) + env(safe-area-inset-bottom,0px))}body:has(#oja) .ph-chat-btn{display:none!important}}
</style>
<div class="oja" id="oja">
  <div class="oja-box" role="dialog" aria-modal="true" aria-labelledby="ojaTitre">
    <h2 id="ojaTitre"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#dc2626" d="M12 2 1 21h22z"/><path stroke="#fff" stroke-width="2.2" stroke-linecap="round" d="M12 9v5M12 17.5v.1"/></svg>Avis très important</h2>
    <?php include __DIR__.'/alerte-texte.php'; ?>
    <label><input type="checkbox" id="ojaCase"> J’ai lu cet avis et je l’accepte.</label>
    <p id="ojaErreur" role="alert" style="color:#dc2626" hidden>Enregistrement impossible. Vérifiez votre connexion et réessayez.</p>
    <button type="button" id="ojaBtn" disabled>Continuer</button>
  </div>
</div>
<script>
(function(){
  var m=document.getElementById('oja'),c=document.getElementById('ojaCase'),b=document.getElementById('ojaBtn'),e=document.getElementById('ojaErreur');
  document.body.appendChild(m);
  var autres=[].filter.call(document.body.children,function(x){return x!==m&&!x.inert&&!/^phs/.test(x.id)&&!/(^| )phs-/.test(x.className)&&!x.querySelector('#phsBar');});
  autres.forEach(function(x){x.inert=true;});
  document.body.style.overflow='hidden';c.focus();
  c.addEventListener('change',function(){b.disabled=!c.checked;});
  b.addEventListener('click',function(){
    b.disabled=true;e.hidden=true;
    fetch(<?= json_encode(rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/').'/api/utilisateur/offres/alerte') ?>,{method:'POST',headers:{Accept:'application/json'}})
      .then(function(r){if(!r.ok){throw 0;}m.remove();autres.forEach(function(x){x.inert=false;});document.body.style.overflow='';document.dispatchEvent(new Event('oja:ok'));})
      .catch(function(){e.hidden=false;b.disabled=false;});
  });
})();
</script>
