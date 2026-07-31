# Sprint C5 — M26 Fidélité + M25 Préférences client

> **Phase** : C (Modules manquants)
> **Effort** : 7 jours-homme
> **Module CDC** : M25 (Préférences client) + M26 (Fidélité)
> **Dépendances** : A ✅
> **Status** : ⬜ Pending

## Objectif

Construire la personnalisation client (M25) et le programme de fidélité (M26). Couvre les préférences déclaratives (literie, petit-déj, etc.), automatiques (historique séjours), et le système de points / tiers (BRONZE→DIAMOND).

## Tâches

### C5.1 — Préférences client (2 h)

Table `guest_preferences` : id, guest_id, category (ROOM/DIET/ACTIVITY/COMMUNICATION), key, value, source (DECLARED/INFERRED), confidence_score.

API :
- `GET /guests/{id}/preferences`
- `POST /guests/{id}/preferences`
- `DELETE /guests/{id}/preferences/{key}`

Listener qui infère les préférences depuis `Reservation` (e.g. "Si le guest a toujours choisi une chambre twin → préférence TWIN_BED").

### C5.2 — Programme de fidélité (3 h)

Tables :
- `loyalty_programs` : id, establishment_id, name, points_per_euro, tiers (JSON).
- `loyalty_tiers` : BRONZE (0pts), SILVER (500pts), GOLD (2000pts), PLATINUM (5000pts), DIAMOND (10000pts). Bénéfices par tier (early check-in, late check-out gratuit, surclassement, etc.).
- `loyalty_points` : id, guest_id, points, source (STAY/REFERRAL/BIRTHDAY/PROMOTION), expires_at.
- `loyalty_rewards` : id, name, points_required, type (DISCOUNT/UPGRADE/FREE_NIGHT).

API :
- `GET /guests/{id}/loyalty` (profil fidélité)
- `POST /loyalty/redeem` (échanger points)
- `GET /loyalty/tiers` (config)

Listener `ReservationCheckedOut` → calculer pointsEarned = (total_amount * points_per_euro) et créditer.

### C5.3 — UI préférences + fidélité (2 h)

- Page `/(backoffice)/guests/[id]/preferences/page.tsx`
- Page `/(backoffice)/guests/[id]/loyalty/page.tsx`
- Affichage sur la fiche guest : préférences + tier actuel + points

## Critère d'acceptation

- ✅ Préférences déclaratives CRUD + inférence automatique
- ✅ Programme de fidélité 5 tiers + calcul auto des points
- ✅ Redemption fonctionnelle
- ✅ UI préférences + loyalty
- ✅ 0 régression