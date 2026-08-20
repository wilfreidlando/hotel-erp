<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chantier 16 — Vague 2 (M16-3 / M2-14) : poser la notion de
 * criticité sur un ticket de maintenance.
 *
 * Contexte : la règle M16-3 demande que « Une panne critique —
 * sécurité, hygiène — bloque automatiquement la chambre à la vente
 * jusqu'à résolution ». L'audit du 17 août 2026 a établi que
 * l'écart M16-É1 n'est pas « pas de blocage automatique » (le
 * blocage existe, inline dans `OpenMaintenanceTicketAction`) mais
 * « pas de discrimination par criticité » — toute panne, y
 * compris une ampoule grillée, bloque la chambre.
 *
 * Le présent lot pose le **squelette technique** de la criticité :
 * un booléen `is_critical` sur le ticket. Le **mapping sémantique**
 * (quelles pannes sont critiques — sécurité, hygiène, autre) sera
 * affiné par un futur ADR-0048 (cf. plan d'audit). Pour l'instant,
 * le booléen est posé, l'Action est conditionnée par lui, et le
 * porteur produit peut décider du mapping en éditant l'écran
 * d'ouverture de ticket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table) {
            // `false` par défaut pour les tickets legacy : on ne
            // considère pas rétroactivement les anciens tickets comme
            // critiques (la migration est additive, sans backfill
            // massif). Les tickets legacy gardent le comportement
            // d'origine ; les nouveaux sont à `false` par défaut et
            // passent à `true` par décision opérateur (case à
            // cocher dans l'écran d'ouverture).
            $table->boolean('is_critical')->default(false)->after('priority');

            $table->index(['room_id', 'status', 'is_critical'], 'maintenance_tickets_critical_idx');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->dropIndex('maintenance_tickets_critical_idx');
            $table->dropColumn('is_critical');
        });
    }
};
