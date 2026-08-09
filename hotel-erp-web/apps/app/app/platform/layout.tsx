/**
 * Auth gate for the /platform/* routes.
 *
 * Écart trouvé le 9 août 2026 (session parcours-portails, front) :
 * ce fichier tentait un contrôle serveur en avant-poste, en
 * transmettant les cookies de la requête vers `/api/v1/auth/me`.
 * Or la session n'est jamais posée en cookie — `@hotel-erp/auth`
 * la stocke exclusivement en `localStorage` (voir
 * `packages/auth/src/session-store.ts`). Ce contrôle échouait donc
 * SYSTÉMATIQUEMENT, quel que soit l'utilisateur, et redirigeait vers
 * `/login` — qui renvoyait ensuite l'utilisateur déjà connecté vers
 * `/dashboard`. Aucun compte, y compris `is_platform_admin`, ne
 * pouvait jamais atteindre ce portail depuis l'écran.
 *
 * Le contrôle réel — authentification, appartenance à la plate-forme
 * — est fait côté client par `PlatformShell`, qui lit la session
 * hydratée depuis le stockage local (la seule source qui l'a).
 * Aligné sur le pattern déjà en place et fonctionnel de
 * `(backoffice)/layout.tsx`.
 */
export default function PlatformLayout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
