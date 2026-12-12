# Remplace la base LOCALE par un export de la production, puis recrée les comptes de test (D-037).
#   .\tools\dev\site-local-import.ps1 -Fichier "C:\Users\<vous>\Downloads\export.sql"
# - ne touche QU'À la base locale portfoliohub_local (127.0.0.1:3307) ; l'export n'est jamais copié dans le projet ;
# - l'export contient des données personnelles : à supprimer du dossier Téléchargements une fois importé, si on n'en a plus besoin ;
# - au chargement suivant du site local, les migrations du code non encore appliquées le sont (répétition du déploiement).
param([Parameter(Mandatory)][string]$Fichier)
. "$PSScriptRoot\_env.ps1"
if (-not (Test-Path $Fichier)) { Write-Host "Export introuvable : $Fichier" -ForegroundColor Red; exit 1 }
$bin = 'C:\wamp64\bin\mariadb\mariadb11.5.2\bin\mysql.exe'
$dbPw = Join-Path $Racine 'docs\prive\.site-local-db'
if (-not (Test-Path $dbPw)) { Write-Host 'Base locale non initialisée (docs/prive/.site-local-db absent).' -ForegroundColor Red; exit 1 }
try { $c = New-Object Net.Sockets.TcpClient; $c.Connect('127.0.0.1', 3307); $c.Close() } catch { Write-Host 'La base locale ne répond pas : lancer d''abord .\tools\dev\site-local.ps1 (ou MariaDB de WAMP sur 127.0.0.1:3307).' -ForegroundColor Red; exit 1 }

& $bin --host=127.0.0.1 --port=3307 -uroot -e "DROP DATABASE IF EXISTS portfoliohub_local; CREATE DATABASE portfoliohub_local CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
Stop-SiErreur 'réinitialisation de la base locale'
$env:MYSQL_PWD = [System.IO.File]::ReadAllText($dbPw).Trim()
cmd /c "`"$bin`" --host=127.0.0.1 --port=3307 -uph_local --default-character-set=utf8mb4 portfoliohub_local < `"$Fichier`""
$code = $LASTEXITCODE
$n = & $bin --host=127.0.0.1 --port=3307 -uph_local -N -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='portfoliohub_local'" portfoliohub_local
Remove-Item Env:MYSQL_PWD
if ($code -ne 0) { Write-Host 'ÉCHEC de l''import.' -ForegroundColor Red; exit 1 }
Write-Host "Import terminé : $n table(s)."
& php tools/dev/site-local-comptes.php
