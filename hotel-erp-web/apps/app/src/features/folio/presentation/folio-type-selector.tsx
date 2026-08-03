"use client";

/**
 * FolioTypeSelector — Sprint M3.
 *
 * UI pour ouvrir un folio supplémentaire sur une réservation existante.
 * Le backend (OpenFolioAction) est idempotent sur (establishment_id,
 * reservation_id, folio_type) : rouvrir le même type renvoie le folio
 * existant sans en créer un nouveau.
 *
 * Si folio_type === "CITY", affiche un select supplémentaire pour
 * choisir le compte city_ledger_account_id.
 */

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  Button,
  Input,
  Select,
  Sheet,
  useToast,
} from "@/presentation/primitives";
import {
  FOLIO_TYPE_LABEL,
  type FolioType,
  type UUID,
} from "@hotel-erp/domain-types";
import { useCityLedgerList } from "@/features/billing/presentation/use-billing";
import { useFolioList } from "@/features/folio/hooks";
import { cn } from "@hotel-erp/utils";

const folioTypeSchema = z.object({
  folio_type: z.enum(["GUEST", "CITY", "PERSONAL", "GROUP"]),
  city_ledger_account_id: z.string().uuid().optional().nullable(),
});

type FormValues = z.infer<typeof folioTypeSchema>;

interface Props {
  reservationId: UUID;
  open: boolean;
  onClose: () => void;
  onOpened?: (folioId: UUID) => void;
}

export function FolioTypeSelector({ reservationId, open, onClose, onOpened }: Props) {
  const foliosQuery = useFolioList({ reservation_id: reservationId });
  const cityLedgerQuery = useCityLedgerList();
  const toast = useToast();

  const {
    register,
    handleSubmit,
    watch,
    setValue,
    reset,
    formState: { errors, isSubmitting },
  } = useForm<FormValues>({
    resolver: zodResolver(folioTypeSchema),
    defaultValues: {
      folio_type: "GUEST",
      city_ledger_account_id: null,
    },
    mode: "onChange",
  });

  const folioType = watch("folio_type");
  const cityLedgerId = watch("city_ledger_account_id");

  React.useEffect(() => {
    if (open) reset();
  }, [open, reset]);

  const existingFolios = (foliosQuery.data?.data ?? []) as Array<{
    id: UUID;
    folio_type: FolioType;
    balance_cents: number;
    currency: string;
  }>;

  const onSubmit = handleSubmit(async (values) => {
    try {
      // Call the backend to open the folio. OpenFolioAction is
      // idempotent on (establishment_id, reservation_id, folio_type)
      // so re-submitting the same type returns the existing folio.
      const response = await fetch(
        `/api/v1/folios?reservation_id=${reservationId}&folio_type=${values.folio_type}`,
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            folio_type: values.folio_type,
            city_ledger_account_id:
              values.folio_type === "CITY" ? values.city_ledger_account_id : null,
          }),
        },
      );
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const body = await response.json();
      const folioId = body?.data?.id as UUID | undefined;
      if (folioId) {
        toast.success(`Folio ${values.folio_type} ouvert.`);
        onOpened?.(folioId);
      }
      foliosQuery.refetch?.();
      onClose();
    } catch (e) {
      toast.error(e instanceof Error ? e.message : "Erreur lors de l'ouverture du folio.");
    }
  });

  return (
    <Sheet open={open} onClose={onClose} side="right">
      <form onSubmit={onSubmit} className="space-y-4 px-6 py-4">
        <header className="border-b border-ink-100 pb-4">
          <h2 className="font-display text-lg text-ink-900">
            Ouvrir un folio supplémentaire
          </h2>
          <p className="text-xs text-ink-500">
            Multi-folios par réservation (DCD Module 14) — corporate,
            groupe, accompagnant.
          </p>
        </header>

        {existingFolios.length > 0 && (
          <div className="rounded-md border border-ink-200 bg-canvas-subtle p-3">
            <p className="text-xs uppercase tracking-wider text-ink-500">
              Folios existants ({existingFolios.length})
            </p>
            <ul className="mt-2 space-y-1">
              {existingFolios.map((f) => (
                <li
                  key={f.id}
                  className="flex items-center justify-between text-sm"
                >
                  <span>{FOLIO_TYPE_LABEL[f.folio_type]}</span>
                  <span className="font-mono text-xs tabular-nums text-ink-700">
                    {(f.balance_cents / 100).toFixed(2)} {f.currency}
                  </span>
                </li>
              ))}
            </ul>
          </div>
        )}

        <label className="block">
          <span className="text-xs uppercase tracking-wider text-ink-500">
            Type de folio
          </span>
          <Select
            {...register("folio_type")}
            className={cn(
              "mt-1 w-full",
              errors.folio_type && "border-ruby-300",
            )}
          >
            {(Object.keys(FOLIO_TYPE_LABEL) as FolioType[]).map((t) => (
              <option key={t} value={t}>
                {FOLIO_TYPE_LABEL[t]}
              </option>
            ))}
          </Select>
          {errors.folio_type && (
            <p className="mt-1 text-xs text-ruby-600">{errors.folio_type.message}</p>
          )}
        </label>

        {folioType === "CITY" && (
          <label className="block">
            <span className="text-xs uppercase tracking-wider text-ink-500">
              Compte city ledger
            </span>
            <Select
              {...register("city_ledger_account_id")}
              className={cn(
                "mt-1 w-full",
                errors.city_ledger_account_id && "border-ruby-300",
              )}
            >
              <option value="">— Sélectionner —</option>
              {(cityLedgerQuery.data?.data ?? []).map((a) => (
                <option key={a.id} value={a.id}>
                  {a.code} — {a.name}
                </option>
              ))}
            </Select>
            {errors.city_ledger_account_id && (
              <p className="mt-1 text-xs text-ruby-600">
                {errors.city_ledger_account_id.message}
              </p>
            )}
            <p className="mt-1 text-xs text-ink-500">
              Requis pour un folio CITY (les charges seront facturées à
              l'entreprise plutôt qu'au client).
            </p>
          </label>
        )}

        {/* Show a warning if the selected type already exists. */}
        {folioType &&
          existingFolios.some((f) => f.folio_type === folioType) && (
            <div className="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-700">
              Un folio {FOLIO_TYPE_LABEL[folioType]} existe déjà pour cette
              réservation. Le backend le retournera sans en créer un
              nouveau.
            </div>
          )}

        <div className="flex justify-end gap-2 pt-4">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            disabled={
              isSubmitting ||
              (folioType === "CITY" && !cityLedgerId)
            }
          >
            {isSubmitting ? "Ouverture..." : "Ouvrir le folio"}
          </Button>
        </div>
      </form>
    </Sheet>
  );
}