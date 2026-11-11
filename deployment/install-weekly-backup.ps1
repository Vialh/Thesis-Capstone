$ErrorActionPreference = 'Stop'

$projectPath = (Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).Path
$phpPath = (Get-Command php -CommandType Application -ErrorAction Stop).Source
$artisanPath = Join-Path $projectPath 'artisan'
$taskName = 'Camayo Weekly Shop Backup'
$currentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$arguments = '"' + $artisanPath + '" app:backup-weekly'

if ((Get-TimeZone).Id -ne 'Singapore Standard Time') {
    throw 'This schedule expects the Windows time zone to be UTC+08:00 (Singapore Standard Time, which includes Manila).'
}

$existing = Get-ScheduledTask -TaskName $taskName -ErrorAction SilentlyContinue
if ($existing -and ($existing.Actions.Execute -ne $phpPath -or $existing.Actions.Arguments -ne $arguments)) {
    throw 'A different task already uses this name. Review it before installing this backup schedule.'
}

$action = New-ScheduledTaskAction -Execute $phpPath -Argument $arguments -WorkingDirectory $projectPath
$weekly = New-ScheduledTaskTrigger -Weekly -DaysOfWeek Sunday -At '02:00'
$logon = New-ScheduledTaskTrigger -AtLogOn -User $currentUser
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 5) -ExecutionTimeLimit (New-TimeSpan -Minutes 30)
$principal = New-ScheduledTaskPrincipal -UserId $currentUser -LogonType Interactive -RunLevel Limited

Register-ScheduledTask -TaskName $taskName -Action $action -Trigger @($weekly, $logon) -Settings $settings -Principal $principal -Description 'Save one encrypted Camayo shop backup each week on Sunday at 2 AM Manila time. Catch up at the next sign-in if missed.' -Force | Out-Null
Write-Host 'Weekly shop backups are scheduled for Sundays at 2:00 AM. Missed backups catch up at the next Windows sign-in.'
