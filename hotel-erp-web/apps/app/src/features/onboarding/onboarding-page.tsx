"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useMutation, useQuery } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { ArrowRight, ArrowLeft, BedDouble, Check, CheckCircle2, Hotel as HotelIcon, Mail, Plus, Sparkles, Tag, Users as UsersIcon, Wrench } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Button,
  Card,
  CardContent,
  Field,
  Input,
  PageHeader,
  Select,
  useToast,
  Spinner
} from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useEstablishmentId } from "@hotel-erp/state";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type {
  CreateInvitationInput,
  CreateRatePlanInput,
  CreateRoomCategoryInput,
  CreateRoomInput,
  RoomCategory,
  UUID,
} from "@hotel-erp/domain-types";

/**
 * /onboarding — 4-step interactive wizard (Sprint 6B-1.3).
 *
 * Replaces the static "todo list" page. Each step persists data
 * to the backend via the appropriate client. Every step is
 * skippable.
 *
 *   1. Chambres      — create a room category + physical rooms
 *   2. Tarification  — create a BAR rate plan
 *   3. Équipe        — invite at least one collaborator
 *   4. Terminé       — summary + CTA to the dashboard
 */
export default function OnboardingPage() {
  const router = useRouter();
  const establishmentId = useEstablishmentId();
  const [step, setStep] = React.useState(1);
  const [completed, setCompleted] = React.useState<Set<number>>(new Set());

  if (!establishmentId) {
    return (
      <div className="px-6 py-16 text-center">
        <Wrench className="mx-auto h-8 w-8 text-ink-400" />
        <p className="mt-3 text-sm text-ink-500">
          Aucun établissement actif. Sélectionnez-en un dans le sélecteur en haut.
        </p>
      </div>
    );
  }

  const markDone = (n: number) =>
    setCompleted((prev) => new Set(prev).add(n));
  const next = () => {
    markDone(step);
    setStep((s) => Math.min(4, s + 1));
  };
  const back = () => setStep((s) => Math.max(1, s - 1));

  return (
    <div className="mx-auto max-w-3xl space-y-8">
      <PageHeader
        kicker="Configuration initiale"
        title="Configurons votre premier hôtel"
        description="4 étapes pour démarrer. Tout est skippable — vous pouvez y revenir plus tard depuis votre console."
        actions={
          <Link
            href="/dashboard"
            className="text-xs text-ink-500 hover:text-ink-900"
          >
            Passer le wizard →
          </Link>
        }
      />

      <ProgressBar current={step} completed={completed} />

      {step === 1 && (
        <Step1Rooms establishmentId={establishmentId} onComplete={next} onSkip={next} />
      )}
      {step === 2 && (
        <Step2Rate
          establishmentId={establishmentId}
          onComplete={next}
          onSkip={next}
          onBack={back}
        />
      )}
      {step === 3 && (
        <Step3Team
          establishmentId={establishmentId}
          onComplete={next}
          onSkip={next}
          onBack={back}
        />
      )}
      {step === 4 && <Step4Done onGoToDashboard={() => router.push("/dashboard")} />}
    </div>
  );
}

// ─── Progress bar ──────────────────────────────────────────────────────────

const STEPS = [
  { num: 1, label: "Chambres", icon: BedDouble },
  { num: 2, label: "Tarification", icon: Tag },
  { num: 3, label: "Équipe", icon: UsersIcon },
  { num: 4, label: "Terminé", icon: CheckCircle2 },
] as const;

function ProgressBar({
  current,
  completed,
}: {
  current: number;
  completed: Set<number>;
}) {
  return (
    <ol className="flex items-center gap-2" aria-label="Progression de l'onboarding">
      {STEPS.map((s, i) => {
        const isCurrent = s.num === current;
        const isDone = completed.has(s.num) || s.num < current;
        const Icon = s.icon;
        return (
          <li key={s.num} className="flex flex-1 items-center gap-2">
            <div
              className={cn(
                "flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 transition-colors",
                isCurrent
                  ? "border-gold-500 bg-gold-50 text-gold-700"
                  : isDone
                    ? "border-emerald-500 bg-emerald-50 text-emerald-700"
                    : "border-ink-200 bg-canvas text-ink-400",
              )}
            >
              {isDone ? <Check className="h-4 w-4" /> : <Icon className="h-4 w-4" />}
            </div>
            <span
              className={cn(
                "text-sm font-medium",
                isCurrent
                  ? "text-ink-900"
                  : isDone
                    ? "text-emerald-700"
                    : "text-ink-500",
              )}
            >
              {s.label}
            </span>
            {i < STEPS.length - 1 && (
              <div
                className={cn(
                  "h-px flex-1",
                  isDone ? "bg-emerald-300" : "bg-ink-200",
                )}
              />
            )}
          </li>
        );
      })}
    </ol>
  );
}

