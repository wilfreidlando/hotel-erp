"use client";

import * as React from "react";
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
} from "./components/configuration-tabs";

/**
 * Module 6 — Configuration hub.
 *
 * Tabs driven by the backend sub-resources:
 *   - Policies:     /configuration/policies/{type}
 *   - Sequences:    /configuration/document-sequences
 *   - Taxes:        /configuration/taxes
 *   - PaymentMethods: /configuration/payment-methods
 *
 * Each tab renders full CRUD against the corresponding endpoint,
 * mirroring the backend Form Request rules.
 */
export default function ConfigurationPage() {
  const [tab, setTab] = React.useState("policies");

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 6"
        title="Configuration"
        description="Politiques tarifaires, numérotation des documents, taxes et moyens de paiement — le socle métier de votre établissement."
      />

      <Tabs value={tab} onValueChange={setTab} className="w-full">
        <TabsList>
          <TabsTrigger value="policies">Politiques</TabsTrigger>
          <TabsTrigger value="sequences">Numérotation</TabsTrigger>
          <TabsTrigger value="taxes">Taxes</TabsTrigger>
          <TabsTrigger value="payments">Paiements</TabsTrigger>
        </TabsList>

        <TabsContent value="policies" className="mt-6">
          <Card>
            <PoliciesTab />
          </Card>
        </TabsContent>
        <TabsContent value="sequences" className="mt-6">
          <DocumentSequencesTab />
        </TabsContent>
        <TabsContent value="taxes" className="mt-6">
          <TaxesTab />
        </TabsContent>
        <TabsContent value="payments" className="mt-6">
          <PaymentMethodsTab />
        </TabsContent>
      </Tabs>
    </div>
  );
}
