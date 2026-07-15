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
import { useDepartment } from "@/hooks/queries/use-departments";
import { formatDate } from "@/lib/utils";

export default function DepartmentDetailPage() {
  const t = useTranslations("department.list");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const { data, isLoading, error } = useDepartment(params.id);
  const department = data?.data;

  if (isLoading) return <div className="container-page"><PageSpinner /></div>;
  if (error || !department) {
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
          <Link href="/departments">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div className="flex-1">
          <h1 className="text-2xl font-semibold text-gray-900">{department.name}</h1>
          <p className="text-sm text-gray-500">Code: {department.code}</p>
        </div>
        <Badge variant={department.is_active ? "active" : "draft"}>
          {department.is_active ? tc("active") : tc("inactive")}
        </Badge>
      </div>
      <Card>
        <CardHeader>
          <CardTitle>Informations</CardTitle>
        </CardHeader>
        <CardContent>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Row label="Description" value={department.description ?? "—"} className="sm:col-span-2" />
            <Row label="Parent" value={department.parent_id ?? "—"} />
            <Row label="Créé le" value={formatDate(department.created_at)} />
          </dl>
        </CardContent>
      </Card>
    </div>
  );
}

function Row({ label, value, className }: { label: string; value: React.ReactNode; className?: string }) {
  return (
    <div className={className}>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="mt-0.5 break-all text-sm text-gray-900">{value}</dd>
    </div>
  );
}
