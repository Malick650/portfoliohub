# Publie le travail en cours sur GitHub (DECISIONS.md D-033) : branche, contrôle, commit, envoi, demande de fusion, fusion automatique.
#   .\tools\dev\publier.ps1 -Branche fix/sauts-de-page -Message <fichier du message de commit> -Titre "fix: …" [-Corps <fichier .md>]
# - jamais sur main ; crée la branche depuis l'état courant si elle n'existe pas ;
# - refuse si un fichier interdit ou un secret est indexé ;
# - réutilise la demande de fusion déjà ouverte pour la branche.
param(
    [Parameter(Mandatory)][ValidatePattern('^(feat|fix|docs|test|refactor|chore)/[a-z0-9._-]+$')][string]$Branche,
    [Parameter(Mandatory)][string]$Message,
    [Parameter(Mandatory)][string]$Titre,
    [string]$Corps = '',
    [switch]$SansFusionAuto   # par défaut, GitHub fusionnera seul dès que la vérification est verte (main est protégée)
)
. "$PSScriptRoot\_env.ps1"
if (-not (Test-Path $Message)) { Write-Host "Fichier de message introuvable : $Message" -ForegroundColor Red; exit 1 }

# Une branche dont la demande a déjà été fusionnée ne se réutilise pas (la fusion « squash » créerait un conflit) : en démarrer une nouvelle.
if (gh pr list --head $Branche --state merged --json number --jq '.[0].number') {
    Write-Host "La branche $Branche a déjà été fusionnée : lancer .\tools\dev\demarrer.ps1 -Branche <nouvelle-branche> (le travail en cours est conservé si on crée la branche avant)." -ForegroundColor Red
    exit 1
}
$actuelle = git branch --show-current
if ($actuelle -ne $Branche) {
    git show-ref --verify --quiet "refs/heads/$Branche"
    if ($LASTEXITCODE -eq 0) { git switch $Branche } else { git switch -c $Branche }
    Stop-SiErreur "changement de branche vers $Branche"
}

git add -A
& "$PSScriptRoot\verifier.ps1"; Stop-SiErreur 'contrôle avant publication'

git diff --cached --quiet
if ($LASTEXITCODE -ne 0) { git commit --quiet -F $Message; Stop-SiErreur 'commit' }
git log --oneline -1

git push --quiet -u origin $Branche 2>$null; Stop-SiErreur 'envoi sur GitHub'

$url = gh pr list --head $Branche --state open --json url --jq '.[0].url'
if (-not $url) {
    if ($Corps -and (Test-Path $Corps)) { $url = gh pr create --base main --head $Branche --title $Titre --body-file $Corps }
    else { $url = gh pr create --base main --head $Branche --title $Titre --body 'Voir docs/JOURNAL.md.' }
    Stop-SiErreur 'création de la demande de fusion'
}
Write-Host "Demande de fusion : $url"
if (-not $SansFusionAuto) {
    gh pr merge $Branche --auto --squash --delete-branch 2>$null; Stop-SiErreur 'activation de la fusion automatique'
    Write-Host 'Fusion automatique activée : GitHub fusionnera dans main dès que les tests seront verts (rien à surveiller).'
}