// ─── Step 1: Chambres ──────────────────────────────────────────────────────

const categorySchema = z.object({
  name: z.string().min(2).max(64),
  code: z
    .string()
    .min(2)
    .max(32)
    .regex(/^[A-Z0-9_-]+$/, "MAJUSCULES uniquement"),
  max_occupancy: z.coerce.number().int().min(1).max(10),
  base_rate: z.coerce.number().min(0),
});
const roomsSchema = z.object({
  numbers: z.string().min(1, "Au moins un numéro"),
});

function Step1Rooms({
  establishmentId,
  onComplete,
  onSkip,
}: {
  establishmentId: string;
  onComplete: () => void;
  onSkip: () => void;
}) {
  const toast = useToast();
  const { base: currency } = useCurrencyConversion();
  const createCategory = useMutation<RoomCategory, ApiError, CreateRoomCategoryInput>({
    mutationFn: async (input) => {
      const client = createApiClient({ session: null });
      const res = await client.roomCategories.create(input);
      return res.data;
    },
  });
  const createRoom = useMutation({
    mutationFn: async (input: CreateRoomInput) => {
      const client = createApiClient({ session: null });
      const res = await client.rooms.createRoom(input);
      return res.data;
    },
  });
  const [createdCategory, setCreatedCategory] = React.useState<RoomCategory | null>(null);

  const catForm = useForm<z.infer<typeof categorySchema>>({
    resolver: zodResolver(categorySchema),
    defaultValues: { name: "Standard", code: "STD", max_occupancy: 2, base_rate: 120 },
  });
  const roomsForm = useForm<z.infer<typeof roomsSchema>>({
    resolver: zodResolver(roomsSchema),
    defaultValues: { numbers: "101, 102, 103" },
  });

  const onCreateCategory = catForm.handleSubmit(async (values) => {
    try {
      const cat = await createCategory.mutateAsync({
        establishment_id: establishmentId,
        name: values.name,
        code: values.code,
        max_occupancy: values.max_occupancy,
        max_adults: values.max_occupancy,
        max_children: 1,
        base_rate: values.base_rate,
        currency,
        status: "active",
      });
      setCreatedCategory(cat);
      toast.success(`Catégorie « ${cat.name} » créée.`);
    } catch (e) {
      toast.error(friendlyApiMessage(e, "la création de la catégorie"));
    }
  });

  const onCreateRooms = roomsForm.handleSubmit(async (values) => {
    if (!createdCategory) return;
    const numbers = values.numbers
      .split(/[,\s]+/)
      .map((n) => n.trim())
      .filter(Boolean);
    let ok = 0;
    for (const number of numbers) {
      try {
        await createRoom.mutateAsync({
          number,
          max_occupancy: createdCategory.max_occupancy,
          bed_type: "DOUBLE",
          room_category_id: createdCategory.id,
        });
        ok++;
      } catch (e) {
        toast.error(`Chambre ${number} : ${friendlyApiMessage(e, "la création de la chambre")}`);
      }
    }
    if (ok > 0) {
      toast.success(`${ok} chambre(s) créée(s).`);
      onComplete();
    }
  });

  return (
    <Card>
      <CardContent className="space-y-6 p-6">
        <header>
          <h2 className="font-display text-xl text-ink-900">1. Vos premières chambres</h2>
          <p className="mt-1 text-sm text-ink-500">
            Créez une catégorie (Standard, Deluxe…), puis ajoutez quelques
            chambres physiques. Vous pourrez en ajouter d&apos;autres plus
            tard.
          </p>
        </header>

        {createdCategory ? (
          <div className="rounded-md border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-700">
            <CheckCircle2 className="mr-2 inline h-4 w-4" />
            Catégorie « {createdCategory.name} » créée. Ajoutez maintenant
            les chambres physiques.
          </div>
        ) : (
          <form onSubmit={onCreateCategory} className="space-y-4">
            <div className="grid grid-cols-2 gap-3">
              <Field label="Nom de la catégorie" required>
                <Input {...catForm.register("name")} placeholder="Standard" />
              </Field>
              <Field label="Code" required>
                <Input
                  {...catForm.register("code")}
                  className="font-mono uppercase"
                  placeholder="STD"
                />
              </Field>
              <Field label="Occupation max" required>
                <Input
                  type="number"
                  min={1}
                  max={10}
                  {...catForm.register("max_occupancy", { valueAsNumber: true })}
                />
              </Field>
              <Field label={`Tarif de base (${currency})`} required>
                <Input
                  type="number"
                  step="0.01"
                  min={0}
                  {...catForm.register("base_rate", { valueAsNumber: true })}
                />
              </Field>
            </div>
            <div className="flex items-center justify-end">
              <Button
                type="submit"
                variant="primary"
                size="sm"
                isLoading={createCategory.isPending}
                leftIcon={<Plus className="h-3.5 w-3.5" />}
              >
                Créer la catégorie
              </Button>
            </div>
          </form>
        )}

        {createdCategory && (
          <form
            onSubmit={onCreateRooms}
            className="space-y-4 border-t border-ink-100 pt-4"
          >
            <Field
              label="Numéros de chambres"
              required
              hint="Séparez par des virgules ou des espaces. Ex : 101, 102, 201, 202"
            >
              <Input
                {...roomsForm.register("numbers")}
                placeholder="101, 102, 103"
                className="font-mono"
              />
            </Field>
            <div className="flex items-center justify-end">
              <Button
                type="submit"
                variant="gold"
                size="md"
                isLoading={createRoom.isPending}
                leftIcon={
                  createRoom.isPending ? (
                    <Spinner size={14} className="shrink-0" />
                  ) : (
                    <BedDouble className="h-4 w-4" />
                  )
                }
              >
                Créer les chambres
              </Button>
            </div>
          </form>
        )}

        <div className="flex items-center justify-between border-t border-ink-100 pt-3">
          <Button type="button" variant="ghost" size="sm" onClick={onSkip}>
            Plus tard
          </Button>
          {createdCategory && (
            <Button
              type="button"
              variant="primary"
              size="md"
              onClick={onComplete}
              rightIcon={<ArrowRight className="h-4 w-4" />}
            >
              Étape suivante
            </Button>
          )}
        </div>
      </CardContent>
    </Card>
  );
}

