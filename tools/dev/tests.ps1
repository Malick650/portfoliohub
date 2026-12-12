# Lance les tests avec un résumé court (seulement les échecs et le total).
#   .\tools\dev\tests.ps1                 tests PHP + JavaScript
#   .\tools\dev\tests.ps1 -Php            tests PHP seulement      (-Js : JavaScript seulement)
#   .\tools\dev\tests.ps1 -Filtre Lettres groupes / fichiers dont le nom contient « Lettres »
#   .\tools\dev\tests.ps1 -Detail         affiche toute la sortie
# Base isolée (SQLite en mémoire) : aucune connexion à la production.
param([string]$Filtre = '', [switch]$Php, [switch]$Js, [switch]$Detail)
. "$PSScriptRoot\_env.ps1"
if (-not $Php -and -not $Js) { $Php = $true; $Js = $true }
$code = 0

if ($Php) {
    Set-IsolationTests
    $debut = Get-Date
    $sortie = & php tests/cv-studio/run.php $Filtre 2>&1 | ForEach-Object { "$_" }
    if ($LASTEXITCODE -ne 0) { $code = 1 }
    if ($Detail) { $sortie } else {
        $groupe = ''
        $echecs = foreach ($l in $sortie) { if ($l -match '^» ') { $groupe = $l } elseif ($l -match '✘') { "$groupe | $($l.Trim())" } }
        $echecs | Select-Object -First 40
        if (@($echecs).Count -gt 40) { "… $(@($echecs).Count - 40) autres échecs (relancer avec -Detail)" }
    }
    $res = ($sortie | Select-String 'RÉSULTAT' | Select-Object -Last 1).Line
    Write-Host ("PHP : {0} ({1} s)" -f $(if ($res) { $res.Trim() } else { 'pas de résultat (erreur fatale ?)' }), [int]((Get-Date) - $debut).TotalSeconds)
}

if ($Js) {
    if (-not (Test-Path (Join-Path $Racine 'node_modules\jsdom'))) { Write-Host 'jsdom absent : lancer « npm install » une fois.' -ForegroundColor Yellow; exit 1 }
    if ($Detail) { $env:VERBOSE = '1' }
    & node tools/dev/js-tests.mjs $Filtre
    if ($LASTEXITCODE -ne 0) { $code = 1 }
}
exit $code
