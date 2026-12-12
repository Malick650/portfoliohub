<div style="font-family:system-ui,Arial,sans-serif;max-width:480px;margin:auto">
<h2>{{ \App\Models\Setting::platformName() }}</h2>
<p>{{ $purpose === 'reset' ? 'Votre code de réinitialisation :' : 'Votre code de vérification :' }}</p>
<p style="font-size:32px;letter-spacing:8px;font-weight:700">{{ $code }}</p>
<p>Il expire dans {{ $minutes }} minutes. Ne le communiquez à personne : nous ne vous le demanderons jamais.</p>
</div>
