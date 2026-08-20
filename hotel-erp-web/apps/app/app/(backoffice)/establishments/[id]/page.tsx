"use client";

/**
 * M1 — Page détail d'un établissement.
 *
 * Affiche tout ce qu'un gérant a besoin pour comprendre son hôtel :
 *  - Identité légale (raison sociale, classement, coordonnées GPS)
 *  - Devise et langues actives
 *  - Cycle de vie (statut : en attente, validé, actif, en pause, archivé)
 *  - Structure physique (nb bâtiments, ailes, étages, chambres)
 *  - Liens rapides vers les sous-pages (structure, terminaux, chambres, taxes)
 *
 * Langage hôtelier — pas de jargon technique. Les libellés sont
 * parlables par un directeur d'hôtel.
 */

import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import {
  PageHeader,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
} from "@/presentation/primitives";
import {
  Building2,
  Hotel,
  Globe,
  Phone,
  MapPin,
  Star,
  Users,
  Smartphone,
  Wallet,
  Settings,
  Layers,
  ListChecks,
} from "lucide-react";

const STATUS_LABEL: Record<string, { label: string; variant: "muted" | "warning" | "success" | "info" }> = {
  draft: { label: "En attente", variant: "muted" },
  pending_validation: { label: "En attente de validation", variant: "warning" },
  active: { label: "Actif", variant: "success" },
  paused: { label: "En pause", variant: "warning" },
  archived: { label: "Archivé", variant: "muted" },
};

