"use client";

import * as React from "react";
import { useTranslations } from "next-intl";
import { ChevronRight, Building2, Hotel, Tag } from "lucide-react";
import { cn } from "@/lib/utils";
import type { Brand, Establishment, Group } from "@hotel-erp/domain-types";

interface Node {
  id: string;
  label: string;
  type: "group" | "brand" | "establishment";
  href?: string;
  children: Node[];
  status?: string;
}

export interface EstablishmentHierarchyProps {
  groups: Group[];
  brandsByGroup: Record<string, Brand[]>;
  establishmentsByBrand: Record<string, Establishment[]>;
  /** Establishments with no brand are listed under "Sans marque" (per group). */
  establishmentsWithoutBrand: Establishment[];
  className?: string;
}

const ICONS: Record<Node["type"], React.ComponentType<{ className?: string }>> = {
  group: Building2,
  brand: Tag,
  establishment: Hotel,
};

/**
 * Renders the group > brand > establishment tree. Read-only for now.
 * Used on the dashboard or on a dedicated hierarchy view.
 */
export function EstablishmentHierarchy({
  groups,
  brandsByGroup,
  establishmentsByBrand,
  establishmentsWithoutBrand,
  className,
}: EstablishmentHierarchyProps) {
  const trees: Node[] = groups.map((g) => {
    const brands = brandsByGroup[g.id] ?? [];
    const noBrand = establishmentsWithoutBrand.filter((e) => e.group_id === g.id);
    const brandChildren: Node[] = brands.map((b) => {
      const establishments = establishmentsByBrand[b.id] ?? [];
      return {
        id: b.id,
        type: "brand",
        label: b.name,
        href: `/brands/${b.id}`,
        status: b.is_active ? "active" : "inactive",
        children: establishments.map((e) => ({
          id: e.id,
          type: "establishment",
          label: e.name,
          href: `/establishments/${e.id}`,
          status: e.status,
          children: [],
        })),
      };
    });
    if (noBrand.length > 0) {
      brandChildren.push({
        id: `${g.id}-no-brand`,
        type: "brand",
        label: "Sans marque",
        children: noBrand.map((e) => ({
          id: e.id,
          type: "establishment",
          label: e.name,
          href: `/establishments/${e.id}`,
          status: e.status,
          children: [],
        })),
      });
    }
    return {
      id: g.id,
      type: "group",
      label: g.name,
      href: `/groups/${g.id}`,
      status: g.is_active ? "active" : "inactive",
      children: brandChildren,
    };
  });

  if (trees.length === 0) {
    return null;
  }

  return (
    <ul className={cn("space-y-1", className)} role="tree">
      {trees.map((t) => (
        <TreeNode key={t.id} node={t} />
      ))}
    </ul>
  );
}

function TreeNode({ node, depth = 0 }: { node: Node; depth?: number }) {
  const tCommon = useTranslations("common");
  const [open, setOpen] = React.useState(depth < 1);
  const Icon = ICONS[node.type];
  const hasChildren = node.children.length > 0;

  return (
    <li role="treeitem" aria-expanded={hasChildren ? open : undefined}>
      <div
        className={cn(
          "group flex items-center gap-2 rounded-md px-2 py-1.5 text-sm",
          "hover:bg-gray-50",
        )}
        style={{ paddingLeft: `${depth * 16 + 8}px` }}
      >
        {hasChildren ? (
          <button
            type="button"
            onClick={() => setOpen((o) => !o)}
            aria-label={open ? tCommon("collapse") : tCommon("expand")}
            className="-ml-1 flex h-5 w-5 items-center justify-center rounded text-gray-400 hover:text-gray-700"
          >
            <ChevronRight
              className={cn("h-3.5 w-3.5 transition-transform", open && "rotate-90")}
            />
          </button>
        ) : (
          <span className="w-5" />
        )}
        <Icon className="h-4 w-4 text-gray-500" aria-hidden />
        {node.href ? (
          <a href={node.href} className="truncate font-medium text-gray-900 hover:text-primary-700">
            {node.label}
          </a>
        ) : (
          <span className="truncate font-medium text-gray-900">{node.label}</span>
        )}
        {node.status && (
          <span className="ml-auto text-xs text-gray-500">{node.status}</span>
        )}
      </div>
      {hasChildren && open && (
        <ul role="group" className="space-y-0.5">
          {node.children.map((c) => (
            <TreeNode key={c.id} node={c} depth={depth + 1} />
          ))}
        </ul>
      )}
    </li>
  );
}
