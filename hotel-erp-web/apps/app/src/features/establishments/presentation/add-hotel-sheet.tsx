"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Building2, CheckCircle2, Sparkles, Wrench } from "lucide-react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { cn } from "@hotel-erp/utils";
import {
  Modal,
  Button,
  Input,
  Select,
  Field,
  Card,
  CardContent,
  Badge,
  Spinner
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useSessionContext } from "@/application/session/session-provider";
import { useAddHotelToGroup } from "../hooks";

/**
 * AddHotelSheet — chain-friendly creation modal (Sprint 6B-1.2).
 *
 * Opens a side-sheet from the establishments page. The owner
 * types the new hotel's commercial identity, picks a plan (defaults
 * to the group's current plan), and submits. The backend
 * `AddHotelToGroupAction` creates the establishment AND a trial
 * subscription in one shot.
 *
 * Failure modes:
 *   - 201: hotel created, list refetches, sheet closes, toast
 *   - 402 PLAN_LIMIT_REACHED: inline upsell with CTA to /subscription
 *   - 422 validation: field-level errors
 *   - other: toast + keep the sheet open
 */

const COUNTRIES: { code: string; label: string; currency: string }[] = [
  { code: "FR", label: "France", currency: "EUR" },
  { code: "ES", label: "Espagne", currency: "EUR" },
  { code: "DE", label: "Allemagne", currency: "EUR" },
  { code: "IT", label: "Italie", currency: "EUR" },
  { code: "PT", label: "Portugal", currency: "EUR" },
  { code: "BE", label: "Belgique", currency: "EUR" },
  { code: "CH", label: "Suisse", currency: "CHF" },
  { code: "LU", label: "Luxembourg", currency: "EUR" },
  { code: "NL", label: "Pays-Bas", currency: "EUR" },
  { code: "AT", label: "Autriche", currency: "EUR" },
  { code: "GB", label: "Royaume-Uni", currency: "GBP" },
  { code: "IE", label: "Irlande", currency: "EUR" },
  { code: "PL", label: "Pologne", currency: "EUR" },
  { code: "GR", label: "Grèce", currency: "EUR" },
  { code: "US", label: "États-Unis", currency: "USD" },
  { code: "CA", label: "Canada", currency: "USD" },
  { code: "MA", label: "Maroc", currency: "MAD" },
  { code: "TN", label: "Tunisie", currency: "TND" },
  { code: "SN", label: "Sénégal", currency: "XOF" },
  { code: "CI", label: "Côte d'Ivoire", currency: "XOF" },
];

const CATEGORIES: { code: string; label: string }[] = [
  { code: "hotel", label: "Hôtel" },
  { code: "resort", label: "Resort" },
  { code: "residence", label: "Résidence" },
  { code: "apartment", label: "Apparthôtel" },
  { code: "auberge", label: "Auberge" },
  { code: "motel", label: "Motel" },
];

const addHotelSchema = z.object({
  name: z.string().min(2, "2 caractères minimum").max(128, "128 caractères maximum"),
  country_code: z.string().length(2, "Code pays requis"),
  currency: z.string().length(3, "Devise ISO 4217 requise"),
  star_rating: z.union([z.number().int().min(1).max(5), z.literal("").transform(() => undefined)]).optional(),
  category: z.string().max(32).optional(),
  plan_code: z.enum(["starter", "professional", "enterprise"]).optional(),
});
type AddHotelValues = z.infer<typeof addHotelSchema>;

export interface AddHotelSheetProps {
  open: boolean;
  onClose: () => void;
  /** The current active group — the action targets it. */
  groupId: string;
  /** The current plan code (used to pre-select the same plan in the
   *  picker — the backend mirrors it by default). */
  currentPlanCode?: string;
  /** Called after a successful creation so the parent can refresh
   *  other views (e.g. the establishment switcher in the topbar). */
  onCreated?: (establishmentId: string) => void;
}

