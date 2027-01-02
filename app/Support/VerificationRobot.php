<?php

namespace App\Support;

use App\Services\JournalSecurite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Case « Je ne suis pas un robot » de Cloudflare Turnstile (D-100) : connexion, inscription, mot de passe oublié, Google et Facebook (D-167).
 * Sans les deux clés (TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY), rien n'est affiché ni contrôlé.
 * Si la case de Cloudflare ne peut pas servir (navigateur refusé, script bloqué), une case propre au site prend le relais (D-110).
 * La réponse de la case est toujours vérifiée par le serveur auprès de Cloudflare ; elle ne sert qu'une fois.
 * Cloudflare injoignable ou clé secrète refusée : personne ne passe sans contrôle, la case du site est demandée à la place (D-166), et le défaut est noté.
 */
final class VerificationRobot
{
    /** Seule adresse extérieure autorisée à charger un script, et seulement sur PAGES. */
    public const HOTE = 'https://challenges.cloudflare.com';

    /** Pages (chemins) où la case est affichée. */
    public const PAGES = ['login', 'register', 'forgot-password'];

    public static function active(): bool
    {
        return trim((string) config('portfoliohub.turnstile.site_key')) !== '' && trim((string) config('portfoliohub.turnstile.secret_key')) !== '';
    }

    /** Champ rempli par la case propre au site, utilisée quand celle de Cloudflare ne peut pas servir (D-110). */
    public const CHAMP = 'ph-robot-reponse';

    /** Zéros demandés au début de l'empreinte : environ 8 000 essais, moins d'une ou deux secondes sur un téléphone, à chaque envoi pour un robot. */
    private const BITS = 13;

    /** Durée de vie du défi (24 h : une page peut rester ouverte) et délai minimal avant de répondre, en secondes. */
    private const VIE = 86400;

    private const DELAI = 2;

    /** Réponses de la case du site acceptées par adresse en dix minutes : au-delà, seule celle de Cloudflare compte (D-167). */
    private const MAX_SECOURS = 40;

    public static function secoursPossible(?string $ip): bool
    {
        return ! RateLimiter::tooManyAttempts('robot:secours:' . $ip, self::MAX_SECOURS);
    }

    /** Défi signé et daté, à résoudre par le navigateur. */
    public static function defi(?int $quand = null): string
    {
        $d = ($quand ?? time()) . '-' . bin2hex(random_bytes(12));

        return $d . '-' . self::signer($d);
    }

    private static function signer(string $d): string
    {
        return substr(hash_hmac('sha256', 'robot|' . $d, (string) config('app.key')), 0, 40);
    }

    /** L'empreinte commence-t-elle par assez de zéros ? */
    public static function resout(string $defi, string $n): bool
    {
        return (hexdec(substr(hash('sha256', $defi . ':' . $n), 0, 8)) >> (32 - self::BITS)) === 0;
    }

    /** Réponse de la case du site : défi signé par nous, ni trop récent ni périmé, résolu, et utilisé une seule fois. */
    private static function accepteSecours(string $r): bool
    {
        if (! preg_match('/^((\d{10})-[0-9a-f]{24})-([0-9a-f]{40}):(\d{1,9})$/', $r, $m) || ! hash_equals(self::signer($m[1]), $m[3])) {
            return false;
        }
        $age = time() - (int) $m[2];

        return $age >= self::DELAI && $age <= self::VIE && self::resout($m[1] . '-' . $m[3], $m[4]) && Cache::add('robot:defi:' . $m[1], 1, self::VIE + 60);
    }