export default function EstablishmentDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { session } = useSessionContext();

  const { data, isLoading } = useQuery({
    queryKey: ["establishment", id],
    queryFn: async () => {
      if (!session) throw new Error("Session absente");
      const client = createApiClient({ session });
      const res = await client.establishments.getEstablishment(id);
      return res.data;
    },
    enabled: !!session && !!id,
  });

  if (isLoading) return <PageSpinner label="Chargement de l'établissement…" />;
  if (!data) {
    return (
      <EmptyState
        title="Établissement introuvable"
        description="L'établissement demandé n'existe pas ou n'est pas accessible."
      />
    );
  }

  const est = data;
  const status = STATUS_LABEL[est.status ?? "draft"] ?? STATUS_LABEL.draft!;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker={`Module 1 · Établissement`}
        title={est.legal_name ?? est.name}
        description={`${est.address?.city ?? "—"}, ${est.address?.country ?? "—"} · ${est.star_rating ?? "—"} ★`}
        actions={
          <div className="flex items-center gap-2">
            {(est.status === "draft" || est.status === "paused") && (
              <Link href={`/establishments/${est.id}/setup`}>
                <Button variant="gold" size="sm" leftIcon={<Settings className="h-3.5 w-3.5" />}>
                  Mettre en exploitation
                </Button>
              </Link>
            )}
            <Badge variant={status.variant} dot>
              {status.label}
            </Badge>
          </div>
        }
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Identité */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Hotel className="h-4 w-4" />
              Identité
            </CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <Row icon={<Star className="h-3.5 w-3.5" />} label="Classement" value={`${est.star_rating ?? "—"} ★`} />
              <Row icon={<MapPin className="h-3.5 w-3.5" />} label="Adresse" value={est.address ? `${est.address.city ?? "—"}, ${est.address.country ?? "—"}` : "—"} />
              <Row icon={<Phone className="h-3.5 w-3.5" />} label="Téléphone" value={est.address?.city ?? "—"} />
              <Row icon={<Globe className="h-3.5 w-3.5" />} label="Site web" value={est.settings?.website as string ?? "—"} />
            </dl>
          </CardContent>
        </Card>

        {/* Tarification et langues */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Wallet className="h-4 w-4" />
              Tarification & langues
            </CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <Row icon={<Wallet className="h-3.5 w-3.5" />} label="Devise de référence" value={est.currency ?? "—"} />
              <Row icon={<ListChecks className="h-3.5 w-3.5" />} label="Fuseau horaire" value={est.timezone} />
              <Row icon={<Globe className="h-3.5 w-3.5" />} label="Catégorie" value={est.category ?? "—"} />
            </dl>
          </CardContent>
        </Card>

        {/* Structure */}
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Layers className="h-4 w-4" />
              Structure
            </CardTitle>
          </CardHeader>
          <CardContent>
            <dl className="space-y-3 text-sm">
              <Row icon={<Building2 className="h-3.5 w-3.5" />} label="Bâtiments" value="Voir la structure" />
              <Row icon={<Users className="h-3.5 w-3.5" />} label="Chambres" value="Voir le plan" />
              <Row icon={<Smartphone className="h-3.5 w-3.5" />} label="Terminaux" value="Voir les terminaux" />
            </dl>
          </CardContent>
        </Card>
      </div>

      {/* Accès rapides */}
      <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <Link
          href={`/establishments/${est.id}/buildings`}
          className="rounded-md border border-ink-200 bg-canvas p-4 hover:border-gold-500 hover:shadow-elevated transition-all"
        >
          <div className="flex items-center gap-3">
            <Building2 className="h-5 w-5 text-gold-600" />
            <div>
              <div className="text-sm font-medium text-ink-900">Structure physique</div>
              <div className="text-xs text-ink-500">Bâtiments · ailes · étages</div>
            </div>
          </div>
        </Link>
        <Link
          href="/rooms/rack"
          className="rounded-md border border-ink-200 bg-canvas p-4 hover:border-gold-500 hover:shadow-elevated transition-all"
        >
          <div className="flex items-center gap-3">
            <Star className="h-5 w-5 text-gold-600" />
            <div>
              <div className="text-sm font-medium text-ink-900">Plan des chambres</div>
              <div className="text-xs text-ink-500">État temps réel · code couleur</div>
            </div>
          </div>
        </Link>
        <Link
          href="/rooms/cartography"
          className="rounded-md border border-ink-200 bg-canvas p-4 hover:border-gold-500 hover:shadow-elevated transition-all"
        >
          <div className="flex items-center gap-3">
            <MapPin className="h-5 w-5 text-gold-600" />
            <div>
              <div className="text-sm font-medium text-ink-900">Cartographie</div>
              <div className="text-xs text-ink-500">Plan d'étage cliquable</div>
            </div>
          </div>
        </Link>
        <Link
          href="/rooms"
          className="rounded-md border border-ink-200 bg-canvas p-4 hover:border-gold-500 hover:shadow-elevated transition-all"
        >
          <div className="flex items-center gap-3">
            <Users className="h-5 w-5 text-gold-600" />
            <div>
              <div className="text-sm font-medium text-ink-900">Toutes les chambres</div>
              <div className="text-xs text-ink-500">Liste, filtres, photos</div>
            </div>
          </div>
        </Link>
        <Link
          href="/configuration?tab=taxes"
          className="rounded-md border border-ink-200 bg-canvas p-4 hover:border-gold-500 hover:shadow-elevated transition-all"
        >
          <div className="flex items-center gap-3">
            <Wallet className="h-5 w-5 text-gold-600" />
            <div>
              <div className="text-sm font-medium text-ink-900">Devise, taxes, langues</div>
              <div className="text-xs text-ink-500">Configuration tarifaire</div>
            </div>
          </div>
        </Link>
      </div>
    </div>
  );
}

function Row({
  icon,
  label,
  value,
}: {
  icon: React.ReactNode;
  label: string;
  value: React.ReactNode;
}) {
  return (
    <div className="flex items-start gap-2">
      <span className="mt-0.5 text-ink-500">{icon}</span>
      <div className="flex-1">
        <div className="text-xs uppercase tracking-wider text-ink-500">{label}</div>
        <div className="mt-0.5 text-sm text-ink-900">{value}</div>
      </div>
    </div>
  );
}