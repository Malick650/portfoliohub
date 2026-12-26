<div style="font-family:Arial,sans-serif;background:#f1f4ff;padding:20px">
<div style="max-width:560px;margin:0 auto;background:#fff;border-radius:16px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#173dff,#1230d6);padding:24px 28px;color:#fff">
    <h2 style="margin:0;font-size:18px">{{ \App\Models\Setting::platformName() }} — Support</h2>
    <p style="margin:6px 0 0;font-size:13px;opacity:.8">{{ $mode === 'to_user' ? 'Vous avez un nouveau message de notre équipe' : 'Un utilisateur vient d’écrire au support' }}</p>
  </div>
  <div style="padding:24px 28px">
    <p style="font-size:15px;margin:0 0 16px">
      @if ($mode === 'to_user') Bonjour <strong>{{ $recipientName }}</strong>,<br>Notre équipe a répondu à votre demande :
      @else L'utilisateur <strong>{{ $fromUser }}</strong> vous a envoyé un message : @endif
    </p>
    @foreach ($messages as $m)
      <div style="background:#f1f4ff;border-left:4px solid #173dff;padding:12px 16px;margin:8px 0;border-radius:4px">
        <div style="font-size:11px;color:#173dff;margin-bottom:6px">{{ $m['time'] }}</div>
        <div style="color:#1a1a2c;font-size:14px">{!! nl2br(e($m['text'])) !!}</div>
      </div>
    @endforeach
    <div style="margin-top:24px;text-align:center"><a href="{{ $actionUrl }}" style="display:inline-block;background:#173dff;color:#fff;padding:12px 28px;border-radius:50px;text-decoration:none;font-weight:bold">{{ $mode === 'to_user' ? 'Voir et répondre →' : 'Répondre depuis le panneau admin →' }}</a></div>
  </div>
</div></div>
