import MembersPage from "./members-page";

/**
 * Server entry point for the group members screen.
 *
 * The actual UI is a Client Component because it consumes TanStack
 * Query hooks, session context and form state — none of which can run
 * at request time. The page itself stays a thin Server Component so
 * the App Router tree keeps its `app/group/*` literal-folder layout
 * (cf. `app/group/layout.tsx`).
 *
 * Surface `(group)` — portail siège client. Module M4. ADR-0031.
 */
export default function Page() {
  return <MembersPage />;
}