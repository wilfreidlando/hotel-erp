"use client";

import { useTranslations } from "next-intl";
import { Badge } from "@/components/ui/badge";
import type { TerminalStatus } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<TerminalStatus, "success" | "warning" | "danger" | "neutral"> = {
  active: "success",
  revoked: "danger",
  lost: "warning",
  decommissioned: "neutral",
};

export interface TerminalStatusBadgeProps {
  status: TerminalStatus;
  className?: string;
}

export function TerminalStatusBadge({ status, className }: TerminalStatusBadgeProps) {
  const t = useTranslations("terminal.status");
  return (
    <Badge variant={STATUS_VARIANT[status]} className={className}>
      {t(status)}
    </Badge>
  );
}
