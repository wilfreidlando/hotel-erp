"use client";

/**
 * Guest detail screen (back-office) — Sprint C5 hookup.
 *
 * Renders the guest's profile + preferences + loyalty side-by-side.
 * Sprint C6 will replace the preferences list with an inferred-vs-
 * declared editor (M25).
 */
import * as React from "react";
import { useParams } from "next/navigation";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useEstablishmentId } from "@hotel-erp/state";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, Input, Select, DataTable, PageSpinner, PageError,
  ConfirmDialog, Alert, useToast, EmptyState,
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  Heart, Trash2, Plus, Award, ShieldAlert, ShieldOff, IdCard, Eye,
} from "lucide-react";
import type {
  GuestPreferenceDTO,
  LoyaltyProfileDTO,
  LoyaltyTierDTO,
  PreferenceOrigin,
} from "@hotel-erp/api-client/modules/guest-preferences-loyalty";
import type { GuestDTO } from "@hotel-erp/api-client/modules/guests";
import { useDocumentsForOwner } from "@/features/documents/hooks";
import { IdentityDocumentUpload } from "@/features/documents/presentation/identity-document-upload";
import { IdentityDocumentViewer } from "@/features/documents/presentation/identity-document-viewer";

/**
 * Chantier 24 — M24-É10/É16/É19 : catégories alignées sur
 * `GuestPreference::CATEGORY_*` (backend), source unique — ne pas
 * dupliquer depuis `guest.schema.ts`, dont la liste diverge et n'est
 * consommée par aucun écran réel.
 */
const PREFERENCE_CATEGORIES = [
  "PILLOW", "BEDDING", "ROOM_TEMPERATURE", "SMOKING", "DIETARY",
  "ACCESSIBILITY", "FLOOR", "TRANSPORT", "COMMUNICATION", "OTHER",
] as const;

const TIER_VARIANT: Record<LoyaltyTierDTO["code"], "info" | "warning" | "success" | "gold" | "danger"> = {
  BRONZE: "info",
  SILVER: "info",
  GOLD: "gold",
  PLATINUM: "success",
  DIAMOND: "success",
};

const TIER_LABEL: Record<LoyaltyTierDTO["code"], string> = {
  BRONZE: "Bronze",
  SILVER: "Silver",
  GOLD: "Gold",
  PLATINUM: "Platinum",
  DIAMOND: "Diamond",
};

