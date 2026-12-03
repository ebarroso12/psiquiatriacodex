# Cria na área de trabalho o ícone que abre a Academia em janela própria. Reexecutável.
# uso: pwsh scripts/criar-atalho.ps1 -Endereco https://seu-dominio [-Pasta C:\onde\guardar\o\icone]
param(
    [Parameter(Mandatory)][ValidatePattern('^https://[A-Za-z0-9.-]+/?$')][string]$Endereco,
    [string]$Pasta = (Join-Path $env:LOCALAPPDATA 'AcademiaPsiquiatria'),
    [string]$Nome = 'Academia de Psiquiatria'
)
$ErrorActionPreference = 'Stop'
New-Item -ItemType Directory -Force $Pasta | Out-Null
$icone = Join-Path $Pasta 'academia.ico'
python (Join-Path $PSScriptRoot 'gerar-icone.py') $icone
if ($LASTEXITCODE -ne 0) { throw 'Falha ao gerar o ícone.' }

$navegador = @(
    "$env:ProgramFiles\Google\Chrome\Application\chrome.exe",
    "${env:ProgramFiles(x86)}\Google\Chrome\Application\chrome.exe",
    "$env:LOCALAPPDATA\Google\Chrome\Application\chrome.exe",
    "${env:ProgramFiles(x86)}\Microsoft\Edge\Application\msedge.exe"
) | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $navegador) { throw 'Chrome ou Edge não encontrado.' }

$destino = Join-Path ([Environment]::GetFolderPath('Desktop')) "$Nome.lnk"
$atalho = (New-Object -ComObject WScript.Shell).CreateShortcut($destino)
$atalho.TargetPath = $navegador
$atalho.Arguments = "--app=$($Endereco.TrimEnd('/'))/"
$atalho.WorkingDirectory = Split-Path $navegador
$atalho.IconLocation = "$icone,0"
$atalho.Description = 'Abrir a Academia de Psiquiatria'
$atalho.Save()
Write-Output "ATALHO_OK $destino"
