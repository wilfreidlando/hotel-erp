"use client";

import { Card, CardContent, CardHeader, CardTitle, CardDescription, Button, Badge } from "@/presentation/primitives";
import { Wifi, Clock, Users, BedDouble } from "lucide-react";

/**
 * Reception page (terminal / kiosk).
 *
 * Premium single-column layout: live occupancy, quick actions,
 * today's expected check-ins. Offline-first — data comes from
 * the PowerSync repository.
 */
export default function ReceptionPage() {
  return (
    <div className="space-y-6">
      {/* Hero — live status */}
      <Card variant="gold">
        <CardHeader className="pb-4">
          <div className="flex items-start justify-between">
            <div>
              <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
                En direct
              </p>
              <CardTitle className="mt-2 text-display-md">Réception</CardTitle>
              <CardDescription className="mt-2">
                Hôtel Maison · 120 chambres · 8 terminaux
              </CardDescription>
            </div>
            <div className="rounded-full bg-emerald-100 p-2 text-emerald-700">
              <Wifi className="h-5 w-5" />
            </div>
          </div>
        </CardHeader>
        <CardContent className="grid grid-cols-3 gap-4">
          <Stat icon={<BedDouble className="h-4 w-4" />} label="Disponibles" value="16" />
          <Stat icon={<Users className="h-4 w-4" />} label="Occupées" value="104" />
          <Stat icon={<Clock className="h-4 w-4" />} label="Arrivées" value="12" />
        </CardContent>
      </Card>

      {/* Quick actions */}
      <section>
        <h2 className="mb-3 font-display text-2xl text-ink-900">Actions rapides</h2>
        <div className="grid grid-cols-2 gap-3">
          <ActionTile label="Check-in" hint="Arrivée client" tone="primary" />
          <ActionTile label="Check-out" hint="Départ client" tone="primary" />
          <ActionTile label="Marquer propre" hint="Étage terminé" tone="secondary" />
          <ActionTile label="Maintenance" hint="Ouvrir ticket" tone="secondary" />
        </div>
      </section>

      {/* Today */}
      <section>
        <div className="mb-3 flex items-baseline justify-between">
          <h2 className="font-display text-2xl text-ink-900">Aujourd&apos;hui</h2>
          <Badge variant="info">14 réservations</Badge>
        </div>
        <Card>
          <CardContent className="divide-y divide-ink-100 p-0">
            <Arrival name="M. & Mme Lefèvre" room="401" time="14:30" vip />
            <Arrival name="Dr. Tanaka Hiroshi" room="208" time="15:00" vip />
            <Arrival name="Famille Moreau" room="312" time="16:15" />
            <Arrival name="Mlle Schmidt" room="105" time="17:00" />
          </CardContent>
        </Card>
      </section>
    </div>
  );
}

function Stat({
  icon,
  label,
  value,
}: {
  icon: React.ReactNode;
  label: string;
  value: string;
}) {
  return (
    <div className="text-center">
      <div className="mb-1 flex items-center justify-center gap-1 text-ink-500">
        {icon}
        <span className="text-[10px] uppercase tracking-wider">{label}</span>
      </div>
      <p className="font-display text-display-sm tabular-nums text-ink-900">{value}</p>
    </div>
  );
}

function ActionTile({
  label,
  hint,
  tone,
}: {
  label: string;
  hint: string;
  tone: "primary" | "secondary";
}) {
  return (
    <button
      type="button"
      className="group flex flex-col items-start gap-1 rounded-lg border border-ink-100 bg-canvas p-5 text-left shadow-soft transition-all duration-250 hover:shadow-elevated focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500"
    >
      <p className="font-display text-xl text-ink-900">{label}</p>
      <p className="text-xs text-ink-500">{hint}</p>
      <div
        className={
          tone === "primary"
            ? "mt-2 h-0.5 w-8 rounded-full bg-gold-gradient"
            : "mt-2 h-0.5 w-8 rounded-full bg-ink-200"
        }
        aria-hidden
      />
    </button>
  );
}

function Arrival({
  name,
  room,
  time,
  vip,
}: {
  name: string;
  room: string;
  time: string;
  vip?: boolean;
}) {
  return (
    <div className="flex items-center gap-3 px-6 py-4">
      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-canvas-subtle font-display text-base text-ink-700">
        {name
          .split(/[\s-]+/)
          .slice(0, 2)
          .map((p) => p[0])
          .join("")}
      </div>
      <div className="min-w-0 flex-1">
        <div className="flex items-center gap-2">
          <p className="truncate text-sm font-medium text-ink-900">{name}</p>
          {vip && <Badge variant="gold">VIP</Badge>}
        </div>
        <p className="text-xs text-ink-500">Chambre {room}</p>
      </div>
      <div className="text-right">
        <p className="font-mono text-sm tabular-nums text-ink-700">{time}</p>
      </div>
    </div>
  );
}
