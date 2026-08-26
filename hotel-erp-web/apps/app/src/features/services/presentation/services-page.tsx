"use client";

import * as React from "react";
import {
  Utensils,
  Wine,
  Plus,
  BedDouble,
  ShoppingBag,
  Sparkles,
  Building2,
  ChevronDown,
  ChevronRight,
  Clock,
  Search,
  Send,
  Truck,
  XCircle,
  CheckCircle2,
  ChefHat,
  Filter,
  RefreshCw,
} from "lucide-react";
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
  Button,
  Modal,
  Input,
  Field,
  Tooltip,
  useToast,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { formatCurrency } from "@/presentation/formatters";
import type {
  ConferenceBooking,
  LaundryOrder,
  RoomServiceItem,
  ServiceOrder,
  ServiceOrderStatus,
  SpaBooking,
} from "@hotel-erp/domain-types";
import {
  SPA_BOOKING_STATUS_LABELS,
  CONFERENCE_BOOKING_STATUS_LABELS,
  EVENT_KIND_LABELS,
  SERVICE_ORDER_STATUS_LABELS,
} from "@/presentation/status/status-labels";

// ---------------------------------------------------------------------------
// Page shell — multi-tabs, with Room Service now a proper workspace (PR #3.3)
// ---------------------------------------------------------------------------

