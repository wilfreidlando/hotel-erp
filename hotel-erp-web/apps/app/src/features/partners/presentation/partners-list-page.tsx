"use client";

import * as React from "react";
import { Plus, FileText, Pencil } from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  CardTitle,
  CardDescription,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  PageError,
} from "@/presentation/primitives";
import { friendlyApiMessage, useApiError } from "@/presentation/use-api-error";
import { useHasPermission } from "@/application/rbac/usePermission";
import type {
  CommissionMode,
  CreatePartnerContractInput,
  CreatePartnerInput,
  Partner,
  PartnerContract,
  PartnerType,
  RatePlan,
  UpdatePartnerInput,
  UUID,
} from "@hotel-erp/domain-types";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useToast } from "@/presentation/primitives";

/**
 * Module 12 — Partenaires B2B (agences, tours-opérateurs, entreprises
 * clientes) et leurs contrats de conditions négociées.
 *
 * Chantier 14 (23 août 2026) : M12 n'existait pas du tout. Un tarif
 * négocié rattaché ici prime automatiquement sur le tarif public dès
 * qu'une réservation référence ce partenaire (voir
 * CreateReservationAction côté API).
 */

const PARTNER_TYPES: PartnerType[] = ["travel_agency", "tour_operator", "corporate"];
const PARTNER_TYPE_LABELS: Record<PartnerType, string> = {
  travel_agency: "Agence de voyage",
  tour_operator: "Tour-opérateur",
  corporate: "Entreprise cliente",
};

const COMMISSION_MODES: CommissionMode[] = ["deducted", "invoiced"];
const COMMISSION_MODE_LABELS: Record<CommissionMode, string> = {
  deducted: "Déduite (le partenaire reverse net)",
  invoiced: "Facturée (l'hôtel facture la commission)",
};

export function PartnersListPage() {
  const [activeOnly, setActiveOnly] = React.useState(false);
  const [openCreate, setOpenCreate] = React.useState(false);
  const [editing, setEditing] = React.useState<Partner | null>(null);
  const [contractsFor, setContractsFor] = React.useState<Partner | null>(null);

  const { session } = useSessionContext();
  const canManage = useHasPermission("establishment.partner.create");

  const { data, isLoading, error } = useQuery({
    queryKey: ["partners", "list", activeOnly],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.partners.list({ active_only: activeOnly || undefined });
    },
    enabled: !!session,
  });

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 12"
        title="Partenaires"
        description="Agences de voyage, tours-opérateurs et entreprises clientes. Un tarif négocié attaché à un contrat actif prime sur le tarif public dès la réservation."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
            disabled={!canManage}
          >
            Nouveau partenaire
          </Button>
        }
      />
      {!canManage && (
        <p className="text-xs text-ink-400">
          Vous n&apos;avez pas le droit de créer un partenaire. Voyez votre chef de réception ou votre direction commerciale.
        </p>
      )}

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <label className="flex items-center gap-2 text-sm text-ink-700">
            <input
              type="checkbox"
              checked={activeOnly}
              onChange={(e) => setActiveOnly(e.target.checked)}
              className="h-4 w-4 rounded border-ink-300"
            />
            Partenaires actifs uniquement
          </label>
        </CardContent>
      </Card>

      {isLoading && <PageSpinner label="Chargement des partenaires…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error, "le chargement des partenaires")} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          title="Aucun partenaire"
          description="Créez votre première agence, tour-opérateur ou entreprise cliente pour lui rattacher des conditions négociées."
          action={
            canManage ? (
              <Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setOpenCreate(true)}>
                Créer un partenaire
              </Button>
            ) : undefined
          }
        />
      )}

      {!isLoading && items.length > 0 && (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
          {items.map((p) => (
            <PartnerCard
              key={p.id}
              partner={p}
              onEdit={() => setEditing(p)}
              onContracts={() => setContractsFor(p)}
            />
          ))}
        </div>
      )}

      {openCreate && <PartnerSheet onClose={() => setOpenCreate(false)} />}
      {editing && <PartnerSheet initial={editing} onClose={() => setEditing(null)} />}
      {contractsFor && (
        <ContractsSheet partner={contractsFor} onClose={() => setContractsFor(null)} />
      )}
    </div>
  );
}

