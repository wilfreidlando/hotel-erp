"use client";

import * as React from "react";
import Link from "next/link";
import { useTranslations } from "next-intl";
import { Settings, FileText, Wallet, ScrollText, ArrowRight } from "lucide-react";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { cn } from "@/lib/utils";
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

interface NavCard {
  href: string;
  icon: React.ComponentType<{ className?: string }>;
  titleKey: string;
  descriptionKey: string;
  /** Optional badge for the section size. */
  badge?: string;
}

export default function ConfigurationIndexPage() {
  const t = useTranslations("configuration");

  const sections: NavCard[] = [
    {
      href: "/configuration/policies",
      icon: ScrollText,
      titleKey: "sections.policies.title",
      descriptionKey: "sections.policies.subtitle",
    },
    {
      href: "/configuration/document-sequences",
      icon: FileText,
      titleKey: "sections.documentSequences.title",
      descriptionKey: "sections.documentSequences.subtitle",
    },
    {
      href: "/configuration/payment-methods",
      icon: Wallet,
      titleKey: "sections.paymentMethods.title",
      descriptionKey: "sections.paymentMethods.subtitle",
    },
  ];

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-3">
        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-600">
          <Settings className="h-5 w-5" />
        </div>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">{t("title")}</h1>
          <p className="text-sm text-gray-500">{t("subtitle")}</p>
        </div>
      </div>

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {sections.map(({ href, icon: Icon, titleKey, descriptionKey }) => (
          <Link
            key={href}
            href={href}
            className="group rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500"
          >
            <Card className="h-full transition-shadow hover:shadow-md">
              <CardHeader>
                <div className="flex items-start justify-between">
                  <div className="flex h-9 w-9 items-center justify-center rounded-md bg-primary-50 text-primary-600">
                    <Icon className="h-5 w-5" />
                  </div>
                  <ArrowRight className="h-4 w-4 text-gray-400 transition-transform group-hover:translate-x-0.5 group-hover:text-primary-500" />
                </div>
                <CardTitle className="mt-3">{t(titleKey)}</CardTitle>
                <CardDescription>{t(descriptionKey)}</CardDescription>
              </CardHeader>
            </Card>
          </Link>
        ))}
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{t("sections.policies.title")}</CardTitle>
          <CardDescription>{t("sections.policies.subtitle")}</CardDescription>
        </CardHeader>
        <CardContent>
          <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
            {POLICY_TYPES.map((type) => (
              <Link
                key={type}
                href={`/configuration/policies/${type}`}
                className={cn(
                  "rounded-md border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700",
                  "transition-colors hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700",
                )}
              >
                {t(`policyType.${type}`)}
              </Link>
            ))}
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
