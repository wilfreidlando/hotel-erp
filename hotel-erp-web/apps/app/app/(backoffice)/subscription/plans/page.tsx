"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Check, Sparkles, X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { useSubscriptionPlans, useCurrentSubscription } from "@/hooks/queries/use-subscription";
import { useSubscribe, useChangePlan } from "@/hooks/mutations/use-subscription-mutations";
import { cn } from "@/lib/utils";
import type { SubscriptionPlan } from "@hotel-erp/domain-types";

function formatPrice(cents: number, currency: string): string {
  return new Intl.NumberFormat("fr-FR", {
    style: "currency",
    currency,
    minimumFractionDigits: cents % 100 === 0 ? 0 : 2,
  }).format(cents / 100);
}

export default function PlansPage() {
  const t = useTranslations("subscription.plans");
  const { data, isLoading, error } = useSubscriptionPlans();
  const { data: currentResult } = useCurrentSubscription();
  const current = currentResult?.data ?? null;
  const subscribe = useSubscribe();
  const changePlan = useChangePlan();

  const items = (data?.data ?? []).slice().sort((a, b) => a.sort_order - b.sort_order);

  return (
    <div className="container-page space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
        <p className="mt-1 text-sm text-gray-500">{t("subtitle")}</p>
      </div>

      {isLoading ? (
        <PageSpinner label={t("loading")} />
      ) : error ? (
        <EmptyState variant="error" title={t("error")} description={error.message} />
      ) : items.length === 0 ? (
        <EmptyState title={t("empty")} />
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((plan) => {
            const isCurrent = current?.plan_id === plan.id;
            const isPopular = plan.sort_order === 1 && items.length > 2;
            return (
              <PlanCard
                key={plan.id}
                plan={plan}
                isCurrent={isCurrent}
                isPopular={isPopular}
                disabled={subscribe.isPending || changePlan.isPending}
                onSubscribe={async () => {
                  if (current) {
                    await changePlan.mutateAsync({ plan_id: plan.id });
                  } else {
                    await subscribe.mutateAsync({ plan_id: plan.id, trial: plan.trial_days > 0 });
                  }
                }}
              />
            );
          })}
        </div>
      )}
    </div>
  );
}

interface PlanCardProps {
  plan: SubscriptionPlan;
  isCurrent: boolean;
  isPopular: boolean;
  disabled: boolean;
  onSubscribe: () => Promise<void>;
}

function PlanCard({ plan, isCurrent, isPopular, disabled, onSubscribe }: PlanCardProps) {
  const t = useTranslations("subscription.plans");
  const tc = useTranslations("common");
  const [loading, setLoading] = React.useState(false);

  const handleClick = async () => {
    if (isCurrent || disabled) return;
    setLoading(true);
    try {
      await onSubscribe();
    } finally {
      setLoading(false);
    }
  };

  return (
    <Card
      className={cn(
        "relative flex h-full flex-col",
        isPopular && "border-primary-300 shadow-md",
        isCurrent && "border-green-300 ring-1 ring-green-200",
      )}
    >
      {isPopular && (
        <div className="absolute -top-3 right-4">
          <Badge variant="info">
            <Sparkles className="mr-1 h-3 w-3" />
            Populaire
          </Badge>
        </div>
      )}
      <CardHeader>
        <div className="flex items-start justify-between">
          <div>
            <CardTitle>{plan.name}</CardTitle>
            {plan.description && (
              <CardDescription className="mt-1">{plan.description}</CardDescription>
            )}
          </div>
        </div>
        <div className="mt-4 flex items-baseline gap-1">
          <span className="text-3xl font-bold text-gray-900">
            {formatPrice(plan.price_cents, plan.currency)}
          </span>
          <span className="text-sm text-gray-500">
            {plan.interval === "monthly" ? t("perMonth") : t("perYear")}
          </span>
        </div>
      </CardHeader>
      <CardContent className="flex flex-1 flex-col justify-between gap-4">
        <ul className="space-y-1.5 text-sm">
          <li className="flex items-center gap-2 text-gray-700">
            <Check className="h-4 w-4 text-green-600" />
            {t("maxEstablishments", { count: plan.max_establishments })}
          </li>
          <li className="flex items-center gap-2 text-gray-700">
            <Check className="h-4 w-4 text-green-600" />
            {t("maxRooms", { count: plan.max_rooms_per_establishment })}
          </li>
          <li className="flex items-center gap-2 text-gray-700">
            <Check className="h-4 w-4 text-green-600" />
            {t("maxUsers", { count: plan.max_users })}
          </li>
          {plan.trial_days > 0 && (
            <li className="flex items-center gap-2 text-primary-700">
              <Sparkles className="h-4 w-4" />
              {t("trial", { days: plan.trial_days })}
            </li>
          )}
          {plan.features.slice(0, 4).map((f) => (
            <li key={f} className="flex items-center gap-2 text-gray-700">
              <Check className="h-4 w-4 text-green-600" />
              {f}
            </li>
          ))}
        </ul>
        <Button
          onClick={handleClick}
          isLoading={loading}
          disabled={disabled || isCurrent}
          variant={isCurrent ? "outline" : "primary"}
          className="w-full"
        >
          {isCurrent ? (
            <>
              <Check className="h-4 w-4" />
              {t("currentPlan")}
            </>
          ) : (
            tc("add")
          )}
        </Button>
      </CardContent>
    </Card>
  );
}

// Suppress lint for unused Link import
void Link;
