"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { ArrowLeft, ScrollText, ArrowRight, Layers } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { usePolicies } from "@/hooks/queries/use-policies";
import { formatDate } from "@/lib/utils";
import type { PolicyType } from "@hotel-erp/domain-types";

const POLICY_TYPES: PolicyType[] = [
  "cancellation",
  "guarantee",
  "deposit",
  "no_show",
  "child",
  "extra_bed",
  "smoking",
  "pet",
  "tax",
  "service_fee",
  "city_tax",
  "vat",
];

export default function PoliciesIndexPage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/configuration">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("sections.policies.title")}</h1>
          <p className="text-sm text-gray-500">{t("sections.policies.subtitle")}</p>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {POLICY_TYPES.map((type) => (
          <PolicyTypeCard key={type} type={type} />
        ))}
      </div>
    </div>
  );
}

function PolicyTypeCard({ type }: { type: PolicyType }) {
  const t = useTranslations("configuration");
  const { data, isLoading, error } = usePolicies(type);
  const items = data?.data ?? [];
  const activeCount = items.filter((p) => p.is_active).length;

  return (
    <Link
      href={`/configuration/policies/${type}`}
      className="rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
    >
      <Card className="h-full transition-shadow hover:shadow-md">
        <CardHeader>
          <div className="flex items-start justify-between">
            <div className="flex h-9 w-9 items-center justify-center rounded-md bg-primary-50 text-primary-600">
              <ScrollText className="h-5 w-5" />
            </div>
            <ArrowRight className="h-4 w-4 text-gray-400" />
          </div>
          <CardTitle className="mt-3">{t(`policyType.${type}`)}</CardTitle>
          <CardDescription>
            <code className="text-xs">{type}</code>
          </CardDescription>
        </CardHeader>
        <CardContent>
          {isLoading ? (
            <PageSpinner label="" />
          ) : error ? (
            <p className="text-xs text-red-600">{error.message}</p>
          ) : items.length === 0 ? (
            <p className="text-xs text-gray-500">{t("sections.policies.empty")}</p>
          ) : (
            <div className="flex flex-wrap items-center gap-2 text-xs text-gray-500">
              <Badge variant="neutral">
                <Layers className="mr-1 h-3 w-3" />
                {items.length}
              </Badge>
              {activeCount > 0 && (
                <Badge variant="active">
                  {activeCount} active{activeCount > 1 ? "s" : ""}
                </Badge>
              )}
              <span>·</span>
              <span>MAJ: {formatDate(items[0]?.updated_at)}</span>
            </div>
          )}
        </CardContent>
      </Card>
    </Link>
  );
}
