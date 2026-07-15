"use client";

import { useTranslations } from "next-intl";
import { useParams } from "next/navigation";
import { EstablishmentForm } from "@/components/establishments";
import { useEstablishment } from "@/hooks/queries/use-establishments";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Button } from "@/components/ui/button";

export default function EditEstablishmentPage() {
  const t = useTranslations("establishment.form");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const { data, isLoading, error } = useEstablishment(params.id);
  const establishment = data?.data;

  if (isLoading) return <div className="container-page"><PageSpinner /></div>;
  if (error || !establishment) {
    return (
      <div className="container-page">
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error?.message ?? "Not found"}
        />
      </div>
    );
  }

  return (
    <div className="container-page space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-gray-900">{t("title.edit")}</h1>
        <p className="mt-1 text-sm text-gray-500">{establishment.name}</p>
      </div>
      <EstablishmentForm mode="edit" initial={establishment} />
    </div>
  );
}
