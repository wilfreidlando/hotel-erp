import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformTeamPage from "@/features/platform/team/platform-team-page";

export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Pilotage", href: "/platform/dashboard" },
        { label: "Équipe plateforme" },
      ]}
    >
      <PlatformTeamPage />
    </PlatformShell>
  );
}
