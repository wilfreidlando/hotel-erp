<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Chantier 16 — Outillage M1 (M1-19 — mentions réglementaires par
 * classement hôtelier).
 *
 * Référence partagée par tous les établissements d'un même couple
 * `(country_code, star_rating)`. Distinct des paramètres de
 * l'établissement — c'est une donnée famille B (paramètre pays ×
 * classement), pas un attribut de l'établissement lui-même.
 *
 * Pas de RLS : la table n'appartient à aucun tenant. Lecture ouverte
 * pour le resolver, écriture restreinte à `Permission::PLATFORM_*`
 * (cf. ADR-0045).
 */
final class RegulatoryMention extends Model
{
    protected $table = 'regulatory_mentions';

    protected $fillable = [
        'country_code',
        'star_rating',
        'mention_label',
        'mention_template',
        'is_active',
        'effective_from',
        'effective_until',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_until' => 'date',
        'star_rating' => 'integer',
    ];

    /**
     * @return array<string,string>
     */
    protected $attributes = [
        'is_active' => true,
    ];
}