export default function GuestDetailPage() {
  const params = useParams<{ id: string }>();
  const guestId = params?.id ?? "";
  const { session } = useSessionContext();
  const establishmentId = useEstablishmentId();
  const qc = useQueryClient();
  const toast = useToast();

  // Chantier 6 (23 août 2026) — M39/M14 : pièces d'identité du client.
  const identityDocs = useDocumentsForOwner("guest", guestId);
  const [uploadOpen, setUploadOpen] = React.useState(false);
  const [viewerDoc, setViewerDoc] = React.useState<{ id: string; versionId?: string; label: string } | null>(null);

  const guest = useQuery({
    queryKey: ["guest", guestId],
    enabled: !!session && !!guestId,
    queryFn: async (): Promise<GuestDTO | null> => {
      if (!session) return null;
      const client = createApiClient({ session });
      const res = await client.guests.show(guestId);
      return res.data;
    },
  });

  const prefs = useQuery({
    queryKey: ["guest-preferences", guestId],
    enabled: !!session && !!guestId,
    queryFn: async (): Promise<GuestPreferenceDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.guestPreferencesLoyalty.listPreferences(guestId);
      return res.data ?? [];
    },
  });

  const loyalty = useQuery({
    queryKey: ["guest-loyalty", guestId],
    enabled: !!session && !!guestId,
    queryFn: async (): Promise<LoyaltyProfileDTO | null> => {
      if (!session) return null;
      const client = createApiClient({ session });
      const res = await client.guestPreferencesLoyalty.loyaltyProfile(guestId);
      return res.data;
    },
  });

  const [blacklistDialog, setBlacklistDialog] = React.useState<"blacklist" | "lift" | null>(null);
  const [blacklistReason, setBlacklistReason] = React.useState("");

  // Bug réel corrigé (Chantier 27) : `GuestResource` (backend) n'a
  // jamais renvoyé de champ `blacklists` (tableau brut) — seuls les
  // champs dérivés `is_blacklisted`/`blacklist_reason`/`blacklist_since`
  // existent dans la réponse réelle. `guest.data?.blacklists.find(...)`
  // plantait donc systématiquement (`blacklists` toujours `undefined`),
  // à chaque ouverture de cette page — jamais détecté faute d'un lien
  // menant vers elle avant la liste des clients (Chantier 27).
  const isBlacklisted = guest.data?.is_blacklisted ?? false;
  const blacklistReasonText = guest.data?.blacklist_reason ?? null;

  const blacklistGuest = useMutation({
    mutationFn: async (reason: string) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.guests.blacklist(guestId, reason);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["guest", guestId] });
      toast.success("Client signalé en liste noire de l'établissement.");
      setBlacklistDialog(null);
      setBlacklistReason("");
    },
    onError: (err: Error) => toast.error(friendlyApiMessage(err, "le signalement du client")),
  });

  const liftBlacklist = useMutation({
    mutationFn: async (reason: string) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.guests.liftBlacklist(guestId, reason);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["guest", guestId] });
      toast.success("Client réhabilité — retiré de la liste noire.");
      setBlacklistDialog(null);
      setBlacklistReason("");
    },
    onError: (err: Error) => toast.error(friendlyApiMessage(err, "la levée de la liste noire")),
  });

  const upsertPref = useMutation({
    mutationFn: async (input: { category: string; key: string; value: string; origin?: PreferenceOrigin }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.guestPreferencesLoyalty.upsertPreference(guestId, input);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["guest-preferences", guestId] });
      toast.success("Préférence enregistrée.");
    },
    onError: (err: Error) => toast.error(friendlyApiMessage(err, "l'enregistrement de la préférence")),
  });

  const deletePref = useMutation({
    mutationFn: async (key: string) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.guestPreferencesLoyalty.deletePreference(guestId, key);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["guest-preferences", guestId] });
      toast.success("Préférence supprimée.");
    },
  });

  const redeemPoints = useMutation({
    mutationFn: async (input: { points: number; reason: string }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.guestPreferencesLoyalty.redeem({
        guest_id: guestId,
        points: input.points,
        reason: input.reason,
      });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["guest-loyalty", guestId] });
      toast.success("Points échangés.");
    },
  });

  if (guest.isLoading || prefs.isLoading || loyalty.isLoading) {
    return <PageSpinner label="Chargement du profil client…" />;
  }

  if (guest.isError || !guest.data) {
    return (
      <PageError
        kind="load"
        title="Nous n'avons pas pu charger cette fiche client"
        description="Le service n'a pas répondu. Réessayez dans quelques instants."
        onRetry={() => guest.refetch()}
      />
    );
  }

  const guestName = `${guest.data.first_name} ${guest.data.last_name}`.trim();

  return (
    <div className="space-y-6">
      <PageHeader
        title={guestName || "Client sans nom renseigné"}
        description={guest.data.email ?? guest.data.phone ?? "Aucune coordonnée renseignée"}
        actions={
          isBlacklisted ? (
            <>
              <Badge variant="danger">
                <ShieldAlert className="mr-1 h-3 w-3" /> Client en liste noire
              </Badge>
              <Button variant="outline" size="sm" onClick={() => setBlacklistDialog("lift")}>
                <ShieldOff className="mr-1 h-3.5 w-3.5" /> Réhabiliter le client
              </Button>
            </>
          ) : (
            <Button variant="outline" size="sm" onClick={() => setBlacklistDialog("blacklist")}>
              <ShieldAlert className="mr-1 h-3.5 w-3.5" /> Signaler en liste noire
            </Button>
          )
        }
      />

      <ConfirmDialog
        open={blacklistDialog !== null}
        title={
          blacklistDialog === "lift"
            ? `Réhabiliter ${guestName} ?`
            : `Signaler ${guestName} en liste noire ?`
        }
        description={
          <div className="space-y-2">
            <p>
              {blacklistDialog === "lift"
                ? "Le client pourra de nouveau être réservé sans dérogation managériale. L'historique du signalement reste consultable."
                : "Toute nouvelle réservation pour ce client exigera une dérogation managériale tracée, dans cet établissement uniquement."}
            </p>
            <Input
              placeholder="Motif (obligatoire)"
              value={blacklistReason}
              onChange={(e) => setBlacklistReason(e.target.value)}
            />
          </div>
        }
        confirmLabel={blacklistDialog === "lift" ? "Réhabiliter le client" : "Signaler en liste noire"}
        variant={blacklistDialog === "lift" ? "default" : "destructive"}
        loading={blacklistGuest.isPending || liftBlacklist.isPending}
        onConfirm={() => {
          if (!blacklistReason.trim()) return;
          if (blacklistDialog === "lift") liftBlacklist.mutate(blacklistReason);
          else blacklistGuest.mutate(blacklistReason);
        }}
        onClose={() => {
          setBlacklistDialog(null);
          setBlacklistReason("");
        }}
      />

      {isBlacklisted && (
        <Alert
          tone="danger"
          title="Client en liste noire de cet établissement"
          description={`Motif : ${blacklistReasonText ?? "non renseigné"}`}
        />
      )}

      {/* ─── Loyalty ─── */}
      {loyalty.isError && (
        <PageError
          kind="load"
          title="Nous n'avons pas pu charger le programme de fidélité de ce client"
          onRetry={() => loyalty.refetch()}
        />
      )}
      {loyalty.data && (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Award className="h-4 w-4 text-gold-600" />
              Programme de fidélité
            </CardTitle>
            <CardDescription>
              {loyalty.data.program?.name ?? "Aucun programme configuré"}
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
              <Stat
                label="Solde"
                value={loyalty.data.points_balance}
                accent="gold"
              />
              <Stat
                label="Tier"
                value={TIER_LABEL[loyalty.data.tier]}
                accent={TIER_VARIANT[loyalty.data.tier]}
              />
              <Stat
                label="Taux"
                value={
                  loyalty.data.program
                    ? `${loyalty.data.program.points_per_euro} pts/€`
                    : "—"
                }
              />
            </div>

            {loyalty.data.program && loyalty.data.points_balance > 0 && (
              <div className="mt-6 rounded-md border border-ink-100 bg-canvas-subtle/30 p-4">
                <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
                  Échanger des points
                </p>
                <RedeemForm
                  onSubmit={(points, reason) =>
                    redeemPoints.mutate({ points, reason })
                  }
                  pending={redeemPoints.isPending}
                />
              </div>
            )}
          </CardContent>
        </Card>
      )}

      {/* ─── Preferences ─── */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Heart className="h-4 w-4 text-ruby-600" />
            Préférences
          </CardTitle>
          <CardDescription>
            Déclarées par le client (DECLARED) ou déduites de l'historique (OBSERVED / INFERRED).
          </CardDescription>
        </CardHeader>
        <CardContent>
          {prefs.isError ? (
            <PageError
              kind="load"
              title="Nous n'avons pas pu charger les préférences de ce client"
              onRetry={() => prefs.refetch()}
            />
          ) : (
            <UpsertForm
              onSubmit={(input) => upsertPref.mutate(input)}
              pending={upsertPref.isPending}
            />
          )}
          {prefs.data && prefs.data.length > 0 && (
            <DataTable
              className="mt-4"
              rowKey={(p) => p.id}
              columns={[
                {
                  key: "category",
                  header: "Catégorie",
                  cell: (p) => <Badge>{p.category}</Badge>,
                },
                {
                  key: "key",
                  header: "Clé",
                  cell: (p) => <code className="font-mono text-xs">{p.key}</code>,
                },
                {
                  key: "value",
                  header: "Valeur",
                  cell: (p) => <span className="text-sm">{p.value}</span>,
                },
                {
                  key: "origin",
                  header: "Origine",
                  cell: (p) => (
                    <Badge variant={p.origin === "DECLARED" ? "success" : "muted"}>
                      {p.origin}
                    </Badge>
                  ),
                },
                {
                  key: "actions",
                  header: "",
                  align: "right",
                  cell: (p) => (
                    <Button
                      variant="ghost"
                      size="sm"
                      onClick={() => deletePref.mutate(p.key)}
                    >
                      <Trash2 className="h-4 w-4" />
                    </Button>
                  ),
                },
              ]}
              rows={prefs.data}
            />
          )}
        </CardContent>
      </Card>

      {/* ─── Pièces d'identité (M39/M14, Chantier 6) ─── */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <IdCard className="h-4 w-4 text-ink-600" />
            Pièces d'identité
          </CardTitle>
          <CardDescription>
            Scans déposés pour ce client — consultation journalisée, motif obligatoire.
          </CardDescription>
        </CardHeader>
        <CardContent>
          {identityDocs.isError ? (
            <PageError
              kind="load"
              title="Nous n'avons pas pu charger les pièces d'identité de ce client"
              onRetry={() => identityDocs.refetch()}
            />
          ) : (
            <>
              <Button
                variant="outline"
                size="sm"
                onClick={() => setUploadOpen(true)}
                disabled={!establishmentId}
              >
                <Plus className="mr-1 h-3.5 w-3.5" />
                Ajouter une pièce d'identité
              </Button>

              {identityDocs.data && identityDocs.data.length === 0 && (
                <EmptyState
                  className="mt-4"
                  icon={<IdCard className="h-6 w-6" />}
                  title="Aucune pièce déposée"
                  description="Aucun document d'identité n'a encore été enregistré pour ce client."
                />
              )}

              {identityDocs.data && identityDocs.data.length > 0 && (
                <ul className="mt-4 divide-y divide-ink-100">
                  {identityDocs.data.map((doc) => (
                    <li
                      key={doc.id}
                      className="flex items-center justify-between gap-3 py-3"
                    >
                      <div className="min-w-0">
                        <p className="truncate text-sm font-medium text-ink-900">{doc.title}</p>
                        <p className="text-xs text-ink-500">
                          {doc.category?.label_fr ?? "Pièce d'identité"}
                          {doc.current_version && ` · ${(doc.current_version.size_bytes / 1024).toFixed(0)} Ko`}
                        </p>
                      </div>
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                          setViewerDoc({
                            id: doc.id,
                            versionId: doc.current_version?.id,
                            label: doc.title,
                          })
                        }
                      >
                        <Eye className="mr-1 h-3.5 w-3.5" />
                        Consulter
                      </Button>
                    </li>
                  ))}
                </ul>
              )}
            </>
          )}
        </CardContent>
      </Card>

      {establishmentId && uploadOpen && (
        <IdentityDocumentUpload
          open={uploadOpen}
          onClose={() => setUploadOpen(false)}
          establishmentId={establishmentId}
          ownerType="guest"
          ownerId={guestId}
          defaultTitle={`Pièce d'identité — ${guestName || "client"}`}
          onUploaded={() => identityDocs.refetch()}
        />
      )}

      {viewerDoc && (
        <IdentityDocumentViewer
          open={viewerDoc !== null}
          onClose={() => setViewerDoc(null)}
          documentId={viewerDoc.id}
          versionId={viewerDoc.versionId}
          label={viewerDoc.label}
        />
      )}
    </div>
  );
}

