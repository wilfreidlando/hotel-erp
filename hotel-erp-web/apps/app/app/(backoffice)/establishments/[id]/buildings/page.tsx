"use client";

/**
 * M1 — Buildings / Wings / Floors treeview (Sprint C3).
 *
 * Operator flow:
 *   1. Pick a building → see its wings
 *   2. Pick a wing → see its floors
 *   3. Pick a floor → see its rooms with status badges
 *
 * Right rail: "+ Building" / "+ Floor" CTAs. Edits flow through the
 * Sprint C3 REST endpoints (`/establishments/{id}/structure/...`).
 *
 * Drag-and-drop reordering is deferred — not in scope of C3 (the
 * tree ordering follows the DB sort by code/level, deterministic).
 */
import * as React from "react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, Input, PageSpinner, EmptyState, useToast,
  Breadcrumbs,
} from "@/presentation/primitives";
import {
  Building2, ChevronDown, ChevronRight, Plus, Trash2, Edit3,
  Layers, AlertCircle, LayersIcon,
} from "lucide-react";
import type {
  BuildingDTO, FloorDTO, WingDTO,
} from "@hotel-erp/api-client/modules/structure";

export default function BuildingsTreeviewPage() {
  const params = useParams<{ id: string }>();
  const establishmentId = params?.id ?? "";
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();

  const buildings = useQuery({
    queryKey: ["structure", "buildings", establishmentId],
    enabled: !!session && !!establishmentId,
    queryFn: async (): Promise<BuildingDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      client.setEstablishment(establishmentId);
      const res = await client.structure.listBuildings();
      return res.data ?? [];
    },
  });

  const createBuilding = useMutation({
    mutationFn: async (input: { code: string; name: string }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      client.setEstablishment(establishmentId);
      return client.structure.createBuilding(input);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["structure", "buildings", establishmentId] });
      toast.success("Bâtiment créé.");
    },
  });

  const [selected, setSelected] = React.useState<BuildingDTO | null>(null);

  if (buildings.isLoading) {
    return <PageSpinner label="Chargement des bâtiments…" />;
  }

  const list = buildings.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 1"
        title="Structure physique"
        description="Bâtiments → ailes → étages → chambres. Cartographie pour la sécurité incendie et le dispatch des étages."
        actions={
          <NewBuildingButton onSubmit={(code, name) => createBuilding.mutate({ code, name })} pending={createBuilding.isPending} />
        }
      />

      <Breadcrumbs
        items={[
          { label: "Établissements", href: "/establishments" },
          { label: establishmentId.slice(0, 8) + "…" },
          { label: "Structure" },
        ]}
        className="mb-3"
      />

      {list.length === 0 ? (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun bâtiment"
          description="Démarrez en créant le bâtiment principal (ex. MAIN ou Bâtiment A)."
        />
      ) : (
        <div className="space-y-3">
          {list.map((b) => (
            <BuildingNode
              key={b.id}
              building={b}
              expanded={selected?.id === b.id}
              onToggle={() => setSelected(selected?.id === b.id ? null : b)}
              onWingsChanged={() => qc.invalidateQueries({ queryKey: ["structure", "wings", b.id] })}
            />
          ))}
        </div>
      )}
    </div>
  );
}

function NewBuildingButton({
  onSubmit,
  pending,
}: {
  onSubmit: (code: string, name: string) => void;
  pending: boolean;
}) {
  const [open, setOpen] = React.useState(false);
  const [code, setCode] = React.useState("");
  const [name, setName] = React.useState("");

  if (!open) {
    return (
      <Button variant="gold" onClick={() => setOpen(true)}>
        <Plus className="mr-2 h-4 w-4" />
        Nouveau bâtiment
      </Button>
    );
  }

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault();
        if (code && name) onSubmit(code, name);
      }}
      className="flex items-center gap-2"
    >
      <Input
        placeholder="Code (ex. MAIN, BAT-A)"
        value={code}
        onChange={(e) => setCode(e.target.value)}
        className="w-32"
      />
      <Input
        placeholder="Nom du bâtiment"
        value={name}
        onChange={(e) => setName(e.target.value)}
        className="w-64"
      />
      <Button
        type="submit"
        variant="primary"
        size="sm"
        isLoading={pending}
        disabled={!code || !name}
      >
        Créer
      </Button>
      <Button
        type="button"
        variant="ghost"
        size="sm"
        onClick={() => {
          setOpen(false);
          setCode("");
          setName("");
        }}
      >
        Annuler
      </Button>
    </form>
  );
}

