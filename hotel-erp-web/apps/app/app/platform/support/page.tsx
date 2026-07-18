import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformSupportPage from "@/features/platform/support/presentation/platform-support-page";

export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Pilotage", href: "/platform/dashboard" },
        { label: "Support" },
      ]}
    >
      <PlatformSupportPage />
    </PlatformShell>
  );
}
