<?php
// ============================================================
// pages/404.php — Page d'erreur 404 personnalisée
// ============================================================

// Utilisateur connecté ?
$isLoggedIn = isset($_SESSION['user_id']);
$userName   = $isLoggedIn ? htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur') : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Page non trouvée - <?= APP_NAME ?>">
    <title>404 · Page introuvable · <?= APP_NAME ?></title>

    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.29.0/feather.min.js"></script>

    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{
            --bg:#F2F1EF;--bg-card:#FFFFFF;--dark:#0D0C0A;--dark-2:#161410;
            --text:#1A1916;--text-muted:#6B6860;--text-light:#9E9C98;
            --accent:#6D28D9;--accent-2:#7C3AED;--accent-glow:rgba(109,40,217,.25);
            --border:rgba(0,0,0,.08);--border-dark:rgba(255,255,255,.1);
            --radius:16px;--radius-sm:10px;--radius-lg:28px;
            --shadow:0 4px 24px rgba(0,0,0,.06);--shadow-lg:0 16px 64px rgba(0,0,0,.12);
            --font-display:'Instrument Serif',Georgia,serif;--font-body:'DM Sans',sans-serif;
            --nav-h:64px;--transition:all .3s cubic-bezier(.4,0,.2,1);
        }
        html{scroll-behavior:smooth}
        body{font-family:var(--font-body);background:var(--bg);color:var(--text);line-height:1.6;overflow-x:hidden;min-height:100vh;display:flex;flex-direction:column}
        a{text-decoration:none;color:inherit}
        img{max-width:100%}
        button{cursor:pointer;border:none;background:none;font-family:inherit}

        .container{width:100%;max-width:1160px;margin:0 auto;padding:0 24px;flex:1}

        .btn{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:50px;font-weight:500;font-size:.95rem;transition:var(--transition);white-space:nowrap}
        .btn-primary{background:var(--accent);color:#fff}
        .btn-primary:hover{background:var(--accent-2);transform:translateY(-1px);box-shadow:0 8px 24px var(--accent-glow)}
        .btn-outline{background:transparent;color:var(--text);border:1.5px solid var(--border)}
        .btn-outline:hover{background:var(--bg-card);border-color:var(--accent);color:var(--accent)}
        .btn-arrow::after{content:'→';transition:transform .2s}
        .btn-arrow:hover::after{transform:translateX(4px)}
        .btn-back::before{content:'←';transition:transform .2s;margin-right:4px}
        .btn-back:hover::before{transform:translateX(-4px)}

        /* NAVBAR (identique à l'accueil) */
        .nav{position:fixed;top:16px;left:50%;transform:translateX(-50%);width:calc(100% - 48px);max-width:1080px;background:rgba(242,241,239,.88);backdrop-filter:blur(20px);-webkit-backdrop-filter:blur(20px);border:1px solid var(--border);border-radius:var(--radius-lg);height:var(--nav-h);z-index:1000;transition:var(--transition)}
        .nav.scrolled{background:rgba(242,241,239,.96);box-shadow:0 8px 32px rgba(0,0,0,.08)}
        .nav-inner{display:flex;align-items:center;justify-content:space-between;height:100%;padding:0 24px}
        .nav-logo{display:flex;align-items:center;gap:10px;font-weight:600;font-size:1.1rem}
        .nav-logo-icon{width:34px;height:34px;background:var(--accent);border-radius:10px;display:flex;align-items:center;justify-content:center}
        .nav-logo-icon svg{width:18px;height:18px;color:#fff}
        .nav-links{display:flex;align-items:center;gap:6px;list-style:none}
        .nav-links a{padding:7px 14px;border-radius:8px;font-size:.9rem;color:var(--text-muted);transition:var(--transition)}
        .nav-links a:hover{color:var(--text);background:var(--bg-card)}
        .nav-actions{display:flex;align-items:center;gap:10px}
        .nav-actions .btn{padding:9px 20px;font-size:.88rem}
        .hamburger{display:none;flex-direction:column;gap:5px;width:28px;cursor:pointer}
        .hamburger span{display:block;height:2px;background:var(--text);border-radius:2px;transition:var(--transition)}

        /* HERO 404 */
        .error-hero{padding-top:calc(var(--nav-h) + 80px);padding-bottom:80px;min-height:70vh;display:flex;align-items:center}
        .error-content{text-align:center;max-width:680px;margin:0 auto}
        .error-code{font-family:var(--font-display);font-size:clamp(6rem,15vw,12rem);line-height:1;color:var(--accent);opacity:.25;margin-bottom:16px;font-style:italic;user-select:none}
        .error-title{font-family:var(--font-display);font-size:clamp(2rem,4vw,3.2rem);line-height:1.2;color:var(--text);margin-bottom:20px}
        .error-title em{font-style:italic;color:var(--accent)}
        .error-sub{font-size:1.1rem;color:var(--text-muted);max-width:480px;margin:0 auto 36px;line-height:1.75}
        
        .error-actions{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;margin-bottom:48px}
        
        .error-divider{display:flex;align-items:center;gap:24px;color:var(--text-light);font-size:.85rem;margin:32px 0}
        .error-divider-line{flex:1;height:1px;background:var(--border)}
        
        .error-suggestions{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:32px;text-align:left;margin-top:32px}
        .suggestions-title{font-size:.9rem;font-weight:600;text-transform:uppercase;letter-spacing:.08em;color:var(--text-muted);margin-bottom:20px}
        .suggestions-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}
        .suggestion-item{display:flex;align-items:center;gap:12px;padding:12px;border-radius:var(--radius-sm);transition:var(--transition);color:var(--text)}
        .suggestion-item:hover{background:var(--bg);color:var(--accent)}
        .suggestion-icon{width:36px;height:36px;background:rgba(109,40,217,.08);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--accent)}
        .suggestion-icon svg{width:16px;height:16px}
        .suggestion-text{font-size:.95rem;font-weight:500}

        /* ILLUSTRATION */
        .error-visual{position:relative;width:100%;max-width:400px;margin:0 auto 32px;padding:20px 0}
        .broken-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;aspect-ratio:1;opacity:.6}
        .grid-tile{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;aspect-ratio:1;display:flex;align-items:center;justify-content:center;transition:var(--transition)}
        .grid-tile.missing{background:transparent;border-color:rgba(109,40,217,.2);position:relative;overflow:hidden}
        .grid-tile.missing::before{content:'?';font-family:var(--font-display);font-size:1.4rem;color:var(--accent);opacity:.5}
        .grid-tile.missing::after{content:'';position:absolute;top:50%;left:-10%;width:120%;height:1.5px;background:var(--accent);transform:rotate(-45deg);opacity:.3}
        .grid-tile.accent{background:rgba(109,40,217,.05);border-color:rgba(109,40,217,.3)}
        
        .floating-icon{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:60px;height:60px;background:var(--bg-card);border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-lg);border:2px solid var(--accent)}
        .floating-icon svg{width:28px;height:28px;color:var(--accent)}
        
        /* MOBILE MENU */
        .mobile-menu{display:none;position:fixed;top:90px;left:24px;right:24px;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px;z-index:999;box-shadow:var(--shadow-lg)}
        .mobile-menu.open{display:block}
        .mobile-menu ul{list-style:none;display:flex;flex-direction:column;gap:4px}
        .mobile-menu a{display:block;padding:10px 16px;border-radius:10px;color:var(--text-muted);transition:var(--transition)}
        .mobile-menu a:hover{background:var(--bg);color:var(--text)}
        .mobile-menu-actions{display:flex;flex-direction:column;gap:8px;margin-top:16px}
        .mobile-menu-actions .btn{justify-content:center}

        /* ANIMATIONS */
        .fade-up{opacity:0;transform:translateY(30px);transition:opacity .6s ease,transform .6s ease}
        .fade-up.visible{opacity:1;transform:translateY(0)}
        .float-animation{animation:float 6s ease-in-out infinite}
        @keyframes float{0%,100%{transform:translate(-50%,-50%)}50%{transform:translate(-50%,-60%)}}
        .pulse-slow{animation:pulse 4s ease-in-out infinite}
        @keyframes pulse{0%,100%{opacity:.6}50%{opacity:1}}

        /* RESPONSIVE */
        @media(max-width:900px){
            .nav-links,.nav-actions .btn-outline{display:none}
            .hamburger{display:flex}
            .suggestions-grid{grid-template-columns:1fr}
            .footer-grid{grid-template-columns:1fr 1fr}
        }
        @media(max-width:600px){
            .error-title{font-size:2rem}
            .error-actions{flex-direction:column}
            .error-actions .btn{width:100%;justify-content:center}
        }
    </style>
