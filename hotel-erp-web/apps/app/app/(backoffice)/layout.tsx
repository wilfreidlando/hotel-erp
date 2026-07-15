"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Sidebar } from "@/components/layout/sidebar";
import { Header } from "@/components/layout/header";
import { PageSpinner } from "@/components/ui/spinner";
import { useAuth } from "@/components/auth/auth-provider";

/**
 * Back-office layout — manager-facing, online-only.
 *
 * Two-column shell:
 * - Sidebar (fixed, 256px) with the main navigation
 * - Main content area with a sticky header
 *
 * PowerSync stays mounted (per Providers.tsx) but the back-office
 * routes never read from it.
 *
 * Auth: this layout is the single guard for every (backoffice) route.
 * When no session is present it redirects to /login.
 */
export default function BackofficeLayout({ children }: { children: React.ReactNode }) {
  const { isAuthenticated, isLoading } = useAuth();
  const router = useRouter();

  React.useEffect(() => {
    if (!isLoading && !isAuthenticated) {
      router.replace("/login");
    }
  }, [isLoading, isAuthenticated, router]);

  if (isLoading || !isAuthenticated) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-gray-50">
        <PageSpinner label="Chargement de la session…" />
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-50">
      <Sidebar />
      <div className="md:pl-64">
        <Header />
        <main className="min-h-[calc(100vh-4rem)]">{children}</main>
      </div>
    </div>
  );
}