    /** Case à placer dans le formulaire, juste avant son bouton. Vide si la vérification n'est pas configurée. */
    public static function case(string $action): string
    {
        if (! self::active()) {
            return '';
        }
        // Après un refus, la case du site est proposée tout de suite : personne ne reste bloqué sur celle de Cloudflare.
        $secours = (bool) rescue(static fn () => session('robot_secours', false), false, false);

        return '<div class="ph-robot" style="margin:' . ($action === 'inscription' ? '20px' : '0') . ' 0 16px"'
            . ' data-sitekey="' . e((string) config('portfoliohub.turnstile.site_key')) . '" data-action="' . e($action) . '" data-defi="' . self::defi() . '" data-bits="' . self::BITS . '"' . ($secours ? ' data-secours="1"' : '') . '>'
            . '<div class="ph-robot-cf" style="min-height:65px"></div>'
            . '<label class="ph-robot-site" hidden><input type="checkbox"><span class="ph-robot-rond" aria-hidden="true"></span><span class="ph-robot-txt" aria-live="polite">Je ne suis pas un robot</span></label>'
            . '<input type="hidden" name="' . self::CHAMP . '" value="">'
            . '<p class="ph-robot-msg" role="status" hidden></p>'
            . '<noscript><p class="ph-robot-msg">Activez JavaScript dans votre navigateur pour continuer.</p></noscript>'
            . '</div>'
            . '<style>' . self::STYLE . '</style><script>' . str_replace('__API__', self::HOTE . '/turnstile/v0/api.js?render=explicit&onload=phRobotPret', self::SCRIPT) . '</script>';
    }

    private const STYLE = '.ph-robot-site{display:flex;align-items:center;gap:12px;min-height:65px;padding:0 16px;border:1px solid #D5D9E2;background:#FAFBFC;color:#111827;font-size:.95rem;cursor:pointer;user-select:none}'
        . '.ph-robot-site[hidden]{display:none}.ph-robot-site input{appearance:none;-webkit-appearance:none;flex:none;width:26px;height:26px;margin:0;border:2px solid #6B7280;background:#fff;cursor:pointer}'
        . '.ph-robot-site input:focus-visible{outline:3px solid #1330D8;outline-offset:2px}.ph-robot-rond{display:none;flex:none;box-sizing:border-box;width:26px;height:26px;border-radius:50%}'
        . '.ph-robot-site.cours input,.ph-robot-site.ok input{position:absolute;opacity:0;pointer-events:none}.ph-robot-site.cours .ph-robot-rond{display:block;border:3px solid #D5D9E2;border-top-color:#1330D8;animation:phRobot .8s linear infinite}'
        . '.ph-robot-site.ok{cursor:default}.ph-robot-site.ok .ph-robot-rond{display:block;background:#15803D url("data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%23fff\' stroke-width=\'3\' stroke-linecap=\'round\' stroke-linejoin=\'round\'%3E%3Cpath d=\'M6 12.5l4 4 8-9\'/%3E%3C/svg%3E") center/20px no-repeat}'
        . '.ph-robot-msg{margin:8px 0 0;font-size:.88rem;color:#92400E}@keyframes phRobot{to{transform:rotate(360deg)}}';

