"use client";

import * as React from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { useSessionContext } from "@/application/session/session-provider";
import { useMutation, useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardContent, PageHeader, Breadcrumbs, Button, Input,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { UtensilsCrossed, ArrowRight } from "lucide-react";
import { useToast } from "@/presentation/primitives";

const VALID_CHANNELS = ["DIRECT", "ROOM_CHARGE", "WALK_IN"] as const;
type Channel = typeof VALID_CHANNELS[number];

const CHANNEL_LABELS: Record<Channel, string> = {
  DIRECT: "Sur place",
  ROOM_CHARGE: "Folio chambre",
  WALK_IN: "Comptoir",
};

export function NewSalePage() {
  const router = useRouter();
  const { session } = useSessionContext();
  const params = useSearchParams();
  const toast = useToast();

  const tableId = params.get("table");
  const channelFromUrl = (params.get("channel") ?? "DIRECT") as Channel;
  const initialChannel: Channel = VALID_CHANNELS.includes(channelFromUrl)
    ? channelFromUrl
    : "DIRECT";

  const [covers, setCovers] = React.useState(2);
  const [guestName, setGuestName] = React.useState("");
  const [channel, setChannel] = React.useState<Channel>(initialChannel);

  const tableInfo = useQuery({
    queryKey: ["pos-table", tableId, session?.establishmentId],
    enabled: !!tableId && !!session,
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.pos.listTables({ establishment_id: session!.establishmentId! });
      return res.data?.find((t) => t.id === tableId) ?? null;
    },
  });
  const tableName = tableInfo.data
    ? `${tableInfo.data.section ? `${tableInfo.data.section} — ` : ""}Table ${tableInfo.data.number} (${tableInfo.data.seats} places)`
    : null;

  const open = useMutation({
    mutationFn: async () => {
      if (!session?.establishmentId) {
        throw new Error("Aucun établissement actif.");
      }
      const client = createApiClient({ session });
      const res = await client.pos.openSale({
        establishment_id: session.establishmentId,
        table_id: tableId,
        covers,
        guest_name: guestName || null,
        channel,
      });
      return res.data;
    },
    onSuccess: (data) => {
      toast.success(`Vente ${data.number} ouverte.`);
      router.push(`/pos/sale/${data.id}`);
    },
    onError: (e: Error) => toast.error(friendlyApiMessage(e, "l'ouverture de la vente")),
  });

  return (
    <main className="mx-auto max-w-xl p-6 lg:p-8">
      <Breadcrumbs
        items={[
          { label: "Point de vente", href: "/pos" },
          { label: "Nouvelle vente" },
        ]}
        className="mb-3"
      />

      <header className="mb-6 flex items-center gap-4">
        <BrandMark size="md" />
        <div>
          <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
            Ouverture de vente
          </p>
          <h1 className="font-display text-2xl text-ink-900">Démarrer une vente</h1>
        </div>
      </header>

      <Card>
        <CardContent>
          <div className="space-y-5">
            {tableName && (
              <div className="rounded-md bg-canvas-subtle p-3 text-sm text-ink-700">
                Table assignée : <strong>{tableName}</strong>
              </div>
            )}

            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">
                Nombre de couverts
              </label>
              <Input
                type="number"
                min="1"
                value={covers}
                onChange={(e) => setCovers(Number(e.target.value))}
              />
            </div>

            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">
                Nom du client <span className="text-ink-400">(optionnel)</span>
              </label>
              <Input
                value={guestName}
                onChange={(e) => setGuestName(e.target.value)}
                placeholder="ex: M. Dupont"
              />
            </div>

            <div>
              <label className="mb-2 block text-sm font-medium text-ink-700">
                Canal d'encaissement
              </label>
              <div className="grid grid-cols-3 gap-2">
                {VALID_CHANNELS.map((ch) => (
                  <button
                    key={ch}
                    type="button"
                    onClick={() => setChannel(ch)}
                    className={`rounded-md border px-3 py-2 text-sm font-medium ${
                      channel === ch
                        ? "border-gold-500 bg-gold-50 text-ink-900"
                        : "border-ink-200 text-ink-700 hover:border-ink-300"
                    }`}
                  >
                    {CHANNEL_LABELS[ch]}
                  </button>
                ))}
              </div>
              <p className="mt-1 text-xs text-ink-500">
                {channel === "DIRECT" && "Le client paie à table."}
                {channel === "ROOM_CHARGE" && "Le montant sera imputé sur le folio de la chambre."}
                {channel === "WALK_IN" && "Vente comptoir sans table attribuée."}
              </p>
            </div>

            <Button
              onClick={() => open.mutate()}
              disabled={open.isPending || !session}
              className="w-full"
            >
              <UtensilsCrossed className="mr-2 h-4 w-4" />
              Démarrer la vente
              <ArrowRight className="ml-2 h-4 w-4" />
            </Button>
          </div>
        </CardContent>
      </Card>
    </main>
  );
}
