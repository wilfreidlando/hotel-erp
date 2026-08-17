import { PlatformShell } from "@/presentation/layouts/platform/platform-shell";
import PlatformEstablishmentValidationPage from "@/features/platform/establishment-validation/platform-establishment-validation-page";

export default function Page() {
  return (
    <PlatformShell
      breadcrumbs={[
        { label: "Clients", href: "/platform/dashboard" },
        { label: "File de validation" },
      ]}
    >
      <PlatformEstablishmentValidationPage />
    </PlatformShell>
  );
}
