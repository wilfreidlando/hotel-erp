"use client";

import { Building2, Plus } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";

export default function PlatformTenantsPage() {
  // Backend route /platform/tenants is not yet exposed — placeholder page.
  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Clients"
        title="Tenants & établissements"
        description="Liste des groupes hôteliers onboardés sur la plateforme Maison."
        actions={
          <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
            Onboarder un tenant
          </Button>
        }
      />
      <Card>
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Endpoint /platform/tenants à venir"
          description="Le backend n'expose pas encore la liste des tenants. Cette page sera branchée dès que le controller dédié sera livré."
        />
      </Card>
    </div>
  );
}
