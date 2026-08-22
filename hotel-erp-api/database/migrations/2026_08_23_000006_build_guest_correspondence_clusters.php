<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 7 — l'annuaire de correspondance client (D-009, D-035),
 * le volet « le plus gros, non entamé » du chantier — condition de
 * clôture de sa preuve attendue.
 *
 * `guest_correspondences` existait déjà (migration
 * `2026_08_21_103756`) mais sous une forme insuffisante pour D-035 :
 * une ligne par (group_id, guest_id, establishment_id), sans aucune
 * notion de **regroupement** — impossible de représenter « ces trois
 * fiches de trois établissements sont la même personne », ni son
 * statut (proposé/confirmé), ni le critère retenu, ni qui a validé.
 * Aucun consommateur n'existait encore (modèle nu, aucune Action,
 * aucun contrôleur) — corrigé ici sans perte, la table est vide.
 *
 * Modèle retenu :
 *   - `guest_correspondence_clusters` — la personne physique
 *     déclarée : un groupe, un statut, le critère qui a déclenché la
 *     proposition, la trace de validation (D-035 point 3).
 *   - `guest_correspondences` — devient la table d'appartenance :
 *     quelles fiches (une par établissement) composent le cluster.
 *     La dé-fusion (D-035 point 4) retire une ligne d'appartenance,
 *     jamais le cluster tout entier tant qu'il reste ≥ 2 membres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_correspondence_clusters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('group_id');
            // D-035 §1 : proposé automatiquement, jamais créé
            // confirmé — un humain doit valider avant que le
            // cloisonnement M24-3 (l'appariement n'accorde aucun
            // droit de lecture) cesse d'être la seule protection.
            $table->string('status', 16)->default('PROPOSED');
            // D-035 §2 : critère qui a déclenché la proposition.
            $table->string('matched_on', 32)->nullable();
            $table->timestamp('proposed_at')->useCurrent();
            $table->uuid('validated_by_user_id')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('validated_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['group_id', 'status']);
        });

        Schema::table('guest_correspondences', function (Blueprint $table): void {
            $table->uuid('cluster_id')->nullable()->after('id');
        });

        // La table était vide (aucun consommateur avant ce chantier) —
        // NOT NULL direct, sans backfill à arbitrer.
        Schema::table('guest_correspondences', function (Blueprint $table): void {
            $table->uuid('cluster_id')->nullable(false)->change();
            $table->foreign('cluster_id')
                ->references('id')->on('guest_correspondence_clusters')
                ->cascadeOnDelete();
            $table->dropUnique('guest_correspondences_unique');
            $table->unique(['cluster_id', 'guest_id'], 'guest_correspondences_cluster_guest_unique');
            // Une fiche n'appartient jamais à deux clusters à la fois
            // (M24-6 — une seule fiche active par établissement, donc
            // une seule identité de correspondance par fiche).
            $table->unique('guest_id', 'guest_correspondences_guest_unique');
        });
    }

    public function down(): void
    {
        Schema::table('guest_correspondences', function (Blueprint $table): void {
            $table->dropUnique('guest_correspondences_guest_unique');
            $table->dropUnique('guest_correspondences_cluster_guest_unique');
            $table->dropForeign(['cluster_id']);
            $table->dropColumn('cluster_id');
            $table->unique(['group_id', 'guest_id', 'establishment_id'], 'guest_correspondences_unique');
        });

        Schema::dropIfExists('guest_correspondence_clusters');
    }
};
