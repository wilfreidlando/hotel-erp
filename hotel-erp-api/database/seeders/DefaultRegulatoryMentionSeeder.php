<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Configuration\Models\RegulatoryMention;
use Illuminate\Database\Seeder;

/**
 * D-102b — Seed catalogue des mentions réglementaires Cameroun.
 *
 * 3 couples `(country_code, star_rating)` sont préchargés :
 *  - CM, 3★ (hôtel de milieu de gamme)
 *  - CM, 4★ (hôtel haut de gamme)
 *  - CM, 5★ (hôtel de luxe)
 *
 * Le résolveur `RegulatoryMentionResolver` (Chantier 30) utilise
 * la clé `(country_code, star_rating, effective_window)` pour
 * retrouver la mention applicable à un établissement. Sans seed,
 * la résolution retournait le fallback générique « Établissement
 * hôtelier » — silencieux mais incorrect sur les établissements
 * Cameroun.
 *
 * Le contenu reste volontairement générique : aucune obligation
 * fiscale précise n'est consignée dans cette documentation
 * (cf. AGENTS.md — « Aucun taux ni obligation fiscale n'est
 * consigné dans cette documentation : ils doivent être établis
 * par un fiscaliste et un juriste camerounais avant mise en
 * production »). La conformité exacte reste de la responsabilité
 * de l'établissement, jamais garantie par cette valeur de départ.
 *
 * Idempotent : `updateOrCreate` sur la clé naturelle
 * `(country_code, star_rating, effective_from)`. Catalogue
 * global (pas tenant-scoped) — appelé hors boucle d'établissements
 * dans `DatabaseSeeder`.
 */
final class DefaultRegulatoryMentionSeeder extends Seeder
{
    public function run(): void
    {
        $mentions = [
            [
                'country_code' => 'CM',
                'star_rating' => 3,
                'mention_label' => 'Hôtel de milieu de gamme',
                'mention_template' => 'Établissement hôtelier classé 3 étoiles. Conforme aux normes d\'exploitation hôtellerie du Cameroun. Mention obligatoire sur tout document de facturation.',
            ],
            [
                'country_code' => 'CM',
                'star_rating' => 4,
                'mention_label' => 'Hôtel haut de gamme',
                'mention_template' => 'Établissement hôtelier classé 4 étoiles. Conforme aux normes d\'exploitation hôtellerie du Cameroun. Mention obligatoire sur tout document de facturation.',
            ],
            [
                'country_code' => 'CM',
                'star_rating' => 5,
                'mention_label' => 'Hôtel de luxe',
                'mention_template' => 'Établissement hôtelier classé 5 étoiles. Conforme aux normes d\'exploitation hôtellerie du Cameroun. Mention obligatoire sur tout document de facturation.',
            ],
        ];

        foreach ($mentions as $mention) {
            RegulatoryMention::query()->updateOrCreate(
                [
                    'country_code' => $mention['country_code'],
                    'star_rating' => $mention['star_rating'],
                    'effective_from' => '2026-01-01',
                ],
                [
                    'mention_label' => $mention['mention_label'],
                    'mention_template' => $mention['mention_template'],
                    'effective_until' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}