"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { CalendarClock, CreditCard, Sparkles, Trash2, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { ConfirmDialog } from "@/components/ui/confirm-dialog";
import { useCurrentSubscription } from "@/hooks/queries/use-subscription";
import { useCancelSubscription } from "@/hooks/mutations/use-subscription-mutations";
import { formatDate, formatDateTime } from "@/lib/utils";
import type { SubscriptionStatus } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<SubscriptionStatus, "active" | "warning" | "danger" | "info" | "draft"> = {
  active: "active",
  trialing: "info",
  past_due: "warning",
  paused: "warning",
  canceled: "danger",
  expired: "draft",
};

export default function SubscriptionPage() {
  const t = useTranslations("subscription.current");
  const ts = useTranslations("subscription.status");
  const tc = useTranslations("common");
  const router = useRouter();
  const { data, isLoading, error } = useCurrentSubscription();
  const cancel = useCancelSubscription();
  const [confirmCancel, setConfirmCancel] = React.useState(false);

  const subscription = data?.data ?? null;

  return (
    <div className="container-page space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
        <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
      </div>

      {isLoading ? (
        <PageSpinner label={tc("loading")} />
      ) : error ? (
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error.message}
        />
      ) : !subscription ? (
        <EmptyState
          icon={Sparkles}
          title={t("noSubscription")}
          action={
            <Button asChild>
              <Link href="/subscription/plans">{t("subscribeCta")}</Link>
            </Button>
          }
        />
      ) : (
        <>
          <Card>
            <CardHeader>
              <div className="flex items-start justify-between">
                <div>
                  <CardTitle className="flex items-center gap-2">
                    <CreditCard className="h-5 w-5 text-primary-600" />
                    {subscription.plan.name}
                  </CardTitle>
                  <CardDescription>
                    {subscription.plan.description}
                  </CardDescription>
                </div>
                <Badge variant={STATUS_VARIANT[subscription.status]}>
                  {ts(subscription.status)}
                </Badge>
              </div>
            </CardHeader>
            <CardContent>
              <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <Row
                  label={t("currentPlan")}
                  value={`${subscription.plan.name} (${subscription.plan.code})`}
                />
                <Row label={t("status")} value={ts(subscription.status)} />
                <Row
                  label={t("renewsOn")}
                  icon={<CalendarClock className="h-3.5 w-3.5" />}
                  value={formatDate(subscription.current_period_end)}
                />
                {subscription.trial_ends_at && (
                  <Row
                    label={t("trialEndsAt")}
                    icon={<Sparkles className="h-3.5 w-3.5" />}
                    value={formatDate(subscription.trial_ends_at)}
                  />
                )}
                {subscription.canceled_at && (
                  <Row
                    label={t("canceledAt")}
                    value={formatDateTime(subscription.canceled_at)}
                  />
                )}
                <Row
                  label={t("currentPeriod")}
                  value={`${formatDate(subscription.current_period_start)} → ${formatDate(subscription.current_period_end)}`}
                  className="sm:col-span-2"
                />
              </dl>
            </CardContent>
          </Card>

          <div className="flex flex-wrap items-center gap-2">
            <Button asChild variant="outline">
              <Link href="/subscription/plans">
                <CreditCard className="h-4 w-4" />
                {t("managePlan")}
              </Link>
            </Button>
            {subscription.status !== "canceled" && (
              <Button variant="danger" onClick={() => setConfirmCancel(true)}>
                <Trash2 className="h-4 w-4" />
                {t("cancel")}
              </Button>
            )}
          </div>
        </>
      )}

      <ConfirmDialog
        open={confirmCancel}
        onClose={() => setConfirmCancel(false)}
        onConfirm={async () => {
          await cancel.mutateAsync({ at_period_end: true });
          setConfirmCancel(false);
          router.refresh();
        }}
        title={t("confirmCancel.title")}
        description={t("confirmCancel.message")}
        confirmLabel={t("cancel")}
        loading={cancel.isPending}
      />
    </div>
  );
}

function Row({
  label,
  value,
  className,
  icon,
}: {
  label: string;
  value: React.ReactNode;
  className?: string;
  icon?: React.ReactNode;
}) {
  return (
    <div className={className}>
      <dt className="flex items-center gap-1 text-xs uppercase tracking-wide text-gray-500">
        {icon}
        {label}
      </dt>
      <dd className="mt-0.5 text-sm text-gray-900">{value}</dd>
    </div>
  );
}

// Suppress lint for unused X import
void X;
