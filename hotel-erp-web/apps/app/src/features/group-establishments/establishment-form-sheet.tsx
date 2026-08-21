"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Building2, CheckCircle2 } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  Modal,
  Button,
  Input,
  Field,
  Spinner
} from "@/presentation/primitives";
import { useT } from "@/i18n/i18n";
import {
  useAddHotelToGroup,
  useUpdateGroupEstablishment,
} from "./use-mutations";
import type { GroupEstablishment } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * Établissement — formulaire latéral (création / édition).
 *
 * Façade CRUD : la validation métier est portée par le backend
 * (FormRequest). On expose ici le strict minimum — nom, pays,
 * devise — pour rester conforme à la règle « pas de règle métier
 * dans l'écran » et à la signature D-041 (palette neutre, pas
 * d'accent saturé).
 *
 * ⚠️ **Aucun identifiant de groupe n'est passé.** Le périmètre est
 * résolu côté serveur par `EnsureGroupContext`.
 */

const COUNTRIES: { code: string; label: string; currency: string; timezone: string }[] = [
  { code: "CM", label: "Cameroun", currency: "XAF", timezone: "Africa/Douala" },
  { code: "FR", label: "France", currency: "EUR", timezone: "Europe/Paris" },
  { code: "SN", label: "Sénégal", currency: "XOF", timezone: "Africa/Dakar" },
  { code: "CI", label: "Côte d'Ivoire", currency: "XOF", timezone: "Africa/Abidjan" },
  { code: "MA", label: "Maroc", currency: "MAD", timezone: "Africa/Casablanca" },
  { code: "TN", label: "Tunisie", currency: "TND", timezone: "Africa/Tunis" },
];

const CATEGORIES: { code: string; label: string }[] = [
  { code: "hotel", label: "Hôtel" },
  { code: "resort", label: "Resort" },
  { code: "residence", label: "Résidence" },
  { code: "apartment", label: "Apparthôtel" },
  { code: "auberge", label: "Auberge" },
];

export interface EstablishmentFormSheetProps {
  /** When provided, the sheet edits an existing establishment. */
  establishment?: GroupEstablishment;
  open: boolean;
  onClose: () => void;
  /** Called with the newly-created establishment so the parent can
   *  navigate to its detail page. */
  onCreated?: (id: string) => void;
}

