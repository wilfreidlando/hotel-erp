"use client";

import { useMutation } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import { useSessionContext } from "@/application/session/session-provider";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { SignupArgs, SignupResult } from "@hotel-erp/api-client";

/**
 * Self-service signup mutation (Sprint 6B-1).
 *
 * Flow:
 *  1. `mutate(args)`  — POST /auth/signup
 *  2. On success      — persist the session, refresh the route
 *                       group, redirect to /onboarding
 *  3. On error        — surface the API error code via the toast
 *                       (so the wizard can render field-level
 *                       errors in a follow-up iteration)
 */
export function useSignup() {
  const { session, setSession } = useSessionContext();
  const router = useRouter();
  const toast = useToast();

  return useMutation<SignupResult, ApiError, SignupArgs>({
    mutationFn: async (args) => {
      const client = createApiClient({ session: null });
      return client.auth.signup(args);
    },
    onSuccess: async (result) => {
      // 1) Persist the new session (same as a login).
      // The `auth.signup` endpoint returns the same envelope as
      // `/auth/login`, so we reuse the same code path.
      const { persistSession, hydrateSession } = await import("@hotel-erp/auth");
      const persisted = await persistSession({
        token: result.token,
        user: result.user,
        ttlMs: 24 * 60 * 60 * 1000,
        establishmentId: result.tenant.establishment_id,
        locale: result.user.locale ?? "fr",
      });
      setSession(persisted);
      // 2) Make sure the SessionProvider reads the latest data.
      await hydrateSession();
      toast.success(`Bienvenue ${result.user.name.split(" ")[0] ?? ""} ! Votre essai est activé.`);
      // 3) Redirect to the onboarding wizard (built in 6B-1.1).
      router.push("/onboarding");
    },
    onError: (err) => {
      // 409 SIGNUP_EMAIL_TAKEN — show a friendly message and
      // suggest signing in.
      const code = err.code;
      if (code === "SIGNUP_EMAIL_TAKEN") {
        toast.error("Un compte existe déjà pour cette adresse. Connectez-vous.");
        return;
      }
      if (code === "SIGNUP_PLAN_INVALID") {
        toast.error("Ce plan n'est pas disponible. Choisissez un autre plan.");
        return;
      }
      toast.error(friendlyApiMessage(err, "l'inscription"));
    },
  });
}
