"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Hotel, ArrowRight, ShieldCheck, AlertCircle, KeyRound, ArrowLeft } from "lucide-react";
import { Button, Input, Field, Card } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { Session } from "@hotel-erp/auth";

/**
 * Résout l'URL post-login en fonction des portails disponibles.
 *
 * 26 août 2026 — le porteur produit a tranché : un user qui a accès
 * à plusieurs portails (typiquement un owner avec `group_admin` +
 * `director`, ou un user plateforme + un rôle sur un groupe) doit
 * **voir une page de choix** plutôt qu'être redirigé silencieusement.
 * La page `/post-login` (cf. `post-login-page.tsx`) présente les
 * portails disponibles sous forme de cartes cliquables.
 *
 * Redirections directes (un seul portail) :
 *   - `is_platform_admin` + 0 groupe + 0 établissement → `/platform/dashboard`
 *   - `group_id` + 0 établissement → `/group/dashboard`
 *   - pas de groupe + ≥ 1 établissement → `/dashboard`
 *
 * Page de choix (plusieurs portails) → `/post-login`
 */
function resolvePostLoginPath(user: Session["user"]): string {
  const isPlatform = user.is_platform_admin === true;
  const hasGroup = user.group_id != null;
  const activeEstablishments = (user.establishments ?? []).filter(
    (e) => e.active !== false,
  );
  const hasEstablishment = activeEstablishments.length > 0;

  const portalCount = (isPlatform ? 1 : 0) + (hasGroup ? 1 : 0) + (hasEstablishment ? 1 : 0);

  if (portalCount > 1) return "/post-login";
  if (isPlatform) return "/platform/dashboard";
  if (hasGroup) return "/group/dashboard";
  return "/dashboard";
}

const credentialsSchema = z.object({
  email: z.string().email("Email invalide"),
  password: z.string().min(8, "8 caractères minimum"),
});
type CredentialsValues = z.infer<typeof credentialsSchema>;

const mfaSchema = z.object({
  code: z.string().regex(/^\d{6}$/, "Code à 6 chiffres"),
});
type MfaValues = z.infer<typeof mfaSchema>;

/**
 * Premium login — split layout, MFA-aware.
 *  left: brand hero (editorial typography)
 *  right: glass card with credentials OR MFA step
 */
