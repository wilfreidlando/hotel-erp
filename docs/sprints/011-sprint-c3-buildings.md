# Sprint C3 — M1 Buildings/Wings/Floors

> **Phase** : C (Modules manquants)
> **Effort** : 5 jours-homme
> **Module CDC** : M1 (Établissements — structure physique)
> **Dépendances** : A ✅
> **Status** : ⬜ Pending

## Objectif

Compléter le module Établissements (M1) avec la structure physique : Bâtiments > Ailes > Étages > Chambres. Permet la cartographie, le filtrage par étage, les plans d'évacuation, etc.

## Tâches

### C3.1 — Migrations `buildings`, `wings`, `floors` (0.5 h)

Avec FK vers `establishment_id` + FK chain (building → wing → floor → room) + RLS.

### C3.2 — Modèles + Actions + Policies (1.5 h)

CRUD complet : CreateBuilding, UpdateBuilding, DeleteBuilding, idem Wing, Floor.

### C3.3 — UI cartographie (2 h)

Page `/(backoffice)/establishments/[id]/buildings/page.tsx` :
- Vue arborescente (TreeView) Buildings > Wings > Floors > Rooms
- Drag-and-drop pour réorganiser
- Plan d'étage SVG (optionnel, sprint ultérieur)

### C3.4 — Hook Room aux buildings (0.5 h)

Ajouter `building_id`, `wing_id`, `floor_id` à la table `rooms` (migration ALTER). Mettre à jour `RoomController::cartography` pour grouper par building/wing/floor.

### C3.5 — Tests (0.5 h)

Pest tests pour les CRUD + les invariants (floor appartient à wing qui appartient à building qui appartient à establishment).

## Critère d'acceptation

- ✅ CRUD Buildings/Wings/Floors complet
- ✅ UI cartographie avec treeview
- ✅ Rooms filtrables par floor/wing/building
- ✅ 0 régression