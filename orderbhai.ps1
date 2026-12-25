$ErrorActionPreference = 'Stop'
$phpDirectory = $env:ORDERBHAI_PHP_DIR
if (-not $phpDirectory) {
    $phpDirectory = Join-Path $env:ProgramFiles 'PhpWebStudy-Data\app\php-8.4.16'
}

$php = Join-Path $phpDirectory 'php.exe'
if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
    throw 'Set ORDERBHAI_PHP_DIR to the folder containing your PHP 8.4 executable.'
}

$previousPath = $env:Path
Push-Location -LiteralPath $PSScriptRoot
try {
    $env:Path = "$phpDirectory;$previousPath"
    if ($args[0] -eq 'composer') {
        $composerArgs = @($args | Select-Object -Skip 1)
        & composer @composerArgs
    } elseif ($args.Count -eq 0) {
        & $php --version
    } else {
        & $php @args
    }
    $result = $LASTEXITCODE
} finally {
    $env:Path = $previousPath
    Pop-Location
}
exit $result
