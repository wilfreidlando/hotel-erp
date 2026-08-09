/**
 * Auth gate for the /group/* routes (siège client).
 *
 * Écart trouvé le 9 août 2026 (session parcours-portails, front) —
 * même défaut que `app/platform/layout.tsx` (voir son commentaire) :
 * contrôle serveur via cookies transmis à `/api/v1/group/auth/me`,
 * alors que la session vit exclusivement en `localStorage`. Échouait
 * systématiquement, empêchant tout accès au portail groupe depuis
 * l'écran, quel que soit le rattachement de l'utilisateur.
 *
 * Le contrôle réel est fait côté client par `GroupShell`, qui lit la
 * session hydratée et vérifie `session.user.group_id`. Aligné sur
 * `(backoffice)/layout.tsx`.
 */
export default function GroupLayout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
