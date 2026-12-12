# Fusionne la demande de fusion d'une branche dans main SI la vérification automatique est verte (DECISIONS.md D-033).
#   .\tools\dev\fusionner.ps1 -Branche fix/sauts-de-page
# Lit l'état des vérifications une seule fois (pas d'attente en boucle) : si elles ne sont pas toutes terminées et vertes, ne fusionne pas.
param([Parameter(Mandatory)][string]$Branche)
. "$PSScriptRoot\_env.ps1"
$checks = gh pr checks $Branche --json name,state | ConvertFrom-Json
if (-not $checks) { Write-Host 'Aucune vérification trouvée pour cette branche.' -ForegroundColor Yellow; exit 1 }
$pasVertes = @($checks | Where-Object { $_.state -notin @('SUCCESS', 'SKIPPED', 'NEUTRAL') })
foreach ($c in $checks) { Write-Host ("  {0} : {1}" -f $c.name, $c.state) }
if ($pasVertes.Count) { Write-Host 'Fusion refusée : vérification non verte ou en cours.' -ForegroundColor Red; exit 1 }
gh pr merge $Branche --squash --delete-branch; Stop-SiErreur 'fusion'
git switch main 2>$null; git pull --ff-only --quiet; Stop-SiErreur 'mise à jour de main'
git log --oneline -1
