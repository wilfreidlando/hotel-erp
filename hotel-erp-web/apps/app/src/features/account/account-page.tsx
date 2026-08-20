"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { ArrowRight, KeyRound, LogOut, Mail, ShieldCheck, User as UserIcon, Lock, Eye, EyeOff, Globe, CheckCircle2, XCircle } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  PageHeader,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Button,
  Badge,
  Field,
  Input,
  Select,
  PageSpinner,
  useToast,
  Spinner
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import {
  useRevokeOtherSessions,
  useRevokeSession,
  useSessions,
} from "@/features/identity/hooks";
import type { Session } from "@hotel-erp/domain-types";

/**
 * /account — owner profile + security (Sprint 6B-1.3).
 *
 * Three blocks:
 *   1. Profile (name, locale)
 *   2. Password (change)
 *   3. MFA (TOTP enable/disable)
 *   4. Sessions (list active, revoke one or all)
 */
export default function AccountPage() {
  const router = useRouter();
  const { session, hydrated, refresh, signOut } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const { data: sessionsData } = useSessions();
  const revokeSession = useRevokeSession();
  const revokeOther = useRevokeOtherSessions();
  const [mfaOpen, setMfaOpen] = useState(false);
  // suppress unused-var warning for the unused future field
  void qc;

  if (!hydrated || !session) {
    return null;
  }

  const user = session.user;
  const currentSessionId = (session as { sessionId?: string }).sessionId;

  const updateProfile = useMutation({
    mutationFn: async (input: { name: string; locale: string }) => {
      const client = createApiClient({ session });
      const res = await client.users.updateUser(user.id, input);
      return res.data;
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["identity"] });
      void refresh();
      toast.success("Profil mis à jour.");
    },
    onError: (err: unknown) =>
      toast.error(friendlyApiMessage(err, "la mise à jour du profil")),
  });

  const enableMfa = useMutation({
    mutationFn: async (current_password: string) => {
      const client = createApiClient({ session });
      const res = await client.auth.mfaEnable(current_password);
      return res.data;
    },
  });

  const verifyMfa = useMutation({
    mutationFn: async (code: string) => {
      const client = createApiClient({ session });
      const res = await client.auth.mfaVerifySetup(code);
      return res.data;
    },
    onSuccess: () => {
      void refresh();
      setMfaOpen(false);
      toast.success("MFA activé.");
    },
    onError: (err: unknown) =>
      toast.error(friendlyApiMessage(err, "la vérification du code")),
  });

  const disableMfa = useMutation({
    mutationFn: async (current_password: string) => {
      const client = createApiClient({ session });
      await client.auth.mfaDisable(current_password);
    },
    onSuccess: () => {
      void refresh();
      toast.success("MFA désactivé.");
    },
    onError: (err: unknown) =>
      toast.error(friendlyApiMessage(err, "la désactivation du MFA")),
  });

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Mon compte"
        title="Profil & sécurité"
        description="Vos informations, votre mot de passe, votre MFA et vos sessions actives."
        actions={
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<LogOut className="h-3.5 w-3.5" />}
            onClick={() => {
              void signOut().then(() => router.push("/login"));
            }}
          >
            Se déconnecter
          </Button>
        }
      />

      <ProfileBlock
        defaultName={user.name}
        defaultLocale={user.locale}
        isPlatformAdmin={user.is_platform_admin}
        vendorRole={user.vendor_role ?? null}
        onSave={(v) => updateProfile.mutate(v)}
        saving={updateProfile.isPending}
      />

      <ChangePasswordBlock userId={user.id} />

      <MfaBlock
        mfaEnabled={user.mfa_enabled}
        onEnableRequest={async (password) => {
          const result = await enableMfa.mutateAsync(password);
          return result;
        }}
        onVerify={(code) => verifyMfa.mutate(code)}
        onDisable={(password) => disableMfa.mutate(password)}
        enablePending={enableMfa.isPending}
        verifyPending={verifyMfa.isPending}
        disablePending={disableMfa.isPending}
        otpauthUrl={enableMfa.data?.otpauth_url ?? null}
        secret={enableMfa.data?.secret ?? null}
        mfaOpen={mfaOpen}
        setMfaOpen={setMfaOpen}
      />

      <SessionsBlock
        sessions={sessionsData?.data ?? []}
        onRevokeOne={(id) => revokeSession.mutate(id)}
        onRevokeAll={() => revokeOther.mutate()}
        revokingOne={revokeSession.isPending}
        revokingAll={revokeOther.isPending}
      />
    </div>
  );
}

