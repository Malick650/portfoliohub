<?php /* Administration › Paramètres › Général : e-mails du site (D-096). */
$mailVerif = (array) \Illuminate\Support\Facades\Cache::get('ph:courriels:verif', []); ?>
<div class="settings-grid" style="margin-top:1.5rem">
    <div class="card">
        <div class="card-header"><div><div class="card-title">E-mails du site</div><div class="card-sub">Codes de connexion, reçus, réponses du support et alertes d’offres</div></div></div>
        <div class="card-body">
            <div class="sysrow"><span class="sysrow-l">Envoyés par</span><span class="sysrow-r"><?= htmlspecialchars((string) config('mail.from.address')) ?></span></div>
            <?php foreach (($mailVerif['points'] ?? []) as $mv): ?>
                <div class="sysrow"><span class="sysrow-l"><?= htmlspecialchars($mv['nom']) ?></span><span class="sysrow-r" style="text-align:right;color:<?= $mv['ok'] ? 'var(--success)' : 'var(--warning)' ?>"><?= htmlspecialchars($mv['texte']) ?></span></div>
            <?php endforeach; ?>
            <form method="POST" data-ph-ajax data-ph-regions=".content" style="margin-top:1rem"><?= csrf_field() ?>
                <input type="hidden" name="action" value="verif_courriels">
                <p class="toggle-row-desc" style="margin-bottom:.75rem">Un e-mail d’essai part vers <?= htmlspecialchars((string) (auth()->user()->email ?? '')) ?>, puis on regarde si votre domaine est prêt pour Gmail. S’il arrive dans les indésirables, ouvrez-le et choisissez « Non-spam ».</p>
                <button type="submit" class="btn-save">Envoyer un essai et vérifier</button>
            </form>
        </div>
    </div>
</div>
