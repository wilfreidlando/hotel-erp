"use client";

import * as React from "react";
import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { ArrowLeft, ArrowRight, Check, Building2, CheckCircle2, Eye, EyeOff, Globe2, Lock, Mail, User as UserIcon, Sparkles, Wrench } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Button,
  Input,
  Field,
  Card,
  Badge,
  Spinner
} from "@/presentation/primitives";
import { useSignup } from "../use-signup";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { PublicPlan } from "@/application/marketing/public-plan";
import { formatPrice } from "@/application/marketing/public-plan";

/**
 * Public self-service signup wizard (Sprint 6B-1).
 *
 * Three steps, each its own Zod schema, all in one page (no
 * sub-routes — single-page wizard is simpler to reason about
 * and preserves state on browser back/forward).
 *
 *   1. Account   → email + password + display name
 *   2. Hotel     → trade name + country (+ optional currency override)
 *   3. Plan      → choose a Starter / Professional / Enterprise tier
 *
 * The chosen plan is passed in via the `?plan=...` query string
 * (set by the marketing landing CTAs) and used as the default
 * selection. The owner can switch.
 *
 * On success the wizard calls `/auth/signup`, persists the
 * returned session and redirects to `/onboarding` (built in
 * 6B-1.1).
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

// ─── Step 1 — Account ───────────────────────────────────────────────────────

const accountSchema = z.object({
  name: z.string().min(2, "2 caractères minimum").max(128, "128 caractères maximum"),
  email: z.string().email("Email invalide").max(191, "191 caractères maximum"),
  password: z
    .string()
    .min(12, "12 caractères minimum")
    .regex(/[a-z]/, "Une minuscule requise")
    .regex(/[A-Z]/, "Une majuscule requise")
    .regex(/[0-9]/, "Un chiffre requis")
    .regex(/[^A-Za-z0-9]/, "Un symbole requis"),
});
type AccountValues = z.infer<typeof accountSchema>;

function AccountStep({
  defaultValues,
  onNext,
}: {
  defaultValues: Partial<AccountValues>;
  onNext: (v: AccountValues) => void;
}) {
  const [showPwd, setShowPwd] = React.useState(false);
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<AccountValues>({
    resolver: zodResolver(accountSchema),
    defaultValues,
    mode: "onBlur",
  });

  return (
    <form onSubmit={handleSubmit(onNext)} className="space-y-5">
      <div>
        <h2 className="font-display text-2xl text-ink-900">
          Créez votre compte
        </h2>
        <p className="mt-1 text-sm text-ink-500">
          Vous serez l&apos;administrateur principal de votre établissement. Vous
          pourrez inviter votre équipe à l&apos;étape suivante.
        </p>
      </div>

      <Field label="Votre nom" required error={errors.name?.message}>
        <div className="relative">
          <UserIcon
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <Input
            {...register("name")}
            placeholder="Hélène Martin"
            autoComplete="name"
            className="pl-9"
            invalid={!!errors.name}
          />
        </div>
      </Field>

      <Field label="Adresse e-mail professionnelle" required error={errors.email?.message}>
        <div className="relative">
          <Mail
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <Input
            {...register("email")}
            type="email"
            inputMode="email"
            autoComplete="email"
            placeholder="helene@hotel-etoile.com"
            className="pl-9"
            invalid={!!errors.email}
          />
        </div>
      </Field>

      <Field
        label="Mot de passe"
        required
        error={errors.password?.message}
        hint="12+ caractères, avec majuscule, minuscule, chiffre et symbole."
      >
        <div className="relative">
          <Lock
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <Input
            {...register("password")}
            type={showPwd ? "text" : "password"}
            autoComplete="new-password"
            className="pl-9 pr-10"
            placeholder="••••••••••••"
            invalid={!!errors.password}
          />
          <button
            type="button"
            onClick={() => setShowPwd((v) => !v)}
            aria-label={showPwd ? "Masquer le mot de passe" : "Afficher le mot de passe"}
            className="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700"
          >
            {showPwd ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
          </button>
        </div>
      </Field>

      <div className="flex items-center justify-between pt-2">
        <Link
          href="/"
          className="inline-flex items-center gap-1.5 text-xs text-ink-500 hover:text-ink-900"
        >
          <ArrowLeft className="h-3 w-3" /> Retour à l&apos;accueil
        </Link>
        <Button type="submit" variant="primary" size="md" rightIcon={<ArrowRight className="h-4 w-4" />}>
          Continuer
        </Button>
      </div>
    </form>
  );
}

// ─── Step 2 — Hotel ─────────────────────────────────────────────────────────

const hotelSchema = z.object({
  hotel_name: z.string().min(2, "2 caractères minimum").max(128, "128 caractères maximum"),
  country_code: z.string().length(2, "Code pays requis"),
});
type HotelValues = z.infer<typeof hotelSchema>;

function HotelStep({
  defaultValues,
  onBack,
  onNext,
}: {
  defaultValues: Partial<HotelValues> & { currency?: string | null };
  onBack: () => void;
  onNext: (v: HotelValues) => void;
}) {
  const {
    register,
    handleSubmit,
    watch,
    formState: { errors },
  } = useForm<HotelValues>({
    resolver: zodResolver(hotelSchema),
    defaultValues: { hotel_name: "", country_code: "FR", ...defaultValues },
    mode: "onBlur",
  });

  const countryCode = watch("country_code");
  const country = COUNTRIES.find((c) => c.code === countryCode);
  const inferredCurrency = country?.currency ?? defaultValues.currency ?? "EUR";

  return (
    <form onSubmit={handleSubmit(onNext)} className="space-y-5">
      <div>
        <h2 className="font-display text-2xl text-ink-900">
          Votre premier hôtel
        </h2>
        <p className="mt-1 text-sm text-ink-500">
          Vous gérez une chaîne ? Pas d&apos;inquiétude — vous pourrez
          ajouter d&apos;autres hôtels depuis votre console une fois
          l&apos;inscription terminée. Le premier suffit pour démarrer.
        </p>
      </div>

      <Field label="Nom commercial de l'hôtel" required error={errors.hotel_name?.message}>
        <div className="relative">
          <Building2
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <Input
            {...register("hotel_name")}
            placeholder="Hôtel Sunrise Étoile"
            autoComplete="organization"
            className="pl-9"
            invalid={!!errors.hotel_name}
          />
        </div>
      </Field>

      <Field label="Pays" required error={errors.country_code?.message}>
        <div className="relative">
          <Globe2
            className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
            aria-hidden
          />
          <select
            {...register("country_code")}
            className={cn(
              "h-10 w-full appearance-none rounded-md border border-ink-200 bg-canvas pl-9 pr-3 text-sm text-ink-900 transition-colors focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20",
              errors.country_code && "border-ruby-400",
            )}
          >
            {COUNTRIES.map((c) => (
              <option key={c.code} value={c.code}>
                {c.label} ({c.code})
              </option>
            ))}
          </select>
        </div>
        <p className="mt-1 text-xs text-ink-500">
          Devise par défaut :{" "}
          <span className="font-medium text-ink-700">{inferredCurrency}</span>.{" "}
          Le fuseau horaire sera déduit automatiquement.
        </p>
      </Field>

      <div className="flex items-center justify-between pt-2">
        <Button
          type="button"
          variant="ghost"
          size="md"
          onClick={onBack}
          leftIcon={<ArrowLeft className="h-4 w-4" />}
        >
          Retour
        </Button>
        <Button type="submit" variant="primary" size="md" rightIcon={<ArrowRight className="h-4 w-4" />}>
          Continuer
        </Button>
      </div>
    </form>
  );
}

// ─── Step 3 — Plan ──────────────────────────────────────────────────────────

type PlanCode = "starter" | "professional" | "enterprise";

function PlanStep({
  plans,
  defaultPlanCode,
  account,
  hotel,
  onBack,
  onSubmit,
  isPending,
  apiError,
}: {
  plans: PublicPlan[];
  defaultPlanCode: PlanCode;
  account: AccountValues;
  hotel: HotelValues;
  onBack: () => void;
  onSubmit: (planCode: PlanCode) => void;
  isPending: boolean;
  apiError: string | null;
}) {
  const [selected, setSelected] = React.useState<PlanCode>(defaultPlanCode);
  const current = plans.find((p) => p.code === defaultPlanCode) ?? plans[0];
  if (!current) {
    return (
      <div className="rounded-md border border-ruby-200 bg-ruby-50 p-4 text-sm text-ruby-700">
        Aucun plan disponible pour le moment. Contactez le support.
      </div>
    );
  }

  return (
    <div className="space-y-5">
      <div>
        <h2 className="font-display text-2xl text-ink-900">Choisissez votre plan</h2>
        <p className="mt-1 text-sm text-ink-500">
          Démarrez avec un essai gratuit — aucune carte bancaire requise. Le
          quota d&apos;hôtels de chaque plan (1, 5, 50) détermine combien
          d&apos;établissements vous pourrez ajouter ensuite.
        </p>
      </div>

      <div className="grid grid-cols-1 gap-3">
        {plans.map((plan) => {
          const isSelected = plan.code === selected;
          const fmt = formatPrice(plan);
          return (
            <button
              key={plan.id}
              type="button"
              onClick={() => setSelected(plan.code as PlanCode)}
              aria-pressed={isSelected}
              className={cn(
                "relative flex flex-col gap-2 rounded-xl border bg-canvas p-4 text-left transition-shadow",
                isSelected
                  ? "border-gold-500 shadow-elevated ring-1 ring-gold-500/30"
                  : "border-ink-100 hover:border-gold-300 hover:shadow-soft",
              )}
            >
              <div className="flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <span
                    className={cn(
                      "flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 transition-colors",
                      isSelected ? "border-gold-500 bg-gold-500" : "border-ink-300",
                    )}
                  >
                    {isSelected && <Check className="h-2.5 w-2.5 text-ink-950" aria-hidden />}
                  </span>
                  <span className="font-display text-lg text-ink-900">
                    {plan.name}
                  </span>
                  {plan.code === "professional" && (
                    <Badge variant="gold" className="ml-1">
                      <Sparkles className="mr-1 h-2.5 w-2.5" /> Le plus populaire
                    </Badge>
                  )}
                </div>
                <div className="text-right">
                  <p className="font-display text-lg text-ink-900 tabular-nums">
                    {fmt.amount} {plan.currency}
                    <span className="text-xs font-normal text-ink-500"> {fmt.period}</span>
                  </p>
                  <p className="text-[10px] uppercase tracking-wider text-ink-500">
                    {plan.trial_days} j d&apos;essai
                  </p>
                </div>
              </div>
              <p className="text-sm text-ink-500">{plan.tagline}</p>
            </button>
          );
        })}
      </div>

      {apiError && (
        <div className="flex items-start gap-2 rounded-md border border-ruby-200 bg-ruby-50 p-3 text-sm text-ruby-700">
          <Wrench className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
          <span>{apiError}</span>
        </div>
      )}

      <div className="rounded-md border border-ink-100 bg-canvas-subtle/40 p-3 text-xs text-ink-600">
        <p className="font-medium text-ink-700">Récapitulatif</p>
        <ul className="mt-1 space-y-0.5">
          <li>
            <span className="text-ink-500">Compte :</span> {account.email}
          </li>
          <li>
            <span className="text-ink-500">Hôtel :</span> {hotel.hotel_name} ({hotel.country_code})
          </li>
          <li>
            <span className="text-ink-500">Plan :</span> {current.name} · {current.trial_days} jours
            d&apos;essai
          </li>
        </ul>
      </div>

      <div className="flex items-center justify-between pt-2">
        <Button
          type="button"
          variant="ghost"
          size="md"
          onClick={onBack}
          leftIcon={<ArrowLeft className="h-4 w-4" />}
          disabled={isPending}
        >
          Retour
        </Button>
        <Button
          type="button"
          variant="gold"
          size="md"
          onClick={() => onSubmit(selected)}
          isLoading={isPending}
          rightIcon={isPending ? <Spinner size={14} className="shrink-0" /> : <CheckCircle2 className="h-4 w-4" />}
        >
          {isPending ? "Création en cours…" : "Créer mon établissement"}
        </Button>
      </div>
    </div>
  );
}

// ─── Wizard container ──────────────────────────────────────────────────────

export interface SignupWizardProps {
  plans: PublicPlan[];
  defaultPlanCode: PlanCode;
}

type Step = 1 | 2 | 3;

const STEP_LABELS = ["Compte", "Hôtel", "Plan"] as const;

export function SignupWizard({ plans, defaultPlanCode }: SignupWizardProps) {
  const [step, setStep] = React.useState<Step>(1);
  const [account, setAccount] = React.useState<AccountValues | null>(null);
  const [hotel, setHotel] = React.useState<HotelValues | null>(null);
  const signup = useSignup();
  const [apiError, setApiError] = React.useState<string | null>(null);

  // If the user lands here with a `?plan=...` query that doesn't
  // match a known tier, fall back to "starter" silently.
  const initialPlan: PlanCode = (
    ["starter", "professional", "enterprise"] as const
  ).includes(defaultPlanCode)
    ? defaultPlanCode
    : "starter";

  const handleSubmitPlan = (planCode: PlanCode) => {
    if (!account || !hotel) return;
    setApiError(null);
    const country = COUNTRIES.find((c) => c.code === hotel.country_code);
    signup.mutate(
      {
        email: account.email,
        password: account.password,
        name: account.name,
        hotel_name: hotel.hotel_name,
        country_code: hotel.country_code,
        currency: country?.currency ?? "EUR",
        plan_code: planCode,
        locale: "fr",
      },
      {
        onError: (err) => {
          setApiError(friendlyApiMessage(err, "l'inscription"));
        },
      },
    );
  };

  return (
    <Card>
      <div className="px-6 pt-6">
        <Stepper step={step} />
      </div>
      <div className="p-6 pt-4">
        {step === 1 && (
          <AccountStep
            defaultValues={account ?? {}}
            onNext={(values) => {
              setAccount(values);
              setStep(2);
            }}
          />
        )}
        {step === 2 && (
          <HotelStep
            defaultValues={hotel ?? {}}
            onBack={() => setStep(1)}
            onNext={(values) => {
              setHotel(values);
              setStep(3);
            }}
          />
        )}
        {step === 3 && account && hotel && (
          <PlanStep
            plans={plans}
            defaultPlanCode={initialPlan}
            account={account}
            hotel={hotel}
            onBack={() => setStep(2)}
            onSubmit={handleSubmitPlan}
            isPending={signup.isPending}
            apiError={apiError}
          />
        )}
      </div>
    </Card>
  );
}

function Stepper({ step }: { step: Step }) {
  return (
    <ol className="flex items-center gap-3" aria-label="Progression de l'inscription">
      {STEP_LABELS.map((label, i) => {
        const n = (i + 1) as Step;
        const active = n === step;
        const done = n < step;
        return (
          <li key={label} className="flex items-center gap-3">
            <div className="flex items-center gap-2">
              <span
                aria-hidden
                className={cn(
                  "flex h-6 w-6 items-center justify-center rounded-full text-[10px] font-semibold",
                  done
                    ? "bg-gold-500 text-ink-950"
                    : active
                      ? "bg-ink-950 text-ivory ring-2 ring-gold-500/30"
                      : "bg-ink-100 text-ink-500",
                )}
              >
                {done ? <Check className="h-3 w-3" /> : n}
              </span>
              <span
                className={cn(
                  "text-xs font-medium",
                  active ? "text-ink-900" : done ? "text-ink-700" : "text-ink-400",
                )}
              >
                {label}
              </span>
            </div>
            {i < STEP_LABELS.length - 1 && (
              <span
                aria-hidden
                className={cn(
                  "h-px w-8 transition-colors",
                  done ? "bg-gold-500" : "bg-ink-200",
                )}
              />
            )}
          </li>
        );
      })}
    </ol>
  );
}
