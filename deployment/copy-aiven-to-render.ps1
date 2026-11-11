param(
    [switch] $CheckTools
)

$ErrorActionPreference = 'Stop'

$pgBin = 'C:\Program Files\PostgreSQL\18\bin'
$pgDump = Join-Path $pgBin 'pg_dump.exe'
$pgRestore = Join-Path $pgBin 'pg_restore.exe'
$psql = Join-Path $pgBin 'psql.exe'

foreach ($tool in @($pgDump, $pgRestore, $psql)) {
    if (-not (Test-Path -LiteralPath $tool)) {
        throw "PostgreSQL 18 command-line tool not found: $tool"
    }
}

if ($CheckTools) {
    & $pgDump --version
    & $pgRestore --version
    & $psql --version
    exit 0
}

function Read-PrivateText([string] $prompt) {
    $secure = Read-Host $prompt -AsSecureString
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
    } finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
        $secure.Dispose()
    }
}

function Parse-PostgresUrl([string] $value) {
    $uri = [Uri] $value
    if ($uri.Scheme -notin @('postgres', 'postgresql') -or -not $uri.Host -or $uri.UserInfo -notmatch '^([^:]+):(.*)$') {
        throw 'Expected a complete PostgreSQL connection URL containing a user and password.'
    }
    $database = [Uri]::UnescapeDataString($uri.AbsolutePath.TrimStart('/'))
    if (-not $database) {
        throw 'The database name is missing from the connection URL.'
    }
    return [pscustomobject]@{
        Host = $uri.Host
        Port = if ($uri.IsDefaultPort) { 5432 } else { $uri.Port }
        Database = $database
        User = [Uri]::UnescapeDataString($Matches[1])
        Password = [Uri]::UnescapeDataString($Matches[2])
    }
}

$previousPassword = [Environment]::GetEnvironmentVariable('PGPASSWORD', 'Process')
$dumpPath = Join-Path ([IO.Path]::GetTempPath()) ("camayomagictouch-" + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.dump')

try {
    $source = Parse-PostgresUrl (Read-PrivateText 'Paste the Aiven Service URI')
    $target = Parse-PostgresUrl (Read-PrivateText 'Paste the Render External Database URL')

    if ($source.Host -eq $target.Host -and $source.Database -eq $target.Database) {
        throw 'Source and destination appear to be the same database. Stopping.'
    }

    $env:PGSSLMODE = 'require'
    $env:PGPASSWORD = $target.Password
    $targetTables = & $psql --no-psqlrc --tuples-only --no-align --set=ON_ERROR_STOP=1 --host=$($target.Host) --port=$($target.Port) --username=$($target.User) --dbname=$($target.Database) --command="select count(*) from information_schema.tables where table_schema='public' and table_type='BASE TABLE'"
    if ($LASTEXITCODE -ne 0) { throw 'Could not connect to the Render database.' }
    if ([int]($targetTables | Select-Object -Last 1) -ne 0) {
        throw 'The Render database already has tables. Stopping to avoid overwriting data.'
    }

    $env:PGPASSWORD = $source.Password
    Write-Host 'Creating a backup from Aiven...'
    & $pgDump --format=custom --no-owner --no-acl --file=$dumpPath --host=$($source.Host) --port=$($source.Port) --username=$($source.User) --dbname=$($source.Database)
    if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath $dumpPath) -or (Get-Item -LiteralPath $dumpPath).Length -eq 0) {
        throw 'Aiven backup failed. Render was not changed.'
    }

    $env:PGPASSWORD = $target.Password
    Write-Host 'Restoring the backup to Render...'
    & $pgRestore --single-transaction --exit-on-error --no-owner --no-privileges --host=$($target.Host) --port=$($target.Port) --username=$($target.User) --dbname=$($target.Database) $dumpPath
    if ($LASTEXITCODE -ne 0) { throw 'Restore failed. The Aiven database was not changed.' }

    $env:PGPASSWORD = $source.Password
    $sourceCounts = & $psql --no-psqlrc --tuples-only --no-align --set=ON_ERROR_STOP=1 --host=$($source.Host) --port=$($source.Port) --username=$($source.User) --dbname=$($source.Database) --command='select (select count(*) from users), (select count(*) from products), (select count(*) from raw_materials), (select count(*) from product_images)'
    if ($LASTEXITCODE -ne 0) { throw 'Could not verify Aiven counts.' }

    $env:PGPASSWORD = $target.Password
    $targetCounts = & $psql --no-psqlrc --tuples-only --no-align --set=ON_ERROR_STOP=1 --host=$($target.Host) --port=$($target.Port) --username=$($target.User) --dbname=$($target.Database) --command='select (select count(*) from users), (select count(*) from products), (select count(*) from raw_materials), (select count(*) from product_images)'
    if ($LASTEXITCODE -ne 0) { throw 'Could not verify Render counts.' }
    if (($sourceCounts | Select-Object -Last 1) -ne ($targetCounts | Select-Object -Last 1)) {
        throw 'Record counts differ between Aiven and Render. Keep the website connected to Aiven.'
    }

    Write-Host "Copy complete. Users | products | materials | images: $($targetCounts | Select-Object -Last 1)"
    Write-Host 'The website is still connected to Aiven. Keep it there until the Render connection is tested.'
    Write-Host "Backup file: $dumpPath"
} finally {
    [Environment]::SetEnvironmentVariable('PGPASSWORD', $previousPassword, 'Process')
    [Environment]::SetEnvironmentVariable('PGSSLMODE', $null, 'Process')
    $source = $null
    $target = $null
}
