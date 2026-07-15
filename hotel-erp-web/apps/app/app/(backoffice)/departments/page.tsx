"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Plus, Users2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Card, CardContent } from "@/components/ui/card";
import { Badge } from "@/components/ui/badge";
import { useDepartments } from "@/hooks/queries/use-departments";

export default function DepartmentsListPage() {
  const t = useTranslations("department.list");
  const tc = useTranslations("common");
  const { data, isLoading, error } = useDepartments();
  const items = data?.data ?? [];

  return (
    <div className="container-page space-y-6">
      <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
        </div>
        <Button asChild>
          <Link href="/departments/new">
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
          icon={Users2}
          title={t("empty")}
          action={
            <Button asChild>
              <Link href="/departments/new">
                <Plus className="h-4 w-4" />
                {t("new")}
              </Link>
            </Button>
          }
        />
      ) : (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((d) => (
            <Link
              key={d.id}
              href={`/departments/${d.id}`}
              className="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
            >
              <Card className="transition-shadow hover:shadow-md">
                <CardContent className="py-4">
                  <div className="flex items-start justify-between gap-2">
                    <div>
                      <div className="font-semibold text-gray-900">{d.name}</div>
                      <div className="text-xs text-gray-500">Code: {d.code}</div>
                    </div>
                    <Badge variant={d.is_active ? "active" : "draft"}>
                      {d.is_active ? tc("active") : tc("inactive")}
                    </Badge>
                  </div>
                  {d.description && (
                    <p className="mt-2 line-clamp-2 text-xs text-gray-500">{d.description}</p>
                  )}
                </CardContent>
              </Card>
            </Link>
          ))}
        </div>
      )}
    </div>
  );
}
