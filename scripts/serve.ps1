# Serveur local rapide : nginx (fourni par Laragon) pour les fichiers, php-cgi pour Laravel.
# « php artisan serve » coupe des connexions quand une page demande beaucoup de fichiers.
# Usage : pwsh scripts/serve.ps1   (Ctrl+C pour arrêter)
param([int]$Port = 8000, [int]$PhpPort = 9123)

$ErrorActionPreference = 'Stop'
$root = (Resolve-Path "$PSScriptRoot\..").Path
$nginx = Get-ChildItem 'C:\laragon\bin\nginx\*\nginx.exe' | Select-Object -First 1
if (-not $nginx) { throw 'nginx introuvable dans C:\laragon\bin\nginx.' }
$phpCgi = Join-Path (Split-Path (Get-Command php).Source) 'php-cgi.exe'

$work = Join-Path $root 'storage\framework\nginx'
New-Item -ItemType Directory -Force "$work\logs", "$work\temp" | Out-Null
$public = (Join-Path $root 'public') -replace '\\', '/'
$mime = (Join-Path $nginx.DirectoryName 'conf\mime.types') -replace '\\', '/'

$conf = @"
daemon off;
events { worker_connections 256; }
http {
    include "$mime";
    default_type application/octet-stream;
    access_log off;
    client_max_body_size 540m;
    server {
        listen 127.0.0.1:$Port;
        root "$public";
        index index.php;
        location / { try_files `$uri /index.php`$is_args`$args; }
        location = /index.php {
            fastcgi_pass 127.0.0.1:$PhpPort;
            fastcgi_read_timeout 300;
            # Inertia et Vite envoient de longs en-têtes de préchargement.
            fastcgi_buffer_size 64k;
            fastcgi_buffers 8 64k;
            fastcgi_busy_buffers_size 128k;
            fastcgi_param SCRIPT_FILENAME `$document_root/index.php;
            fastcgi_param SCRIPT_NAME /index.php;
            fastcgi_param REQUEST_URI `$request_uri;
            fastcgi_param QUERY_STRING `$query_string;
            fastcgi_param REQUEST_METHOD `$request_method;
            fastcgi_param CONTENT_TYPE `$content_type;
            fastcgi_param CONTENT_LENGTH `$content_length;
            fastcgi_param SERVER_PROTOCOL `$server_protocol;
            fastcgi_param SERVER_NAME `$server_name;
            fastcgi_param SERVER_PORT `$server_port;
            fastcgi_param REMOTE_ADDR `$remote_addr;
        }
        location ~ \.php$ { return 404; }
    }
}
"@
[IO.File]::WriteAllText("$work\nginx.conf", $conf)

$env:PHP_FCGI_MAX_REQUESTS = '0'
# Les limites par défaut de PHP (2 Mo) refuseraient les vidéos.
$php = Start-Process $phpCgi -ArgumentList '-d', 'upload_max_filesize=512M', '-d', 'post_max_size=530M', '-b', "127.0.0.1:$PhpPort" -PassThru -WindowStyle Hidden
# Les e-mails et autres tâches en file partent grâce à ce processus.
$queue = Start-Process (Get-Command php).Source -ArgumentList 'artisan', 'queue:listen', '--tries=3', '--sleep=3' -WorkingDirectory $root -PassThru -WindowStyle Hidden
Write-Host "PRIME RISE ACADEMY : http://127.0.0.1:$Port  (Ctrl+C pour arrêter)"
try {
    & $nginx.FullName -p "$work/" -c nginx.conf
}
finally {
    Stop-Process -Id $php.Id, $queue.Id -Force -ErrorAction SilentlyContinue
    Get-Process nginx -ErrorAction SilentlyContinue | Where-Object Path -eq $nginx.FullName | Stop-Process -Force -ErrorAction SilentlyContinue
}
