# Architecture Decision Record 0006 — NotificationDispatcher (Module 41) avec inversion de dépendance sur les templates

- **Status**: Accepted
- **Date**: 2026-07-12
- **Deciders**: Tech Lead, backend-laravel

## Context

Volume 3 §7.3 identifie un risque cyclique : **le Module 41 (Notifications) dépend du Module 6 (Configuration / Templates)**. Or `notifications` et `templates` ont un couplage naturel :

- Une notification veut un **template** (sujet + corps).
- Un template est défini par **établissement** (Module 1) + **langue** + **canal** (email/SMS/push).
- Le Module 41 a besoin du Module 6 pour rendre le contenu, mais le Module 6 n'a aucune raison de connaître l'existence du Module 41.

Sans précaution, on aboutit à :
- soit `NotificationTemplate extends ConfigurationTemplate` (mauvaise abstraction, le module notifications porte le concept de "template"),
- soit le Module 41 qui importe le modèle Eloquent du Module 6 → couplage direct, impossible à tester isolément.

## Decision

Inversion de dépendance stricte via interface :

```
app/Domain/Notification/
└── Notifications/
    ├── Contracts/
    │   ├── NotificationTemplateProvider.php   ← interface (port)
    │   ├── NotificationChannel.php            ← interface (port)
    │   └── Renderer.php                       ← interface (port)
    └── Support/
        ├── DispatchNotificationAction.php     ← cas d'usage
        └── NotificationSpec.php               ← DTO d'entrée
```

L'interface vit dans le Module 41. L'implémentation vit dans le Module 6 (`app/Domain/Configuration/Notifications/Infrastructure/EloquentTemplateProvider.php`) et est **liée via le container** :

```php
// ConfigurationServiceProvider
$this->app->bind(
    NotificationTemplateProvider::class,
    EloquentTemplateProvider::class
);
```

Avantages :

1. **Testabilité** : `DispatchNotificationAction` se teste avec un fake `NotificationTemplateProvider` qui retourne du texte statique.
2. **Hot-swap** : on peut basculer sur un provider distant (CMS externe, Liquid templates) sans toucher au Module 41.
3. **Pas de cycle** : `Notification*` n'importe jamais `Configuration*` ; c'est l'inverse, via une interface.
4. **Phasing respecté** : le Module 6 peut livrer tard sans bloquer le Module 41 (le contrat permet un `NullTemplateProvider` temporaire).

## Conséquences

Positive:
- Le Module 41 devient testable unitairement sans base de données.
- Les canaux (email, SMS, WhatsApp, push) s'ajoutent par **stratégie** : une implémentation de `NotificationChannel` par canal, enregistrée dans le container.
- Conforme au port/adapter de l'architecture hexagonale : le domain (`Notification`) ne dépend de rien.

Negative:
- Une indirection de plus à apprendre pour les nouveaux venus → atténué par une cheatsheet dans `.harness/reins/backend-laravel/STANDARDS.md`.
- Les changements d'API du provider impliquent une revue coordonnée entre les deux modules.

## Alternatives considered

- **Module 41 qui importe directement les modèles Eloquent du Module 6** : crée un cycle, impossible à tester sans DB, à proscrire.
- **Templates dupliqués dans le Module 41** : viole le principe DRY et la règle "Une politique est un objet autonome" (Volume 1 §Module 6). Rejeté.
- **Bus de messages synchrone entre modules** : sur-ingénierie pour ce cas. Rejeté.
- **Stockage templates dans le Module 41 uniquement** : implique que la personnalisation par établissement (Module 6) soit dupliquée. Rejeté.

## Re-evaluation trigger

- Plus de 3 canaux + > 10 templates par établissement → on envisage un moteur de template dédié (Liquid, Twig).
- Un module externe (ex. CMS) doit piloter les templates directement : l'interface `NotificationTemplateProvider` permet déjà de pointer dessus sans changement.
