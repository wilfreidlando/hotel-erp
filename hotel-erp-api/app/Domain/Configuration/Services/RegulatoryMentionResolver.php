<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Services;

use App\Domain\Configuration\Models\RegulatoryMention;

/**
 * Chantier 16 — Outillage M1 (M1-19 — mentions réglementaires par
 * classement hôtelier).
 *
 * Service pur (pas de dépendance HTTP, pas d'état) résolvant la
 * mention réglementaire applicable à un couple
 * `(country_code, star_rating)` à une date donnée. Conçu pour être
 * appelé par les générateurs de documents (facture M30, fiche de
 * police M39) — la consommation downstream est un lot ultérieur.
 *
 * Règles de résolution :
 *
 *   1. Sélection de la mention active à la date de référence,
 *      pour le couple (pays, classement) donné.
 *   2. Si plusieurs mentions couvrent la date, la plus récente
 *      (`effective_from` le plus grand) gagne.
 *   3. Si aucune mention n'est trouvée, **fallback par défaut** :
 *      « Établissement hôtelier ». Jamais de crash, jamais de
 *      chaîne vide — conforme à P9 (« la personnalisation est de la
 *      donnée, jamais du code » : un pays non encore seedé reste
 *      générique).
 *
 * Référence : ADR-0045, D-061.
 */
final class RegulatoryMentionResolver
{
    /**
     * Variables de template reconnues dans `mention_template` :
     *   {{star_rating}}       — le nombre d'étoiles
     *   {{mention_label}}     — le libellé court de la mention
     *   {{license_number}}    — numéro d'agrément (optionnel)
     */
    private const TEMPLATE_VARIABLES = [
        'star_rating',
        'mention_label',
        'license_number',
    ];

    public function resolve(
        int $starRating,
        string $countryCode,
        ?string $licenseNumber = null,
        ?\DateTimeInterface $at = null,
    ): string {
        if ($starRating < 1 || $starRating > 5) {
            return $this->fallback();
        }

        $at ??= new \DateTimeImmutable('today');

        /** @var RegulatoryMention|null $mention */
        $mention = RegulatoryMention::query()
            ->where('country_code', $countryCode)
            ->where('star_rating', $starRating)
            ->where('is_active', true)
            ->where('effective_from', '<=', $at->format('Y-m-d'))
            ->where(function ($query) use ($at): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $at->format('Y-m-d'));
            })
            ->orderByDesc('effective_from')
            ->first();

        if ($mention === null) {
            return $this->fallback();
        }

        return $this->render($mention->mention_template, [
            'star_rating' => (string) $starRating,
            'mention_label' => $mention->mention_label,
            'license_number' => $licenseNumber ?? '—',
        ]);
    }

    private function fallback(): string
    {
        return 'Établissement hôtelier';
    }

    /**
     * @param array<string,string> $variables
     */
    private function render(string $template, array $variables): string
    {
        $search = array_map(
            fn (string $name): string => '{{' . $name . '}}',
            self::TEMPLATE_VARIABLES,
        );
        $replace = array_map(
            fn (string $name): string => $variables[$name] ?? '',
            self::TEMPLATE_VARIABLES,
        );

        return str_replace($search, $replace, $template);
    }
}