function BuildingNode({
  building,
  expanded,
  onToggle,
  onWingsChanged,
}: {
  building: BuildingDTO;
  expanded: boolean;
  onToggle: () => void;
  onWingsChanged: () => void;
}) {
  const { session } = useSessionContext();
  const toast = useToast();
  const qc = useQueryClient();
  const [creatingWing, setCreatingWing] = React.useState(false);
  const [wingCode, setWingCode] = React.useState("");
  const [wingName, setWingName] = React.useState("");
  const [creatingFloor, setCreatingFloor] = React.useState(false);
  const [floorLevel, setFloorLevel] = React.useState("");
  const [floorName, setFloorName] = React.useState("");

  const wings = useQuery({
    queryKey: ["structure", "wings", building.id],
    enabled: !!session && expanded,
    queryFn: async (): Promise<WingDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      client.setEstablishment(building.establishment_id);
      const res = await client.structure.listWings(building.id);
      return res.data ?? [];
    },
  });

  const floors = useQuery({
    queryKey: ["structure", "floors", building.id],
    enabled: !!session && expanded,
    queryFn: async (): Promise<FloorDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      client.setEstablishment(building.establishment_id);
      const res = await client.structure.listFloors(building.id);
      return res.data ?? [];
    },
  });

  const createWing = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      client.setEstablishment(building.establishment_id);
      return client.structure.createWing(building.id, {
        code: wingCode,
        name: wingName,
      });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["structure", "wings", building.id] });
      setWingCode("");
      setWingName("");
      setCreatingWing(false);
      toast.success("Aile créée.");
    },
  });

  const createFloor = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      client.setEstablishment(building.establishment_id);
      return client.structure.createFloor(building.id, {
        level: Number(floorLevel),
        name: floorName || null,
      });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["structure", "floors", building.id] });
      setFloorLevel("");
      setFloorName("");
      setCreatingFloor(false);
      toast.success("Étage créé.");
    },
  });

  return (
    <Card>
      <button
        type="button"
        onClick={onToggle}
        className="flex w-full items-center justify-between px-5 py-4 text-left"
      >
        <div className="flex items-center gap-3">
          {expanded ? (
            <ChevronDown className="h-4 w-4 text-ink-400" />
          ) : (
            <ChevronRight className="h-4 w-4 text-ink-400" />
          )}
          <Building2 className="h-4 w-4 text-gold-600" />
          <span className="font-mono text-xs uppercase tracking-wider text-ink-500">
            {building.code}
          </span>
          <span className="font-medium text-ink-900">{building.name}</span>
          <Badge variant="muted">{building.total_floors} étages</Badge>
        </div>
        <div className="flex items-center gap-2 text-xs text-ink-500">
          {building.build_year && (
            <span className="font-mono">{building.build_year}</span>
          )}
          <span>·</span>
          <span className="font-mono">
            {(wings.data ?? []).length} ailes · {(floors.data ?? []).length} étages
          </span>
        </div>
      </button>

      {expanded && (
        <CardContent className="border-t border-ink-100 bg-canvas-subtle/30 px-5 py-4">
          {/* Wings */}
          <div className="mb-4">
            <div className="mb-2 flex items-center justify-between">
              <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
                Ailes
              </p>
              {!creatingWing && (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => setCreatingWing(true)}
                  leftIcon={<Plus className="h-3 w-3" />}
                >
                  Ajouter
                </Button>
              )}
            </div>
            {creatingWing && (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  if (wingCode && wingName) createWing.mutate();
                }}
                className="mb-3 flex items-center gap-2"
              >
                <Input
                  placeholder="Code (ex. NORD)"
                  value={wingCode}
                  onChange={(e) => setWingCode(e.target.value)}
                  className="w-32"
                />
                <Input
                  placeholder="Nom"
                  value={wingName}
                  onChange={(e) => setWingName(e.target.value)}
                />
                <Button
                  type="submit"
                  variant="primary"
                  size="sm"
                  isLoading={createWing.isPending}
                  disabled={!wingCode || !wingName}
                >
                  Ajouter
                </Button>
                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  onClick={() => setCreatingWing(false)}
                >
                  Annuler
                </Button>
              </form>
            )}
            <ul className="space-y-1">
              {(wings.data ?? []).map((w) => (
                <li key={w.id} className="flex items-center gap-2 rounded-md px-2 py-1 text-sm">
                  <Layers className="h-3.5 w-3.5 text-ink-400" />
                  <span className="font-mono text-xs text-ink-500">{w.code}</span>
                  <span>{w.name}</span>
                </li>
              ))}
            </ul>
          </div>

          {/* Floors */}
          <div>
            <div className="mb-2 flex items-center justify-between">
              <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
                Étages
              </p>
              {!creatingFloor && (
                <Button
                  variant="ghost"
                  size="sm"
                  onClick={() => setCreatingFloor(true)}
                  leftIcon={<Plus className="h-3 w-3" />}
                >
                  Ajouter
                </Button>
              )}
            </div>
            {creatingFloor && (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  if (floorLevel !== "") createFloor.mutate();
                }}
                className="mb-3 flex items-center gap-2"
              >
                <Input
                  type="number"
                  placeholder="Niveau (0 = RDC, -1 = sous-sol)"
                  value={floorLevel}
                  onChange={(e) => setFloorLevel(e.target.value)}
                  className="w-56"
                />
                <Input
                  placeholder="Nom (facultatif)"
                  value={floorName}
                  onChange={(e) => setFloorName(e.target.value)}
                />
                <Button
                  type="submit"
                  variant="primary"
                  size="sm"
                  isLoading={createFloor.isPending}
                  disabled={floorLevel === ""}
                >
                  Ajouter
                </Button>
                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  onClick={() => setCreatingFloor(false)}
                >
                  Annuler
                </Button>
              </form>
            )}
            {(floors.data ?? []).length === 0 ? (
              <p className="text-sm text-ink-500">
                Aucun étage déclaré pour ce bâtiment.
              </p>
            ) : (
              <ul className="space-y-1">
                {(floors.data ?? []).map((f) => (
                  <li key={f.id} className="flex items-center gap-2 rounded-md px-2 py-1 text-sm">
                    <LayersIcon className="h-3.5 w-3.5 text-ink-400" />
                    <Badge variant="muted">{f.label}</Badge>
                    {f.name && <span>{f.name}</span>}
                  </li>
                ))}
              </ul>
            )}
          </div>
        </CardContent>
      )}
    </Card>
  );
}