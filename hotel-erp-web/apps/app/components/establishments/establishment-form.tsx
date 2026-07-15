"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useTranslations } from "next-intl";
import { useRouter } from "next/navigation";
import { Card, CardContent, CardFooter } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Field, Input, Select, Textarea } from "@/components/ui/input";
import { useCreateEstablishment, useUpdateEstablishment } from "@/hooks/mutations/use-establishment-mutations";
import { useAllGroups } from "@/hooks/queries/use-groups";
import { useBrandsByGroup } from "@/hooks/queries/use-brands";
import type { Establishment } from "@hotel-erp/domain-types";

/**
 * Type-only schema — the actual zod instance is built inside the
 * component via `buildSchema(tv)` so validation messages can be
 * translated at runtime. The exported type is still the inferred
 * shape of the runtime schema, so the rest of the file (form state,
 * submit handler) does not need to change.
 */
export type EstablishmentFormValues = {
  name: string;
  legal_name?: string;
  tax_id?: string;
  group_id: string;
  brand_id?: string;
  country_code: string;
  timezone: string;
  currency: string;
  star_rating?: number | null;
  category?: string;
  check_in_time: string;
  check_out_time: string;
  address: {
    street?: string;
    city?: string;
    postal_code?: string;
    country?: string;
    region?: string;
  };
};

interface ValidationMessages {
  minChars: (n: number) => string;
  selectGroup: string;
  isoCountry: string;
  isoCurrency: string;
  timezoneRequired: string;
  timeHHMM: string;
}

function buildSchema(tv: ValidationMessages) {
  return z.object({
    name: z.string().min(2, tv.minChars(2)).max(120),
    legal_name: z.string().max(180).optional().or(z.literal("")),
    tax_id: z.string().max(40).optional().or(z.literal("")),
    group_id: z.string().uuid(tv.selectGroup),
    brand_id: z.string().uuid().optional().or(z.literal("")),
    country_code: z.string().length(2, tv.isoCountry),
    timezone: z.string().min(1, tv.timezoneRequired),
    currency: z.string().length(3, tv.isoCurrency),
    star_rating: z
      .union([z.coerce.number().int().min(1).max(5), z.literal("")])
      .optional()
      .transform((v) => (v === "" || v === undefined ? null : (v as number))),
    category: z.string().max(60).optional().or(z.literal("")),
    check_in_time: z.string().regex(/^([01]\d|2[0-3]):[0-5]\d$/, tv.timeHHMM),
    check_out_time: z.string().regex(/^([01]\d|2[0-3]):[0-5]\d$/, tv.timeHHMM),
    address: z.object({
      street: z.string().max(180).optional().or(z.literal("")),
      city: z.string().max(120).optional().or(z.literal("")),
      postal_code: z.string().max(20).optional().or(z.literal("")),
      country: z.string().max(80).optional().or(z.literal("")),
      region: z.string().max(80).optional().or(z.literal("")),
    }),
  });
}

export interface EstablishmentFormProps {
  initial?: Establishment;
  mode: "create" | "edit";
}

