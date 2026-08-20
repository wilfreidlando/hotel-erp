"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { Plus, Pencil, Archive, Users as UsersIcon, Building2, Check, X } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  PageHeader,
  Button,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Modal,
  Field,
  Input,
  useToast,
  Spinner,
  ConfirmDialog,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  useCreateDepartment,
  useDeleteDepartment,
  useDepartmentList,
  useUpdateDepartment,
} from "../use-departments";
import type { Department } from "@hotel-erp/domain-types";

/**
 * /departments — owner-facing departments page (Sprint 6B-1.3).
 *
 * Lists the 5 default departments of the current establishment
 * (RECEPTION, HOUSEKEEPING, FN_B, MAINTENANCE, COMPTABILITE)
 * seeded by the backend, plus any custom ones the owner adds.
 *
 * Each row: code, name, "opérationnel" badge, edit / archive.
 * "Add department" CTA opens a sheet with the form.
 */
export default function DepartmentsPage() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading, error } = useDepartmentList();
  const del = useDeleteDepartment();
  const [editing, setEditing] = React.useState<Department | null>(null);
  const [openCreate, setOpenCreate] = React.useState(false);
  const [archiving, setArchiving] = React.useState<Department | null>(null);

  if (!establishmentId) {
    return (
      <EmptyState
        icon={<Building2 className="h-6 w-6" />}
        title="Aucun établissement actif"
        description="Sélectionnez un établissement pour gérer ses départements."
      />
    );
  }

  const items = data?.data ?? [];
  const operationalCount = items.filter((d) => d.is_operational).length;

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 1"
        title="Départements"
        description="Les départements de votre établissement. Chaque département a un code unique utilisé par le POS, le housekeeping et la maintenance pour filtrer leur travail."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouveau département
          </Button>
        }
      />

      <div className="grid grid-cols-3 gap-3">
        <Stat label="Départements" value={String(items.length)} />
        <Stat label="Opérationnels" value={String(operationalCount)} tone="success" />
        <Stat
          label="Inactifs"
          value={String(items.length - operationalCount)}
          tone="muted"
        />
      </div>

      {isLoading && <PageSpinner label="Chargement des départements…" />}
      {error && (
        <EmptyState
          title="Erreur"
          description={friendlyApiMessage(error, "le chargement des départements")}
        />
      )}
      {!isLoading && items.length === 0 && (
        <EmptyState
          icon={<UsersIcon className="h-6 w-6" />}
          title="Aucun département"
          description="Créez votre premier département pour commencer à répartir votre équipe."
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <CardContent className="p-0">
            <table className="w-full">
              <thead>
                <tr className="border-b border-ink-100">
                  <Th>Code</Th>
                  <Th>Nom</Th>
                  <Th>Statut</Th>
                  <Th align="right">Actions</Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-ink-100">
                {items.map((d) => (
                  <DepartmentRow
                    key={d.id}
                    department={d}
                    onEdit={() => setEditing(d)}
                    onArchive={() => setArchiving(d)}
                  />
                ))}
              </tbody>
            </table>
          </CardContent>
        </Card>
      )}

      <DepartmentSheet
        mode="create"
        open={openCreate}
        establishmentId={establishmentId}
        onClose={() => setOpenCreate(false)}
      />
      {editing && (
        <DepartmentSheet
          mode="edit"
          open={true}
          department={editing}
          establishmentId={establishmentId}
          onClose={() => setEditing(null)}
        />
      )}

      <ConfirmDialog
        open={!!archiving}
        title="Archiver ce département ?"
        description={`« ${archiving?.name ?? ""} » sera archivé. Les saisies futures ne pourront plus lui être rattachées. Les saisies existantes ne sont pas modifiées.`}
        confirmLabel="Archiver"
        variant="destructive"
        loading={del?.isPending}
        onConfirm={() => {
          if (archiving) del.mutate(archiving.id);
          setArchiving(null);
        }}
        onClose={() => setArchiving(null)}
      />
    </div>
  );
}

function Th({ children, align }: { children: React.ReactNode; align?: "left" | "right" }) {
  return (
    <th
      className={cn(
        "px-6 py-3 text-xs font-medium uppercase tracking-wider text-ink-500",
        align === "right" ? "text-right" : "text-left",
      )}
    >
      {children}
    </th>
  );
}

function Stat({
  label,
  value,
  tone = "default",
}: {
  label: string;
  value: string;
  tone?: "default" | "success" | "muted";
}) {
  return (
    <div className="rounded-lg border border-ink-100 bg-canvas p-4">
      <p className="text-[10px] font-medium uppercase tracking-[0.2em] text-ink-500">
        {label}
      </p>
      <p
        className={cn(
          "mt-1 font-display text-2xl tabular-nums",
          tone === "success" && "text-emerald-700",
          tone === "muted" && "text-ink-400",
        )}
      >
        {value}
      </p>
    </div>
  );
}

