# Sprint D1 — i18n complet

> **Phase** : D (Transversal)
> **Effort** : 5 jours-homme
> **Dépendances** : C1 ✅ (UI stable)
> **Status** : ⬜ Pending

## Objectif

Internationaliser le frontend (4 langues : FR par défaut, EN, ES, AR avec support RTL).

À l'issue : toutes les chaînes visibles sont extraites, le switch de langue fonctionne, l'AR supporte le RTL.

## Tâches

### D1.1 — Installer next-intl (1 h)

```bash
cd hotel-erp-web/apps/app
pnpm add next-intl
```

Configuration dans `next.config.mjs` :
```javascript
import createNextIntlPlugin from 'next-intl/plugin';
const withNextIntl = createNextIntlPlugin('./i18n.ts');
export default withNextIntl({...});
```

### D1.2 — Extraction des chaînes (2 h)

Pour chaque fichier `.tsx` :
1. Identifier les chaînes hardcodées.
2. Remplacer par `const t = useTranslations('namespace'); t('key')`.
3. Ajouter la clé dans `messages/fr.json`, `messages/en.json`, `messages/es.json`, `messages/ar.json`.

Utiliser un script d'aide :
```bash
node scripts/extract-hardcoded-strings.mjs apps/app/src
```

### D1.3 — Switcher de langue (1 h)

Composant `LocaleSwitcher` dans la topbar, persisté en localStorage + cookie pour SSR.

### D1.4 — RTL support (1 h)

Pour AR : `<html dir="rtl" lang="ar">`. Tailwind `rtl:` variants. Logique utilities testées.

### D1.5 — Tests (1 h)

Vitest : test du switch de langue (toutes les langues ont les mêmes clés).
Playwright : test RTL — la page en arabe a `dir="rtl"`.

## Critère d'acceptation

- ✅ 4 langues supportées (FR, EN, ES, AR)
- ✅ RTL fonctionne pour AR
- ✅ LocaleSwitcher persiste le choix
- ✅ 0 chaîne hardcodée restante (vérifié par un script de grep)
- ✅ 0 régression