export function EstablishmentFormSheet({
  establishment,
  open,
  onClose,
  onCreated,
}: EstablishmentFormSheetProps) {
  const router = useRouter();
  const t = useT();
  const isEdit = !!establishment;
  const addHotelMut = useAddHotelToGroup();
  const updateMut = useUpdateGroupEstablishment();
  const mut = isEdit ? updateMut : addHotelMut;

  const [name, setName] = React.useState(establishment?.name ?? "");
  const [country, setCountry] = React.useState(
    establishment?.country_code ?? "CM",
  );
  const [currency, setCurrency] = React.useState(establishment?.currency ?? "XAF");
  const [timezone, setTimezone] = React.useState(
    establishment?.timezone ?? "Africa/Douala",
  );
  const [category, setCategory] = React.useState(
    establishment?.category ?? "hotel",
  );

  React.useEffect(() => {
    if (!open) return;
    setName(establishment?.name ?? "");
    setCountry(establishment?.country_code ?? "CM");
    setCurrency(establishment?.currency ?? "XAF");
    setTimezone(establishment?.timezone ?? "Africa/Douala");
    setCategory(establishment?.category ?? "hotel");
  }, [open, establishment]);

  // Quand l'utilisateur change de pays, on propose la devise et le
  // fuseau par défaut — sans les imposer : un hôtel camerounais
  // affichant des tarifs en EUR reste valide (multi-devise supportée
  // par l'API), et le fuseau reste un champ texte libre en dessous
  // (un même pays peut couvrir plusieurs fuseaux). Coordinateur du
  // 21 août 2026 : `timezone` est obligatoire côté serveur pour la
  // route CRUD générique (`CreateEstablishmentRequest`) et, même là
  // où il est optionnel (`add-hotel`), le défaut serveur ne connaît
  // pas le Cameroun avant ce lot (retombait sur Europe/Paris) — on
  // ne dépend donc plus du défaut serveur, on l'envoie toujours.
  React.useEffect(() => {
    if (isEdit) return;
    const c = COUNTRIES.find((x) => x.code === country);
    if (c) {
      setCurrency(c.currency);
      setTimezone(c.timezone);
    }
  }, [country, isEdit]);

  const titleKey = isEdit
    ? "group.establishments.form.editTitle"
    : "group.establishments.form.createTitle";

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isEdit && establishment) {
      await updateMut.mutateAsync({
        id: establishment.id,
        input: {
          name: name.trim(),
          country_code: country,
          currency,
          timezone,
          category,
        },
      });
      onClose();
      return;
    }
    const created = await addHotelMut.mutateAsync({
      name: name.trim(),
      country_code: country,
      currency,
      timezone,
      category,
    });
    onCreated?.(created.establishment.id);
    onClose();
    router.refresh();
  };

  return (
    <Modal size="lg" open={open} onClose={onClose} title={t(titleKey)}>
      <form onSubmit={submit} className="flex flex-col gap-5 px-6 pb-8 pt-2">
        <Field label={t("group.establishments.form.name")} required>
          <div className="relative">
            <Building2
              className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400"
              aria-hidden
            />
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder={t("group.establishments.form.namePlaceholder")}
              className="pl-9"
              autoFocus
              required
            />
          </div>
        </Field>

        <div className="grid grid-cols-2 gap-3">
          <Field label={t("group.establishments.form.country")} required>
            <select
              value={country}
              onChange={(e) => setCountry(e.target.value)}
              className={cn(
                "h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900",
                "focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-ink-900/10",
              )}
            >
              {COUNTRIES.map((c) => (
                <option key={c.code} value={c.code}>
                  {c.label}
                </option>
              ))}
            </select>
          </Field>
          <Field label={t("group.establishments.form.currency")} required>
            <Input
              value={currency}
              onChange={(e) =>
                setCurrency(e.target.value.toUpperCase().slice(0, 3))
              }
              maxLength={3}
              className="font-mono uppercase"
              required
            />
          </Field>
        </div>

        <Field
          label={t("group.establishments.form.timezone")}
          hint={t("group.establishments.form.timezoneHint")}
          required
        >
          <Input
            value={timezone}
            onChange={(e) => setTimezone(e.target.value)}
            placeholder="Africa/Douala"
            className="font-mono"
            required
          />
        </Field>

        <Field label={t("group.establishments.form.category")}>
          <select
            value={category}
            onChange={(e) => setCategory(e.target.value)}
            className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3 text-sm text-ink-900 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-ink-900/10"
          >
            {CATEGORIES.map((c) => (
              <option key={c.code} value={c.code}>
                {c.label}
              </option>
            ))}
          </select>
        </Field>

        <div className="flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button
            type="button"
            variant="outline"
            size="md"
            onClick={onClose}
            disabled={mut.isPending}
          >
            {t("group.establishments.form.cancel")}
          </Button>
          <Button
            type="submit"
            variant="primary"
            size="md"
            isLoading={mut.isPending}
            leftIcon={
              mut.isPending ? (
                <Spinner size={14} className="shrink-0" />
              ) : (
                <CheckCircle2 className="h-4 w-4" />
              )
            }
          >
            {mut.isPending
              ? t("group.establishments.form.saving")
              : t("group.establishments.form.save")}
          </Button>
        </div>

        {mut.isError && (
          <p className="text-xs text-ruby-600" role="alert">
            {friendlyApiMessage(mut.error, "l'enregistrement de l'établissement")}
          </p>
        )}
      </form>
    </Modal>
  );
}