export function AddHotelSheet({
  open,
  onClose,
  groupId,
  currentPlanCode,
  onCreated,
}: AddHotelSheetProps) {
  const router = useRouter();
  const { session } = useSessionContext();
  const addHotel = useAddHotelToGroup();
  const [planLimitReached, setPlanLimitReached] = React.useState(false);

  const {
    register,
    handleSubmit,
    watch,
    setValue,
    reset,
    formState: { errors },
  } = useForm<AddHotelValues>({
    resolver: zodResolver(addHotelSchema),
    defaultValues: {
      name: "",
      country_code: "FR",
      currency: "EUR",
      star_rating: undefined,
      category: "hotel",
      plan_code: currentPlanCode as AddHotelValues["plan_code"],
    },
    mode: "onBlur",
  });

  const countryCode = watch("country_code");
  React.useEffect(() => {
    const c = COUNTRIES.find((x) => x.code === countryCode);
    if (c) setValue("currency", c.currency);
  }, [countryCode, setValue]);

  React.useEffect(() => {
    if (open) {
      reset({
        name: "",
        country_code: "FR",
        currency: "EUR",
        star_rating: undefined,
        category: "hotel",
        plan_code: currentPlanCode as AddHotelValues["plan_code"],
      });
      setPlanLimitReached(false);
    }
  }, [open, currentPlanCode, reset]);

  const onSubmit = handleSubmit((values) => {
    setPlanLimitReached(false);
    addHotel.mutate(
      {
        group_id: groupId,
        name: values.name.trim(),
        country_code: values.country_code,
        currency: values.currency,
        plan_code: values.plan_code ?? null,
        star_rating: values.star_rating ?? null,
        category: values.category ?? null,
      },
      {
        onSuccess: (data) => {
          onCreated?.(data.establishment.id);
          onClose();
        },
        onError: (err) => {
          if (err.code === "PLAN_LIMIT_REACHED") {
            setPlanLimitReached(true);
            return;
          }
          // other errors are surfaced by the hook's own toast
        },
      },
    );
  });

  return (
    <Modal size="lg" open={open} onClose={onClose} title="Ajouter un hôtel à votre groupe">
      <form onSubmit={onSubmit} className="flex flex-col gap-5 px-6 pb-8 pt-2">
        <p className="text-sm text-ink-500">
          L&apos;hôtel est créé avec un essai gratuit de 14 jours. Vous
          pourrez basculer entre vos hôtels depuis le sélecteur en haut à
          droite.
        </p>

        <Field label="Nom commercial" required error={errors.name?.message}>
          <div className="relative">
            <Building2
              className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
              aria-hidden
            />
            <Input
              {...register("name")}
              placeholder="Hôtel de la Plage"
              className="pl-9"
              invalid={!!errors.name}
              autoFocus
            />
          </div>
        </Field>

        <div className="grid grid-cols-2 gap-3">
          <Field label="Pays" required error={errors.country_code?.message}>
            <select
              {...register("country_code")}
              className={cn(
                "h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20",
                errors.country_code && "border-ruby-400",
              )}
            >
              {COUNTRIES.map((c) => (
                <option key={c.code} value={c.code}>
                  {c.label}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Devise" required error={errors.currency?.message}>
            <Input
              {...register("currency")}
              placeholder="EUR"
              maxLength={3}
              invalid={!!errors.currency}
              className="font-mono uppercase"
            />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-3">
          <Field label="Catégorie" error={errors.category?.message}>
            <select
              {...register("category")}
              className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
            >
              {CATEGORIES.map((c) => (
                <option key={c.code} value={c.code}>
                  {c.label}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Étoiles" error={errors.star_rating?.message}>
            <select
              {...register("star_rating")}
              defaultValue=""
              className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
            >
              <option value="">—</option>
              {[1, 2, 3, 4, 5].map((n) => (
                <option key={n} value={n}>
                  {n} ★
                </option>
              ))}
            </select>
          </Field>
        </div>

        <Field label="Plan" error={errors.plan_code?.message}>
          <select
            {...register("plan_code")}
            className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
          >
            <option value="">(par défaut — mirror du plan actuel)</option>
            <option value="starter">Starter</option>
            <option value="professional">Professional</option>
            <option value="enterprise">Enterprise</option>
          </select>
          <p className="mt-1 text-xs text-ink-500">
            Si non précisé, Maison utilise le même plan que vos hôtels
            existants. Chaque hôtel hérite d&apos;un essai gratuit de 14
            jours.
          </p>
        </Field>

        {planLimitReached && (
          <Card>
            <CardContent className="flex flex-col items-start gap-3 p-5">
              <div className="flex items-center gap-2">
                <Wrench className="h-4 w-4 text-ruby-600" aria-hidden />
                <p className="text-sm font-medium text-ruby-700">
                  Limite de votre plan atteinte
                </p>
              </div>
              <p className="text-sm text-ink-700">
                Votre plan actuel ne permet plus d&apos;ajouter
                d&apos;établissement. Passez au plan supérieur pour
                continuer à grandir.
              </p>
              <Button
                type="button"
                variant="gold"
                size="sm"
                leftIcon={<Sparkles className="h-3.5 w-3.5" />}
                onClick={() => {
                  onClose();
                  router.push("/subscription");
                }}
              >
                Voir les plans
              </Button>
            </CardContent>
          </Card>
        )}

        <div className="flex items-center justify-between border-t border-ink-100 pt-4">
          <p className="text-[10px] text-ink-400">
            L&apos;utilisateur courant : {session?.user.email}
          </p>
          <div className="flex items-center gap-2">
            <Button type="button" variant="ghost" size="sm" onClick={onClose}>
              Annuler
            </Button>
            <Button
              type="submit"
              variant="gold"
              size="md"
              isLoading={addHotel.isPending}
              leftIcon={
                addHotel.isPending ? (
                  <Spinner size={14} className="shrink-0" />
                ) : (
                  <CheckCircle2 className="h-4 w-4" />
                )
              }
            >
              {addHotel.isPending ? "Création…" : "Créer l'hôtel"}
            </Button>
          </div>
        </div>

        {addHotel.isError && addHotel.error?.code !== "PLAN_LIMIT_REACHED" && (
          <Badge variant="danger">
            {friendlyApiMessage(addHotel.error, "la création de l'établissement")}
          </Badge>
        )}
      </form>
    </Modal>
  );
}
