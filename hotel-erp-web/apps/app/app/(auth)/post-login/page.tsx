import PostLoginPage from "@/features/auth/post-login-page";

/**
 * Page de **choix multi-portails** — affichée après login quand
 * l'utilisateur a accès à plusieurs portails (typiquement un owner
 * qui a un `group_admin` + un `director` sur un de ses établissements,
 * ou un user plateforme qui a aussi un rôle sur un groupe).
 *
 * Cette page n'est affichée **que** quand plusieurs portails sont
 * effectivement disponibles. Si le user n'a accès qu'à un seul
 * portail, `resolvePostLoginPath()` le redirige directement.
 *
 * Authentification requise (sinon, redirection vers `/login`).
 */
export default function Page() {
  return <PostLoginPage />;
}
