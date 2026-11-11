$ErrorActionPreference = 'Stop'
$projectDirectory = Split-Path -Parent $PSScriptRoot
$transferScript = Join-Path $PSScriptRoot 'transfer-catalog.php'

Push-Location $projectDirectory
try {
    & php -d extension=pdo_pgsql $transferScript
    if ($LASTEXITCODE -ne 0) { throw 'The local catalog check failed.' }

    $securePassword = Read-Host 'Paste the Aiven Connection information password' -AsSecureString
    $passwordPointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($securePassword)
    try {
        $plainPassword = [Runtime.InteropServices.Marshal]::PtrToStringBSTR($passwordPointer)
        [Environment]::SetEnvironmentVariable('CATALOG_TARGET_PASSWORD', $plainPassword, 'Process')
        $plainPassword = $null
        & php -d extension=pdo_pgsql $transferScript --apply
        if ($LASTEXITCODE -ne 0) { throw 'The transfer failed. No partial catalog was imported.' }
    } finally {
        [Environment]::SetEnvironmentVariable('CATALOG_TARGET_PASSWORD', $null, 'Process')
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($passwordPointer)
    }
} finally {
    Pop-Location
}
