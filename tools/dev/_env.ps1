# Environnement commun des scripts de tools/dev (chargé par « . "$PSScriptRoot\_env.ps1" »).
# - recharge le PATH (Git, GitHub CLI installés après l'ouverture de la session) ;
# - place le dossier courant à la racine du projet ;
# - Set-IsolationTests : base SQLite en mémoire, aucune connexion à la production (DECISIONS.md D-028).
$ErrorActionPreference = 'Continue'
$Racine = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')
[Console]::OutputEncoding = [Text.Encoding]::UTF8
Set-Location $Racine

function Set-IsolationTests {
    $env:DB_CONNECTION = 'sqlite'; $env:DB_DATABASE = ':memory:'
    $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = '1'; $env:DB_USERNAME = 'test'; $env:DB_PASSWORD = 'test'
    $env:PH_AUTO_HEAL = 'false'; $env:CACHE_STORE = 'array'; $env:SESSION_DRIVER = 'array'; $env:MAIL_MAILER = 'array'
    $env:OPENROUTER_API_KEY = 'cle-factice-hors-ligne'
}

function Stop-SiErreur([string]$Message) {
    if ($LASTEXITCODE -ne 0) { Write-Host "ÉCHEC : $Message" -ForegroundColor Red; exit 1 }
}
