import glob
from pathlib import Path

root = Path(__file__).resolve().parent.parent / 'apps' / 'app'
count = 0
for path in root.rglob('*.tsx'):
    text = path.read_text(encoding='utf-8')
    if ('"use client"' in text or "'use client'" in text) and 'getTranslations' in text and 'next-intl/server' in text:
        new_text = text.replace('next-intl/server', 'next-intl')
        new_text = new_text.replace('await getTranslations(', 'useTranslations(')
        if new_text != text:
            path.write_text(new_text, encoding='utf-8')
            count += 1
print(f'updated {count} files')
