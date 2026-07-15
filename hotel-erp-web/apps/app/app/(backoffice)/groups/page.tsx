"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Plus, Building2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Card, CardContent } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { useGroups } from "@/hooks/queries/use-groups";
import { formatDate } from "@/lib/utils";

export default function GroupsListPage() {
  const t = useTranslations("group.list");
  const tc = useTranslations("common");
  const tg = useTranslations("group.form");
  const { data, isLoading, error } = useGroups();

  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <Button asChild>
          <Link href="/groups/new">
            <Plus className="h-4 w-4" />
            {t("new")}
          </Link>
        </Button>
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={tc("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState
          icon={Building2}
          title={t("empty")}
          action={
            <Button asChild>
              <Link href="/groups/new">
                <Plus className="h-4 w-4" />
                {t("new")}
              </Link>
            </Button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
          {items.map((g) => (
            <Link
              key={g.id}
              href={`/groups/${g.id}`}
              className="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            >
              <Card className="transition-shadow hover:shadow-md">
                <CardContent className="py-4">
                  <div className="flex items-start justify-between gap-2">
                    <div>
                      <div className="font-semibold text-gray-900">{g.name}</div>
                      {g.legal_name && (
                        <div className="text-xs text-gray-500">{g.legal_name}</div>
                      )}
                    </div>
                    <Badge variant={g.is_active ? "active" : "draft"}>
                      {g.is_active ? tc("active") : tc("inactive")}
                    </Badge>
                  </div>
                  <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500">
                    <span>{tg("country")}: {g.country_code}</span>
                    {g.tax_id && <span>{tg("taxId")}: {g.tax_id}</span>}
                    <span>{tg("created")}: {formatDate(g.created_at)}</span>
                  </div>
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
