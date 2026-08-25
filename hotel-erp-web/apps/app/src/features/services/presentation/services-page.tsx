"use client";

import * as React from "react";
import { Utensils, Wine, Plus, BedDouble, ShoppingBag, Sparkles, Building2 } from "lucide-react";
import {
  PageHeader,
  Card,
  CardHeader,
  CardTitle,
  CardContent,
  CardDescription,
  PageSpinner,
  EmptyState,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Badge,
  useToast,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import type {
  ConferenceBooking,
  LaundryOrder,
  RoomServiceItem,
  ServiceOrder,
  SpaBooking,
} from "@hotel-erp/domain-types";
import {
  SPA_BOOKING_STATUS_LABELS,
  CONFERENCE_BOOKING_STATUS_LABELS,
  EVENT_KIND_LABELS,
  SERVICE_ORDER_STATUS_LABELS,
} from "@/presentation/status/status-labels";

export function ServicesPage() {
  const establishmentId = useEstablishmentId();

  if (!establishmentId) {
    return <EmptyState
      title="Aucun établissement actif"
      description="Sélectionnez un établissement pour accéder aux services."
    />;
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Modules 17-23"
        title="Services de l'hôtel"
        description="Room service, minibar, blanchisserie, spa, salles de conférence et événements. Tous ces flux convergent vers le folio client."
      />

      <Tabs defaultValue="room-service">
        <TabsList>
          <TabsTrigger value="room-service">Room Service</TabsTrigger>
          <TabsTrigger value="minibar">Minibar</TabsTrigger>
          <TabsTrigger value="laundry">Blanchisserie</TabsTrigger>
          <TabsTrigger value="spa">Spa</TabsTrigger>
          <TabsTrigger value="conference">Conférences</TabsTrigger>
          <TabsTrigger value="events">Événements</TabsTrigger>
        </TabsList>

        <TabsContent value="room-service"><RoomServiceTab establishmentId={establishmentId} /></TabsContent>
        <TabsContent value="minibar"><MinibarTab establishmentId={establishmentId} /></TabsContent>
        <TabsContent value="laundry"><LaundryTab establishmentId={establishmentId} /></TabsContent>
        <TabsContent value="spa"><SpaTab establishmentId={establishmentId} /></TabsContent>
        <TabsContent value="conference"><ConferenceTab establishmentId={establishmentId} /></TabsContent>
        <TabsContent value="events"><EventsTab establishmentId={establishmentId} /></TabsContent>
      </Tabs>
    </div>
  );
}

function RoomServiceTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const items = useQuery({
    queryKey: ["services", "room-service", "items", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listRoomServiceItems(establishmentId);
    },
    enabled: !!session,
  });
  const orders = useQuery({
    queryKey: ["services", "room-service", "orders", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listRoomServiceOrders({ establishment_id: establishmentId });
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback; primary updates via Reverb (services.*)
  });

  if (items.isLoading || orders.isLoading) return <PageSpinner label="Chargement du room service…" />;

  const itemList = items.data?.data ?? [];
  const orderList = orders.data?.data ?? [];

  // Group items by section.
  const bySection = itemList.reduce<Record<string, RoomServiceItem[]>>((acc, it) => {
    (acc[it.section] ??= []).push(it);
    return acc;
  }, {});

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_400px]">
      <Card>
        <CardHeader>
          <div className="flex items-center gap-2">
            <Utensils className="h-5 w-5 text-gold-600" />
            <CardTitle>Menu</CardTitle>
          </div>
          <CardDescription>Articles proposés au room service.</CardDescription>
        </CardHeader>
        <CardContent>
          {itemList.length === 0 ? (
            <EmptyState
              icon={<Wine className="h-6 w-6" />}
              title="Aucun article"
              description="Catalogue room service vide."
            />
          ) : (
            <div className="space-y-6">
              {Object.entries(bySection).map(([section, items]) => (
                <div key={section}>
                  <p className="mb-2 text-xs font-medium uppercase tracking-wider text-gold-700">{section}</p>
                  <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    {items.map((it) => (
                      <div key={it.id} className="flex items-center justify-between rounded-md border border-ink-100 bg-canvas p-3">
                        <div>
                          <p className="text-sm font-medium text-ink-900">{it.name}</p>
                          <p className="mt-0.5 text-[10px] text-ink-500">{it.prep_minutes} min · {it.allergens.length > 0 ? `Allergènes: ${it.allergens.join(", ")}` : "Sans allergène"}</p>
                        </div>
                        <span className="font-mono text-sm tabular-nums text-gold-700">{it.price}</span>
                      </div>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <div className="flex items-center gap-2">
            <ShoppingBag className="h-5 w-5 text-gold-600" />
            <CardTitle>Commandes</CardTitle>
            <Badge variant="info">{orderList.length}</Badge>
          </div>
        </CardHeader>
        <CardContent>
          {orderList.length === 0 ? (
            <p className="py-6 text-center text-sm italic text-ink-400">Aucune commande en cours.</p>
          ) : (
            <div className="space-y-2">
              {orderList.slice(0, 8).map((o) => (
                <ServiceOrderCard key={o.id} order={o} icon={<BedDouble className="h-4 w-4" />} />
              ))}
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  );
}

function MinibarTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const fx = useCurrencyConversion();
  const consumptions = useQuery({
    queryKey: ["services", "minibar", "consumptions", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listMinibarConsumptions({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (consumptions.isLoading) return <PageSpinner label="Chargement des consommations minibar…" />;
  const items = consumptions.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <Wine className="h-5 w-5 text-gold-600" />
          <CardTitle>Consommations minibar</CardTitle>
          <Badge variant="info">{items.length}</Badge>
        </div>
        <CardDescription>
          Déclarations de produits manquants par les gouvernantes. Le montant est
          automatiquement imputé sur le folio du client.
        </CardDescription>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <EmptyState
            icon={<Wine className="h-6 w-6" />}
            title="Aucune consommation"
            description="Aucune déclaration de consommation minibar pour l'instant."
          />
        ) : (
          <div className="space-y-2">
            {items.slice(0, 12).map((c) => (
              <div key={c.id} className="flex items-center justify-between rounded-md border border-ink-100 bg-canvas p-3">
                <div>
                  <p className="font-mono text-xs text-ink-500">
                    {new Date(c.declared_at).toLocaleString("fr-FR")}
                  </p>
                  <p className="text-sm text-ink-900">
                    Chambre {c.room_id.slice(0, 8)} · {c.consumptions.length} produit{c.consumptions.length > 1 ? "s" : ""}
                  </p>
                </div>
                <span className="font-mono text-sm tabular-nums text-ink-900">
                  {fx.formatBase(c.consumptions.reduce((sum, x) => sum + parseFloat(x.amount), 0))}
                </span>
              </div>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function LaundryTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const orders = useQuery({
    queryKey: ["services", "laundry", "orders", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listLaundryOrders({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (orders.isLoading) return <PageSpinner label="Chargement des commandes pressing…" />;
  const items = orders.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <Sparkles className="h-5 w-5 text-gold-600" />
          <CardTitle>Commandes pressing</CardTitle>
          <Badge variant="info">{items.length}</Badge>
        </div>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <EmptyState
            icon={<Sparkles className="h-6 w-6" />}
            title="Aucune commande"
            description="Aucune commande de pressing en cours."
          />
        ) : (
          <div className="space-y-2">
            {items.slice(0, 12).map((o: LaundryOrder) => (
              <ServiceOrderCard key={o.id} order={o as unknown as ServiceOrder} icon={<Sparkles className="h-4 w-4" />} />
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function SpaTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const bookings = useQuery({
    queryKey: ["services", "spa", "bookings", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listSpaBookings({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (bookings.isLoading) return <PageSpinner label="Chargement des soins spa…" />;
  const items = bookings.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <Sparkles className="h-5 w-5 text-gold-600" />
          <CardTitle>Réservations spa</CardTitle>
          <Badge variant="info">{items.length}</Badge>
        </div>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <EmptyState
            icon={<Sparkles className="h-6 w-6" />}
            title="Aucune réservation"
            description="Aucune réservation spa pour l'instant."
          />
        ) : (
          <div className="space-y-2">
            {items.slice(0, 12).map((b: SpaBooking) => (
              <div key={b.id} className="rounded-md border border-ink-100 bg-canvas p-3">
                <div className="flex items-baseline justify-between">
                  <div>
                    <p className="font-display text-base text-ink-900">{b.guest_name}</p>
                    <p className="text-xs text-ink-500">{new Date(b.scheduled_at).toLocaleString("fr-FR")}</p>
                  </div>
                  <Badge variant={b.status === "completed" ? "success" : b.status === "cancelled" ? "muted" : "info"}>
                    {SPA_BOOKING_STATUS_LABELS[b.status] ?? b.status}
                  </Badge>
                </div>
                <p className="mt-1 font-mono text-sm tabular-nums text-gold-700">
                  {b.total} {b.currency}
                </p>
              </div>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function ConferenceTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const bookings = useQuery({
    queryKey: ["services", "conference", "bookings", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listConferenceBookings({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (bookings.isLoading) return <PageSpinner label="Chargement des salles de conférence…" />;
  const items = bookings.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <Building2 className="h-5 w-5 text-gold-600" />
          <CardTitle>Réservations de salles</CardTitle>
          <Badge variant="info">{items.length}</Badge>
        </div>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <EmptyState
            icon={<Building2 className="h-6 w-6" />}
            title="Aucune réservation"
            description="Aucune salle de conférence réservée."
          />
        ) : (
          <div className="space-y-2">
            {items.slice(0, 12).map((b: ConferenceBooking) => (
              <div key={b.id} className="rounded-md border border-ink-100 bg-canvas p-3">
                <div className="flex items-baseline justify-between">
                  <div>
                    <p className="font-display text-base text-ink-900">{b.company_name}</p>
                    <p className="text-xs text-ink-500">
                      {new Date(b.starts_at).toLocaleString("fr-FR")} → {new Date(b.ends_at).toLocaleString("fr-FR")}
                    </p>
                    <p className="text-[10px] text-ink-400">{b.expected_attendees} participants</p>
                  </div>
                  <div className="text-right">
                    <Badge variant={b.status === "completed" ? "success" : b.status === "confirmed" ? "info" : "muted"}>
                      {CONFERENCE_BOOKING_STATUS_LABELS[b.status] ?? b.status}
                    </Badge>
                    <p className="mt-1 font-mono text-sm tabular-nums text-gold-700">{b.total} {b.currency}</p>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function EventsTab({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const events = useQuery({
    queryKey: ["services", "events", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.services.listEvents({ establishment_id: establishmentId });
    },
    enabled: !!session,
  });

  if (events.isLoading) return <PageSpinner label="Chargement des événements…" />;
  const items = events.data?.data ?? [];

  return (
    <Card>
      <CardHeader>
        <div className="flex items-center gap-2">
          <Sparkles className="h-5 w-5 text-gold-600" />
          <CardTitle>Événements</CardTitle>
          <Badge variant="info">{items.length}</Badge>
        </div>
        <CardDescription>Mariages, séminaires, banquets, réceptions.</CardDescription>
      </CardHeader>
      <CardContent>
        {items.length === 0 ? (
          <EmptyState
            icon={<Sparkles className="h-6 w-6" />}
            title="Aucun événement"
            description="Aucun événement planifié."
          />
        ) : (
          <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
            {items.slice(0, 8).map((e) => (
              <div key={e.id} className="rounded-md border border-ink-100 bg-canvas p-3">
                <div className="flex items-baseline justify-between">
                  <p className="font-display text-base text-ink-900">{e.name}</p>
                  <Badge variant={e.status === "completed" ? "success" : "info"}>{EVENT_KIND_LABELS[e.kind] ?? e.kind}</Badge>
                </div>
                <p className="mt-1 text-xs text-ink-500">
                  {new Date(e.starts_at).toLocaleString("fr-FR")} → {new Date(e.ends_at).toLocaleString("fr-FR")}
                </p>
              </div>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

function ServiceOrderCard({ order, icon }: { order: ServiceOrder; icon: React.ReactNode }) {
  return (
    <div className="rounded-md border border-ink-100 bg-canvas p-3">
      <div className="flex items-baseline justify-between">
        <div className="flex items-center gap-2">
          <div className="text-ink-500">{icon}</div>
          <p className="font-mono text-xs text-ink-500">
            {new Date(order.created_at).toLocaleString("fr-FR")}
          </p>
        </div>
        <Badge variant={order.status === "delivered" ? "success" : order.status === "cancelled" ? "muted" : "info"}>
          {SERVICE_ORDER_STATUS_LABELS[order.status] ?? order.status}
        </Badge>
      </div>
      {order.room_number && (
        <p className="mt-1 text-xs text-ink-500">Chambre {order.room_number}</p>
      )}
      <div className="mt-1 space-y-0.5">
        {order.lines.slice(0, 3).map((l) => (
          <p key={l.id} className="text-xs text-ink-700">
            {l.quantity}× {l.item_name}
          </p>
        ))}
        {order.lines.length > 3 && (
          <p className="text-[10px] italic text-ink-500">+{order.lines.length - 3} autre(s)…</p>
        )}
      </div>
      <p className="mt-2 font-mono text-sm tabular-nums text-ink-900">
        {order.total} {order.currency}
      </p>
    </div>
  );
}
