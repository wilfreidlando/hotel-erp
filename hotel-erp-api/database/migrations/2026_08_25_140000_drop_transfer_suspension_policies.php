<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * D-082 (25 août 2026) — clarification du porteur produit sur M6-É1 :
 * « transfert » et « suspension » ne sont pas des concepts de
 * politique distincts. Le transfert de chambre au sein d'un même
 * établissement est déjà gouverné par `ModificationPolicy` via
 * `TransferRoomAction` (M9-É25, fermé avant même la création de cette
 * table). La suspension — un départ anticipé décidé avant le
 * check-out — est symétrique de la prolongation de séjour et
 * gouvernée par la même `ModificationPolicy`, désormais via
 * `ShortenStayAction`. `TransferSuspensionPolicy`
 * (`2026_08_25_130000_create_missing_m6_policies.php`) n'a jamais eu
 * de consommateur possible et n'en aura jamais — retirée plutôt que
 * laissée comme un réglage d'écran sans effet réel (même discipline
 * que la fermeture du moteur de workflow, M6-É13).
 *
 * Jamais seedée par défaut, aucune ligne créée en dehors des essais
 * de ce chantier (nettoyés) — suppression sans risque de perte de
 * donnée réelle.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('transfer_suspension_policies');
    }

    public function down(): void
    {
        // Intentionnellement non recréée — voir le docblock ci-dessus.
        // Un rollback de cette migration ne doit pas ressusciter un
        // concept de politique invalidé par une clarification métier.
    }
};
