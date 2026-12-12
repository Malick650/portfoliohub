<?php /* Pied de page partagé — login, register, forgot-password, pages légales */ ?>
<footer style="background:#0D0C0A; padding:40px 0 0; margin-top:60px;">
    <div style="max-width:1080px;margin:0 auto;padding:0 24px;">
        <div style="display:flex;flex-wrap:wrap;gap:32px;padding-bottom:32px;border-bottom:1px solid rgba(255,255,255,.08);justify-content:space-between;align-items:flex-start;">

            <!-- Marque -->
            <div style="min-width:200px;max-width:280px;">
                <div style="display:flex;align-items:center;gap:10px;font-weight:600;font-size:1.05rem;color:#fff;margin-bottom:12px;">
                    <div style="width:34px;height:34px;background:#6D28D9;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" width="18" height="18"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    </div>
                    <?= APP_NAME ?>
                </div>
                <p style="font-size:.85rem;color:rgba(255,255,255,.4);line-height:1.7;">La plateforme de portfolio la plus simple et la plus puissante pour les créatifs et professionnels.</p>
            </div>

            <!-- Produit -->
            <div>
                <h4 style="font-size:.72rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-bottom:14px;">Produit</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;">
                    <li><a href="<?= BASE_PATH ?>/#fonctionnalites" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">Fonctionnalités</a></li>
                    <li><a href="<?= BASE_PATH ?>/#tarifs" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">Tarifs</a></li>
                    <li><a href="<?= BASE_PATH ?>/register" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">Inscription</a></li>
                    <li><a href="<?= BASE_PATH ?>/login" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">Connexion</a></li>
                </ul>
            </div>

            <!-- Entreprise -->
            <div>
                <h4 style="font-size:.72rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.28);margin-bottom:14px;">Entreprise</h4>
                <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;">
                    <li><a href="<?= BASE_PATH ?>/#a-propos" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">À propos</a></li>
                    <li><a href="<?= BASE_PATH ?>/support" style="font-size:.85rem;color:rgba(255,255,255,.48);text-decoration:none;transition:color .2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='rgba(255,255,255,.48)'">Support</a></li>
                </ul>
            </div>

        </div>

        <!-- Barre légale + copyright -->
        <div style="padding:18px 0;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
                <a href="<?= BASE_PATH ?>/confidentialite" style="font-size:.75rem;color:rgba(255,255,255,.32);text-decoration:none;" onmouseover="this.style.color='rgba(255,255,255,.72)'" onmouseout="this.style.color='rgba(255,255,255,.32)'">Politique de confidentialité</a>
                <span style="width:3px;height:3px;border-radius:50%;background:rgba(255,255,255,.2);flex-shrink:0;display:inline-block;"></span>
                <a href="<?= BASE_PATH ?>/mentions-legales" style="font-size:.75rem;color:rgba(255,255,255,.32);text-decoration:none;" onmouseover="this.style.color='rgba(255,255,255,.72)'" onmouseout="this.style.color='rgba(255,255,255,.32)'">Mentions légales</a>
                <span style="width:3px;height:3px;border-radius:50%;background:rgba(255,255,255,.2);flex-shrink:0;display:inline-block;"></span>
                <a href="<?= BASE_PATH ?>/cgu" style="font-size:.75rem;color:rgba(255,255,255,.32);text-decoration:none;" onmouseover="this.style.color='rgba(255,255,255,.72)'" onmouseout="this.style.color='rgba(255,255,255,.32)'">Conditions d'utilisation</a>
            </div>
            <p style="font-size:.75rem;color:rgba(255,255,255,.25);margin:0;">© <?= date('Y') ?> <?= APP_NAME ?>. Tous droits réservés.</p>
        </div>
    </div>
</footer>
