"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Plus, Tag } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Card, CardContent } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { useBrands } from "@/hooks/queries/use-brands";
import { useGroups } from "@/hooks/queries/use-groups";
import { formatDate } from "@/lib/utils";

export default function BrandsListPage() {
  const t = useTranslations("brand.list");
  const tc = useTranslations("common");
  const { data, isLoading, error } = useBrands();
  const { data: groupsResult } = useGroups();

  const items = data?.data ?? [];
  const groupById = new Map((groupsResult?.data ?? []).map((g) => [g.id, g]));

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <Button asChild>
          <Link href="/brands/new">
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
          icon={Tag}
          title={t("empty")}
          action={
            <Button asChild>
              <Link href="/brands/new">
                <Plus className="h-4 w-4" />
                {t("new")}
              </Link>
            </Button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((b) => (
            <Link
              key={b.id}
              href={`/brands/${b.id}`}
              className="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            >
              <Card className="transition-shadow hover:shadow-md">
                <CardContent className="py-4">
                  <div className="flex items-start justify-between gap-2">
                    <div>
                      <div className="font-semibold text-gray-900">{b.name}</div>
                      <div className="mt-0.5 text-xs text-gray-500">
                        {groupById.get(b.group_id)?.name ?? b.group_id}
                      </div>
                    </div>
                    <Badge variant={b.is_active ? "active" : "draft"}>
                      {b.is_active ? tc("active") : tc("inactive")}
                    </Badge>
                  </div>
                  {b.description && (
                    <p className="mt-2 line-clamp-2 text-xs text-gray-500">{b.description}</p>
                  )}
                  <div className="mt-3 text-xs text-gray-500">
                    Code: {b.code} · {t("createdAt")}: {formatDate(b.created_at)}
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
