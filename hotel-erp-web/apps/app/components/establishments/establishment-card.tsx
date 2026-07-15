"use client";

import { useTranslations } from "next-intl";
import Link from "next/link";
import { Building2, MapPin, Star } from "lucide-react";
import type { Establishment } from "@hotel-erp/domain-types";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from "@/components/ui/card";
import { cn, truncate } from "@/lib/utils";

const STATUS_BADGE: Record<
  Establishment["status"],
  "draft" | "active" | "paused" | "archived"
> = {
  draft: "draft",
  active: "active",
  paused: "paused",
  archived: "archived",
};

export interface EstablishmentCardProps {
  establishment: Establishment;
  className?: string;
}

export function EstablishmentCard({ establishment, className }: EstablishmentCardProps) {
  const t = useTranslations("establishment.status");

  return (
    <Link
      href={`/establishments/${establishment.id}`}
      className={cn(
        "block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 rounded-lg",
        className,
      )}
      aria-label={`${establishment.name} — ${t(establishment.status)}`}
    >
      <Card className="transition-shadow hover:shadow-md">
        <CardHeader>
          <div className="flex items-start justify-between gap-2">
            <div className="min-w-0 flex-1">
              <CardTitle className="truncate">{establishment.name}</CardTitle>
              {establishment.legal_name && (
                <CardDescription className="truncate">
                  {establishment.legal_name}
                </CardDescription>
              )}
            </div>
            <Badge variant={STATUS_BADGE[establishment.status]}>
              {t(establishment.status)}
            </Badge>
          </div>
        </CardHeader>
        <CardContent className="space-y-2">
          <div className="flex items-center gap-2 text-sm text-gray-600">
            <Building2 className="h-4 w-4 text-gray-400" aria-hidden />
            <span className="truncate">{establishment.country_code}</span>
            <span aria-hidden>·</span>
            <span className="truncate">{establishment.currency}</span>
            {establishment.star_rating !== null && (
              <>
                <span aria-hidden>·</span>
                <span className="flex items-center gap-0.5">
                  <Star className="h-3.5 w-3.5 fill-yellow-400 text-yellow-400" aria-hidden />
                  {establishment.star_rating}
                </span>
              </>
            )}
          </div>
          {establishment.address?.city && (
            <div className="flex items-center gap-2 text-xs text-gray-500">
              <MapPin className="h-3.5 w-3.5" aria-hidden />
              <span className="truncate">
                {truncate(
                  [establishment.address.city, establishment.address.country].filter(Boolean).join(", "),
                  60,
                )}
              </span>
            </div>
          )}
        </CardContent>
      </Card>
    </Link>
  );
}