function PartnerCard({
  partner,
  onEdit,
  onContracts,
}: {
  partner: Partner;
  onEdit: () => void;
  onContracts: () => void;
}) {
  const activeContracts = (partner.contracts ?? []).filter((c) => c.is_active).length;
  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-start justify-between gap-3">
          <div>
            <CardTitle>{partner.name}</CardTitle>
            <CardDescription>{PARTNER_TYPE_LABELS[partner.type]}</CardDescription>
          </div>
          <Badge variant={partner.is_active ? "success" : "muted"}>
            {partner.is_active ? "Actif" : "Inactif"}
          </Badge>
        </div>
        <dl className="mt-5 grid grid-cols-2 gap-3 text-xs">
          <Meta label="Contact" value={partner.contact_name ?? "Non renseigné"} />
          <Meta label="Téléphone" value={partner.phone ?? "Non renseigné"} />
          <Meta label="Contrats" value={String(partner.contracts?.length ?? 0)} />
          <Meta label="dont actifs" value={String(activeContracts)} />
        </dl>
        <div className="mt-5 flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<FileText className="h-3 w-3" />}
            onClick={onContracts}
          >
            Contrats
          </Button>
          <Button variant="outline" size="sm" leftIcon={<Pencil className="h-3 w-3" />} onClick={onEdit}>
            Modifier
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

function Meta({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <dt className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">{label}</dt>
      <dd className="mt-0.5 text-sm text-ink-900">{value}</dd>
    </div>
  );
}

function PartnerSheet({ initial, onClose }: { initial?: Partner; onClose: () => void }) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { showError } = useApiError();

  const createMut = useMutation<Partner, ApiError, CreatePartnerInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.partners.create(input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["partners"] });
      toast.success("Partenaire créé.");
      onClose();
    },
    onError: (err) => showError(err, "la création du partenaire"),
  });

  const updateMut = useMutation<Partner, ApiError, { id: UUID; input: UpdatePartnerInput }>({
    mutationFn: async ({ id, input }) => {
      const client = createApiClient({ session });
      const res = await client.partners.update(id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["partners"] });
      toast.success("Partenaire mis à jour.");
      onClose();
    },
    onError: (err) => showError(err, "la mise à jour du partenaire"),
  });

  const [type, setType] = React.useState<PartnerType>(initial?.type ?? "corporate");
  const [name, setName] = React.useState(initial?.name ?? "");
  const [legalName, setLegalName] = React.useState(initial?.legal_name ?? "");
  const [taxId, setTaxId] = React.useState(initial?.tax_id ?? "");
  const [contactName, setContactName] = React.useState(initial?.contact_name ?? "");
  const [email, setEmail] = React.useState(initial?.email ?? "");
  const [phone, setPhone] = React.useState(initial?.phone ?? "");
  const [address, setAddress] = React.useState(initial?.address ?? "");
  const [isActive, setIsActive] = React.useState(initial?.is_active ?? true);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const base = {
      type,
      name: name.trim(),
      legal_name: legalName.trim() || null,
      tax_id: taxId.trim() || null,
      contact_name: contactName.trim() || null,
      email: email.trim() || null,
      phone: phone.trim() || null,
      address: address.trim() || null,
      is_active: isActive,
    };
    if (initial) {
      updateMut.mutate({ id: initial.id, input: base });
    } else {
      createMut.mutate(base);
    }
  };

  return (
    <Modal
      size="lg"
      open
      onClose={onClose}
      title={initial ? `Modifier ${initial.name}` : "Nouveau partenaire"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type" required>
            <Select value={type} onChange={(e) => setType(e.target.value as PartnerType)}>
              {PARTNER_TYPES.map((t) => (
                <option key={t} value={t}>
                  {PARTNER_TYPE_LABELS[t]}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Nom commercial" required>
            <Input value={name} onChange={(e) => setName(e.target.value)} placeholder="Agence Sunshine Voyages" />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Raison sociale" optional>
            <Input value={legalName} onChange={(e) => setLegalName(e.target.value)} />
          </Field>
          <Field label="Identifiant fiscal" optional>
            <Input value={taxId} onChange={(e) => setTaxId(e.target.value)} />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Contact" optional>
            <Input value={contactName} onChange={(e) => setContactName(e.target.value)} />
          </Field>
          <Field label="Téléphone" optional>
            <Input value={phone} onChange={(e) => setPhone(e.target.value)} />
          </Field>
        </div>
        <Field label="Courriel" optional>
          <Input type="email" value={email} onChange={(e) => setEmail(e.target.value)} />
        </Field>
        <Field label="Adresse" optional>
          <Input value={address} onChange={(e) => setAddress(e.target.value)} />
        </Field>
        <label className="flex items-center gap-2 text-sm text-ink-700">
          <input
            type="checkbox"
            checked={isActive}
            onChange={(e) => setIsActive(e.target.checked)}
            className="h-4 w-4 rounded border-ink-300"
          />
          Partenaire actif
        </label>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={createMut.isPending || updateMut.isPending}>
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function ContractsSheet({ partner, onClose }: { partner: Partner; onClose: () => void }) {
  const { session } = useSessionContext();
  const [openCreate, setOpenCreate] = React.useState(false);
  const canManage = useHasPermission("establishment.partner_contract.create");

  const { data, isLoading, error } = useQuery({
    queryKey: ["partners", partner.id, "contracts"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.partners.listContracts(partner.id);
      return res.data;
    },
    enabled: !!session,
  });

  const contracts = data ?? [];

  return (
    <Modal size="lg" open onClose={onClose} title={`Contrats — ${partner.name}`}>
      <div className="flex flex-col gap-4 px-6 pb-8 pt-6">
        {isLoading && <PageSpinner label="Chargement des contrats…" />}
        {error && (
          <PageError kind="load" description={friendlyApiMessage(error, "le chargement des contrats")} />
        )}
        {!isLoading && !error && contracts.length === 0 && (
          <p className="text-sm italic text-ink-400">
            Aucun contrat. Sans contrat actif, ce partenaire est facturé au tarif public.
          </p>
        )}
        {contracts.map((c) => (
          <ContractRow key={c.id} contract={c} />
        ))}
        {canManage ? (
          <Button
            type="button"
            variant="outline"
            leftIcon={<Plus className="h-3.5 w-3.5" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouveau contrat
          </Button>
        ) : (
          <p className="text-xs text-ink-400">
            Vous n&apos;avez pas le droit de négocier un contrat. Voyez votre revenue manager ou votre direction commerciale.
          </p>
        )}
      </div>
      {openCreate && (
        <ContractSheet partnerId={partner.id} onClose={() => setOpenCreate(false)} />
      )}
    </Modal>
  );
}

function ContractRow({ contract }: { contract: PartnerContract }) {
  return (
    <Card>
      <CardContent className="flex items-center justify-between gap-4 p-4">
        <div>
          <p className="text-sm font-medium text-ink-900">
            {contract.reference || "Sans référence"} — {contract.rate_plan?.name ?? "Tarif non rattaché"}
          </p>
          <p className="text-xs text-ink-500">
            Du {contract.valid_from} au {contract.valid_until}
            {contract.commission_mode
              ? ` · Commission ${COMMISSION_MODE_LABELS[contract.commission_mode]}${
                  contract.commission_rate ? ` (${contract.commission_rate}%)` : ""
                }`
              : ""}
          </p>
        </div>
        <Badge variant={contract.is_active ? "success" : "muted"}>
          {contract.is_active ? "Actif" : "Inactif"}
        </Badge>
      </CardContent>
    </Card>
  );
}

function ContractSheet({ partnerId, onClose }: { partnerId: UUID; onClose: () => void }) {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { showError } = useApiError();

  const { data: ratePlansData } = useQuery({
    queryKey: ["rate-plans", "list", "for-partner-contract"],
    queryFn: async () => {
      const client = createApiClient({ session });
      return client.ratePlans.list();
    },
    enabled: !!session,
  });
  const ratePlans: RatePlan[] = ratePlansData?.data ?? [];

  const createMut = useMutation<PartnerContract, ApiError, CreatePartnerContractInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session });
      const res = await client.partners.createContract(partnerId, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["partners", partnerId, "contracts"] });
      qc.invalidateQueries({ queryKey: ["partners"] });
      toast.success("Contrat créé.");
      onClose();
    },
    onError: (err) => showError(err, "la création du contrat"),
  });

  const [ratePlanId, setRatePlanId] = React.useState<string>("");
  const [reference, setReference] = React.useState("");
  const [commissionMode, setCommissionMode] = React.useState<CommissionMode | "">("");
  const [commissionRate, setCommissionRate] = React.useState<string>("");
  const [validFrom, setValidFrom] = React.useState<string>(new Date().toISOString().slice(0, 10));
  const [validUntil, setValidUntil] = React.useState<string>("");
  const [notes, setNotes] = React.useState("");

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    createMut.mutate({
      rate_plan_id: ratePlanId || null,
      reference: reference.trim() || null,
      commission_mode: commissionMode || null,
      commission_rate: commissionRate ? Number(commissionRate) : null,
      valid_from: validFrom,
      valid_until: validUntil,
      is_active: true,
      notes: notes.trim() || null,
    });
  };

  return (
    <Modal size="lg" open onClose={onClose} title="Nouveau contrat">
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Tarif négocié" optional>
          <Select value={ratePlanId} onChange={(e) => setRatePlanId(e.target.value)}>
            <option value="">Aucun tarif rattaché</option>
            {ratePlans.map((rp) => (
              <option key={rp.id} value={rp.id}>
                {rp.name} ({rp.type})
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Référence" optional>
          <Input value={reference} onChange={(e) => setReference(e.target.value)} placeholder="CTR-2026-001" />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Mode de commission" optional>
            <Select
              value={commissionMode}
              onChange={(e) => setCommissionMode(e.target.value as CommissionMode | "")}
            >
              <option value="">Non renseigné</option>
              {COMMISSION_MODES.map((m) => (
                <option key={m} value={m}>
                  {COMMISSION_MODE_LABELS[m]}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Taux de commission (%)" optional>
            <Input
              type="number"
              min={0}
              max={100}
              step="0.01"
              value={commissionRate}
              onChange={(e) => setCommissionRate(e.target.value)}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Valide du" required>
            <Input type="date" value={validFrom} onChange={(e) => setValidFrom(e.target.value)} />
          </Field>
          <Field label="Valide jusqu'au" required>
            <Input type="date" value={validUntil} onChange={(e) => setValidUntil(e.target.value)} />
          </Field>
        </div>
        <Field label="Notes" optional>
          <Input value={notes} onChange={(e) => setNotes(e.target.value)} />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={createMut.isPending}>
            Créer
          </Button>
        </div>
      </form>
    </Modal>
  );
}