// ─── Step 2: Rate plan ──────────────────────────────────────────────────────

const rateSchema = z.object({
  code: z
    .string()
    .min(2)
    .max(32)
    .regex(/^[A-Z0-9_-]+$/, "MAJUSCULES uniquement"),
  name: z.string().min(2).max(64),
  base_rate: z.coerce.number().min(0),
});

/**
 * Chantier 28 — ce pas envoyait `establishment_id` (jamais accepté,
 * résolu côté serveur depuis le `TenancyContext`, M8-É11), aucun
 * `base_rate` ni `valid_from` (tous deux obligatoires côté serveur —
 * ce formulaire n'avait donc jamais pu aboutir) et une devise « EUR »
 * codée en dur, y compris dans le libellé du champ — contraire au
 * marché cible (AGENTS.md, franc CFA sans sous-unité). Corrigé :
 * devise réelle de l'établissement, catégories récupérées depuis
 * l'étape précédente, validité fixée au jour de création.
 */
function Step2Rate({
  establishmentId,
  onComplete,
  onSkip,
  onBack,
}: {
  establishmentId: string;
  onComplete: () => void;
  onSkip: () => void;
  onBack: () => void;
}) {
  const toast = useToast();
  const { base: currency } = useCurrencyConversion();
  const categoriesQuery = useQuery<RoomCategory[]>({
    queryKey: ["room-categories", "list", "active", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session: null });
      const res = await client.roomCategories.list({ status: "active" });
      return res.data;
    },
  });
  const createPlan = useMutation({
    mutationFn: async (input: CreateRatePlanInput) => {
      const client = createApiClient({ session: null });
      const res = await client.ratePlans.create(input);
      return res.data;
    },
  });

  const form = useForm<z.infer<typeof rateSchema>>({
    resolver: zodResolver(rateSchema),
    defaultValues: { code: "BAR", name: "Best Available Rate", base_rate: 25000 },
  });

  const categoryIds = (categoriesQuery.data ?? []).map((c) => c.id);

  const onSubmit = form.handleSubmit(async (values) => {
    if (categoryIds.length === 0) {
      toast.error("Créez au moins une catégorie de chambre à l'étape précédente avant de créer un tarif.");
      return;
    }
    try {
      await createPlan.mutateAsync({
        code: values.code,
        name: values.name,
        type: "BAR",
        base_rate: String(values.base_rate),
        currency,
        valid_from: new Date().toISOString().slice(0, 10),
        room_category_ids: categoryIds,
        is_public: true,
        is_sellable_on_ota: true,
      });
      toast.success("Plan tarifaire créé — publiez-le depuis « Tarification » pour le rendre vendable.");
      onComplete();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "la création du plan tarifaire"));
    }
  });

  return (
    <Card>
      <CardContent className="space-y-6 p-6">
        <header>
          <h2 className="font-display text-xl text-ink-900">
            2. Votre premier tarif
          </h2>
          <p className="mt-1 text-sm text-ink-500">
            Créez un plan BAR (Best Available Rate). C&apos;est le tarif de
            référence — vous pourrez ajouter d&apos;autres plans
            (Corporate, Long séjour…) plus tard.
          </p>
        </header>

        <form onSubmit={onSubmit} className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <Field label="Code du plan" required>
              <Input
                {...form.register("code")}
                className="font-mono uppercase"
                placeholder="BAR"
              />
            </Field>
            <Field label="Nom" required>
              <Input {...form.register("name")} placeholder="Best Available Rate" />
            </Field>
            <Field label={`Tarif de base (${currency})`} required>
              <Input
                type="number"
                step="1"
                min={0}
                {...form.register("base_rate", { valueAsNumber: true })}
              />
            </Field>
          </div>
          {!categoriesQuery.isLoading && categoryIds.length === 0 && (
            <p className="text-xs text-ruby-600">
              Aucune catégorie de chambre active — revenez à l&apos;étape précédente pour en créer une avant de
              créer un tarif.
            </p>
          )}
          <div className="flex items-center justify-end">
            <Button
              type="submit"
              variant="primary"
              size="md"
              isLoading={createPlan.isPending}
              leftIcon={
                createPlan.isPending ? (
                  <Spinner size={14} className="shrink-0" />
                ) : (
                  <Tag className="h-4 w-4" />
                )
              }
            >
              Créer le tarif
            </Button>
          </div>
        </form>

        <div className="flex items-center justify-between border-t border-ink-100 pt-3">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            onClick={onBack}
            leftIcon={<ArrowLeft className="h-3.5 w-3.5" />}
          >
            Retour
          </Button>
          <Button type="button" variant="ghost" size="sm" onClick={onSkip}>
            Plus tard
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

// ─── Step 3: Team ───────────────────────────────────────────────────────────

const inviteSchema = z.object({
  email: z.string().email("Email invalide"),
  name: z.string().min(2, "Nom requis"),
  role_id: z.string().min(1, "Rôle requis"),
});

function Step3Team({
  establishmentId,
  onComplete,
  onSkip,
  onBack,
}: {
  establishmentId: string;
  onComplete: () => void;
  onSkip: () => void;
  onBack: () => void;
}) {
  const toast = useToast();
  const inviteUser = useMutation({
    mutationFn: async (input: CreateInvitationInput) => {
      const client = createApiClient({ session: null });
      const res = await client.users.inviteUser(input);
      return res.data;
    },
  });

  // For the wizard we just default to the receptionist role. A
  // more polished version would show a role picker populated from
  // /roles.
  const form = useForm<z.infer<typeof inviteSchema>>({
    resolver: zodResolver(inviteSchema),
    defaultValues: { email: "", name: "", role_id: "receptionist" },
  });

  const onSubmit = form.handleSubmit(async (values) => {
    try {
      // In the wizard the user may not have a session yet (depending
      // on the route), but in practice /onboarding is always behind
      // auth so we use the existing session via the global
      // sessionContext-aware client.
      await inviteUser.mutateAsync({
        email: values.email,
        name: values.name,
        establishment_id: establishmentId,
        role_id: values.role_id,
        ttl_hours: 72,
      });
      toast.success(`Invitation envoyée à ${values.email}.`);
      onComplete();
    } catch (e) {
      toast.error(friendlyApiMessage(e, "l'envoi de l'invitation"));
    }
  });

  return (
    <Card>
      <CardContent className="space-y-6 p-6">
        <header>
          <h2 className="font-display text-xl text-ink-900">3. Votre équipe</h2>
          <p className="mt-1 text-sm text-ink-500">
            Invitez votre premier collaborateur (réception, gouvernante…).
            Il recevra un email avec un lien d&apos;activation valable 72h.
          </p>
        </header>

        <form onSubmit={onSubmit} className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <Field label="Nom complet" required>
              <Input {...form.register("name")} placeholder="Camille Martin" />
            </Field>
            <Field label="Email professionnel" required>
              <Input
                type="email"
                {...form.register("email")}
                placeholder="camille@hotel-etoile.com"
              />
            </Field>
            <Field label="Rôle">
              <Select {...form.register("role_id")} className="w-full">
                <option value="receptionist">Réceptionniste (par défaut)</option>
                <option value="housekeeper">Gouvernante</option>
                <option value="maintenance">Service technique</option>
                <option value="accountant">Comptabilité</option>
              </Select>
              <p className="mt-1 text-[10px] text-ink-500">
                La sélection fine des rôles est disponible dans{" "}
                <Link
                  href="/identity"
                  className="text-gold-700 hover:underline"
                >
                  Équipe
                </Link>
                .
              </p>
            </Field>
          </div>
          <div className="flex items-center justify-end">
            <Button
              type="submit"
              variant="primary"
              size="md"
              isLoading={inviteUser.isPending}
              leftIcon={
                inviteUser.isPending ? (
                  <Spinner size={14} className="shrink-0" />
                ) : (
                  <Mail className="h-4 w-4" />
                )
              }
            >
              Envoyer l&apos;invitation
            </Button>
          </div>
        </form>

        <div className="flex items-center justify-between border-t border-ink-100 pt-3">
          <Button
            type="button"
            variant="ghost"
            size="sm"
            onClick={onBack}
            leftIcon={<ArrowLeft className="h-3.5 w-3.5" />}
          >
            Retour
          </Button>
          <Button type="button" variant="ghost" size="sm" onClick={onSkip}>
            Plus tard
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

// ─── Step 4: Done ───────────────────────────────────────────────────────────

function Step4Done({ onGoToDashboard }: { onGoToDashboard: () => void }) {
  return (
    <Card>
      <CardContent className="space-y-6 p-8 text-center">
        <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-4 ring-emerald-100">
          <CheckCircle2 className="h-9 w-9" aria-hidden />
        </div>
        <div>
          <h2 className="font-display text-2xl text-ink-900">
            C&apos;est parti !
          </h2>
          <p className="mt-2 text-sm text-ink-500">
            Votre hôtel est configuré. Vous pouvez maintenant créer votre
            première réservation, scanner une chambre, ou explorer les
            modules de la console.
          </p>
        </div>
        <div className="flex items-center justify-center gap-3">
          <Button
            variant="gold"
            size="lg"
            onClick={onGoToDashboard}
            rightIcon={<ArrowRight className="h-4 w-4" />}
          >
            Aller au tableau de bord
          </Button>
          <Button asChild variant="outline" size="lg">
            <Link href="/rooms">Voir mes chambres</Link>
          </Button>
        </div>
        <div className="grid grid-cols-3 gap-2 pt-4 text-left text-xs text-ink-500">
          <Link
            href="/reservations"
            className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-3 transition-colors hover:border-gold-300"
          >
            <p className="font-medium text-ink-900">Réservations</p>
            <p className="mt-0.5">Planning, check-in, check-out</p>
          </Link>
          <Link
            href="/housekeeping"
            className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-3 transition-colors hover:border-gold-300"
          >
            <p className="font-medium text-ink-900">Housekeeping</p>
            <p className="mt-0.5">Tâches du jour, inspections</p>
          </Link>
          <Link
            href="/configuration"
            className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-3 transition-colors hover:border-gold-300"
          >
            <p className="font-medium text-ink-900">Configuration</p>
            <p className="mt-0.5">Politiques, modèles, intégrations</p>
          </Link>
        </div>
      </CardContent>
    </Card>
  );
}
