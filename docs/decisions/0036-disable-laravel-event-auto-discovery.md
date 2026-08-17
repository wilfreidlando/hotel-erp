# ADR-0036 — Désactiver la découverte automatique des listeners Laravel

> **Statut** : Acté · **Date** : 12 août 2026
> **Décideurs** : porteur produit (« Nouveau chantier dédié maintenant »)
> **Fonde** : règles service.md « Événements et erreurs », intégrité financière (AGENTS.md)
> **Constat déclencheur** : vérification navigateur SA-É2, 12 août 2026 — un vrai worker de queue traitant un job en double a révélé l'écart

---

## 1. Contexte

`app/Providers/DomainServiceProvider.php` enregistre **manuellement** chaque
couple (événement, listener) du domaine via `EventFacade::listen(...)` — une
centaine d'entrées, une par événement métier significatif (M1 → M42).

`bootstrap/app.php` n'appelle jamais `Application::configure()->withEvents(...)`.
Laravel 12 (`Illuminate\Foundation\Application::registerConfiguredProviders()`
→ `Application.php:243`) appelle **lui-même** `->withEvents()` par défaut,
avec `$discover = true`, si l'application ne le fait pas explicitement. Ce
défaut scanne `app/Listeners` et enregistre **automatiquement** un second
listener pour chaque classe dont la méthode `handle()` porte un type
d'événement — en plus de l'enregistrement manuel déjà présent.

**Conséquence, vérifiée par `php artisan event:list`** : chaque événement du
domaine a exactement deux listeners enregistrés pour chaque destinataire —
un via `EventFacade::listen()`, un second auto-découvert (suffixe `@handle`).
Chaque listener s'exécute **deux fois** par événement émis.

## 2. Gravité

Trouvé en vérifiant SA-É2 par navigateur : un refus d'établissement créait
deux lignes `group_notifications` identiques. Anodin en apparence, mais le
même mécanisme touche **tous** les listeners du domaine, y compris :

- `PostInvoiceAccountingEntry` (Sprint C4) — une facture émise poste
  **deux fois** son écriture comptable en partie double.
- `CreditLoyaltyPointsAction` (Sprint C5) — un check-in crédite **deux
  fois** les points de fidélité du client.
- Toute notification opérateur (réservation créée, paiement reçu, ticket
  maintenance…) part en double.
- Tout déclencheur de workflow (`TriggerWorkflowOnModelEvent`) s'exécute
  deux fois.

C'est un défaut d'intégrité financière et opérationnelle actif,
vraisemblablement présent depuis l'introduction de `DomainServiceProvider`
— non détecté jusqu'ici parce qu'aucun de ces chemins n'avait été exercé de
bout en bout avec un vrai worker de queue / une vraie requête HTTP dans les
sessions de travail précédentes (constat récurrent de cette session : « le
produit souffre moins de modules manquants que de raccordements
manquants »).

## 3. Options considérées

### Option A — Retirer les ~100 enregistrements manuels, garder la découverte automatique

Laisser Laravel découvrir seul chaque listener depuis `app/Listeners`.

**Écarté.** La découverte automatique infère l'événement depuis le type du
paramètre de `handle()` — silencieuse, non auditable en un seul endroit,
et fragile pour les listeners qui écoutent plusieurs événements via une
liste explicite (`$modelEvents` dans `DomainServiceProvider`, workflow
générique) ou qui ne suivent pas la convention de nommage. Réécrire ~100
entrées pour vérifier au cas par cas qu'aucune n'en dépend est un chantier
disproportionné face au correctif réel.

### Option B — Désactiver la découverte automatique, garder l'enregistrement manuel explicite

`bootstrap/app.php` appelle explicitement
`Application::configure(...)->withEvents(discover: false)`.

**Retenu.** Un seul point de vérité pour le routage événementiel
(`DomainServiceProvider::boot()`), déjà complet et déjà le seul lu par
quiconque veut savoir « qui écoute quoi ». Correctif d'une ligne, blast
radius nul sur le comportement voulu (chaque listener continue de
s'exécuter — une seule fois au lieu de deux), aucune classe à toucher.

## 4. Décision

**Option B.** `bootstrap/app.php` déclare explicitement
`->withEvents(discover: false)` dans la chaîne `Application::configure()`.

## 5. Conséquences

**Positives**
- Chaque listener s'exécute exactement une fois — corrige silencieusement
  le double-comptage comptable, le double crédit fidélité, les doubles
  notifications et double déclenchement de workflow, partout dans
  l'application.
- Un seul point d'enregistrement (`DomainServiceProvider`) reste la source
  de vérité, cohérent avec la règle « un domaine émetteur ne connaît pas
  ses consommateurs » (service.md) : les consommateurs sont listés, pas
  devinés.

**Négatives / dette assumée**
- Si un futur listener est ajouté sans son entrée manuelle dans
  `DomainServiceProvider`, il ne s'exécutera jamais (pas de filet de
  sécurité de la découverte automatique). Compromis accepté : mieux vaut
  un listener oublié — détectable par test — qu'un listener dupliqué,
  silencieux, corrompant des données financières.
- Aucune régression fonctionnelle attendue (chaque comportement « double »
  n'était jamais un comportement voulu), mais le changement touche
  l'exécution de ~100 listeners d'un coup — à surveiller après déploiement
  (compteurs de notifications, soldes comptables, points fidélité).