export function EstablishmentForm({ initial, mode }: EstablishmentFormProps) {
  const t = useTranslations("establishment.form");
  const tc = useTranslations("common");
  const tv = useTranslations("common.validation");
  const router = useRouter();
  const create = useCreateEstablishment();
  const update = useUpdateEstablishment();

  // Build the schema once per render with the current translations.
  // zod's resolver is captured at hook init time, so we re-create the
  // form when the language changes (rare, but correct).
  const schema = React.useMemo(
    () => buildSchema({
      minChars: (n: number) => tv("minChars", { count: n }),
      selectGroup: tv("selectGroup"),
      isoCountry: tv("isoCountry"),
      isoCurrency: tv("isoCurrency"),
      timezoneRequired: tv("timezoneRequired"),
      timeHHMM: tv("timeHHMM"),
    }),
    [tv],
  );

  const { data: groups = [] } = useAllGroups();

  const {
    register,
    handleSubmit,
    watch,
    setValue,
    formState: { errors, isSubmitting },
  } = useForm<EstablishmentFormValues>({
    resolver: zodResolver(schema),
    defaultValues: initial
      ? {
          name: initial.name,
          legal_name: initial.legal_name ?? "",
          tax_id: initial.tax_id ?? "",
          group_id: initial.group_id,
          brand_id: initial.brand_id ?? "",
          country_code: initial.country_code,
          timezone: initial.timezone,
          currency: initial.currency,
          star_rating: initial.star_rating ?? null,
          category: initial.category ?? "",
          check_in_time: initial.check_in_time,
          check_out_time: initial.check_out_time,
          address: {
            street: initial.address?.street ?? "",
            city: initial.address?.city ?? "",
            postal_code: initial.address?.postal_code ?? "",
            country: initial.address?.country ?? "",
            region: initial.address?.region ?? "",
          },
        }
      : {
          name: "",
          legal_name: "",
          tax_id: "",
          group_id: "",
          brand_id: "",
          country_code: "FR",
          timezone: "Europe/Paris",
          currency: "EUR",
          star_rating: null,
          category: "",
          check_in_time: "15:00",
          check_out_time: "11:00",
          address: {
            street: "",
            city: "",
            postal_code: "",
            country: "",
            region: "",
          },
        },
  });

  const selectedGroupId = watch("group_id");
  const { data: brandsForGroup = [] } = useBrandsByGroup(selectedGroupId || undefined);

  const onSubmit = handleSubmit(async (values) => {
    const payload = {
      ...values,
      // Convert empty string brand_id to null
      brand_id: values.brand_id ? values.brand_id : null,
      star_rating: values.star_rating ?? null,
    };
    if (mode === "create") {
      const result = await create.mutateAsync(payload as never);
      router.push(`/establishments/${result.id}`);
    } else if (initial) {
      await update.mutateAsync({ id: initial.id, input: payload as never });
      router.push(`/establishments/${initial.id}`);
    }
  });

  return (
    <form onSubmit={onSubmit} noValidate aria-label={t(`title.${mode}`)}>
      <div className="grid gap-4">
        {/* Identity */}
        <Card>
          <CardContent className="pt-5">
            <h3 className="mb-3 text-sm font-semibold text-gray-900">
              {t("sections.identity")}
            </h3>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field label={t("fields.name")} htmlFor="name" required error={errors.name?.message}>
                <Input id="name" invalid={!!errors.name} {...register("name")} />
              </Field>
              <Field label={t("fields.legal_name")} htmlFor="legal_name" error={errors.legal_name?.message}>
                <Input id="legal_name" invalid={!!errors.legal_name} {...register("legal_name")} />
              </Field>
              <Field label={t("fields.tax_id")} htmlFor="tax_id" error={errors.tax_id?.message}>
                <Input id="tax_id" invalid={!!errors.tax_id} {...register("tax_id")} />
              </Field>
              <Field
                label={t("fields.star_rating")}
                htmlFor="star_rating"
                error={errors.star_rating?.message}
              >
                <Input
                  id="star_rating"
                  type="number"
                  min={1}
                  max={5}
                  invalid={!!errors.star_rating}
                  {...register("star_rating")}
                />
              </Field>
              <Field label={t("fields.category")} htmlFor="category">
                <Input id="category" {...register("category")} />
              </Field>
            </div>
          </CardContent>
        </Card>

        {/* Hierarchy */}
        <Card>
          <CardContent className="pt-5">
            <h3 className="mb-3 text-sm font-semibold text-gray-900">
              {t("sections.hierarchy")}
            </h3>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field
                label={t("fields.group_id")}
                htmlFor="group_id"
                required
                error={errors.group_id?.message}
              >
                <Select
                  id="group_id"
                  invalid={!!errors.group_id}
                  {...register("group_id")}
                  onChange={(e) => {
                    setValue("group_id", e.target.value);
                    // Reset brand when group changes
                    setValue("brand_id", "");
                  }}
                >
                  <option value="">—</option>
                  {groups.map((g) => (
                    <option key={g.id} value={g.id}>
                      {g.name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field
                label={t("fields.brand_id")}
                htmlFor="brand_id"
                error={errors.brand_id?.message}
              >
                <Select
                  id="brand_id"
                  invalid={!!errors.brand_id}
                  disabled={!selectedGroupId}
                  {...register("brand_id")}
                >
                  <option value="">—</option>
                  {brandsForGroup.map((b) => (
                    <option key={b.id} value={b.id}>
                      {b.name}
                    </option>
                  ))}
                </Select>
              </Field>
            </div>
          </CardContent>
        </Card>

        {/* Location */}
        <Card>
          <CardContent className="pt-5">
            <h3 className="mb-3 text-sm font-semibold text-gray-900">
              {t("sections.location")}
            </h3>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field
                label={t("fields.country_code")}
                htmlFor="country_code"
                required
                error={errors.country_code?.message}
              >
                <Input
                  id="country_code"
                  maxLength={2}
                  invalid={!!errors.country_code}
                  {...register("country_code")}
                />
              </Field>
              <Field
                label={t("fields.timezone")}
                htmlFor="timezone"
                required
                error={errors.timezone?.message}
              >
                <Input id="timezone" invalid={!!errors.timezone} {...register("timezone")} />
              </Field>
              <Field
                label={t("fields.currency")}
                htmlFor="currency"
                required
                error={errors.currency?.message}
              >
                <Input
                  id="currency"
                  maxLength={3}
                  invalid={!!errors.currency}
                  {...register("currency")}
                />
              </Field>
              <Field label={t("fields.address.street")} htmlFor="address.street">
                <Input id="address.street" {...register("address.street")} />
              </Field>
              <Field label={t("fields.address.city")} htmlFor="address.city">
                <Input id="address.city" {...register("address.city")} />
              </Field>
              <Field label={t("fields.address.postal_code")} htmlFor="address.postal_code">
                <Input id="address.postal_code" {...register("address.postal_code")} />
              </Field>
              <Field label={t("fields.address.country")} htmlFor="address.country">
                <Input id="address.country" {...register("address.country")} />
              </Field>
              <Field label={t("fields.address.region")} htmlFor="address.region">
                <Input id="address.region" {...register("address.region")} />
              </Field>
            </div>
          </CardContent>
        </Card>

        {/* Operation */}
        <Card>
          <CardContent className="pt-5">
            <h3 className="mb-3 text-sm font-semibold text-gray-900">
              {t("sections.operation")}
            </h3>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field
                label={t("fields.check_in_time")}
                htmlFor="check_in_time"
                required
                error={errors.check_in_time?.message}
              >
                <Input
                  id="check_in_time"
                  type="time"
                  invalid={!!errors.check_in_time}
                  {...register("check_in_time")}
                />
              </Field>
              <Field
                label={t("fields.check_out_time")}
                htmlFor="check_out_time"
                required
                error={errors.check_out_time?.message}
              >
                <Input
                  id="check_out_time"
                  type="time"
                  invalid={!!errors.check_out_time}
                  {...register("check_out_time")}
                />
              </Field>
            </div>
          </CardContent>
        </Card>

        <CardFooter className="-mx-0 -mb-0 mt-2 rounded-lg border bg-white px-0">
          <Button
            type="button"
            variant="outline"
            onClick={() => router.back()}
            disabled={isSubmitting}
          >
            {t("actions.cancel")}
          </Button>
          <Button
            type="submit"
            isLoading={isSubmitting || create.isPending || update.isPending}
            disabled={isSubmitting}
          >
            {mode === "create" ? t("actions.create") : t("actions.save")}
          </Button>
        </CardFooter>
      </div>
    </form>
  );
}
