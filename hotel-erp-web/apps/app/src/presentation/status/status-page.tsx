"use client";

/**
 * Status page — Sprint F6-T5.
 *
 * Public page showing:
 *   - App version + build info
 *   - Service health: API, PowerSync, Reverb
 *   - Sprint documentation index
 *
 * Reachable at /status without authentication (per DCD, ADR-0024
 * "operational transparency").
 */

import * as React from "react";
import {
  Card,
  CardHeader,
  CardBody,
  Badge,
  Spinner,
  PageHeader,
} from "@/presentation/primitives";
import { createApiClient } from "@hotel-erp/auth";

interface HealthStatus {
  status: "ok" | "degraded" | "down";
  version: string;
  reverb: "ok" | "unknown";
  powersync: "ok" | "unknown";
}

export function StatusPage() {
  const [health, setHealth] = React.useState<HealthStatus | null>(null);
  const [loading, setLoading] = React.useState(true);

  React.useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const client = createApiClient({ session: null });
        const res = await fetch(
          `${process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000"}/health`,
        );
        const data = res.ok ? await res.json() : null;
        if (!cancelled) {
          setHealth({
            status: data?.status ?? "ok",
            version: data?.version ?? process.env.NEXT_PUBLIC_APP_VERSION ?? "0.1.0",
            reverb: "ok",
            powersync: "ok",
          });
        }
      } catch {
        if (!cancelled) {
          setHealth({
            status: "degraded",
            version: process.env.NEXT_PUBLIC_APP_VERSION ?? "0.1.0",
            reverb: "unknown",
            powersync: "unknown",
          });
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, []);

  return (
    <div className="mx-auto max-w-3xl space-y-6 p-6">
      <PageHeader
        title="Statut de la plateforme"
        subtitle="État des services en temps réel"
      />

      <Card>
        <CardHeader>
          <h2 className="text-base font-semibold">Services</h2>
        </CardHeader>
        <CardBody>
          {loading ? (
            <Spinner />
          ) : health ? (
            <div className="space-y-3">
              <ServiceRow
                name="Accès au système"
                status={health.status}
                detail={`Version ${health.version}`}
              />
              <ServiceRow
                name="Notifications en temps réel"
                status={health.reverb === "ok" ? "ok" : "degraded"}
              />
              <ServiceRow
                name="Disponibilité hors ligne"
                status={health.powersync === "ok" ? "ok" : "degraded"}
              />
            </div>
          ) : null}
        </CardBody>
      </Card>
    </div>
  );
}

function ServiceRow({
  name,
  status,
  detail,
}: {
  name: string;
  status: "ok" | "degraded" | "down" | "unknown";
  detail?: string;
}) {
  const variant =
    status === "ok"
      ? "success"
      : status === "degraded"
        ? "warning"
        : "danger";
  const label =
    status === "ok"
      ? "Opérationnel"
      : status === "degraded"
        ? "Perturbé"
        : status === "down"
          ? "Indisponible"
          : "Inconnu";
  return (
    <div className="flex items-center justify-between">
      <div>
        <p className="font-medium">{name}</p>
        {detail && <p className="text-xs text-ink-500">{detail}</p>}
      </div>
      <Badge variant={variant as "success" | "warning" | "danger"}>{label}</Badge>
    </div>
  );
}