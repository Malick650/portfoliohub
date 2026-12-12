# Crée une version (étiquette + publication GitHub « Release ») — à chaque mise en production (DECISIONS.md D-033).
#   .\tools\dev\version.ps1 -Version v1.1.0 -Notes <fichier .md des notes de version> [-Commit <sha>]
# Par défaut, la version porte sur le dernier état de main sur GitHub.
param(
    [Parameter(Mandatory)][ValidatePattern('^v\d+\.\d+\.\d+$')][string]$Version,
    [Parameter(Mandatory)][string]$Notes,
    [string]$Commit = 'origin/main'
)
. "$PSScriptRoot\_env.ps1"
if (-not (Test-Path $Notes)) { Write-Host "Fichier de notes introuvable : $Notes" -ForegroundColor Red; exit 1 }
git fetch --quiet origin; Stop-SiErreur 'récupération de GitHub'
git rev-parse --verify --quiet "refs/tags/$Version" | Out-Null
if ($LASTEXITCODE -eq 0) { Write-Host "L'étiquette $Version existe déjà." -ForegroundColor Red; exit 1 }
git tag -a $Version -m "PortfolioHub $Version" $Commit; Stop-SiErreur 'création de l''étiquette'
git push --quiet origin $Version 2>$null; Stop-SiErreur 'envoi de l''étiquette'
gh release create $Version --title "PortfolioHub $Version" --notes-file $Notes --verify-tag; Stop-SiErreur 'publication de la version'
