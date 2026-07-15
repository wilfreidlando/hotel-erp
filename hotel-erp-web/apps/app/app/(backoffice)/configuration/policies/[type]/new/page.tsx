"use client";

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useTranslations } from "next-intl";
import { ArrowLeft } from "lucide-react";
import { Button } from "@/components/ui/button";
import { PolicyForm } from "@/components/configuration/policy-form";
import type { PolicyType } from "@hotel-erp/domain-types";

const VALID_TYPES: PolicyType[] = [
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

export default function NewPolicyPage() {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const params = useParams<{ type: string }>();
  const type = params?.type as PolicyType;
  const valid = VALID_TYPES.includes(type);

  if (!valid) {
    return (
      <div className="container-page">
        <p className="text-sm text-red-600">Type de politique invalide: {type}</p>
      </div>
    );
  }

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href={`/configuration/policies/${type}`}>
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">
            {t("sections.policies.new")} — {t(`policyType.${type}`)}
          </h1>
        </div>
      </div>
      <PolicyForm type={type} mode="create" />
    </div>
  );
}