function Stat({
  label,
  value,
  accent,
}: {
  label: string;
  value: string | number;
  accent?: "gold" | "info" | "warning" | "success" | "danger";
}) {
  return (
    <div>
      <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
        {label}
      </p>
      <p
        className={`mt-1 font-display text-xl ${
          accent === "gold"
            ? "text-gold-700"
            : accent === "danger"
              ? "text-ruby-700"
              : accent === "warning"
                ? "text-amber-700"
                : accent === "info"
                  ? "text-sky-700"
                  : accent === "success"
                    ? "text-emerald-700"
                    : "text-ink-900"
        }`}
      >
        {value}
      </p>
    </div>
  );
}

function UpsertForm({
  onSubmit,
  pending,
}: {
  onSubmit: (input: { category: string; key: string; value: string; origin: PreferenceOrigin }) => void;
  pending: boolean;
}) {
  const [category, setCategory] = React.useState<string>("DIETARY");
  const [key, setKey] = React.useState("");
  const [value, setValue] = React.useState("");
  const [origin, setOrigin] = React.useState<PreferenceOrigin>("DECLARED");

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        if (key && value) onSubmit({ category, key, value, origin });
      }}
      className="grid grid-cols-1 gap-3 sm:grid-cols-4"
    >
      <Select value={category} onChange={(e) => setCategory(e.target.value)} className="w-full">
        {PREFERENCE_CATEGORIES.map((c) => (
          <option key={c} value={c}>{c}</option>
        ))}
      </Select>
      <Input
        placeholder="Clé (ex. PILLOW_TYPE)"
        value={key}
        onChange={(e) => setKey(e.target.value)}
      />
      <Input
        placeholder="Valeur (ex. firm)"
        value={value}
        onChange={(e) => setValue(e.target.value)}
      />
      <Select
        value={origin}
        onChange={(e) => setOrigin(e.target.value as PreferenceOrigin)}
        className="w-full"
      >
        <option value="DECLARED">DECLARED</option>
        <option value="OBSERVED">OBSERVED</option>
        <option value="INFERRED">INFERRED</option>
      </Select>
      <Button
        type="submit"
        variant="primary"
        size="sm"
        isLoading={pending}
        disabled={!key || !value}
        className="sm:col-span-4 sm:w-fit"
      >
        <Plus className="mr-1 h-3.5 w-3.5" />
        Enregistrer la préférence
      </Button>
    </form>
  );
}

function RedeemForm({
  onSubmit,
  pending,
}: {
  onSubmit: (points: number, reason: string) => void;
  pending: boolean;
}) {
  const [points, setPoints] = React.useState<number>(100);
  const [reason, setReason] = React.useState<string>("Discount on next stay");

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        if (points > 0) onSubmit(points, reason);
      }}
      className="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3"
    >
      <Input
        type="number"
        min={1}
        value={points}
        onChange={(e) => setPoints(Number(e.target.value))}
      />
      <Input value={reason} onChange={(e) => setReason(e.target.value)} />
      <Button
        type="submit"
        variant="outline"
        size="sm"
        isLoading={pending}
        disabled={points < 1}
      >
        Échanger
      </Button>
    </form>
  );
}