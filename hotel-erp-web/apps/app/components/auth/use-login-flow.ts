"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { getApiClient, ApiError, setAuthToken } from "@/lib/api-client";
import { useAuth } from "@/components/auth/auth-provider";
import type { AuthSession } from "@hotel-erp/domain-types";

export type LoginStep =
  /** "credentials" — the user is entering email + password (or has just submitted) */
  | { step: "credentials"; email: string; password: string }
  /** "mfa" — server returned 202; we have a challenge token and need a TOTP code */
  | { step: "mfa"; challengeToken: string; userEmail: string; code: string };

export interface LoginFormState {
  step: LoginStep;
  loading: boolean;
  error: string | null;
}

const EMPTY_STEP: LoginStep = { step: "credentials", email: "", password: "" };

export interface UseLoginFlowResult {
  state: LoginFormState;
  setEmail: (v: string) => void;
  setPassword: (v: string) => void;
  setCode: (v: string) => void;
  /** Submit whatever step we're in. Resolves to `true` on full success. */
  submit: () => Promise<boolean>;
  /** Reset back to the credentials step. */
  reset: () => void;
}

/**
 * Orchestrates the 2-step login flow (credentials → optional MFA).
 *
 * - Calls `/auth/login`.
 * - On 200: stores the session and resolves true.
 * - On 202: parses `MfaChallengeRequired` from the error body and
 *   moves to the MFA step. Resolves false (caller stays on the page).
 * - On any other error: surfaces the message, stays on the current step.
 */
export function useLoginFlow(): UseLoginFlowResult {
  const router = useRouter();
  const t = useTranslations("auth.login");
  const tErrors = useTranslations("auth.errors");
  const { setSession } = useAuth();

  const [state, setState] = React.useState<LoginFormState>({
    step: EMPTY_STEP,
    loading: false,
    error: null,
  });

  const setEmail = React.useCallback((email: string) => {
    setState((s) => {
      if (s.step.step !== "credentials") return s;
      return { ...s, step: { ...s.step, email }, error: null };
    });
  }, []);

  const setPassword = React.useCallback((password: string) => {
    setState((s) => {
      if (s.step.step !== "credentials") return s;
      return { ...s, step: { ...s.step, password }, error: null };
    });
  }, []);

  const setCode = React.useCallback((code: string) => {
    setState((s) => {
      if (s.step.step !== "mfa") return s;
      // Allow only digits, cap at 6.
      const sanitized = code.replace(/\D/g, "").slice(0, 6);
      return { ...s, step: { ...s.step, code: sanitized }, error: null };
    });
  }, []);

  const reset = React.useCallback(() => {
    setState({ step: EMPTY_STEP, loading: false, error: null });
  }, []);

  const submit = React.useCallback(async (): Promise<boolean> => {
    setState((s) => ({ ...s, loading: true, error: null }));
    try {
      if (state.step.step === "credentials") {
        const client = getApiClient();
        const res = await client.login(state.step.email, state.step.password);
        // 200 path
        const session: AuthSession = res.data;
        setSession(session);
        setState({ step: EMPTY_STEP, loading: false, error: null });
        router.push("/dashboard");
        return true;
      } else {
        // MFA step
        const client = getApiClient();
        const res = await client.mfaChallenge(state.step.challengeToken, state.step.code);
        const session: AuthSession = res.data;
        setSession(session);
        setState({ step: EMPTY_STEP, loading: false, error: null });
        router.push("/dashboard");
        return true;
      }
    } catch (err) {
      // 202 MFA challenge response is signalled by ApiError(202)
      if (err instanceof ApiError && err.status === 202) {
        const body = (err.body ?? null) as
          | { data?: { challenge_token?: string; user_email?: string } }
          | null;
        const challengeToken = body?.data?.challenge_token;
        const userEmail =
          body?.data?.user_email ?? (state.step.step === "credentials" ? state.step.email : "");
        if (!challengeToken) {
          setState((s) => ({
            step: s.step,
            loading: false,
            error: tErrors("mfaMissingToken"),
          }));
          return false;
        }
        setState({
          step: { step: "mfa", challengeToken, userEmail, code: "" },
          loading: false,
          error: null,
        });
        return false;
      }
      setState((s) => ({
        step: s.step,
        loading: false,
        error: err instanceof Error ? err.message : t("genericError"),
      }));
      return false;
    }
  }, [state.step, setSession, router, t, tErrors]);

  return { state, setEmail, setPassword, setCode, submit, reset };
}