// ─── Profile block ──────────────────────────────────────────────────────────

const profileSchema = z.object({
  name: z.string().min(2).max(128),
  locale: z.enum(["fr", "en", "es", "de", "it", "pt"]),
});
type ProfileValues = z.infer<typeof profileSchema>;

function ProfileBlock({
  defaultName,
  defaultLocale,
  isPlatformAdmin,
  vendorRole,
  onSave,
  saving,
}: {
  defaultName: string;
  defaultLocale: string;
  isPlatformAdmin: boolean;
  vendorRole: string | null;
  onSave: (v: { name: string; locale: string }) => void;
  saving: boolean;
}) {
  const {
    register,
    handleSubmit,
    formState: { errors, isDirty },
  } = useForm<{ name: string; locale: string }>({
    resolver: zodResolver(profileSchema),
    defaultValues: { name: defaultName, locale: defaultLocale },
  });

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <UserIcon className="h-4 w-4 text-gold-600" />
          Profil
        </CardTitle>
        <CardDescription>
          Nom affiché et langue de l'interface.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          onSubmit={handleSubmit((v) => onSave({ name: v.name, locale: v.locale }))}
          className="grid grid-cols-1 gap-4 sm:grid-cols-2"
        >
          <Field label="Nom complet" required error={errors.name?.message}>
            <Input
              {...register("name")}
              autoComplete="name"
              invalid={!!errors.name}
            />
          </Field>
          <Field label="Langue" required>
            <Select {...register("locale")} className="w-full">
              <option value="fr">Français</option>
              <option value="en">English</option>
              <option value="es">Español</option>
              <option value="de">Deutsch</option>
              <option value="it">Italiano</option>
              <option value="pt">Português</option>
            </Select>
          </Field>
          {isPlatformAdmin && (
            <div className="sm:col-span-2 flex items-center gap-2 rounded-md border border-ink-100 bg-canvas-subtle/40 p-3 text-xs text-ink-600">
              <ShieldCheck className="h-4 w-4 text-gold-600" />
              <span>
                Vous êtes membre de l'équipe plateforme
                {vendorRole && <strong className="ml-1">({vendorRole})</strong>}.
              </span>
            </div>
          )}
          <div className="sm:col-span-2 flex items-center justify-end">
            <Button
              type="submit"
              variant="primary"
              size="sm"
              isLoading={saving}
              disabled={!isDirty}
            >
              Enregistrer
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

// ─── Change password block ────────────────────────────────────────────────

const passwordSchema = z
  .object({
    current: z.string().min(1, "Mot de passe actuel requis"),
    next: z
      .string()
      .min(12, "12 caractères minimum")
      .regex(/[a-z]/, "Une minuscule requise")
      .regex(/[A-Z]/, "Une majuscule requise")
      .regex(/[0-9]/, "Un chiffre requis")
      .regex(/[^A-Za-z0-9]/, "Un symbole requis"),
    confirm: z.string(),
  })
  .refine((v) => v.next === v.confirm, {
    message: "Les mots de passe ne correspondent pas",
    path: ["confirm"],
  });
type PasswordValues = z.infer<typeof passwordSchema>;

function ChangePasswordBlock({ userId }: { userId: string }) {
  const { session } = useSessionContext();
  const toast = useToast();
  const [showPwd, setShowPwd] = useState(false);
  const {
    register,
    handleSubmit,
    reset,
    watch,
    formState: { errors },
  } = useForm<PasswordValues>({
    resolver: zodResolver(passwordSchema),
    defaultValues: { current: "", next: "", confirm: "" },
  });

  const change = useMutation({
    mutationFn: async (input: { current: string; next: string }) => {
      const client = createApiClient({ session });
      const res = await client.users.changePassword(userId, {
        current_password: input.current,
        new_password: input.next,
      });
      return res.data;
    },
    onSuccess: () => {
      reset();
      toast.success("Mot de passe modifié.");
    },
    onError: (err: ApiError) => {
      toast.error(friendlyApiMessage(err));
    },
  });

  const next = watch("next");

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <KeyRound className="h-4 w-4 text-gold-600" />
          Mot de passe
        </CardTitle>
        <CardDescription>
          12 caractères minimum, avec majuscule, minuscule, chiffre et symbole.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form
          onSubmit={handleSubmit((v) => change.mutate({ current: v.current, next: v.next }))}
          className="space-y-4"
        >
          <Field label="Mot de passe actuel" required error={errors.current?.message}>
            <div className="relative">
              <Lock
                className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
                aria-hidden
              />
              <Input
                {...register("current")}
                type={showPwd ? "text" : "password"}
                autoComplete="current-password"
                className="pl-9 pr-10"
                invalid={!!errors.current}
              />
              <button
                type="button"
                onClick={() => setShowPwd((v) => !v)}
                className="absolute right-3 top-1/2 -translate-y-1/2 text-ink-400 hover:text-ink-700"
              >
                {showPwd ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
              </button>
            </div>
          </Field>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field label="Nouveau mot de passe" required error={errors.next?.message}>
              <Input
                {...register("next")}
                type={showPwd ? "text" : "password"}
                autoComplete="new-password"
                invalid={!!errors.next}
                placeholder="••••••••••••"
              />
            </Field>
            <Field
              label="Confirmation"
              required
              error={errors.confirm?.message}
            >
              <Input
                {...register("confirm")}
                type={showPwd ? "text" : "password"}
                autoComplete="new-password"
                invalid={!!errors.confirm}
                placeholder="••••••••••••"
              />
            </Field>
          </div>
          <div className="flex items-center justify-end">
            <Button
              type="submit"
              variant="primary"
              size="sm"
              isLoading={change.isPending}
              disabled={!next}
            >
              Modifier le mot de passe
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

// ─── MFA block ─────────────────────────────────────────────────────────────

const passwordOnlySchema = z.object({
  current: z.string().min(1, "Mot de passe actuel requis"),
});
const mfaVerifySchema = z.object({
  code: z
    .string()
    .regex(/^\d{6}$/, "Code à 6 chiffres"),
});

function MfaBlock(props: {
  mfaEnabled: boolean;
  mfaOpen: boolean;
  setMfaOpen: (v: boolean) => void;
  otpauthUrl: string | null;
  secret: string | null;
  onEnableRequest: (currentPassword: string) => Promise<{ secret: string; otpauth_url: string }>;
  onVerify: (code: string) => void;
  onDisable: (currentPassword: string) => void;
  enablePending: boolean;
  verifyPending: boolean;
  disablePending: boolean;
}) {
  const { mfaEnabled, mfaOpen, setMfaOpen, otpauthUrl, secret } = props;
  const [disableOpen, setDisableOpen] = useState(false);

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center justify-between text-base">
          <span className="flex items-center gap-2">
            <ShieldCheck className="h-4 w-4 text-gold-600" />
            Authentification à deux facteurs (MFA)
          </span>
          {mfaEnabled ? (
            <Badge variant="success">
              <CheckCircle2 className="mr-1 h-2.5 w-2.5" /> Activé
            </Badge>
          ) : (
            <Badge variant="warning">
              <XCircle className="mr-1 h-2.5 w-2.5" /> Désactivé
            </Badge>
          )}
        </CardTitle>
        <CardDescription>
          Renforce la sécurité de votre compte en exigeant un code TOTP
          (Google Authenticator, 1Password, Authy…) en plus de votre mot de passe.
        </CardDescription>
      </CardHeader>
      <CardContent>
        {mfaEnabled ? (
          <Button
            variant="outline"
            size="sm"
            onClick={() => setDisableOpen(true)}
          >
            Désactiver le MFA
          </Button>
        ) : (
          <Button
            variant="gold"
            size="sm"
            leftIcon={<ShieldCheck className="h-3.5 w-3.5" />}
            onClick={() => setMfaOpen(true)}
          >
            Activer le MFA
          </Button>
        )}

        {/* Enable flow */}
        {mfaOpen && (
          <EnableMfaDialog
            otpauthUrl={otpauthUrl}
            secret={secret}
            onClose={() => setMfaOpen(false)}
            onRequest={props.onEnableRequest}
            onVerify={props.onVerify}
            enablePending={props.enablePending}
            verifyPending={props.verifyPending}
          />
        )}
        {disableOpen && (
          <DisableMfaDialog
            onClose={() => setDisableOpen(false)}
            onDisable={props.onDisable}
            disablePending={props.disablePending}
          />
        )}
      </CardContent>
    </Card>
  );
}

function EnableMfaDialog({
  otpauthUrl,
  secret,
  onClose,
  onRequest,
  onVerify,
  enablePending,
  verifyPending,
}: {
  otpauthUrl: string | null;
  secret: string | null;
  onClose: () => void;
  onRequest: (currentPassword: string) => Promise<{ secret: string; otpauth_url: string }>;
  onVerify: (code: string) => void;
  enablePending: boolean;
  verifyPending: boolean;
}) {
  const [step, setStep] = useState<"password" | "scan" | "verify">(secret ? "scan" : "password");
  const { register, handleSubmit, formState: { errors } } = useForm<{ current: string }>({
    resolver: zodResolver(passwordOnlySchema),
  });
  const { register: registerCode, handleSubmit: handleSubmitCode, formState: { errors: errCode } } =
    useForm<{ code: string }>({
      resolver: zodResolver(mfaVerifySchema),
      defaultValues: { code: "" },
    });

  if (step === "password") {
    return (
      <DialogShell title="Confirmer avec votre mot de passe" onClose={onClose}>
        <form
          onSubmit={handleSubmit(async (v) => {
            await onRequest(v.current);
            setStep("scan");
          })}
          className="space-y-4"
        >
          <p className="text-sm text-ink-600">
            Pour activer le MFA, confirmez votre mot de passe.
          </p>
          <Field label="Mot de passe actuel" required error={errors.current?.message}>
            <Input
              {...register("current")}
              type="password"
              autoComplete="current-password"
              autoFocus
              invalid={!!errors.current}
            />
          </Field>
          <DialogActions
            onClose={onClose}
            submitLabel="Continuer"
            submitPending={enablePending}
            submitIcon={<ArrowRight className="h-4 w-4" />}
          />
        </form>
      </DialogShell>
    );
  }

  if (step === "scan") {
    return (
      <DialogShell title="Scanner le QR code" onClose={onClose}>
        <div className="space-y-4">
          <p className="text-sm text-ink-600">
            Dans votre application d'authentification (Google Authenticator,
            1Password, Authy…), scannez ce QR code :
          </p>
          {otpauthUrl ? (
            <div className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-4 text-center">
              <p className="font-mono text-[10px] text-ink-500">Clé secrète :</p>
              <p className="mt-1 break-all font-mono text-sm text-ink-900">{secret}</p>
              <p className="mt-2 break-all font-mono text-[10px] text-ink-500">{otpauthUrl}</p>
            </div>
          ) : (
            <PageSpinner label="Génération du secret…" />
          )}
          <DialogActions
            onClose={onClose}
            onPrevious={onClose}
            submitLabel="J'ai scanné — continuer"
            onClick={() => setStep("verify")}
          />
        </div>
      </DialogShell>
    );
  }

  return (
    <DialogShell title="Saisir le code à 6 chiffres" onClose={onClose}>
      <form
        onSubmit={handleSubmitCode((v) => onVerify(v.code))}
        className="space-y-4"
      >
        <p className="text-sm text-ink-600">
          Entrez le code à 6 chiffres affiché dans votre application d'authentification.
        </p>
        <Field label="Code TOTP" required error={errCode.code?.message}>
          <Input
            {...registerCode("code")}
            inputMode="numeric"
            maxLength={6}
            autoComplete="one-time-code"
            placeholder="000000"
            autoFocus
            invalid={!!errCode.code}
            className="text-center font-mono text-xl tracking-[0.4em]"
          />
        </Field>
        <DialogActions
          onClose={onClose}
          onPrevious={() => setStep("scan")}
          submitLabel="Activer"
          submitPending={verifyPending}
          submitIcon={<CheckCircle2 className="h-4 w-4" />}
        />
      </form>
    </DialogShell>
  );
}

function DisableMfaDialog({
  onClose,
  onDisable,
  disablePending,
}: {
  onClose: () => void;
  onDisable: (currentPassword: string) => void;
  disablePending: boolean;
}) {
  const { register, handleSubmit, formState: { errors } } = useForm<{ current: string }>({
    resolver: zodResolver(passwordOnlySchema),
  });
  return (
    <DialogShell title="Désactiver le MFA" onClose={onClose}>
      <form
        onSubmit={handleSubmit((v) => onDisable(v.current))}
        className="space-y-4"
      >
        <p className="text-sm text-ink-600">
          Pour désactiver le MFA, confirmez votre mot de passe. Cette action
          réduit la sécurité de votre compte.
        </p>
        <Field label="Mot de passe actuel" required error={errors.current?.message}>
          <Input
            {...register("current")}
            type="password"
            autoComplete="current-password"
            autoFocus
            invalid={!!errors.current}
          />
        </Field>
        <DialogActions
          onClose={onClose}
          submitLabel="Désactiver"
          submitPending={disablePending}
          variant="outline"
        />
      </form>
    </DialogShell>
  );
}

// ─── Sessions block ────────────────────────────────────────────────────────

function SessionsBlock({
  sessions,
  onRevokeOne,
  onRevokeAll,
  revokingOne,
  revokingAll,
}: {
  sessions: Session[];
  onRevokeOne: (id: string) => void;
  onRevokeAll: () => void;
  revokingOne: boolean;
  revokingAll: boolean;
}) {
  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center justify-between text-base">
          <span className="flex items-center gap-2">
            <Globe className="h-4 w-4 text-gold-600" />
            Sessions actives
          </span>
          {sessions.length > 1 && (
            <Button
              variant="outline"
              size="sm"
              onClick={onRevokeAll}
              isLoading={revokingAll}
            >
              Déconnecter les autres
            </Button>
          )}
        </CardTitle>
        <CardDescription>
          Chaque session est un navigateur ou un appareil connecté à votre
          compte. Révoquez les sessions que vous ne reconnaissez pas.
        </CardDescription>
      </CardHeader>
      <CardContent>
        <ul className="space-y-2">
          {sessions.length === 0 && (
            <p className="text-sm text-ink-500">Aucune session active.</p>
          )}
          {sessions.map((s) => (
            <li
              key={s.id}
              className="flex items-center justify-between rounded-md border border-ink-100 bg-canvas p-3"
            >
              <div>
                <p className="text-sm font-medium text-ink-900">
                  {s.device_name ?? "Session web"}
                  {s.is_current && (
                    <Badge variant="gold" className="ml-2">Actuelle</Badge>
                  )}
                </p>
                <p className="mt-0.5 text-[10px] text-ink-500">
                  IP {s.ip_address ?? "—"} ·{" "}
                  {(s.last_activity_at ?? s.last_used_at)
                    ? `Dernière activité ${(s.last_activity_at ?? s.last_used_at ?? "").slice(0, 16).replace("T", " ")}`
                    : "—"}
                </p>
              </div>
              {!s.is_current && (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => onRevokeOne(s.id)}
                  isLoading={revokingOne}
                >
                  Révoquer
                </Button>
              )}
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}

// ─── Tiny dialog shell (avoids pulling in a modal library) ───────────────

function DialogShell({
  title,
  onClose,
  children,
}: {
  title: string;
  onClose: () => void;
  children: React.ReactNode;
}) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/40 p-4">
      <div className="w-full max-w-md rounded-xl border border-ink-100 bg-canvas shadow-elevated">
        <div className="flex items-center justify-between border-b border-ink-100 px-5 py-3">
          <h3 className="font-display text-base text-ink-900">{title}</h3>
          <button
            type="button"
            onClick={onClose}
            className="text-ink-400 hover:text-ink-900"
            aria-label="Fermer"
          >
            <XCircle className="h-4 w-4" />
          </button>
        </div>
        <div className="p-5">{children}</div>
      </div>
    </div>
  );
}

function DialogActions({
  onClose,
  onPrevious,
  submitLabel,
  submitPending,
  submitIcon,
  variant = "primary",
}: {
  onClose: () => void;
  onPrevious?: () => void;
  submitLabel: string;
  submitPending?: boolean;
  submitIcon?: React.ReactNode;
  onClick?: () => void;
  variant?: "primary" | "outline";
}) {
  return (
    <div className="flex items-center justify-between border-t border-ink-100 pt-3">
      {onPrevious ? (
        <Button type="button" variant="ghost" size="sm" onClick={onPrevious}>
          Retour
        </Button>
      ) : (
        <Button type="button" variant="ghost" size="sm" onClick={onClose}>
          Annuler
        </Button>
      )}
      <Button
        type="submit"
        variant={variant}
        size="sm"
        isLoading={submitPending}
        leftIcon={submitPending ? <Spinner size={14} className="shrink-0" /> : submitIcon}
      >
        {submitLabel}
      </Button>
    </div>
  );
}