</head>
<body>

<!-- NAVBAR (identique à l'accueil) -->
<nav class="nav" id="navbar">
    <div class="nav-inner">
        <a href="<?= BASE_PATH ?>/" class="nav-logo">
            <div class="nav-logo-icon">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            </div>
            <?= APP_NAME ?>
        </a>

        <ul class="nav-links">
            <li><a href="<?= BASE_PATH ?>/#demo-offres">Offres d'emploi</a></li>
            <li><a href="<?= BASE_PATH ?>/#demo-cv">CV et portfolio</a></li>
            <li><a href="<?= BASE_PATH ?>/#tarifs">Tarifs</a></li>
            <li><a href="<?= BASE_PATH ?>/#temoignages">Témoignages</a></li>
        </ul>

        <div class="nav-actions">
            <?php if ($isLoggedIn): ?>
                <a href="<?= BASE_PATH ?>/dashboard" class="btn btn-outline">Mon Portfolio</a>
                <a href="<?= BASE_PATH ?>/dashboard" class="btn btn-primary btn-arrow">Tableau de bord</a>
            <?php else: ?>
                <a href="<?= BASE_PATH ?>/login" class="btn btn-outline">Connexion</a>
                <a href="<?= BASE_PATH ?>/register" class="btn btn-primary btn-arrow">Commencer</a>
            <?php endif; ?>
        </div>

        <div class="hamburger" id="hamburger" onclick="toggleMenu()">
            <span></span><span></span><span></span>
        </div>
    </div>
</nav>

<!-- MOBILE MENU -->
<div class="mobile-menu" id="mobileMenu">
    <ul>
        <li><a href="<?= BASE_PATH ?>/#demo-offres" onclick="toggleMenu()">Offres d'emploi</a></li>
        <li><a href="<?= BASE_PATH ?>/#demo-cv" onclick="toggleMenu()">CV et portfolio</a></li>
        <li><a href="<?= BASE_PATH ?>/#tarifs" onclick="toggleMenu()">Tarifs</a></li>
        <li><a href="<?= BASE_PATH ?>/#temoignages" onclick="toggleMenu()">Témoignages</a></li>
    </ul>
    <div class="mobile-menu-actions">
        <a href="<?= BASE_PATH ?>/login"    class="btn btn-outline">Connexion</a>
        <a href="<?= BASE_PATH ?>/register" class="btn btn-primary">Commencer gratuitement</a>
    </div>
</div>

<!-- HERO 404 -->
<section class="error-hero">
    <div class="container">
        <div class="error-content fade-up">
            
            <!-- Illustration animée -->
            <div class="error-visual">
                <div class="broken-grid">
                    <div class="grid-tile accent"></div>
                    <div class="grid-tile"></div>
                    <div class="grid-tile accent"></div>
                    <div class="grid-tile"></div>
                    <div class="grid-tile missing"></div>
                    <div class="grid-tile"></div>
                    <div class="grid-tile accent"></div>
                    <div class="grid-tile"></div>
                    <div class="grid-tile accent"></div>
                </div>
                <div class="floating-icon float-animation">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                </div>
            </div>
            
            <!-- Code 404 -->
            <div class="error-code pulse-slow">404</div>
            
            <h1 class="error-title">
                Cette page a <em>disparu</em> du portfolio
            </h1>
            
            <p class="error-sub">
                On dirait que le lien que vous avez suivi est cassé, 
                ou que la page a été déplacée vers un autre univers.
            </p>
            
            <div class="error-actions">
                <a href="<?= BASE_PATH ?>/" class="btn btn-primary btn-back">Retour à l'accueil</a>
                <a href="<?= BASE_PATH ?>/#tarifs" class="btn btn-outline">Voir les offres</a>
                <?php if ($isLoggedIn): ?>
                    <a href="<?= BASE_PATH ?>/dashboard" class="btn btn-outline btn-arrow">Mon tableau de bord</a>
                <?php endif; ?>
            </div>
            
            <div class="error-divider">
                <span class="error-divider-line"></span>
                <span>ou essayez</span>
                <span class="error-divider-line"></span>
            </div>
            
            <!-- Suggestions -->
            <div class="error-suggestions">
                <div class="suggestions-title">🔍 Suggestions pour vous aider</div>
                <div class="suggestions-grid">
                    <a href="<?= BASE_PATH ?>/" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="home"></i></div>
                        <span class="suggestion-text">Page d'accueil</span>
                    </a>
                    <a href="<?= BASE_PATH ?>/#demo-offres" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="grid"></i></div>
                        <span class="suggestion-text">Offres d'emploi</span>
                    </a>
                    <a href="<?= BASE_PATH ?>/#demo-cv" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="play-circle"></i></div>
                        <span class="suggestion-text">CV et portfolio</span>
                    </a>
                    <a href="<?= BASE_PATH ?>/#temoignages" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="message-circle"></i></div>
                        <span class="suggestion-text">Témoignages</span>
                    </a>
                    <?php if (!$isLoggedIn): ?>
                    <a href="<?= BASE_PATH ?>/register" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="user-plus"></i></div>
                        <span class="suggestion-text">Créer un compte</span>
                    </a>
                    <a href="<?= BASE_PATH ?>/login" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="log-in"></i></div>
                        <span class="suggestion-text">Se connecter</span>
                    </a>
                    <?php else: ?>
                    <a href="<?= BASE_PATH ?>/utilisateur/dashboard" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="layout"></i></div>
                        <span class="suggestion-text">Mon portfolio</span>
                    </a>
                    <form id="ph-logout-form-404" method="POST" action="<?= BASE_PATH ?>/logout" style="display:none"><?php try { echo csrf_field(); } catch (\Throwable $e) {} ?></form>
                    <a href="#" onclick="document.getElementById('ph-logout-form-404').submit();return false" class="suggestion-item">
                        <div class="suggestion-icon"><i data-feather="log-out"></i></div>
                        <span class="suggestion-text">Déconnexion</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
        </div>
    </div>
</section>

<!-- Pied de page commun (liens : pub__liens_site.php) -->
<?php require_once app_path('Legacy/pub__footer_public.php'); ?>

<script>
feather.replace({'stroke-width':1.8});

const navbar = document.getElementById('navbar');
window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 20);
});

function toggleMenu() {
    document.getElementById('mobileMenu').classList.toggle('open');
}
document.addEventListener('click', (e) => {
    const menu = document.getElementById('mobileMenu');
    const hamburger = document.getElementById('hamburger');
    if (!menu.contains(e.target) && !hamburger.contains(e.target)) {
        menu.classList.remove('open');
    }
});

// Animation fade-up
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) { entry.target.classList.add('visible'); observer.unobserve(entry.target); }
    });
}, {threshold:0.1, rootMargin:'0px 0px -40px 0px'});
document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));

// Smooth scroll pour les ancres (si présentes)
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', (e) => {
        const target = document.querySelector(anchor.getAttribute('href'));
        if (target) { e.preventDefault(); target.scrollIntoView({behavior:'smooth', block:'start'}); }
    });
});
</script>
</body>
</html>