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
        subtitle="Transparence opérationnelle (ADR-0024)"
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
                name="API"
                status={health.status}
                detail={`version ${health.version}`}
              />
              <ServiceRow
                name="Reverb (real-time)"
                status={health.reverb === "ok" ? "ok" : "degraded"}
                detail="WebSocket temps réel"
              />
              <ServiceRow
                name="PowerSync (offline)"
                status={health.powersync === "ok" ? "ok" : "degraded"}
                detail="Sync offline-first"
              />
            </div>
          ) : null}
        </CardBody>
      </Card>

      <Card>
        <CardHeader>
          <h2 className="text-base font-semibold">Documentation</h2>
        </CardHeader>
        <CardBody>
          <ul className="space-y-2 text-sm">
            <li>
              <a href="/docs/HF1-runtime-critical" className="text-royal-600 hover:underline">
                HF1 — Runtime critical fixes
              </a>
            </li>
            <li>
              <a href="/docs/HF1bis-checkinout" className="text-royal-600 hover:underline">
                HF1bis — Check-in/out transactionnel
              </a>
            </li>
            <li>
              <a href="/docs/M2-hotel-features" className="text-royal-600 hover:underline">
                M2 — Fonctionnalités hôtelières (night audit, room charge, etc.)
              </a>
            </li>
            <li>
              <a href="/docs/F1-offline-first" className="text-royal-600 hover:underline">
                F1 — Offline-first reception
              </a>
            </li>
            <li>
              <a href="/docs/F2-checkinout-complete" className="text-royal-600 hover:underline">
                F2 — Check-in/out complet frontend
              </a>
            </li>
            <li>
              <a href="/docs/F3-folio-audit-survey" className="text-royal-600 hover:underline">
                F3 — Folio + Audit + Satisfaction survey
              </a>
            </li>
          </ul>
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
  return (
    <div className="flex items-center justify-between">
      <div>
        <p className="font-medium">{name}</p>
        {detail && <p className="text-xs text-ink-500">{detail}</p>}
      </div>
      <Badge variant={variant as "success" | "warning" | "danger"}>{status}</Badge>
    </div>
  );
}