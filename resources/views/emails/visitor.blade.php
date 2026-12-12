<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden">
  <div style="background:#667eea;color:#fff;padding:18px 24px"><strong>{{ \App\Models\Setting::platformName() }}</strong> — {{ $kind === 'newsletter' ? 'Newsletter' : 'Formulaire de contact' }}</div>
  <table style="width:100%;padding:16px 24px;border-collapse:collapse">
    @foreach ($fields as $label => $value)
      @if (trim((string) $value) !== '')
      <tr><td style="padding:8px 0;color:#6b7280;font-size:13px;width:130px;vertical-align:top">{{ $label }}</td>
          <td style="padding:8px 0;font-size:14px;color:#111827">{!! nl2br(e((string) $value)) !!}</td></tr>
      @endif
    @endforeach
  </table>
  <div style="padding:12px 24px;background:#f9fafb;font-size:11px;color:#9ca3af">Message envoyé depuis un formulaire public : vérifiez l'expéditeur avant de répondre.</div>
</div>