export default function LoginPage() {
  const router = useRouter();
  const { session, hydrated, signIn, verifyMfa } = useSessionContext();
  const [submitting, setSubmitting] = React.useState(false);
  const [error, setError] = React.useState<string | null>(null);

  // MFA challenge state
  const [mfa, setMfa] = React.useState<{ token: string; email: string } | null>(null);

  React.useEffect(() => {
    if (hydrated && session) router.replace(resolvePostLoginPath(session.user));
  }, [hydrated, session, router]);

  const onCredentials = async (values: CredentialsValues) => {
    setSubmitting(true);
    setError(null);
    try {
      const result = await signIn(values.email, values.password, "fr");
      if (result.kind === "mfa_required") {
        setMfa({ token: result.challengeToken, email: values.email });
        setSubmitting(false);
        return;
      }
      router.replace(resolvePostLoginPath(result.session.user));
    } catch (e) {
      setError(friendlyApiMessage(e, "la connexion"));
    } finally {
      setSubmitting(false);
    }
  };

  const onMfa = async (values: MfaValues) => {
    if (!mfa) return;
    setSubmitting(true);
    setError(null);
    try {
      const result = await verifyMfa(mfa.token, values.code);
      if (result.kind === "ok") {
        router.replace(resolvePostLoginPath(result.session.user));
      }
    } catch {
      setError("Code invalide ou expiré. Vérifiez et réessayez.");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="grid min-h-screen grid-cols-1 lg:grid-cols-2">
      {/* Left — Brand hero */}
      <aside className="relative hidden flex-col justify-between overflow-hidden bg-ink-950 p-12 text-ivory lg:flex">
        <div aria-hidden className="absolute -right-40 -top-40 h-[600px] w-[600px] rounded-full bg-gold-500/10 blur-3xl" />
        <div aria-hidden className="absolute -left-32 bottom-0 h-[400px] w-[400px] rounded-full bg-gold-500/5 blur-3xl" />

        <div className="relative z-10 flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-md bg-gold-500 text-ink-950">
            <Hotel className="h-5 w-5" />
          </div>
          <div>
            <p className="font-display text-lg leading-tight">MYHOTEL237</p>
            <p className="text-[10px] uppercase tracking-[0.25em] text-gold-300">Gestion hôtelière</p>
          </div>
        </div>

        <div className="relative z-10 max-w-md">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-300">Plateforme de gestion</p>
          <h1 className="mt-4 font-display text-display-xl leading-[1.05] text-ivory-50">
            Toutes les opérations,
            <br />
            <span className="text-gold-gradient">en un seul endroit.</span>
          </h1>
          <div className="mt-8 gold-accent w-32" />
          <p className="mt-8 text-base leading-relaxed text-ivory-200">
            Pensé pour les établissements qui transforment chaque séjour en expérience.
            Réservations, opérations, facturation — orchestrés d&apos;un seul geste.
          </p>
        </div>

        <div className="relative z-10 flex items-center gap-2 text-xs text-ivory-300">
          <ShieldCheck className="h-4 w-4 text-gold-300" />
          <span>Chiffrement de bout en bout · Conformité RGPD · ISO 27001</span>
        </div>
      </aside>

      {/* Right — Form */}
      <main className="flex items-center justify-center bg-canvas p-6 sm:p-12">
        <div className="w-full max-w-md">
          <div className="mb-10 flex items-center gap-3 lg:hidden">
            <div className="flex h-9 w-9 items-center justify-center rounded-md bg-ink-950 text-gold-500">
              <Hotel className="h-4 w-4" />
            </div>
            <div>
              <p className="font-display text-base leading-tight text-ink-900">MYHOTEL237</p>
              <p className="text-[10px] uppercase tracking-[0.25em] text-gold-700">Gestion hôtelière</p>
            </div>
          </div>

          {mfa ? (
            <MfaStep email={mfa.email} onBack={() => setMfa(null)} onSubmit={onMfa} loading={submitting} error={error} />
          ) : (
            <CredentialsStep onSubmit={onCredentials} loading={submitting} error={error} />
          )}
        </div>
      </main>
    </div>
  );
}

function CredentialsStep({
  onSubmit,
  loading,
  error,
}: {
  onSubmit: (v: CredentialsValues) => Promise<void>;
  loading: boolean;
  error: string | null;
}) {
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<CredentialsValues>({
    resolver: zodResolver(credentialsSchema),
    defaultValues: { email: "", password: "" },
  });

  return (
    <>
      <div className="mb-8">
        <p className="text-micro uppercase tracking-[0.2em] text-gold-700">Connexion</p>
        <h2 className="mt-2 font-display text-display-sm text-ink-900">Heureux de vous revoir.</h2>
        <p className="mt-2 text-sm text-ink-500">Accédez à votre espace de gestion.</p>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-5">
        {error && (
          <ErrorPanel message={error} />
        )}

        <Field label="Adresse e-mail" htmlFor="email" required error={errors.email?.message}>
          <Input id="email" type="email" autoComplete="username" invalid={!!errors.email} {...register("email")} />
        </Field>

        <Field
          label="Mot de passe"
          htmlFor="password"
          required
          error={errors.password?.message}
          className="relative"
        >
          <Input
            id="password"
            type="password"
            autoComplete="current-password"
            invalid={!!errors.password}
            {...register("password")}
          />
          <Link href="/login" className="absolute right-0 top-0 text-xs font-medium text-gold-700 hover:text-gold-800">
            Oublié ?
          </Link>
        </Field>

        <Button type="submit" variant="primary" size="lg" fullWidth isLoading={loading} rightIcon={<ArrowRight className="h-4 w-4" />}>
          Se connecter
        </Button>

        <p className="text-center text-xs text-ink-400">Authentification sécurisée · 2FA disponible</p>
      </form>
    </>
  );
}

function MfaStep({
  email,
  onBack,
  onSubmit,
  loading,
  error,
}: {
  email: string;
  onBack: () => void;
  onSubmit: (v: MfaValues) => Promise<void>;
  loading: boolean;
  error: string | null;
}) {
  const {
    register,
    handleSubmit,
    watch,
    formState: { errors },
  } = useForm<MfaValues>({
    resolver: zodResolver(mfaSchema),
    defaultValues: { code: "" },
  });

  const code = watch("code");

  // Auto-submit when 6 digits are typed.
  React.useEffect(() => {
    if (/^\d{6}$/.test(code) && !loading) {
      void handleSubmit(onSubmit)();
    }
  }, [code, loading, handleSubmit, onSubmit]);

  return (
    <>
      <div className="mb-8">
        <p className="text-micro uppercase tracking-[0.2em] text-gold-700">Vérification</p>
        <h2 className="mt-2 font-display text-display-sm text-ink-900">Saisissez votre code</h2>
        <p className="mt-2 text-sm text-ink-500">
          Entrez le code à 6 chiffres de votre application d&apos;authentification pour
          <span className="font-medium text-ink-700"> {email}</span>.
        </p>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-5">
        {error && <ErrorPanel message={error} />}

        <Field label="Code TOTP" htmlFor="code" required error={errors.code?.message}>
          <div className="relative">
            <KeyRound className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
            <Input
              id="code"
              inputMode="numeric"
              maxLength={6}
              autoComplete="one-time-code"
              placeholder="000000"
              invalid={!!errors.code}
              className="pl-9 text-center font-mono text-xl tracking-[0.4em]"
              {...register("code")}
            />
          </div>
        </Field>

        <Button type="submit" variant="primary" size="lg" fullWidth isLoading={loading} rightIcon={<ArrowRight className="h-4 w-4" />}>
          Vérifier
        </Button>

        <button
          type="button"
          onClick={onBack}
          disabled={loading}
          className="inline-flex items-center gap-1.5 text-xs text-ink-500 hover:text-ink-900"
        >
          <ArrowLeft className="h-3 w-3" />
          Retour aux identifiants
        </button>
      </form>
    </>
  );
}

function ErrorPanel({ message }: { message: string }) {
  return (
    <div
      role="alert"
      className="flex items-start gap-2 rounded-md border border-ruby-200 bg-ruby-50 px-4 py-3 text-sm text-ruby-700"
    >
      <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
      <span>{message}</span>
    </div>
  );
}