    /**
     * Case Cloudflare d'abord. Au moindre problème (script bloqué, erreur, navigateur refusé, attente trop longue), elle est retirée
     * sans montrer d'erreur et remplacée par la case du site. Un envoi trop rapide attend la réponse, puis part tout seul.
     */
    private const SCRIPT = <<<'JS'
(function(){
var b=document.currentScript.previousElementSibling.previousElementSibling,f=b.closest('form'),cf=b.querySelector('.ph-robot-cf'),site=b.querySelector('.ph-robot-site'),
box=site.querySelector('input'),txt=site.querySelector('.ph-robot-txt'),rep=b.querySelector('input[type=hidden]'),msg=b.querySelector('.ph-robot-msg'),
debut=performance.now(),mode='cf',jeton='',pretR='',garde=0,id=null,envoi=null,parti=false;
function dire(t){msg.textContent=t;msg.hidden=!t}
function partir(){dire('');if(envoi){var q=envoi;envoi=null;if(q.lien)ouvrir(q.lien);else f.requestSubmit(q.bouton||undefined)}}
/* Google et Facebook : la réponse part avec la demande, le serveur la contrôle avant d'ouvrir leur page (D-167). */
function ouvrir(l){
 if(parti)return;parti=true;
 var g=document.createElement('form'),v={_token:(f.querySelector('[name=_token]')||{}).value||'','cf-turnstile-response':jeton},k,i;v[rep.name]=rep.value;
 g.method='post';g.action=l;g.hidden=true;for(k in v){i=document.createElement('input');i.type='hidden';i.name=k;i.value=v[k];g.appendChild(i)}
 document.body.appendChild(g);g.submit();
}
document.addEventListener('click',function(e){
 var a=e.target.closest&&e.target.closest('a[href*="/auth/google"],a[href*="/auth/facebook"]');if(!a)return;
 e.preventDefault();envoi={lien:a.href};if(mode==='cf'?jeton:rep.value){partir();return}
 dire(mode==='cf'?'Vérification en cours, la suite s’ouvrira toute seule. Si une case s’affiche, cochez-la.':'Cochez la case « Je ne suis pas un robot » pour continuer.');
 if(b.scrollIntoView)b.scrollIntoView({block:'center'});if(mode==='site'&&!site.classList.contains('cours'))box.focus();
});
function secours(){
 if(mode==='site')return;mode='site';clearTimeout(garde);jeton='';
 try{if(id!==null&&window.turnstile)window.turnstile.remove(id)}catch(e){}
 cf.remove();site.hidden=false;if(envoi)dire('Cochez la case « Je ne suis pas un robot » pour continuer.');
}
function attendre(ms){clearTimeout(garde);garde=setTimeout(secours,ms)}
async function resoudre(){
 var d=b.dataset.defi,bits=+b.dataset.bits,enc=new TextEncoder(),n=0,lot,i;
 for(;;){
  lot=[];for(i=0;i<256;i++)lot.push(crypto.subtle.digest('SHA-256',enc.encode(d+':'+(n+i))));
  lot=await Promise.all(lot);
  for(i=0;i<256;i++)if((new DataView(lot[i]).getUint32(0)>>>(32-bits))===0)return d+':'+(n+i);
  n+=256;
 }
}
/* Calcul de la case du site fait d'avance, en silence : si elle prend le relais, elle répond dès qu'on la coche. */
function preparer(){resoudre().then(function(r){pretR=r}).catch(function(){})}
box.addEventListener('change',async function(){
 if(!box.checked||site.classList.contains('cours')||rep.value){box.checked=!!rep.value;return}
 site.classList.add('cours');txt.textContent='Vérification…';dire('');
 try{
  var r=pretR||await resoudre(),reste=2700-(performance.now()-debut);
  if(reste>0)await new Promise(function(o){setTimeout(o,reste)});
  rep.value=r;site.classList.remove('cours');site.classList.add('ok');txt.textContent='Vérification réussie';partir();
 }catch(e){site.classList.remove('cours');box.checked=false;txt.textContent='Je ne suis pas un robot';dire('Votre navigateur est trop ancien pour cette vérification. Mettez-le à jour ou continuez avec Google.')}
});
f.addEventListener('submit',function(e){
 if(mode==='cf'?jeton:rep.value){parti=true;return}
 e.preventDefault();e.stopImmediatePropagation();envoi={bouton:e.submitter};
 dire(mode==='cf'?'Vérification en cours, l’envoi se fera tout seul. Si une case s’affiche, cochez-la.':'Cochez la case « Je ne suis pas un robot » pour continuer.');
 if(mode==='site'&&!site.classList.contains('cours'))box.focus();
},true);
window.addEventListener('pageshow',function(e){if(e.persisted&&parti)location.reload()});   // retour arrière : une réponse ne sert qu'une fois
if(b.dataset.secours){secours();return}
(window.requestIdleCallback||function(g){setTimeout(g,600)})(preparer);
window.phRobotPret=function(){
 if(mode!=='cf')return;
 try{
  id=window.turnstile.render(cf,{sitekey:b.dataset.sitekey,action:b.dataset.action,language:'fr',theme:'light',size:'flexible',retry:'never',
   callback:function(t){jeton=t;clearTimeout(garde);partir()},
   'error-callback':function(){setTimeout(secours,0);return true},'unsupported-callback':function(){setTimeout(secours,0);return true},
   'expired-callback':function(){jeton='';attendre(15000)},'timeout-callback':function(){setTimeout(secours,0)},
   'before-interactive-callback':function(){clearTimeout(garde)},'after-interactive-callback':function(){if(!jeton)attendre(12000)}});
  attendre(12000);
 }catch(e){secours()}
};
attendre(8000);
var s=document.createElement('script');s.src='__API__';s.async=true;s.onerror=secours;document.head.appendChild(s);
})();
JS;

