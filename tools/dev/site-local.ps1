# Site local de test : le VRAI site, sur ce poste, avec une base MariaDB locale et des comptes de test (DECISIONS.md D-037).
#   .\tools\dev\site-local.ps1            démarre la base locale (si besoin) puis le site sur http://127.0.0.1:8000
#   .\tools\dev\site-local.ps1 -Port 8001
#   .\tools\dev\site-local.ps1 -Reseau     aussi visible des téléphones du même Wi-Fi (http://<adresse du PC>:8000) ; la base reste sur 127.0.0.1
#   .\tools\dev\site-local.ps1 -SansChasses   sans le planificateur (les chasses restent en file ; par défaut il tourne, mêmes plafonds que la production)
# Garanties : jamais la base de production (contrôle avant démarrage), aucun e-mail réel (MAIL_MAILER=log → storage/logs),
# aucun appel à l'IA payante, aucune clé de paiement réelle. Mots de passe locaux : docs/prive/ (jamais publié).
param([int]$Port = 8000, [switch]$Reseau, [switch]$SansChasses)
. "$PSScriptRoot\_env.ps1"

$prive = Join-Path $Racine 'docs\prive'
$mysqld = 'C:\wamp64\bin\mariadb\mariadb11.5.2\bin\mysqld.exe'
$myini = 'C:\wamp64\bin\mariadb\mariadb11.5.2\my.ini'
$dbPw = Join-Path $prive '.site-local-db'
$adminPw = Join-Path $prive '.site-local-admin'
if (-not (Test-Path $dbPw)) { Write-Host 'Base locale non initialisée (docs/prive/.site-local-db absent) : voir docs/DEPLOIEMENT.md § Site local.' -ForegroundColor Red; exit 1 }
if (-not (Test-Path $adminPw)) {
    $p = -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 16 | ForEach-Object { [char]$_ })
    [System.IO.File]::WriteAllText($adminPw, $p, (New-Object System.Text.UTF8Encoding($false)))
}

