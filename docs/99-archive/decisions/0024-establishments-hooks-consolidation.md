# ADR-0024 — Consolidated establishments hooks at `features/establishments/hooks.ts`

**Date** : 2026-07-17
**Statut** : Accepté
**Décideurs** : Équipe frontend
**Volée par** : Audit Sprint 0.5 (intégration Module 1)

## Contexte

`apps/app/src/features/` abritait deux fichiers `use-establishments.ts`
**différents**, qui exposaient les mêmes noms de hooks
(`useEstablishment`, `useEstablishmentList`,
`useCreateEstablishment`, etc.) :

1. `features/establishments/presentation/use-establishments.ts`
   (état initial du repo, 5 hooks sur l'entité *Establishment*).
2. `features/platform/tenants/use-establishments.ts` (ajouté lors
   du sprint Module 1, 18 hooks couvrant *Group*, *Brand* et
   *Establishment*).

Le pire : **`features/establishments/presentation/establishment-list-page.tsx`
(la page backoffice `/establishments`) importait depuis
`@/features/platform/tenants/use-establishments`**.

Symptômes :
- Couplage transverse : la page backoffice dépendante d'un dossier
  `platform/*`, ce qui force le backend Module 1 à autoriser
  automatiquement les accès cross-tenant.
- Symboles dupliqués : impossible d'importer simultanément les
  deux fichiers car TS aurait vu `useEstablishment` deux fois.
- Confusion du lecteur : « est-ce le hook backoffice ou platform ? »

## Décision

Un seul fichier à la racine de la feature :

```
apps/app/src/features/establishments/hooks.ts
```

…regroupe **tous** les hooks des trois entités :

```
Groups          useGroupList / useGroup / useCreateGroup / useUpdateGroup / useDeleteGroup
Brands          useBrandList / useBrand / useCreateBrand / useUpdateBrand / useDeleteBrand
Establishments  useEstablishmentList / useEstablishment / useCreateEstablishment / useUpdateEstablishment / useDeleteEstablishment
```

Les pages consomment désormais :

```ts
// backoffice ET platform
import { useGroupList, useBrandList, useEstablishmentList } from "@/features/establishments/hooks";
```

## Conséquences

- **Une seule source** pour les hooks Module 1 : plus d'ambiguïté,
  plus de couplage transverse.
- Le `EstablishmentsClient` (api-client) reste le seul client HTTP
  — les hooks sont de la colle TanStack-Query, pas de nouvelle
  API exposée.
- Le gating plateforme-admin (`GroupPolicy.create`) reste
  appliqué côté serveur ; côté client, on a une seule signature
  partagée et on accepte que le backend réponde 403 si l'utilisateur
  n'a pas le droit.
- Refactor minimal : 4 fichiers touchés (suppression des deux
  doublons + import dans 3 pages). `typecheck` reste vert.

## ADR en pratique (rule)

> Toute feature multi-entité consolidate ses hooks dans un
> `features/<domaine>/hooks.ts` unique. Pas de hooks dispersés
> dans `presentation/` ou `application/`.
