<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * **Seeder principal** — point d'entrée unique de l'amorçage.
 *
 * Après `migrate:fresh`, `php artisan db:seed` produit un état
 * directement utilisable pour piloter les 3 portails (Plateforme,
 * Groupe, Établissement) sur 4 groupes clients Cameroun (Sunrise,
 * Golden Coast, Boutique Lina, Désert Lodge — 6 établissements au
 * total) avec :
 *
 *   - 1 super admin (`admin@hotel-erp.local`)
 *   - 1 owner (`owner@hotel-erp.local`) avec rôles `group_admin` +
 *     `director` (le plus haut niveau établissement)
 *   - 1 réceptionniste (`reception@hotel-erp.local`) avec rôle
 *     `head_receptionist` (peut faire check-in, encaissement, etc.)
 *   - 4 responsables de groupe (un par groupe)
 *   - 3 users exploitation par établissement
 *   - Configuration M6 (devise, taxes, politiques, saisons, langues,
 *     paiements) par établissement
 *   - 3 workflows Achats par établissement (D-080)
 *   - 3 seuils de validation par établissement, en devise de
 *     l'établissement
 *
 * Réexécutable : tous les inserts passent par `firstOrCreate` /
 * `updateOrCreate` sur des clés naturelles stables. Idempotent.
 *
 * ⚠ Production : ce seeder insère des données de **démonstration**.
 * Ne JAMAIS l'exécuter en production — utiliser
 * `php artisan db:seed --class=ProductionSeeder` (à créer) ou aucun
 * seeder.
 *
 * ## Ordre d'exécution — chaque ligne dépend des précédentes
 *
 *   1. `PlatformSeeder`                 — admin, vendor roles, plans SaaS,
 *                                          second tenant Golden Coast
 *   2. `RoleAndPermissionCatalogSeeder` — catalogue RBAC (175
 *                                          permissions, 39 rôles)
 *   3. `IdentitySeeder`                 — owner, réceptionniste, 4
 *                                          responsables groupe, 18
 *                                          opérationnels, rattachements
 *   4. `DemoDataSeeder`                 — 4 groupes, 6 établissements,
 *                                          chambres, départements,
 *                                          terminaux, abonnements
 *   5. `DemoPlatformDataSeeder`         — 2 groupes supplémentaires
 *                                          (établissements en attente
 *                                          de validation), tickets
 *                                          support, KPI démo
 *   6. `ConfigurationSeeder`            — devises, taxes, politiques,
 *                                          saisons, langues, paiements
 *                                          (par établissement, **après**
 *                                          `DemoPlatformDataSeeder` pour
 *                                          traiter les 8 établissements)
 *   7. `WorkflowsSeeder`                — 3 workflows Achats par
 *                                          établissement
 *   8. `RoleThresholdsSeeder`           — 3 seuils M6 par établissement
 *                                          (en devise locale)
 *   9. `DefaultWarehouseSeeder`         — entrepôts KITCHEN/BAR/TECH/ECON
 *  10. `InventoryPurchasingDemoSeeder`  — catalogue stock + fournisseurs
 *  11. `ChartOfAccountsSeeder`          — PCG (M32)
 *  12. `AccountingJournalSeeder`        — journaux VE/AC/CA
 *  13. `DocumentCategorySeeder`         — catégories M39
 *
 * L'ordre garantit que :
 *   - Les rôles catalogue sont seedés AVANT les rattachements
 *     (IdentitySeeder s'appuie sur les slugs)
 *   - Les établissements sont seedés AVANT leur configuration
 *     (ConfigurationSeeder itère sur les établissements existants)
 *   - Les 8 établissements sont seedés (4 dans `DemoDataSeeder` +
 *     2 dans `DemoPlatformDataSeeder` + 2 dans `PlatformSeeder`)
 *     AVANT le seed de la configuration M6
 *   - Les utilisateurs sont rattachés APRÈS la création des
 *     établissements (besoin d'un `establishment_id` valide)
 *
 * ## RLS
 *
 * Depuis août 2026, la RLS est désactivée sur toutes les tables
 * `public.*` (cf. migration `2026_08_23_000001_disable_rls_all_tables`).
 * L'isolation multi-tenant est portée par les middlewares applicatifs
 * (`EnsurePlatformAdmin`, `EnsureGroupContext`,
 * `ScopeToCurrentEstablishment`, `PermissionChecker`).
 *
 * D-098 — La RLS Postgres est active sur toutes les tables M6 (cf. les
 * nouvelles policies `tenant_isolation` ajoutées par les migrations
 * `2026_08_25_*`). Le seeder n'a pas de `current_establishment_id`
 * (pas de session HTTP), donc les INSERT direct via query builder
 * sont rejetés. On active le bypass au niveau session Postgres pour
 * la durée de l'amorçage.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('═══════════════════════════════════════════════════════════════');
        $this->command->info('  AMORÇAGE COMPLET — Hotel ERP');
        $this->command->info('═══════════════════════════════════════════════════════════════');

        // D-098 — désactiver la portée tenant (Eloquent `BelongsToTenant`)
        // pour l'amorçage. Sans ce flag, chaque `Eloquent::create()`
        // et chaque `Eloquent::query()->where(...)` est filtré par
        // `current_establishment_id` (NULL en CLI) — résultat :
        // `updateOrCreate` n'insère jamais. Le seeder opère légitimement
        // sur tous les établissements ; le désactiver ici est cohérent
        // avec D-072 (RLS déjà désactivée, défense applicative seule).
        app()->instance('tenancy.disabled', true);

        // D-098 — bypass RLS pour la durée de l'amorçage.
        $bypassed = false;
        if (\DB::getDriverName() === 'pgsql') {
            \DB::statement("SET app.bypass_rls = 'true'");
            $bypassed = true;
        }
        try {
        // ── 1. Plateforme : admin, vendor roles, plans, second tenant
        $this->call(PlatformSeeder::class);

        // ── 2. Catalogue RBAC (175 permissions, 39 rôles)
        // MUST run before IdentitySeeder (qui rattache les comptes aux
        // rôles du catalogue).
        $this->call(RoleAndPermissionCatalogSeeder::class);

        // ── 2bis. Mentions réglementaires Cameroun (M6 catalogue
        //        global — 3 couples CM 3★/4★/5★). D-102b. Catalogue
        //        global (pas tenant-scoped), inséré hors boucle
        //        d'établissements — doit tourner avant les seeders
        //        M6 qui peuvent en dépendre pour la facturation.
        $this->call(DefaultRegulatoryMentionSeeder::class);

        // ── 3. Identité : users + rattachements
        // MUST run BEFORE DemoDataSeeder so the owner can be linked
        // to the establishment the demo seeder creates.
        $this->call(IdentitySeeder::class);

        // ── 4. Données métier : groupes, établissements, chambres, etc.
        $this->call(DemoDataSeeder::class);

        // ── 5. Données plateforme (tickets support, KPI démo, 2
        //       établissements supplémentaires `pending_validation`)
        // Démo plateforme uniquement — doit tourner AVANT les
        // seeders M6 pour que les 2 établissements supplémentaires
        // reçoivent aussi leur configuration.
        $this->call(DemoPlatformDataSeeder::class);

        // ── 6. Configuration M6 par établissement (devise, taxes,
        //       politiques, saisons, langues, paiements)
        // M6-É20 : sans ce seeder, la table `currencies` reste vide
        // et les modules F&B (M19/M20/M17) ne peuvent pas résoudre
        // la devise de l'établissement. Avant l'audit du 25/08, il
        // fallait lancer manuellement `configuration:backfill-defaults`
        // après chaque `migrate:fresh`. Plus maintenant.
        $this->call(ConfigurationSeeder::class);

        // ── 6bis. Tarification M8 par établissement (4 rate plans,
        //        floor prices, 1 promo, 1 yield rule). D-102c.
        //        Sans ce seeder, le moteur de calcul M8-3/M8-5/M8-6
        //        n'a aucun amortisseur à appliquer. Doit tourner
        //        APRÈS ConfigurationSeeder (FK policies sur rate_plans).
        $this->call(PricingSeeder::class);

        // ── 7. Workflows Achats (3 par établissement, D-080)
        // M6-É17 : même défaut d'idempotence, fix via
        // `withoutTenancy()`.
        $this->call(WorkflowsSeeder::class);

        // ── 8. Seuils M6 (3 par établissement, devise locale)
        $this->call(RoleThresholdsSeeder::class);

        // ── 9. Entrepôts M34 (KITCHEN/BAR/TECHNIQUE/ECONOMAT)
        $this->call(DefaultWarehouseSeeder::class);

        // ── 10. Catalogue stock + fournisseurs
        $this->call(InventoryPurchasingDemoSeeder::class);

        // ── 11. PCG (M32)
        $this->call(ChartOfAccountsSeeder::class);

        // ── 12. Journaux comptables (M32)
        $this->call(AccountingJournalSeeder::class);

        // ── 13. Catégories M39
        $this->call(DocumentCategorySeeder::class);

        $this->command->info('═══════════════════════════════════════════════════════════════');
        $this->command->info('  AMORÇAGE TERMINÉ');
        $this->command->info('═══════════════════════════════════════════════════════════════');
        } finally {
            // D-098 — Restaurer le RLS après l'amorçage.
            if ($bypassed) {
                \DB::statement("RESET app.bypass_rls");
            }
        }
    }
}