# 1. Base locale MariaDB (WAMP), uniquement sur 127.0.0.1:3307
function Test-Port3307 { try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', 3307); $c.Close(); return $true } catch { return $false } }
if (-not (Test-Port3307)) {
    Write-Host 'Démarrage de la base locale MariaDB (127.0.0.1:3307)…'
    Start-Process -FilePath $mysqld -ArgumentList "--defaults-file=`"$myini`"", '--bind-address=127.0.0.1' -WindowStyle Hidden
    for ($i = 0; $i -lt 30 -and -not (Test-Port3307); $i++) { Start-Sleep -Milliseconds 500 }
    if (-not (Test-Port3307)) { Write-Host 'La base locale ne répond pas sur 127.0.0.1:3307.' -ForegroundColor Red; exit 1 }
}

# 2. Configuration locale (variables d'environnement : prioritaires sur le .env de production, qui n'est pas modifié)
$env:APP_ENV = 'local'; $env:APP_DEBUG = 'true'; $env:APP_URL = "http://127.0.0.1:$Port"
# -Reseau : adresse du PC sur le réseau local (Wi-Fi ou câble), pour ouvrir le site depuis un téléphone connecté au même réseau
$IpReseau = $null
if ($Reseau) {
    # carte réseau active qui a une passerelle (le Wi-Fi ou le câble de la box), pas une carte virtuelle ou un partage de connexion
    $IpReseau = (Get-NetIPConfiguration -ErrorAction SilentlyContinue | Where-Object { $_.IPv4DefaultGateway -ne $null -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1).IPv4Address.IPAddress | Select-Object -First 1
    if (-not $IpReseau) { Write-Host 'Aucune adresse de réseau local trouvée : le site reste sur 127.0.0.1.' -ForegroundColor Yellow }
    else { $env:APP_URL = "http://$IpReseau`:$Port" }
}
$env:DB_CONNECTION = 'mariadb'; $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = '3307'; $env:DB_DATABASE = 'portfoliohub_local'
$env:DB_USERNAME = 'ph_local'; $env:DB_PASSWORD = [System.IO.File]::ReadAllText($dbPw).Trim()
$env:SESSION_SECURE_COOKIE = 'false'; $env:SESSION_DRIVER = 'file'; $env:CACHE_STORE = 'file'
$env:MAIL_MAILER = 'log'; $env:OPENROUTER_API_KEY = 'cle-factice-hors-ligne'
# Les e-mails « envoyés » sont écrits au niveau debug : sans ceci, le LOG_LEVEL de la production (warning) les ferait disparaître.
$env:LOG_LEVEL = 'debug'
$env:MONEROO_MODE = 'Sandbox'; $env:MONEROO_LIVE_KEY = 'aucune'; $env:MONEROO_SANDBOX_KEY = 'aucune'; $env:MONEROO_WEBHOOK_SECRET = 'webhook-local'
$env:GOOGLE_CLIENT_SECRET = 'aucun'; $env:FACEBOOK_APP_SECRET = 'aucun'; $env:LEGACY_APP_SECRET = 'aucun'
$env:PH_AUTO_HEAL = 'true'; $env:ADMIN_EMAIL = 'admin@portfoliohub.test'; $env:ADMIN_PASSWORD = [System.IO.File]::ReadAllText($adminPw).Trim(); $env:ADMIN_FULLNAME = 'Admin Test'

# 3. Contrôle : la configuration chargée par Laravel pointe bien vers la base locale
$check = (& php tools/dev/site-local-check.php 2>$null | Out-String).Trim()
if ($check -ne '127.0.0.1|portfoliohub_local|log') { Write-Host "ARRÊT : configuration inattendue ($check). Le site local ne démarre pas." -ForegroundColor Red; exit 1 }
Write-Host "Contrôle OK : base locale portfoliohub_local, e-mails en journal."

# 4. Site : serveur PHP intégré (les variables ci-dessus sont transmises telles quelles)
Write-Host "Site local : http://127.0.0.1:$Port   (Ctrl+C pour arrêter)"
$Ecoute = "127.0.0.1:$Port"
if ($IpReseau) {
    $Ecoute = "0.0.0.0:$Port"
    Write-Host "Sur le téléphone (même Wi-Fi) : http://$IpReseau`:$Port" -ForegroundColor Green
    Write-Host 'Si la page ne s''ouvre pas, autoriser PHP dans le pare-feu Windows (réseau privé).' -ForegroundColor Yellow
}
# 5. Planificateur, comme en production (cron « schedule:run » chaque minute) : file des chasses, apprentissage horaire, expiration.
#    Sans lui, une recherche met ses chasses en file mais rien ne les traite (19/12/2026, D-048). Mêmes plafonds d'appels payants que la production.
#    -SansChasses : ne pas le lancer.
$Planif = $null
if (-not $SansChasses) {
    $Planif = Start-Process -FilePath 'php' -ArgumentList 'artisan', 'schedule:work' -WorkingDirectory $Racine -WindowStyle Hidden -PassThru
    Write-Host "Planificateur lancé (processus $($Planif.Id)) : les chasses lancées depuis le site sont traitées." -ForegroundColor Green
}
# Le routeur de Laravel sert le dossier courant : on se place dans public/ (comme « php artisan serve »).
Set-Location (Join-Path $Racine 'public')
# Délai porté à 120 s : le premier chargement peut appliquer des migrations et reprendre des fichiers (UploadsMigrator).
$Php = @('-d', 'zend_extension=opcache', '-d', 'opcache.enable=1', '-d', 'opcache.validate_timestamps=1', '-d', 'opcache.revalidate_freq=0', '-d', 'max_execution_time=120')
$Routeur = Join-Path $Racine 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
# Le serveur PHP intégré ne traite qu'une page à la fois : six serveurs derrière un répartiteur, pour qu'une recherche ne bloque pas le reste (D-095).
$Serveurs = @()
try {
    if (Get-Command node -ErrorAction SilentlyContinue) {
        $Ports = 1..6 | ForEach-Object { $Port + 1000 + $_ }
        foreach ($p in $Ports) {
            $Serveurs += Start-Process -FilePath 'php' -ArgumentList ($Php + @('-S', "127.0.0.1:$p", "`"$Routeur`"")) -WorkingDirectory (Get-Location) -WindowStyle Hidden -PassThru
        }
        Start-Sleep -Seconds 1
        & node (Join-Path $Racine 'tools\dev\repartiteur.mjs') ($Ecoute -replace ':\d+$', '') $Port ($Ports -join ',')
        return
    }
    & php -d zend_extension=opcache -d opcache.enable=1 -d opcache.validate_timestamps=1 -d opcache.revalidate_freq=0 -d max_execution_time=120 -S $Ecoute (Join-Path $Racine 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php')
} finally {
    foreach ($s in $Serveurs) { if (-not $s.HasExited) { & taskkill /PID $s.Id /T /F | Out-Null } }
    if ($Planif -and -not $Planif.HasExited) {
        # schedule:work lance des sous-processus (queue:work) : on arrête l'arbre entier
        & taskkill /PID $Planif.Id /T /F | Out-Null
        Write-Host 'Planificateur arrêté.'
    }
}
