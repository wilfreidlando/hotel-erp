"use client";

import { useParams } from "next/navigation";
import { useTranslations } from "next-intl";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { useGroup } from "@/hooks/queries/use-groups";
import { useBrands } from "@/hooks/queries/use-brands";
import { formatDate } from "@/lib/utils";

export default function GroupDetailPage() {
  const t = useTranslations("group.list");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const { data, isLoading, error } = useGroup(params.id);
  const group = data?.data;
  const { data: brandsResult } = useBrands({ group_id: params.id });
  const brands = brandsResult?.data ?? [];

  if (isLoading) return <div className="container-page"><PageSpinner /></div>;
  if (error || !group) {
    return (
      <div className="container-page">
        <EmptyState variant="error" title={tc("error")} description={error?.message ?? "Not found"} />
      </div>
    );
  }

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/groups">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div className="flex-1">
          <h1 className="text-2xl font-semibold text-gray-900">{group.name}</h1>
          {group.legal_name && <p className="text-sm text-gray-500">{group.legal_name}</p>}
        </div>
        <Badge variant={group.is_active ? "active" : "draft"}>
          {group.is_active ? tc("active") : tc("inactive")}
        </Badge>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Row label="Pays" value={group.country_code} />
            <Row label="ID fiscal" value={group.tax_id ?? "—"} />
            <Row label="Créé le" value={formatDate(group.created_at)} />
            <Row label="Mis à jour" value={formatDate(group.updated_at)} />
          </dl>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Marques ({brands.length})</CardTitle>
        </CardHeader>
        <CardContent>
          {brands.length === 0 ? (
            <p className="text-sm text-gray-500">—</p>
          ) : (
            <ul className="divide-y">
              {brands.map((b) => (
                <li key={b.id} className="flex items-center justify-between py-2">
                  <Link
                    href={`/brands/${b.id}`}
                    className="font-medium text-gray-900 hover:text-primary-700"
                  >
                    {b.name}
                  </Link>
                  <span className="text-xs text-gray-500">{b.code}</span>
                </li>
              ))}
            </ul>
          )}
        </CardContent>
      </Card>
    </div>
  );
}

function Row({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="mt-0.5 text-sm text-gray-900">{value}</dd>
    </div>
  );
}