    /**
     * La vérification est-elle réussie ? $secours : réponse de la case du site.
     * $contenu : ce qui est envoyé (page, e-mail, mot de passe) ; $actions et $hote : page d'où la réponse doit venir.
     *
     * @param list<string> $actions
     */
    public static function accepte(mixed $reponse, ?string $ip, mixed $secours = null, string $contenu = '', array $actions = [], string $hote = ''): bool
    {
        if (! self::active()) {
            return true;
        }
        // Double clic ou envoi répété par une connexion lente : une réponse acceptée reste valable une minute, pour la même adresse et
        // le MÊME envoi. Avec un autre mot de passe ou un autre e-mail, elle est refusée (D-167).
        $cle = 'robot:ok:' . hash('sha256', json_encode([$reponse, $secours, $ip, hash_hmac('sha256', $contenu, (string) config('app.key'))]) ?: '');
        $donnee = is_string($reponse) && $reponse !== '' || is_string($secours) && $secours !== '';
        if ($donnee && Cache::has($cle)) {
            return true;
        }
        $site = is_string($secours) && $secours !== '' && self::secoursPossible($ip) && self::accepteSecours($secours);
        if ($site) {
            RateLimiter::hit('robot:secours:' . $ip, 600);
        }
        $ok = $site || self::accepteCloudflare($reponse, $ip, $actions, $hote);
        if ($ok && $donnee) {
            Cache::put($cle, 1, 60);
        }

        return $ok;
    }

    /** @param list<string> $actions */
    private static function accepteCloudflare(mixed $reponse, ?string $ip, array $actions = [], string $hote = ''): bool
    {
        $reponse = is_string($reponse) && strlen($reponse) <= 2048 ? $reponse : '';
        try {
            // Réponse vide : Cloudflare est interrogé quand même, pour distinguer un robot d'une panne qui empêche la case de s'afficher.
            $r = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::HOTE . '/turnstile/v0/siteverify', array_filter([
                'secret' => (string) config('portfoliohub.turnstile.secret_key'), 'response' => $reponse, 'remoteip' => $ip,
            ], static fn ($v) => $v !== null));
        } catch (\Throwable $e) {
            Log::warning('[robot] Cloudflare injoignable, case du site demandée : ' . $e->getMessage());

            return false;
        }
        $json = $r->json();
        if ($r->serverError() || ! is_array($json) || ! array_key_exists('success', $json)) {
            Log::warning('[robot] Réponse de Cloudflare illisible (HTTP ' . $r->status() . '), case du site demandée.');

            return false;
        }
        if ($json['success'] === true) {
            // réponse obtenue sur une autre page ou un autre site, puis recopiée ici
            $ailleurs = ($actions !== [] && ! in_array((string) ($json['action'] ?? ''), ['', ...$actions], true))
                || ($hote !== '' && ! in_array(strtolower((string) ($json['hostname'] ?? '')), ['', strtolower($hote)], true));
            if (! $ailleurs) {
                return true;
            }
            JournalSecurite::noter('robot_refuse', JournalSecurite::SUSPECT, 'réponse « Je ne suis pas un robot » venue d’une autre page');

            return false;
        }
        $codes = array_filter((array) ($json['error-codes'] ?? []), 'is_string');
        if (array_intersect($codes, ['missing-input-secret', 'invalid-input-secret', 'internal-error']) !== []) {
            Log::error('[robot] Vérification impossible (' . implode(', ', $codes) . ') : contrôlez TURNSTILE_SECRET_KEY.');

            return false;
        }
        JournalSecurite::noter('robot_refuse', JournalSecurite::SUSPECT, 'case « Je ne suis pas un robot » absente ou refusée');

        return false;
    }
}
