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
import { SmsTemplatesTab } from "./components/sms-templates-tab";
import { ApprovalWorkflowsTab } from "./components/approval-workflows-tab";

/**
 * Module 6 — Configuration hub.
 *
 * Tabs driven by the backend sub-resources:
 *   - Policies:          /establishment/configuration/policies/{type}
 *   - Sequences:         /establishment/configuration/document-sequences
 *   - Taxes:             /establishment/configuration/taxes
 *   - PaymentMethods:    /establishment/configuration/policies/payment-method
 *     (pas de PaymentMethodController dédié — voir M6-É9)
 *   - Currencies:        /establishment/configuration/currencies
 *   - RatePeriods:       /establishment/configuration/rate-periods
 *   - DocumentTemplates: /establishment/configuration/document-templates
 *   - RoleThresholds:    /establishment/configuration/role-thresholds
 *   - SmsTemplates:      /establishment/configuration/sms-templates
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
 * Chantier 29 — M6-É13/É14 : le docblock affirmait Email/SMS/Workflows
 * « différés Sprint 3+ (ADR-0027) » — cet ADR n'existe pas (recherche
 * exhaustive) et Email était déjà pleinement fonctionnel. SMS est
 * maintenant câblé (backend déjà prêt). Workflows reste une vue
 * « bibliothèque » lecture seule assumée — la création CRUD complète
 * (conditions, étapes) mérite son propre passage `/ecran`, non traité
 * dans ce lot.
 */
const VALID_TABS = new Set([
  "policies",
  "sequences",
  "currencies",
  "periods",
  "documents",
  "emails",
  "sms",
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
  // les liens profonds depuis une autre page). Ne dépend que de
  // `requested` (l'URL) : y ajouter `tab` créait une boucle — chaque
  // clic sur un onglet changeait `tab`, ce qui redéclenchait cet
  // effet, qui remettait aussitôt `tab` à la valeur de l'URL (jamais
  // modifiée par un simple clic) — aucun onglet autre que celui
  // ouvert au chargement ne pouvait jamais s'afficher.
  React.useEffect(() => {
    if (VALID_TABS.has(requested)) {
      setTab(requested);
    }
  }, [requested]);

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
          <TabsTrigger value="sms">SMS</TabsTrigger>
          <TabsTrigger value="whatsapp">WhatsApp</TabsTrigger>
          <TabsTrigger value="thresholds">Seuils</TabsTrigger>
          <TabsTrigger value="taxes">Taxes</TabsTrigger>
          <TabsTrigger value="payments">Paiements</TabsTrigger>
          <TabsTrigger value="workflows">Approbations</TabsTrigger>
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
        <TabsContent value="sms" className="mt-6">
          <SmsTemplatesTab />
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
          <ApprovalWorkflowsTab />
        </TabsContent>
      </Tabs>
    </div>
  );
}
