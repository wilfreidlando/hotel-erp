"use client";

import * as React from "react";
import { useSearchParams } from "next/navigation";
import {
  PageHeader,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Card,
} from "@/presentation/primitives";
import {
  PoliciesTab,
  DocumentSequencesTab,
  TaxesTab,
  PaymentMethodsTab,
  CurrenciesTab,
  RatePeriodsTab,
  DocumentTemplatesTab,
  RoleThresholdsTab,
  EmailTemplatesTab,
  WhatsAppTemplatesTab,
} from "./components/configuration-tabs";
import { WorkflowsTab } from "./components/workflows-tab";

/**
 * Module 6 — Configuration hub.
 *
 * Tabs driven by the backend sub-resources:
 *   - Policies:          /configuration/policies/{type}
 *   - Sequences:         /configuration/document-sequences
 *   - Taxes:             /configuration/taxes
 *   - PaymentMethods:    /configuration/payment-methods
 *   - Currencies:        /configuration/currencies
 *   - RatePeriods:       /configuration/rate-periods
 *   - DocumentTemplates: /configuration/document-templates
 *   - RoleThresholds:    /configuration/role-thresholds
 *
 * Each tab renders full CRUD against the corresponding endpoint,
 * mirroring the backend Form Request rules.
 *
 * L'onglet initial est sélectionné via le query param `?tab=…` —
 * par exemple, depuis la page « Mise en exploitation »
 * (`/establishments/[id]/setup`), le clic sur « Configurer les
 * politiques » renvoie vers `/configuration?tab=policies` pour
 * ouvrir directement la bonne section. Sans query param, l'onglet
 * par défaut est `policies` (rétrocompatibilité).
 *
 * Email/SMS templates and Workflows are still deferred to Sprint 3+
 * (ADR-0027).
 */
const VALID_TABS = new Set([
  "policies",
  "sequences",
  "currencies",
  "periods",
  "documents",
  "emails",
  "whatsapp",
  "thresholds",
  "taxes",
  "payments",
  "workflows",
]);

export default function ConfigurationPage() {
  const searchParams = useSearchParams();
  const requested = searchParams.get("tab") ?? "policies";
  const initialTab = VALID_TABS.has(requested) ? requested : "policies";
  const [tab, setTab] = React.useState(initialTab);

  // Si le user arrive avec un autre ?tab=…, on s'aligne (utile pour
  // les liens profonds depuis une autre page).
  React.useEffect(() => {
    if (VALID_TABS.has(requested) && requested !== tab) {
      setTab(requested);
    }
  }, [requested, tab]);

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 6"
        title="Configuration"
        description="Politiques, numérotation, taxes, moyens de paiement, devises, saisons et modèles de documents — le socle métier de votre établissement."
      />

      <Tabs value={tab} onValueChange={setTab} className="w-full">
        <TabsList>
          <TabsTrigger value="policies">Politiques</TabsTrigger>
          <TabsTrigger value="sequences">Numérotation</TabsTrigger>
          <TabsTrigger value="currencies">Devises</TabsTrigger>
          <TabsTrigger value="periods">Saisons</TabsTrigger>
          <TabsTrigger value="documents">Modèles</TabsTrigger>
          <TabsTrigger value="emails">Emails</TabsTrigger>
          <TabsTrigger value="whatsapp">WhatsApp</TabsTrigger>
          <TabsTrigger value="thresholds">Seuils</TabsTrigger>
          <TabsTrigger value="taxes">Taxes</TabsTrigger>
          <TabsTrigger value="payments">Paiements</TabsTrigger>
          <TabsTrigger value="workflows">Workflows</TabsTrigger>
        </TabsList>

        <TabsContent value="policies" className="mt-6">
          <Card>
            <PoliciesTab />
          </Card>
        </TabsContent>
        <TabsContent value="sequences" className="mt-6">
          <DocumentSequencesTab />
        </TabsContent>
        <TabsContent value="currencies" className="mt-6">
          <CurrenciesTab />
        </TabsContent>
        <TabsContent value="periods" className="mt-6">
          <RatePeriodsTab />
        </TabsContent>
        <TabsContent value="documents" className="mt-6">
          <DocumentTemplatesTab />
        </TabsContent>
        <TabsContent value="emails" className="mt-6">
          <Card>
            <EmailTemplatesTab />
          </Card>
        </TabsContent>
        <TabsContent value="whatsapp" className="mt-6">
          <WhatsAppTemplatesTab />
        </TabsContent>
        <TabsContent value="thresholds" className="mt-6">
          <RoleThresholdsTab />
        </TabsContent>
        <TabsContent value="taxes" className="mt-6">
          <TaxesTab />
        </TabsContent>
        <TabsContent value="payments" className="mt-6">
          <PaymentMethodsTab />
        </TabsContent>
        <TabsContent value="workflows" className="mt-6">
          <WorkflowsTab />
        </TabsContent>
      </Tabs>
    </div>
  );
}
