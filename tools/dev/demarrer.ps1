# Démarre une tâche : revient sur main à jour (récupère les fusions faites par GitHub) puis crée la branche de travail.
#   .\tools\dev\demarrer.ps1 -Branche fix/nom-court
#   .\tools\dev\demarrer.ps1            (sans branche : se met seulement sur main à jour)
# Refuse s'il reste des modifications non enregistrées (à publier ou à annuler d'abord).
param([ValidatePattern('^((feat|fix|docs|test|refactor|chore)/[a-z0-9._-]+)?$')][string]$Branche = '')
. "$PSScriptRoot\_env.ps1"
if (git status --porcelain) { Write-Host 'Modifications non enregistrées en cours : les publier ou les annuler avant de démarrer une autre tâche.' -ForegroundColor Red; git status --short; exit 1 }
git switch --quiet main; Stop-SiErreur 'passage sur main'
git pull --quiet --ff-only --prune; Stop-SiErreur 'mise à jour de main'
git log --oneline -1
if ($Branche) { git switch --quiet -c $Branche; Stop-SiErreur "création de $Branche"; Write-Host "Branche de travail : $Branche" }