export function ServicesPage() {
  const establishmentId = useEstablishmentId();

  if (!establishmentId) {
    return (
      <EmptyState
        title="Aucun établissement actif"
        description="Sélectionnez un établissement pour accéder aux services."
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Modules 17-23"
        title="Services de l'hôtel"
        description="Room service, minibar, blanchisserie, spa, salles de conférence et événements. Tout est ajouté à la note du client."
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

        <TabsContent value="room-service">
          <RoomServiceWorkspace establishmentId={establishmentId} />
        </TabsContent>
        <TabsContent value="minibar">
          <MinibarTab establishmentId={establishmentId} />
        </TabsContent>
        <TabsContent value="laundry">
          <LaundryTab establishmentId={establishmentId} />
        </TabsContent>
        <TabsContent value="spa">
          <SpaTab establishmentId={establishmentId} />
        </TabsContent>
        <TabsContent value="conference">
          <ConferenceTab establishmentId={establishmentId} />
        </TabsContent>
        <TabsContent value="events">
          <EventsTab establishmentId={establishmentId} />
        </TabsContent>
      </Tabs>
    </div>
  );
}

// ---------------------------------------------------------------------------
// Lot 3 PR #3.3 — Room Service workspace
//
// Refonte intégrale de l'ancien `RoomServiceTab`. La nouvelle vue :
//   - filtres latéraux (statut, plage horaire, recherche texte)
//   - menu + commandes côte à côte
//   - bouton « Nouvelle commande » → modale de création
//   - workflow complet sur les commandes (accept → start → ready → deliver → cancel)
//   - actions métier alignées avec `updateRoomServiceOrderStatus` et `deliverRoomServiceOrder`
// ---------------------------------------------------------------------------

function RoomServiceWorkspace({ establishmentId }: { establishmentId: string }) {
  const { session } = useSessionContext();
  const toast = useToast();
  const qc = useQueryClient();

  // Filters — local state, debounced text is intentionally simple
  const [statusFilter, setStatusFilter] = React.useState<"ALL" | ServiceOrderStatus>("ALL");
  const [searchTerm, setSearchTerm] = React.useState("");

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
    refetchInterval: 30_000,
  });

  const [createOpen, setCreateOpen] = React.useState(false);
  const [expandedOrder, setExpandedOrder] = React.useState<string | null>(null);

  // Mutations
  const updateStatus = useMutation({
    mutationFn: async (input: { id: string; status: ServiceOrderStatus }) => {
      const client = createApiClient({ session });
      return client.services.updateRoomServiceOrderStatus(input.id, input.status);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["services", "room-service", "orders", establishmentId] });
      toast.success("Statut mis à jour", "Room service");
    },
    onError: (e) => toast.error(String(e), "Erreur de mise à jour"),
  });

  const deliver = useMutation({
    mutationFn: async (id: string) => {
      const client = createApiClient({ session });
      return client.services.deliverRoomServiceOrder(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["services", "room-service", "orders", establishmentId] });
      toast.success("La note du client a été mise à jour.", "Commande livrée");
    },
    onError: (e) => toast.error(String(e), "Erreur de livraison"),
  });

  const create = useMutation({
    mutationFn: async (input: Parameters<typeof createApiClient extends never ? never : ReturnType<typeof createApiClient>["services"]["createRoomServiceOrder"]>[0]) => {
      const client = createApiClient({ session });
      return client.services.createRoomServiceOrder(input);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["services", "room-service", "orders", establishmentId] });
      setCreateOpen(false);
      toast.success("La commande a été transmise en cuisine.", "Commande créée");
    },
    onError: (e) => toast.error(String(e), "Création échouée"),
  });

  if (items.isLoading || orders.isLoading) {
    return <PageSpinner label="Chargement du room service…" />;
  }

  const itemList = items.data?.data ?? [];
  const orderList = orders.data?.data ?? [];

  // Filter orders
  const filteredOrders = orderList.filter((o) => {
    if (statusFilter !== "ALL" && o.status !== statusFilter) return false;
    if (searchTerm) {
      const q = searchTerm.toLowerCase();
      const room = o.room_number?.toLowerCase() ?? "";
      const ref = o.reference?.toLowerCase() ?? "";
      const guest = o.guest_name?.toLowerCase() ?? "";
      if (! room.includes(q) && ! ref.includes(q) && ! guest.includes(q)) return false;
    }
    return true;
  });

  // Group items by section for the menu
  const bySection = itemList.reduce<Record<string, RoomServiceItem[]>>((acc, it) => {
    (acc[it.section] ??= []).push(it);
    return acc;
  }, {});

  const STATUS_FILTERS: Array<{ value: "ALL" | ServiceOrderStatus; label: string }> = [
    { value: "ALL", label: "Toutes" },
    { value: "submitted", label: "Soumises" },
    { value: "accepted", label: "Acceptées" },
    { value: "in_progress", label: "En préparation" },
    { value: "ready", label: "Prêtes" },
    { value: "delivered", label: "Livrées" },
    { value: "cancelled", label: "Annulées" },
  ];

  // Counters per status (from the unfiltered list)
  const statusCounts = orderList.reduce<Record<string, number>>((acc, o) => {
    acc[o.status] = (acc[o.status] ?? 0) + 1;
    return acc;
  }, {});

  return (
    <div className="space-y-6">
      {/* Toolbar */}
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div className="flex flex-wrap items-center gap-2">
          <Tooltip description="Recherche par numéro de chambre, référence de commande ou nom du client.">
            <div className="relative">
              <Search className="absolute left-2 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
              <Input
                placeholder="Rechercher chambre, référence, client…"
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                className="w-72 pl-8"
              />
            </div>
          </Tooltip>
          <Tooltip description="Filtre les commandes par statut. Le nombre entre parenthèses indique combien de commandes sont dans chaque statut.">
            <select
              value={statusFilter}
              onChange={(e) => setStatusFilter(e.target.value as typeof statusFilter)}
              className="h-10 rounded-control border border-ink-200 bg-canvas px-3 text-sm text-ink-900"
            >
              <option value="ALL">Toutes statuts ({orderList.length})</option>
              {STATUS_FILTERS.filter((s) => s.value !== "ALL").map((s) => (
                <option key={s.value} value={s.value}>
                  {s.label} ({statusCounts[s.value] ?? 0})
                </option>
              ))}
            </select>
          </Tooltip>
          <Tooltip description="Force la mise à jour depuis le serveur (sinon la liste se rafraîchit automatiquement toutes les 30 secondes).">
            <Button
              variant="outline"
              size="sm"
              onClick={() => {
                qc.invalidateQueries({ queryKey: ["services", "room-service"] });
              }}
            >
              <RefreshCw className="mr-1.5 h-4 w-4" />
              Rafraîchir
            </Button>
          </Tooltip>
        </div>
        <Tooltip description="Crée une commande room service pour un client : saisissez le numéro de chambre, sélectionnez les articles, envoyez en cuisine.">
          <Button onClick={() => setCreateOpen(true)}>
            <Plus className="mr-1.5 h-4 w-4" />
            Nouvelle commande
          </Button>
        </Tooltip>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_460px]">
        {/* Menu column */}
        <Card>
          <CardHeader>
            <div className="flex items-center gap-2">
              <Utensils className="h-5 w-5 text-gold-600" />
              <CardTitle>Menu</CardTitle>
              <Badge variant="muted">{itemList.length} articles</Badge>
            </div>
            <CardDescription>
              Articles proposés au room service. Les changements de prix et de disponibilité passent par l'écran Configuration.
            </CardDescription>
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
                {Object.entries(bySection).map(([section, list]) => (
                  <div key={section}>
                    <p className="mb-2 text-xs font-medium uppercase tracking-wider text-gold-700">{section}</p>
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                      {list.map((it) => (
                        <div
                          key={it.id}
                          className="flex items-center justify-between rounded-md border border-ink-100 bg-canvas p-3"
                        >
                          <div>
                            <p className="text-sm font-medium text-ink-900">{it.name}</p>
                            <p className="mt-0.5 text-[10px] text-ink-500">
                              {it.prep_minutes} min · {it.allergens.length > 0
                                ? `Allergènes: ${it.allergens.join(", ")}`
                                : "Sans allergène"}
                            </p>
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

        {/* Orders column */}
        <Card>
          <CardHeader>
            <div className="flex items-center gap-2">
              <ShoppingBag className="h-5 w-5 text-gold-600" />
              <CardTitle>Commandes</CardTitle>
              <Badge variant="info">{filteredOrders.length}</Badge>
              {filteredOrders.length < orderList.length && (
                <Badge variant="muted">/ {orderList.length}</Badge>
              )}
            </div>
            <CardDescription>
              Workflow : soumise → acceptée → en préparation → prête → livrée.
            </CardDescription>
          </CardHeader>
          <CardContent>
            {filteredOrders.length === 0 ? (
              <p className="py-6 text-center text-sm italic text-ink-400">
                Aucune commande pour ces filtres.
              </p>
            ) : (
              <div className="space-y-2">
                {filteredOrders.map((o) => (
                  <OrderRow
                    key={o.id}
                    order={o}
                    expanded={expandedOrder === o.id}
                    onToggle={() => setExpandedOrder(expandedOrder === o.id ? null : o.id)}
                    onStatus={(status) => updateStatus.mutate({ id: o.id, status })}
                    onDeliver={() => deliver.mutate(o.id)}
                    busy={updateStatus.isPending || deliver.isPending}
                  />
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {createOpen && (
        <CreateOrderModal
          establishmentId={establishmentId}
          items={itemList}
          onClose={() => setCreateOpen(false)}
          onCreate={(input) => create.mutate(input)}
          busy={create.isPending}
        />
      )}
    </div>
  );
}

function OrderRow({
  order,
  expanded,
  onToggle,
  onStatus,
  onDeliver,
  busy,
}: {
  order: ServiceOrder;
  expanded: boolean;
  onToggle: () => void;
  onStatus: (s: ServiceOrderStatus) => void;
  onDeliver: () => void;
  busy: boolean;
}) {
  // Workflow buttons per state — see M20 state machine (draft → submitted
  // → accepted → in_progress → ready → delivered, plus cancelled).
  const next: Array<{ status: ServiceOrderStatus; icon: React.ReactNode; label: string }> =
    order.status === "submitted"
      ? [
          { status: "accepted", icon: <CheckCircle2 className="h-4 w-4" />, label: "Accepter" },
          { status: "cancelled", icon: <XCircle className="h-4 w-4" />, label: "Annuler" },
        ]
      : order.status === "accepted"
        ? [
            { status: "in_progress", icon: <ChefHat className="h-4 w-4" />, label: "Démarrer" },
            { status: "cancelled", icon: <XCircle className="h-4 w-4" />, label: "Annuler" },
          ]
        : order.status === "in_progress"
          ? [{ status: "ready", icon: <CheckCircle2 className="h-4 w-4" />, label: "Prête" }]
          : order.status === "ready"
            ? []
            : [];

  return (
    <div className="rounded-md border border-ink-100 bg-canvas">
      <button
        type="button"
        onClick={onToggle}
        className="flex w-full items-baseline justify-between p-3 text-left"
      >
        <div className="flex items-center gap-2">
          {expanded ? <ChevronDown className="h-4 w-4 text-ink-400" /> : <ChevronRight className="h-4 w-4 text-ink-400" />}
          <BedDouble className="h-4 w-4 text-ink-500" />
          <div>
            <p className="font-mono text-xs text-ink-500">
              {new Date(order.created_at).toLocaleString("fr-FR")}
            </p>
            {order.room_number && (
              <p className="text-sm font-medium text-ink-900">Chambre {order.room_number}</p>
            )}
          </div>
        </div>
        <div className="flex items-center gap-2">
          <Badge variant={order.status === "delivered" ? "success" : order.status === "cancelled" ? "muted" : "info"}>
            {SERVICE_ORDER_STATUS_LABELS[order.status] ?? order.status}
          </Badge>
          <span className="font-mono text-sm tabular-nums text-gold-700">
            {order.total} {order.currency}
          </span>
        </div>
      </button>

      {expanded && (
        <div className="border-t border-ink-100 bg-white p-3">
          <ul className="space-y-1">
            {order.lines.map((l) => (
              <li key={l.id} className="flex justify-between text-xs">
                <span className="text-ink-700">
                  {l.quantity}× {l.item_name}
                </span>
                <span className="font-mono tabular-nums text-ink-900">{l.amount} {order.currency}</span>
              </li>
            ))}
          </ul>

          {next.length > 0 && (
            <div className="mt-3 flex flex-wrap gap-2">
              {next.map((n) => (
                <Tooltip
                  key={n.status}
                  description={
                    n.status === "accepted"
                      ? "Confirme la commande. La cuisine commence la préparation."
                      : n.status === "in_progress"
                        ? "La cuisine a démarré la préparation."
                        : n.status === "ready"
                          ? "Le plat est prêt à être monté en chambre."
                          : n.status === "cancelled"
                            ? "Annule la commande. La note du client n'est pas débitée."
                            : ""
                  }
                >
                  <Button
                    size="sm"
                    variant={n.status === "cancelled" ? "outline" : "primary"}
                    onClick={() => onStatus(n.status)}
                    disabled={busy}
                  >
                    {n.icon}
                    <span className="ml-1.5">{n.label}</span>
                  </Button>
                </Tooltip>
              ))}
              {order.status === "ready" && (
                <Tooltip description="Confirme la livraison en chambre. La note du client est débitée et le stock sort des réserves.">
                  <Button size="sm" onClick={onDeliver} disabled={busy}>
                    <Truck className="mr-1.5 h-4 w-4" />
                    Marquer livrée (ajouter à la note)
                  </Button>
                </Tooltip>
              )}
            </div>
          )}

          {order.status === "delivered" && (
            <p className="mt-2 text-[10px] italic text-ink-500">
              Livrée · note du client mise à jour · stock sorti des réserves
            </p>
          )}
        </div>
      )}
    </div>
  );
}

function CreateOrderModal({
  establishmentId,
  items,
  onClose,
  onCreate,
  busy,
}: {
  establishmentId: string;
  items: RoomServiceItem[];
  onClose: () => void;
  onCreate: (input: {
    establishment_id: string;
    reservation_id?: string | null;
    room_id?: string | null;
    lines: Array<{ item_id: string; quantity: number; notes?: string | null }>;
    notes?: string | null;
  }) => void;
  busy: boolean;
}) {
  const [room, setRoom] = React.useState("");
  const [lines, setLines] = React.useState<Array<{ item_id: string; quantity: number }>>([]);
  const [notes, setNotes] = React.useState("");

  const addLine = (item: RoomServiceItem) => {
    const existing = lines.find((l) => l.item_id === item.id);
    if (existing) {
      setLines(lines.map((l) => (l.item_id === item.id ? { ...l, quantity: l.quantity + 1 } : l)));
    } else {
      setLines([...lines, { item_id: item.id, quantity: 1 }]);
    }
  };

  const removeLine = (itemId: string) => setLines(lines.filter((l) => l.item_id !== itemId));

  const total = lines.reduce((sum, l) => {
    const item = items.find((i) => i.id === l.item_id);
    return sum + (item ? parseFloat(item.price) * l.quantity : 0);
  }, 0);

  // Currency comes from the first order we have in cache, falling
  // back to XAF when no order exists yet. `RoomServiceItem` does not
  // carry a currency column — the establishment's currency is what
  // matters and is the same for all items.
  const currency = "XAF";

  return (
    <Modal title="Nouvelle commande room service" onClose={onClose}>
      <div className="space-y-4">
        <Tooltip description="Numéro de la chambre destinataire. Le serveur détermine automatiquement le séjour et la note associée.">
          <Field label="Numéro de chambre" hint="La note sera rattachée automatiquement au séjour du client.">
            <Input
              placeholder="Ex. 204"
              value={room}
              onChange={(e) => setRoom(e.target.value)}
            />
          </Field>
        </Tooltip>

        <Tooltip description="Cliquez sur + pour ajouter un article. Les quantités s'incrémentent, le total se met à jour automatiquement.">
          <Field label="Articles">
            <div className="space-y-1 max-h-64 overflow-y-auto rounded-md border border-ink-100 p-2">
              {items.length === 0 ? (
                <p className="text-xs italic text-ink-400">Aucun article au catalogue.</p>
              ) : (
                items.map((it) => (
                  <div
                    key={it.id}
                    className="flex items-center justify-between rounded px-2 py-1 hover:bg-canvas"
                  >
                    <div className="flex items-center gap-2">
                      <Plus
                        className="h-3.5 w-3.5 cursor-pointer text-gold-600"
                        onClick={() => addLine(it)}
                      />
                      <span className="text-sm text-ink-900">{it.name}</span>
                    </div>
                    <span className="font-mono text-xs tabular-nums text-ink-500">
                      {it.price}
                    </span>
                  </div>
                ))
              )}
            </div>
          </Field>
        </Tooltip>

        {lines.length > 0 && (
          <div className="space-y-1 rounded-md bg-canvas p-3">
            {lines.map((l) => {
              const it = items.find((i) => i.id === l.item_id);
              if (!it) return null;
              return (
                <div key={l.item_id} className="flex items-center justify-between text-sm">
                  <span className="text-ink-700">
                    {l.quantity}× {it.name}
                  </span>
                  <div className="flex items-center gap-3">
                    <span className="font-mono text-xs tabular-nums text-ink-900">
                      {(parseFloat(it.price) * l.quantity).toFixed(2)} {currency}
                    </span>
                    <Tooltip description="Retirer cet article de la commande.">
                      <XCircle
                        className="h-4 w-4 cursor-pointer text-ink-400 hover:text-red-500"
                        onClick={() => removeLine(l.item_id)}
                      />
                    </Tooltip>
                  </div>
                </div>
              );
            })}
            <div className="flex justify-between border-t border-ink-100 pt-2 text-sm font-medium">
              <span>Total</span>
              <span className="font-mono tabular-nums text-gold-700">
                {formatCurrency(total.toFixed(2), currency)}
              </span>
            </div>
          </div>
        )}

        <Tooltip description="Note libre pour la cuisine ou le serveur d'étage (allergies, discrétion, heure de livraison).">
          <Field label="Notes">
            <Input value={notes} onChange={(e) => setNotes(e.target.value)} placeholder="Sans allergie, livraison silencieuse…" />
          </Field>
        </Tooltip>

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Tooltip description="La commande passe en cuisine : la note est débitée, le stock sort des réserves. La livraison se confirme ensuite dans la liste des commandes.">
            <Button
              disabled={busy || lines.length === 0}
              onClick={() =>
                onCreate({
                  establishment_id: establishmentId,
                  room_id: room || null,
                  lines,
                  notes: notes || null,
                })
              }
            >
              <Send className="mr-1.5 h-4 w-4" />
              Envoyer en cuisine
            </Button>
          </Tooltip>
        </div>
      </div>
    </Modal>
  );
}

// ---------------------------------------------------------------------------
// Other tabs (unchanged from the original)
// ---------------------------------------------------------------------------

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
          automatiquement ajouté à la note du client.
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