function DepartmentRow({
  department: d,
  onEdit,
  onArchive,
}: {
  department: Department;
  onEdit: () => void;
  onArchive: () => void;
}) {
  return (
    <tr>
      <td className="px-6 py-3">
        <code className="rounded bg-canvas-subtle px-1.5 py-0.5 font-mono text-[11px] text-ink-700">
          {d.code}
        </code>
      </td>
      <td className="px-6 py-3">
        <p className="font-medium text-ink-900">{d.name}</p>
      </td>
      <td className="px-6 py-3">
        {d.is_operational ? (
          <Badge variant="success">
            <Check className="mr-1 h-2.5 w-2.5" /> Opérationnel
          </Badge>
        ) : (
          <Badge variant="muted">
            <X className="mr-1 h-2.5 w-2.5" /> Inactif
          </Badge>
        )}
      </td>
      <td className="px-6 py-3 text-right">
        <div className="flex items-center justify-end gap-2">
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<Pencil className="h-3.5 w-3.5" />}
            onClick={onEdit}
          >
            Modifier
          </Button>
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<Archive className="h-3.5 w-3.5" />}
            onClick={onArchive}
          >
            Archiver
          </Button>
        </div>
      </td>
    </tr>
  );
}

// ─── Sheet (create / edit) ───────────────────────────────────────────────

const SUGGESTED_CODES = [
  "RECEPTION",
  "HOUSEKEEPING",
  "FN_B",
  "MAINTENANCE",
  "COMPTABILITE",
  "SALES",
  "HR",
  "MARKETING",
] as const;

const deptSchema = z.object({
  code: z
    .string()
    .min(2, "2 caractères minimum")
    .max(32, "32 caractères maximum")
    .regex(/^[A-Z0-9_]+$/, "Lettres MAJUSCULES, chiffres et underscore uniquement"),
  name: z.string().min(2, "2 caractères minimum").max(128),
  is_operational: z.boolean().default(true),
});
type DeptValues = z.infer<typeof deptSchema>;

function DepartmentSheet({
  mode,
  open,
  establishmentId,
  department,
  onClose,
}: {
  mode: "create" | "edit";
  open: boolean;
  establishmentId: string;
  department?: Department;
  onClose: () => void;
}) {
  const create = useCreateDepartment();
  const update = useUpdateDepartment();
  const isEdit = mode === "edit";

  const {
    register,
    handleSubmit,
    reset,
    setValue,
    watch,
    formState: { errors },
  } = useForm<DeptValues>({
    resolver: zodResolver(deptSchema),
    defaultValues: department
      ? {
          code: department.code,
          name: department.name,
          is_operational: department.is_operational,
        }
      : { code: "", name: "", is_operational: true },
  });

  React.useEffect(() => {
    if (open) {
      if (department) {
        reset({
          code: department.code,
          name: department.name,
          is_operational: department.is_operational,
        });
      } else {
        reset({ code: "", name: "", is_operational: true });
      }
    }
  }, [open, department, reset]);

  const onSubmit = handleSubmit((values) => {
    if (isEdit && department) {
      update.mutate(
        {
          id: department.id,
          input: {
            code: values.code,
            name: values.name,
            is_operational: values.is_operational,
          },
        },
        { onSuccess: () => onClose() },
      );
    } else {
      create.mutate(
        {
          code: values.code,
          name: values.name,
          is_operational: values.is_operational,
          establishment_id: establishmentId,
        },
        { onSuccess: () => onClose() },
      );
    }
  });

  const isOperational = watch("is_operational");
  const pending = create.isPending || update.isPending;

  return (
    <Modal size="lg"
      open={open}
      onClose={onClose}
      title={isEdit ? `Modifier ${department?.name}` : "Nouveau département"}
    >
      <form onSubmit={onSubmit} className="flex flex-col gap-5 px-6 pb-8 pt-2">
        <Field label="Code" required error={errors.code?.message} hint="MAJUSCULES, ex : RECEPTION">
          <Input
            {...register("code")}
            placeholder="RECEPTION"
            className="font-mono uppercase"
            invalid={!!errors.code}
            disabled={isEdit}
            autoFocus={!isEdit}
          />
        </Field>

        {!isEdit && (
          <div className="flex flex-wrap gap-1.5">
            {SUGGESTED_CODES.map((code) => (
              <button
                key={code}
                type="button"
                onClick={() => setValue("code", code)}
                className="rounded-full border border-ink-200 bg-canvas px-2.5 py-0.5 text-[10px] font-mono text-ink-600 transition-colors hover:border-gold-300 hover:bg-canvas-subtle"
              >
                {code}
              </button>
            ))}
          </div>
        )}

        <Field label="Nom complet" required error={errors.name?.message}>
          <Input
            {...register("name")}
            placeholder="Réception"
            invalid={!!errors.name}
          />
        </Field>

        <Field label="Statut">
          <label className="inline-flex cursor-pointer items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={isOperational}
              onChange={(e) =>
                setValue("is_operational", e.target.checked)
              }
              className="h-4 w-4 rounded border-ink-300 text-gold-600 focus:ring-gold-500"
            />
            <span>Département opérationnel (visible par les terminaux)</span>
          </label>
        </Field>

        <div className="flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button type="button" variant="ghost" size="sm" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="gold"
            size="md"
            isLoading={pending}
            leftIcon={pending ? <Spinner size={14} className="shrink-0" /> : null}
          >
            {isEdit ? "Enregistrer" : "Créer le département"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
