"use client";

import { useTranslations } from "next-intl";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";
import { TerminalRegisterForm } from "@/components/terminals";

export default function NewTerminalPage() {
  const t = useTranslations("terminal.list");
  const tc = useTranslations("common");
  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/terminals">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <h1 className="text-2xl font-semibold text-gray-900">{t("new")}</h1>
      </div>
      <TerminalRegisterForm />
    </div>
  );
}
