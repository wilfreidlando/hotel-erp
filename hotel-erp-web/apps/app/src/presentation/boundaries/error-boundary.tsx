"use client";

import * as React from "react";
import { AlertTriangle, RefreshCw } from "lucide-react";
import { Button } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface ErrorBoundaryProps {
  children: React.ReactNode;
  fallback?: (err: Error, reset: () => void) => React.ReactNode;
}

interface ErrorBoundaryState {
  hasError: boolean;
  error: Error | null;
}

/**
 * React error boundary. Logs to console (replace with Sentry in prod).
 * Class component is required — React doesn't support error boundaries
 * via hooks.
 */
export class ErrorBoundary extends React.Component<ErrorBoundaryProps, ErrorBoundaryState> {
  override state: ErrorBoundaryState = { hasError: false, error: null };

  static getDerivedStateFromError(error: Error): ErrorBoundaryState {
    return { hasError: true, error };
  }

  override componentDidCatch(error: Error, info: React.ErrorInfo): void {
    // eslint-disable-next-line no-console
    console.error("[ErrorBoundary]", error, info.componentStack);
    if (typeof window !== "undefined" && process.env.NODE_ENV === "production") {
      window.dispatchEvent(
        new CustomEvent("hotel-erp:error", {
          detail: { error, info, source: "react-error-boundary" },
        }),
      );
    }
  }

  reset = (): void => {
    this.setState({ hasError: false, error: null });
  };

  override render(): React.ReactNode {
    if (this.state.hasError && this.state.error) {
      return this.props.fallback ? (
        this.props.fallback(this.state.error, this.reset)
      ) : (
        <DefaultFallback error={this.state.error} onRetry={this.reset} />
      );
    }
    return this.props.children;
  }
}

function DefaultFallback({ error, onRetry }: { error: Error; onRetry: () => void }) {
  return (
    <div className="flex min-h-screen flex-col items-center justify-center gap-6 bg-canvas p-8">
      <div className="flex h-16 w-16 items-center justify-center rounded-full bg-ruby-50 ring-1 ring-ruby-200">
        <AlertTriangle className="h-7 w-7 text-ruby-600" />
      </div>
      <div className="max-w-md text-center">
        <p className="text-micro uppercase tracking-[0.2em] text-ruby-600">Erreur</p>
        <h1 className="mt-3 font-display text-display-sm text-ink-900">
          Une erreur inattendue est survenue
        </h1>
        <p className="mt-3 text-sm text-ink-500 leading-relaxed">
          {friendlyApiMessage(error)}
        </p>
      </div>
      <Button onClick={onRetry} leftIcon={<RefreshCw className="h-4 w-4" />}>
        Réessayer
      </Button>
    </div>
  );
}
