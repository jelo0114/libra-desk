param(
    [string] $BindAddress = '192.168.203.5',
    [int] $Port = 8000,
    [string] $PhpPath
)

if ([string]::IsNullOrWhiteSpace($PhpPath)) {
    $phpCommand = Get-Command php -ErrorAction Stop
    $phpPath = $phpCommand.Source
}
elseif (-not (Test-Path -LiteralPath $PhpPath)) {
    throw "PHP executable was not found at $PhpPath."
}

$phpDirectory = Split-Path -Parent $phpPath
$opcacheLoaded = (& $phpPath -r "echo extension_loaded('Zend OPcache') ? '1' : '0';").Trim()
$phpArguments = @()

if ($opcacheLoaded -ne '1') {
    $opcacheDll = Join-Path $phpDirectory 'ext\php_opcache.dll'
    if (-not (Test-Path -LiteralPath $opcacheDll)) {
        throw "OPcache is not loaded and was not found at $opcacheDll."
    }

    $phpArguments += @('-d', "zend_extension=$opcacheDll")
}

$phpArguments += @(
    '-d', 'opcache.enable_cli=1',
    '-S', "${BindAddress}:$Port",
    (Join-Path $PSScriptRoot 'vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php')
)

Push-Location (Join-Path $PSScriptRoot 'public')
try {
    & $phpPath @phpArguments
    if ($LASTEXITCODE -ne 0) {
        throw "The PHP development server exited with code $LASTEXITCODE."
    }
}
finally {
    Pop-Location
}
