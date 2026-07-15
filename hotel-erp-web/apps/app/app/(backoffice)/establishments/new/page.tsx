"use client";

import { useTranslations } from "next-intl";
import { EstablishmentForm } from "@/components/establishments";

export default function NewEstablishmentPage() {
  const t = useTranslations("establishment.form");
  return (
    <div className="container-page space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-gray-900">{t("title.create")}</h1>
      </div>
      <EstablishmentForm mode="create" />
    </div>
  );
}
