# Mise en service de la base de données et seeders

> **Statut** : 26 août 2026
> **Cible** : développeur qui clone le projet, qui veut un état de base utilisable immédiatement après `migrate:fresh`

---

## En une commande

```bash
docker exec hotel-erp-local-api php artisan migrate:fresh --seed --force
```

Produit un état directement utilisable pour piloter les 3 portails (Plateforme, Groupe, Établissement) sur 6 groupes Cameroun (8 établissements) avec **3 users canoniques** (un par portail) et **26 users** au total.

---

## Les 3 users canoniques

| Portail | Email | Mot de passe | Rôle(s) | Permissions effectives |
|---|---|---|---|---|
| **Super Admin** | `admin@hotel-erp.local` | `Demo1234!` | `super_admin` (platform) | 30 platform + 33 group + 24 establishment (read) = **87** |
| **Groupe + Établissement** | `owner@hotel-erp.local` | `Demo1234!` | `group_admin` (Sunrise) + `director` (Sunrise Étoile) | 33 group + 110 establishment = **143** |
| **Établissement** | `reception@hotel-erp.local` | `Demo1234!` | `head_receptionist` (Sunrise Étoile) | 35 establishment = **35** |

**URLs de connexion** (le conteneur `hotel-erp-local-web` écoute sur `localhost:3100` — adapter selon votre configuration) :

- Plateforme : `http://localhost:3100/platform/login`
- Groupe : `http://localhost:3100/group/login`
- Établissement : `http://localhost:3100/establishment/login`

---

## Ordre des seeders

Le `DatabaseSeeder` orchestre **13 seeders** dans un ordre strictement dépendant :

| # | Seeder | Pourquoi à cette position |
|---|---|---|
| 1 | `PlatformSeeder` | admin, vendor roles, plans SaaS, second tenant Golden Coast — autonome |
| 2 | `RoleAndPermissionCatalogSeeder` | Catalogue RBAC (175 permissions, 39 rôles) — **AVANT** IdentitySeeder qui rattache les comptes aux slugs |
| 3 | `IdentitySeeder` | Users canoniques (`admin@`, `owner@`, `reception@`) + rattachements `user_roles` |
| 4 | `DemoDataSeeder` | 4 groupes (Sunrise, Golden Coast, Boutique Lina, Désert Lodge) + 6 établissements + chambres + départements + abonnements |
| 5 | `DemoPlatformDataSeeder` | 2 groupes supplémentaires (Littoral, Mountain) avec établissements `pending_validation` + tickets support + KPI démo |
| 6 | `ConfigurationSeeder` | **M6 par établissement** : devise, 2 taxes, 6 politiques, 1 saison, 2 langues, 2 paiements × 8 établissements |
| 7 | `WorkflowsSeeder` | **3 workflows Achats par établissement** (D-080) |
| 8 | `RoleThresholdsSeeder` | **3 seuils M6 par établissement** (en devise locale, pas XAF codé en dur) |
| 9 | `DefaultWarehouseSeeder` | 6 entrepôts par établissement (KITCHEN, BAR, TECHNIQUE, ECONOMAT, MINIBAR, HOUSEKEEPING) |
| 10 | `InventoryPurchasingDemoSeeder` | Catalogue stock + fournisseurs |
| 11 | `ChartOfAccountsSeeder` | PCG (M32) |
| 12 | `AccountingJournalSeeder` | Journaux comptables (VE, AC, CA) |
| 13 | `DocumentCategorySeeder` | Catégories M39 |

---

## Ce qui change par rapport à avant l'audit du 25/08

### Avant
- `migrate:fresh --seed` ne seeder **pas** la configuration M6 (devises, taxes, politiques, saisons, langues, paiements). Il fallait lancer manuellement `php artisan configuration:backfill-defaults` après chaque fresh.
- `owner@` était rattaché au rôle `administrator` (28 permissions) au lieu de `director` (110 permissions) — **84 permissions critiques manquaient** (encaissement, facturation, housekeeping, maintenance, documents, etc.).
- Les seuils `RoleThreshold` étaient en XAF codé en dur (D-081) — un établissement EUR recevait des seuils en XAF.
- Les `RoleThresholdsSeeder` n'existaient pas — `role_thresholds` était vide.

### Après
- `migrate:fresh --seed` produit un état complet en une commande.
- `owner@` est `director` sur son établissement — il a accès à **110 permissions** d'exploitation.
- Les seuils sont dérivés de `establishment.currency` (XAF, XOF, EUR, USD supportés, autres devises = opérateur ajuste).
- 3 seuils seedés par établissement (M19-12 remise/gratuité, M31-3 écart de caisse).

---

## Seeders ajoutés (3 nouveaux)

| Fichier | Rôle | Idempotent |
|---|---|---|
| `database/seeders/ConfigurationSeeder.php` | Wrap `DefaultConfigurationSeeder` pour tous les établissements existants (M6-É20) | ✅ |
| `database/seeders/WorkflowsSeeder.php` | Wrap `DefaultWorkflowSeeder` pour tous les établissements existants (M6-É17) | ✅ |
| `database/seeders/RoleThresholdsSeeder.php` | Seed 3 seuils canoniques par établissement, devise dynamique (M6-C5) | ✅ |

---

## Commandes utiles

```bash
# Fresh complet (recommandé en début de session de dev)
docker exec hotel-erp-local-api php artisan migrate:fresh --seed --force

# Backfill rétroactif (si des établissements ont été créés sans seed M6)
docker exec hotel-erp-local-api php artisan configuration:backfill-defaults
docker exec hotel-erp-local-api php artisan workflows:backfill-defaults

# Réexécuter uniquement la configuration M6 (idempotent)
docker exec hotel-erp-local-api php artisan db:seed --class=ConfigurationSeeder --force
docker exec hotel-erp-local-api php artisan db:seed --class=WorkflowsSeeder --force
docker exec hotel-erp-local-api php artisan db:seed --class=RoleThresholdsSeeder --force

# Vérifier les permissions effectives d'un user
docker exec hotel-erp-local-api php artisan tinker --execute='
$u = \App\Domain\Identity\Models\User::where("email", "owner@hotel-erp.local")->first();
$urs = \App\Domain\Identity\Models\UserRole::where("user_id", $u->id)
  ->whereNull("revoked_at")->with("role")->get();
foreach ($urs as $ur) {
  echo $ur->role->slug . " (" . $ur->role->scope . ") — "
    . $ur->role->permissions()->count() . " permissions" . PHP_EOL;
}
'
```

---

## ⚠ Limitations connues

1. **`DemoDataSeeder` n'est pas 100 % idempotent** : les départements utilisent `insert()` brut, ce qui plante sur la 2e exécution de `db:seed`. En `migrate:fresh`, ce n'est pas un problème (la base est nouvelle). **Si vous voulez réexécuter le seed complet**, faites `migrate:fresh --seed` au lieu de `db:seed`.

2. **Production** : ce seeder insère des données de **démonstration**. Ne JAMAIS l'exécuter en production. Un `ProductionSeeder` propre reste à créer (chantier 31 — priorité 1 dans [`audit-global-2026-08-25.md`](./audit-global-2026-08-25.md)).

3. **Établissements en `pending_validation`** (Littoral, Mountain) reçoivent la même configuration M6 que les autres, bien qu'ils ne soient pas validés par l'éditeur. C'est intentionnel : cela permet de tester l'écran de validation côté plateforme. Si ce n'est pas souhaité, commenter l'appel à `ConfigurationSeeder` dans `DatabaseSeeder` et filtrer par `status = 'active'`.
