@php($fin = (string) ($c['sortie'] ?? ''))
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark"><meta name="supported-color-schemes" content="light dark">
<title>{{ $c['titre'] }}</title>
<style>
@media (prefers-color-scheme:dark){.f{background:#0f1116!important}.k{background:#171a21!important;border-color:#2a2f3a!important}.t{color:#f3f4f6!important}.d{color:#b6bcc9!important}.g{background:#20242d!important}.l{border-color:#2a2f3a!important}}
@media (max-width:600px){.p{padding:28px 20px!important}.b a{display:block!important}}
</style>
</head>
<body class="f" style="margin:0;padding:0;background:#f4f6fb">
<div style="display:none;max-height:0;overflow:hidden">{{ \Illuminate\Support\Str::limit(trim((string) ($c['apercu'] ?? $c['intro'] ?? $c['texte'] ?? '')), 110) }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="f" style="background:#f4f6fb"><tr><td align="center" style="padding:32px 12px">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="width:100%;max-width:560px;font-family:Inter,'Segoe UI',Roboto,Helvetica,Arial,sans-serif">
<tr><td style="padding:0 4px 20px">
  <a href="{{ $c['site'] }}" class="t" style="color:#101426;text-decoration:none;font-size:17px;font-weight:600"><img src="{{ $c['site'] }}{{ \App\Services\Marque::url('icone-192.png') }}" width="32" height="32" alt="" style="vertical-align:middle;border-radius:8px;margin-right:10px;border:0">{{ $c['nom'] }}</a>
</td></tr>
<tr><td class="k p" style="background:#ffffff;border:1px solid #e1e6f4;border-radius:12px;padding:36px">
  <h1 class="t" style="margin:0 0 16px;font-size:22px;line-height:1.3;font-weight:600;color:#101426">{{ $c['titre'] }}</h1>
  @if (! empty($c['intro']))<p class="d" style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#4d556b">{{ $c['intro'] }}</p>@endif
  @if (! empty($c['image']))<p style="margin:0 0 20px"><img src="{{ $c['image'] }}" alt="" style="display:block;width:100%;height:auto;border-radius:8px;border:0"></p>@endif
  @if (! empty($c['texte']))<p class="d" style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#4d556b">{!! nl2br(e($c['texte'])) !!}</p>@endif
  @if (! empty($c['code']))<p class="g t" style="margin:8px 0 20px;padding:18px;border-radius:8px;background:#f1f4ff;text-align:center;font-size:32px;line-height:1.2;letter-spacing:8px;font-weight:600;color:#101426">{{ $c['code'] }}</p>@endif
  @foreach ($c['cites'] ?? [] as [$quand, $mot])
  <div class="g" style="margin:0 0 12px;padding:14px 16px;border-radius:8px;background:#f1f4ff"><div class="d" style="font-size:13px;color:#4d556b;margin-bottom:6px">{{ $quand }}</div><div class="t" style="font-size:15px;line-height:1.6;color:#101426">{!! nl2br(e($mot)) !!}</div></div>
  @endforeach
  @if (! empty($c['champs']))
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 12px">
    @foreach ($c['champs'] as $lib => $v) @if (trim((string) $v) !== '')
    <tr><td class="d l" style="padding:12px 12px 12px 0;border-bottom:1px solid #e1e6f4;font-size:14px;color:#4d556b;vertical-align:top;width:38%">{{ $lib }}</td><td class="t l" style="padding:12px 0;border-bottom:1px solid #e1e6f4;font-size:15px;line-height:1.5;color:#101426;word-break:break-word">{!! nl2br(e((string) $v)) !!}</td></tr>
    @endif @endforeach
  </table>
  @endif
  @foreach ($c['liste'] ?? [] as $li)
  <p class="t l" style="margin:0;padding:12px 0;border-bottom:1px solid #e1e6f4;font-size:15px;line-height:1.5;color:#101426">{{ $li }}</p>
  @endforeach
  @if (! empty($c['bouton']))
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0 4px"><tr><td class="b"><a href="{{ $c['bouton'][1] }}" style="display:inline-block;background:#173dff;color:#ffffff;text-decoration:none;font-size:16px;font-weight:600;padding:14px 26px;border-radius:8px;text-align:center">{{ $c['bouton'][0] }}</a></td></tr></table>
  @endif
  @if (! empty($c['note']))<p class="d" style="margin:20px 0 0;font-size:14px;line-height:1.6;color:#4d556b">{{ $c['note'] }}</p>@endif
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0"><tr>
    <td class="l" width="56" style="border-top:1px solid #e1e6f4;padding:20px 0 0;vertical-align:top"><img src="{{ $c['site'] }}{{ \App\Services\Marque::url('icone-192.png') }}" width="44" height="44" alt="" style="display:block;border-radius:10px;border:0"></td>
    <td class="l d" style="border-top:1px solid #e1e6f4;padding:20px 0 0;font-size:14px;line-height:1.6;color:#4d556b"><strong class="t" style="font-size:15px;font-weight:600;color:#101426">L’équipe {{ $c['nom'] }}</strong><br><a href="{{ $c['site'] }}" class="d" style="color:#4d556b">{{ $c['domaine'] }}</a>@if ($c['contact'])<br><a href="mailto:{{ $c['contact'] }}" class="d" style="color:#4d556b">{{ $c['contact'] }}</a>@endif</td>
  </tr></table>
  <p class="d" style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#667085">{{ $c['prudence'] }}</p>
</td></tr>
<tr><td class="d" style="padding:20px 4px 0;font-size:13px;line-height:1.6;color:#667085">
  {{ $c['pourquoi'] ?? 'Vous recevez cet e-mail parce que vous avez un compte sur ' . $c['nom'] . '.' }}
  @if ($fin !== '')<br><a href="{{ $fin }}" class="d" style="color:#667085">Ne plus recevoir ces e-mails</a>@endif
</td></tr>
</table>
</td></tr></table>
</body>
</html>
