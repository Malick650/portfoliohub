# Contrôle des fichiers indexés avant un commit : aucun fichier interdit, aucun secret (DECISIONS.md D-033).
#   .\tools\dev\verifier.ps1
. "$PSScriptRoot\_env.ps1"
$indexes = @(git -c core.quotepath=off diff --cached --name-only --diff-filter=ACMR)
$interdits = $indexes | Where-Object { $_ -match '(^|/)\.env$|^vendor/|^node_modules/|^uploads/|^public/uploads/(avatars|cv|portfolios)/|^docs/prive/|^storage/logs/.+[^e]$|\.log$|\.sqlite$' }
if ($interdits) { Write-Host "Fichiers interdits indexés : $($interdits -join ', ')" -ForegroundColor Red; exit 1 }
Write-Host "Fichiers indexés : $($indexes.Count), aucun fichier interdit"
& php tools/dev/scan-secrets.php
exit $LASTEXITCODE
