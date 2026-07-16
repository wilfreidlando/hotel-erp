$paths = @(
  "apps\app\app\(auth)\login\page.tsx",
  "apps\app\app\(backoffice)\brands\page.tsx",
  "apps\app\app\(backoffice)\brands\new\page.tsx",
  "apps\app\app\(backoffice)\configuration\page.tsx",
  "apps\app\app\(backoffice)\configuration\document-sequences\page.tsx",
  "apps\app\app\(backoffice)\configuration\payment-methods\page.tsx",
  "apps\app\app\(backoffice)\configuration\policies\page.tsx",
  "apps\app\app\(backoffice)\departments\page.tsx",
  "apps\app\app\(backoffice)\departments\new\page.tsx",
  "apps\app\app\(backoffice)\establishments\page.tsx",
  "apps\app\app\(backoffice)\establishments\new\page.tsx",
  "apps\app\app\(backoffice)\groups\page.tsx",
  "apps\app\app\(backoffice)\groups\new\page.tsx",
  "apps\app\app\(backoffice)\rooms\page.tsx",
  "apps\app\app\(backoffice)\rooms\rack\page.tsx",
  "apps\app\app\(backoffice)\subscription\page.tsx",
  "apps\app\app\(backoffice)\subscription\plans\page.tsx",
  "apps\app\app\(backoffice)\terminals\page.tsx",
  "apps\app\app\(backoffice)\terminals\new\page.tsx",
  "apps\app\app\(terminal)\reception\page.tsx"
)

$root = "C:\Users\GLC\Desktop\hotel-erp\hotel-erp-web"
$updated = 0
foreach ($rel in $paths) {
  $full = Join-Path $root $rel
  if (-not (Test-Path $full)) { Write-Host "MISSING: $full"; continue }
  $c = Get-Content $full -Raw
  $orig = $c
  # 1. Swap the import.
  $c = $c -replace [regex]::Escape('import { useTranslations } from "next-intl";'),
                       'import { getTranslations } from "next-intl/server";'
  # 2. Make the default export async.
  $c = $c -replace 'export default function Page\(\) \{', 'export default async function Page() {'
  # 3. Prefix every useTranslations call with await.
  $c = [regex]::Replace($c, '= useTranslations\(', '= await getTranslations(', 'IgnoreCase')
  $c = [regex]::Replace($c, '= await getTranslations\(\s*useTranslations\(', '= await getTranslations(', 'IgnoreCase')
  if ($c -ne $orig) {
    Set-Content -Path $full -Value $c -NoNewline -Encoding utf8
    $updated++
    Write-Host "OK   $rel"
  } else {
    Write-Host "SKIP $rel"
  }
}
Write-Host "Updated: $updated files"
