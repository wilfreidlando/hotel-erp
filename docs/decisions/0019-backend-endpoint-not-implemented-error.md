# ADR-0019 — BackendEndpointNotImplementedError — TypeScript contract enforcement

- **Statut** : Accepté
- **Date** : 2026-07-30
- **Décideurs** : Tech Lead
- **Supersède** : aucune

## Contexte

Le `@hotel-erp/api-client` TS promet une surface API pour les 25 modules. Certaines méthodes sont **prévues par le design** mais **pas encore exposées par le backend** :

- `MaintenanceClient.syncTickets` (sync PowerSync des tickets — différé Phase 1+)
- `WhatsAppClient.*` (6 méthodes — WhatsApp Business API différé)

Sans contrat explicite, deux comportements étaient possibles :

1. **404 silencieux** : la méthode retourne `undefined` ou lance une exception générique. Le composant appelant ne sait pas que c'est "normal" et peut buguer en cascade.
2. **Stub qui retourne `null`** : idem, le bug se manifeste tard dans le pipeline.

Le code d'audit a montré que les 7 méthodes concernées lèvent toutes `BackendEndpointNotImplementedError` (cf. `packages/api-client/src/modules/maintenance.ts:121-128` + `modules/whatsapp.ts:67-97`).

## Décision

Toute méthode TS promise par le design mais non encore implémentée côté backend **doit lever explicitement `BackendEndpointNotImplementedError`** :

```typescript
async syncTickets(payload: SyncMaintenanceTicketsInput): Promise<void> {
  throw new BackendEndpointNotImplementedError(
    "MaintenanceClient.syncTickets",
    "Phase 1+ — PowerSync sync des tickets maintenance",
  );
}
```

Le constructeur prend 2 arguments :

1. **Nom de la méthode** : pour le debugging (stack trace lisible).
2. **Raison du deferral** : lien vers la Phase du roadmap ou l'ADR qui explique pourquoi.

L'exception est attrapable par le composant appelant :

```typescript
try {
  await client.maintenance.syncTickets(payload);
} catch (err) {
  if (err instanceof BackendEndpointNotImplementedError) {
    // Désactiver le bouton, afficher "Bientôt disponible"
    return;
  }
  throw err;
}
```

## Conséquences

### Positives

- ✅ Distinction claire "feature pas encore là" vs "bug" vs "erreur réseau".
- ✅ Le composant peut afficher un placeholder propre ("Bientôt disponible — Sprint C1").
- ✅ Le `BackendEndpointNotImplementedError` est grep-able : on peut lister toutes les méthodes différées et leur roadmap.

### Négatives (assumées)

- ⚠️ Risque d'oubli : si une nouvelle méthode est ajoutée sans lever l'exception, elle 404 silencieusement. Mitigé par Sprint A4 (architecture test qui grep `throw new Error(...)` dans les modules API client).

## Alternatives considérées

- **Méthode retourne `Promise.reject(NotImplemented)`** (rejetée) : perd l'info sur le nom de méthode + raison.
- **Stub retourne `null`** (rejetée) : source de bugs latents.
- **Compilation-time error** (rejetée) : impossible avec TypeScript sans `never` return type partout (overkill).

## Liens

- `packages/api-client/src/errors.ts` (définition de `BackendEndpointNotImplementedError`)
- `packages/api-client/src/modules/maintenance.ts:121-128`
- `packages/api-client/src/modules/whatsapp.ts:67-97`
- ADR-0030 (master plan — Sprint C1 livrera WhatsApp)