# Revert: files with "use client" need the CLIENT useTranslations, not the SERVER getTranslations.
$paths = @(
  "apps\app\app\(backoffice)\brands\page.tsx",
  "apps\app\app\(backoffice)\configuration\page.tsx",
  "apps\app\app\(backoffice)\departments\page.tsx",
  "apps\app\app\(backoffice)\establishments\page.tsx",
  "apps\app\app\(backoffice)\groups\page.tsx",
  "apps\app\app\(backoffice)\rooms\page.tsx",
  "apps\app\app\(backoffice)\subscription\page.tsx",
  "apps\app\app\(backoffice)\terminals\page.tsx",
  "apps\app\app\(terminal)\reception\page.tsx"
)

$root = "C:\Users\GLC\Desktop\hotel-erp\hotel-erp-web"
$updated = 0
foreach ($rel in $paths) {
  $full = Join-Path $root $rel
  if (-not (Test-Path $full)) { continue }
  $c = Get-Content $full -Raw
  $orig = $c
  # Restore client import.
  $c = $c -replace [regex]::Escape('import { getTranslations } from "next-intl/server";'),
                       'import { useTranslations } from "next-intl";'
  # Strip `await ` before getTranslations (client hook is sync).
  $c = [regex]::Replace($c, '= await getTranslations\(', '= useTranslations(', 'IgnoreCase')
  if ($c -ne $orig) {
    Set-Content -Path $full -Value $c -NoNewline -Encoding utf8
    $updated++
    Write-Host "OK   $rel"
  } else {
    Write-Host "SKIP $rel"
  }
}
Write-Host "Reverted: $updated files"
