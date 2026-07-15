"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Plus, Search } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input, Select } from "@/components/ui/input";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { EstablishmentCard } from "@/components/establishments";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import type { EstablishmentStatus } from "@hotel-erp/domain-types";

const STATUSES: EstablishmentStatus[] = ["draft", "active", "paused", "archived"];

export default function EstablishmentsListPage() {
  const t = useTranslations("establishment.list");
  const tc = useTranslations("common");
  const ts = useTranslations("establishment.status");
  const [search, setSearch] = React.useState("");
  const [status, setStatus] = React.useState<"" | EstablishmentStatus>("");
  const [debouncedSearch, setDebouncedSearch] = React.useState("");

  // 300ms debounce on the search input — keeps the request count sane
  // when the user is still typing.
  React.useEffect(() => {
    const id = window.setTimeout(() => setDebouncedSearch(search), 300);
    return () => window.clearTimeout(id);
  }, [search]);

  const { data, isLoading, error } = useEstablishments({
    search: debouncedSearch || undefined,
    status: status || undefined,
    per_page: 60,
  });

  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <Button asChild>
          <Link href="/establishments/new" aria-label={t("new")}>
            <Plus className="h-4 w-4" />
            {t("new")}
          </Link>
        </Button>
      </div>

      <div className="flex flex-col gap-2 sm:flex-row sm:items-center">
        <div className="relative w-full sm:max-w-sm">
          <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
          <Input
            type="search"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t("searchPlaceholder")}
            className="pl-9"
            aria-label={t("searchPlaceholder")}
          />
        </div>
        <div className="flex items-center gap-2">
          <label htmlFor="status-filter" className="text-sm text-gray-600">
            {t("filters.status")}:
          </label>
          <Select
            id="status-filter"
            value={status}
            onChange={(e) => setStatus(e.target.value as EstablishmentStatus | "")}
            className="w-40"
          >
            <option value="">{tc("all")}</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {ts(s)}
              </option>
            ))}
          </Select>
        </div>
        {(search || status) && (
          <Button
            variant="ghost"
            size="sm"
            onClick={() => {
              setSearch("");
              setStatus("");
            }}
          >
            {tc("reset")}
          </Button>
        )}
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error.message}
          action={
            <Button onClick={() => window.location.reload()}>{tc("retry")}</Button>
          }
        />
      ) : items.length === 0 ? (
        <EmptyState
          title={t("empty")}
          action={
            <Button asChild>
              <Link href="/establishments/new">
                <Plus className="h-4 w-4" />
                {t("new")}
              </Link>
            </Button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((e) => (
            <EstablishmentCard key={e.id} establishment={e} />
          ))}
        </div>
      )}
    </div>
  );
}
