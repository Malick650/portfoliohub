<?php

namespace App\Support;

/**
 * Filigrane « BROUILLON » des documents non payés (CV, lettres et portfolios, D-069, D-149) : une capture d'écran reste inutilisable.
 * Il est posé par le serveur dans la page rendue ; rien dans le navigateur ne décide de son affichage. La garde (script) ne fait que le
 * remettre s'il est retiré, masquer la page quand on quitte la fenêtre et empêcher copie, impression et enregistrement.
 */
final class Filigrane
{
    /** Image SVG à répéter en fond, à sa taille naturelle (400 × 220 px) : encre foncée cernée de blanc, lisible sur fond clair ou sombre. */
    public static function image(): string
    {
        $mot = fn (int $x, int $y): string => '<text x="' . $x . '" y="' . $y . '" text-anchor="middle" font-family="Arial, sans-serif" font-size="25" font-weight="700" letter-spacing="3" fill="rgba(20,20,50,0.15)" stroke="rgba(255,255,255,0.2)" stroke-width="1" transform="rotate(-28 ' . $x . ' ' . $y . ')">BROUILLON</text>';

        return 'data:image/svg+xml;base64,' . base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="220" viewBox="0 0 400 220">'
            . $mot(100, 60) . $mot(300, 170) . '</svg>');
    }

    /** Pose le filigrane et sa garde sur une page complète (aperçu d'un document non débloqué). */
    public static function poser(string $html): string
    {
        $bloc = '<div class="' . self::classe() . '" aria-hidden="true" style="position:fixed!important;inset:0!important;display:block!important;visibility:visible!important;opacity:1!important;'
            . 'z-index:2147483000!important;pointer-events:none!important;background:url(\'' . self::image() . '\') repeat!important;-webkit-print-color-adjust:exact;print-color-adjust:exact"></div>'
            . self::garde(self::classe());
        $fin = strripos($html, '</body>');

        return $fin === false ? $html . $bloc : substr($html, 0, $fin) . $bloc . substr($html, $fin);
    }

    /** Nom de classe propre au site et au mois : aucune règle toute prête ne le vise. Stable d'un rendu à l'autre (mise à jour de l'aperçu en place). */
    public static function classe(): string
    {
        return 'f' . substr(hash_hmac('sha256', 'filigrane' . date('Y-m'), (string) config('app.key')), 0, 10);
    }

    /** Script de garde du filigrane portant cette classe. */
    public static function garde(string $classe): string
    {
        return '<script>' . str_replace('__CLASSE__', preg_replace('/[^a-z0-9_-]/i', '', $classe), <<<'JS'
(function(){
  if(window.phGarde){return;}window.phGarde=1;
  var d=document,w=window,nom='__CLASSE__',seul=w.top===w,a=d.getElementsByClassName(nom)[0];
  if(!a){return;}
  var copie=a.cloneNode(true),lieu=a.parentNode,racine=d.documentElement,minuterie=0;
  function verifier(){
    var l=d.getElementsByClassName(nom)[0],s=l&&w.getComputedStyle(l);
    if(l&&s.display!=='none'&&s.visibility==='visible'&&+s.opacity>0.9&&s.backgroundImage.indexOf('data:image/svg')>=0){return;}
    if(l){l.parentNode.removeChild(l);}
    (lieu&&lieu.isConnected?lieu:d.body).appendChild(copie.cloneNode(true));
  }
  function masquer(oui){clearTimeout(minuterie);if(oui){racine.style.setProperty('filter','blur(26px)','important');}else{racine.style.removeProperty('filter');}}
  function instant(){masquer(true);minuterie=setTimeout(function(){masquer(false);},1500);}
  setInterval(verifier,800);
  new MutationObserver(verifier).observe(d.body,{childList:true});
  var st=d.createElement('style');st.textContent='@media print{html{display:none!important}}';racine.appendChild(st);
  ['contextmenu','copy','cut','dragstart','selectstart'].forEach(function(n){d.addEventListener(n,function(e){
    if(e.target&&e.target.closest&&e.target.closest('input,textarea')){return;}e.preventDefault();},true);});
  ['keydown','keyup'].forEach(function(n){d.addEventListener(n,function(e){
    var k=String(e.key||'').toLowerCase(),c=e.ctrlKey||e.metaKey;
    if(k==='printscreen'||(c&&/^[psu]$/.test(k))||(e.metaKey&&e.shiftKey&&/^[345s]$/.test(k))){e.preventDefault();instant();}},true);});
  w.addEventListener('beforeprint',function(){masquer(true);});w.addEventListener('afterprint',function(){masquer(false);});
  if(seul){
    w.addEventListener('blur',function(){masquer(true);});w.addEventListener('focus',function(){masquer(false);});
    d.addEventListener('visibilitychange',function(){masquer(d.hidden);});
  }else{
    w.addEventListener('message',function(e){if(e.source===w.parent&&e.data&&e.data.type==='ph-masque'){masquer(e.data.oui===true);}});
  }
})();
JS) . '</script>';
    }
}
