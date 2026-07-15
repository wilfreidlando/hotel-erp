"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { useRouter } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Hotel, Mail, Lock, KeyRound, ArrowLeft, AlertCircle } from "lucide-react";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Field, Input } from "@/components/ui/input";
import { useLoginFlow } from "@/components/auth/use-login-flow";
import { useAuth } from "@/components/auth/auth-provider";

const credentialsSchema = z.object({
  email: z.string().email("Email invalide"),
  password: z.string().min(8, "Min. 8 caractères"),
});
type CredentialsValues = z.infer<typeof credentialsSchema>;

const mfaSchema = z.object({
  code: z.string().regex(/^\d{6}$/, "Code à 6 chiffres"),
});
type MfaValues = z.infer<typeof mfaSchema>;

export default function LoginPage() {
  const t = useTranslations("auth.login");
  const tc = useTranslations("common");
  const tErrors = useTranslations("auth.errors");
  const flow = useLoginFlow();
  const { isAuthenticated, isLoading: authLoading } = useAuth();
  const router = useRouter();

  // If we're already signed in, bounce to the dashboard.
  React.useEffect(() => {
    if (!authLoading && isAuthenticated) {
      router.replace("/dashboard");
    }
  }, [authLoading, isAuthenticated, router]);

  if (flow.state.step.step === "credentials") {
    return (
      <CredentialsStep
        onSubmit={async (values) => {
          flow.setEmail(values.email);
          flow.setPassword(values.password);
          // submit on next tick to ensure state has been updated
          await Promise.resolve();
          await flow.submit();
        }}
        loading={flow.state.loading}
        error={flow.state.error}
      />
    );
  }
  return (
    <MfaStep
      userEmail={flow.state.step.userEmail}
      onBack={flow.reset}
      onSubmit={async (values) => {
        flow.setCode(values.code);
        await Promise.resolve();
        await flow.submit();
      }}
      loading={flow.state.loading}
      error={flow.state.error}
    />
  );
}

function CredentialsStep({
  onSubmit,
  loading,
  error,
}: {
  onSubmit: (values: CredentialsValues) => Promise<void>;
  loading: boolean;
  error: string | null;
}) {
  const t = useTranslations("auth.login");
  const tErrors = useTranslations("auth.errors");
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<CredentialsValues>({
    resolver: zodResolver(credentialsSchema),
    defaultValues: { email: "", password: "" },
  });

  return (
    <Card>
      <CardHeader className="space-y-3 text-center">
        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-primary-600 text-white shadow-md">
          <Hotel className="h-6 w-6" />
        </div>
        <CardTitle className="text-xl">{t("title")}</CardTitle>
        <CardDescription>{t("subtitle")}</CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit(onSubmit)} noValidate aria-label={t("title")}>
          {error && <ErrorBanner message={error} />}
          <div className="space-y-4">
            <Field
              label={t("email")}
              htmlFor="email"
              required
              error={errors.email?.message ?? tErrors("emailInvalid")}
            >
              <div className="relative">
                <Mail className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <Input
                  id="email"
                  type="email"
                  autoComplete="username"
                  inputSize="lg"
                  className="pl-9"
                  invalid={!!errors.email}
                  {...register("email")}
                />
              </div>
            </Field>
            <Field
              label={t("password")}
              htmlFor="password"
              required
              error={errors.password?.message ?? tErrors("passwordMin")}
            >
              <div className="relative">
                <Lock className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <Input
                  id="password"
                  type="password"
                  autoComplete="current-password"
                  inputSize="lg"
                  className="pl-9"
                  invalid={!!errors.password}
                  {...register("password")}
                />
              </div>
            </Field>
            <Button
              type="submit"
              variant="primary"
              size="lg"
              className="w-full"
              isLoading={loading}
            >
              {loading ? t("submitting") : t("submit")}
            </Button>
          </div>
          <p className="mt-6 text-center text-xs text-gray-500">
            {t("forgotPassword")}{" "}
            <Link href="/login" className="font-medium text-primary-600 hover:underline">
              {t("contactAdmin")}
            </Link>
          </p>
        </form>
      </CardContent>
    </Card>
  );
}

function MfaStep({
  userEmail,
  onBack,
  onSubmit,
  loading,
  error,
}: {
  userEmail: string;
  onBack: () => void;
  onSubmit: (values: MfaValues) => Promise<void>;
  loading: boolean;
  error: string | null;
}) {
  const t = useTranslations("auth.login");
  const tErrors = useTranslations("auth.errors");
  const {
    register,
    handleSubmit,
    setValue,
    watch,
    formState: { errors },
  } = useForm<MfaValues>({
    resolver: zodResolver(mfaSchema),
    defaultValues: { code: "" },
  });

  // Auto-submit when 6 digits are entered.
  const code = watch("code");
  React.useEffect(() => {
    if (/^\d{6}$/.test(code) && !loading) {
      void handleSubmit(onSubmit)();
    }
  }, [code, loading, handleSubmit, onSubmit]);

  // Auto-focus the code field on mount.
  const inputRef = React.useRef<HTMLInputElement | null>(null);
  React.useEffect(() => {
    const t = window.setTimeout(() => inputRef.current?.focus(), 100);
    return () => window.clearTimeout(t);
  }, []);

  return (
    <Card>
      <CardHeader className="space-y-3 text-center">
        <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-primary-600 text-white shadow-md">
          <KeyRound className="h-6 w-6" />
        </div>
        <CardTitle className="text-xl">{t("mfaTitle")}</CardTitle>
        <CardDescription>
          {t("mfaSubtitle", { email: userEmail })}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit(onSubmit)} noValidate aria-label={t("mfaTitle")}>
          {error && <ErrorBanner message={error} />}
          <div className="space-y-4">
            <Field
              label={t("mfaCode")}
              htmlFor="code"
              required
              error={errors.code?.message ?? tErrors("mfaCodeInvalid")}
            >
              <Input
                id="code"
                inputMode="numeric"
                pattern="[0-9]*"
                maxLength={6}
                autoComplete="one-time-code"
                inputSize="lg"
                className="text-center text-2xl tracking-[0.5em] font-semibold"
                invalid={!!errors.code}
                {...register("code", {
                  onChange: (e) => {
                    const sanitized = e.target.value.replace(/\D/g, "").slice(0, 6);
                    setValue("code", sanitized, { shouldValidate: false });
                  },
                })}
                ref={(el) => {
                  register("code").ref(el);
                  inputRef.current = el;
                }}
              />
            </Field>
            <Button
              type="submit"
              variant="primary"
              size="lg"
              className="w-full"
              isLoading={loading}
              disabled={code.length !== 6}
            >
              {loading ? t("verifying") : t("verify")}
            </Button>
            <Button
              type="button"
              variant="ghost"
              size="sm"
              className="w-full"
              onClick={onBack}
              disabled={loading}
            >
              <ArrowLeft className="h-4 w-4" />
              {t("backToCredentials")}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}

function ErrorBanner({ message }: { message: string }) {
  return (
    <div
      role="alert"
      className="mb-4 flex items-start gap-2 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
    >
      <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden />
      <span>{message}</span>
    </div>
  );
}
