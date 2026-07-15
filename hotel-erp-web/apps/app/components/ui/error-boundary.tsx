"use client";

import * as React from "react";
import { useTranslations } from "next-intl";
import { AlertCircle } from "lucide-react";

interface ErrorBoundaryProps {
  children: React.ReactNode;
  fallback?: React.ReactNode;
  onError?: (error: Error, info: React.ErrorInfo) => void;
}

interface ErrorBoundaryState {
  hasError: boolean;
  error: Error | null;
}

/**
 * Catches render-time errors below it in the tree and shows a
 * fallback. Logs the error to the console (replace with Sentry in
 * production).
 *
 * Class component is required by React — error boundaries cannot be
 * written as functional components. The translated fallback is
 * rendered by a child functional component that subscribes to
 * next-intl via `useTranslations`.
 */
export class ErrorBoundary extends React.Component<ErrorBoundaryProps, ErrorBoundaryState> {
  override state: ErrorBoundaryState = { hasError: false, error: null };

  static getDerivedStateFromError(error: Error): ErrorBoundaryState {
    return { hasError: true, error };
  }

  override componentDidCatch(error: Error, info: React.ErrorInfo): void {
    // eslint-disable-next-line no-console
    console.error("[ErrorBoundary]", error, info.componentStack);

    // Production hook: dispatch a `hotel-erp:error` CustomEvent on
    // `window` so a top-level listener (mounted by the Sentry
    // integration, when it lands) can forward the error to Sentry
    // without coupling this component to the SDK. The detail payload
    // matches the standard Sentry captureException signature so the
    // listener does not need to transform it.
    if (typeof window !== "undefined" && process.env.NODE_ENV === "production") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, info, source: "react-error-boundary" },
        }),
      );
    }

    this.props.onError?.(error, info);
  }

  override render(): React.ReactNode {
    if (this.state.hasError) {
      if (this.props.fallback) return this.props.fallback;
      return (
        <ErrorBoundaryFallback
          error={this.state.error}
          onRetry={() => {
            // Hard reload is the safest recovery for an unknown
            // render-time failure inside a Client Component tree:
            // it re-fetches the route bundle, re-runs the providers,
            // and drops any stale in-memory state that contributed
            // to the error. Cheaper than `setState({ hasError:
            // false })`, which would re-enter the same broken tree.
            if (typeof window !== "undefined") {
              window.location.reload();
              return;
            }
            this.setState({ hasError: false, error: null });
          }}
        />
      );
    }
    return this.props.children;
  }
}

function ErrorBoundaryFallback({ error, onRetry }: { error: Error | null; onRetry: () => void }) {
  const t = useTranslations("errors.boundary");
  return (
    <div
      role="alert"
      className="flex flex-col items-center justify-center gap-3 rounded-md border border-red-200 bg-red-50 p-6 text-center"
    >
      <AlertCircle className="h-8 w-8 text-red-500" aria-hidden />
      <h2 className="text-sm font-semibold text-red-900">{t("title")}</h2>
      <p className="text-xs text-red-700">
        {error?.message ?? t("unknownError")}
      </p>
      <button
        type="button"
        onClick={onRetry}
        className="rounded border border-red-300 bg-white px-3 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
      >
        {t("retry")}
      </button>
    </div>
  );
}
