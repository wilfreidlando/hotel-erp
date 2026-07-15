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
import { useRegisterTerminal } from "@/hooks/mutations/use-terminal-mutations";
import { useDepartments } from "@/hooks/queries/use-departments";
import type { UUID } from "@hotel-erp/domain-types";

/**
 * Type-only schema — the actual zod instance is built inside the
 * component (see `buildSchema`) so validation messages follow the
 * active locale. Exporting the type keeps call-sites typed without
 * leaking the runtime schema out of the module.
 */
export type TerminalFormValues = {
  establishment_id: string;
  department_id?: string;
  name: string;
  type: "tablet" | "pos" | "kiosk" | "backoffice";
  platform?: string;
  app_version?: string;
  capabilities?: string;
};

interface TerminalValidationMessages {
  minChars: (n: number) => string;
  uuid: string;
  required: string;
}

function buildSchema(tv: TerminalValidationMessages) {
  return z.object({
    establishment_id: z.string().uuid(tv.uuid || tv.required),
    department_id: z.string().uuid().optional().or(z.literal("")),
    name: z.string().min(2, tv.minChars(2)).max(80),
    type: z.enum(["tablet", "pos", "kiosk", "backoffice"]),
    platform: z.string().max(40).optional().or(z.literal("")),
    app_version: z.string().max(40).optional().or(z.literal("")),
    capabilities: z.string().optional().or(z.literal("")),
  });
}

export interface TerminalRegisterFormProps {
  /** If supplied, the form starts with the establishment preselected and locked. */
  defaultEstablishmentId?: UUID;
  /** Called with the new terminal id on success. */
  onSuccess?: (id: string) => void;
}

/**
 * Form to register a new terminal. If `defaultEstablishmentId` is
 * provided (typical in the establishment detail page), the
 * establishment field is hidden.
 */
export function TerminalRegisterForm({
  defaultEstablishmentId,
  onSuccess,
}: TerminalRegisterFormProps) {
  const t = useTranslations("terminal.form");
  const tt = useTranslations("terminal.type");
  const tc = useTranslations("common");
  const tv = useTranslations("common.validation");
  const router = useRouter();
  const register = useRegisterTerminal();

  const schema = React.useMemo(
    () => buildSchema({
      minChars: (n: number) => tv("minChars", { count: n }),
      uuid: tv("uuid"),
      required: tv("required"),
    }),
    [tv],
  );

  const {
    register: r,
    handleSubmit,
    watch,
    formState: { errors, isSubmitting },
  } = useForm<TerminalFormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      establishment_id: defaultEstablishmentId ?? "",
      department_id: "",
      name: "",
      type: "tablet",
      platform: "",
      app_version: "",
      capabilities: "",
    },
  });

  const establishmentId = watch("establishment_id");
  const { data: departmentsResult } = useDepartments({
    establishment_id: establishmentId || undefined,
  });
  const departments = departmentsResult?.data ?? [];

  const onSubmit = handleSubmit(async (values) => {
    let capabilities: Record<string, unknown> | null = null;
    if (values.capabilities && values.capabilities.trim()) {
      try {
        capabilities = JSON.parse(values.capabilities);
      } catch {
        // If JSON is invalid, store the raw string in capabilities.notes — better
        // than blocking the registration. Real validation should run server-side.
        capabilities = { notes: values.capabilities };
      }
    }
    const result = await register.mutateAsync({
      establishment_id: values.establishment_id as UUID,
      department_id: values.department_id ? (values.department_id as UUID) : null,
      name: values.name,
      type: values.type,
      platform: values.platform || null,
      app_version: values.app_version || null,
      capabilities,
    });
    if (onSuccess) onSuccess(result.id);
    else router.push(`/terminals/${result.id}`);
  });

  return (
    <form onSubmit={onSubmit} noValidate aria-label={t("name")}>
      <Card>
        <CardContent className="pt-5">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            {!defaultEstablishmentId && (
              <Field
                label={t("establishment_id")}
                htmlFor="establishment_id"
                required
                error={errors.establishment_id?.message}
                className="sm:col-span-2"
              >
                <Input
                  id="establishment_id"
                  invalid={!!errors.establishment_id}
                  {...r("establishment_id")}
                  placeholder={t("establishmentPlaceholder")}
                />
              </Field>
            )}
            <Field
              label={t("name")}
              htmlFor="name"
              required
              error={errors.name?.message}
            >
              <Input id="name" invalid={!!errors.name} {...r("name")} />
            </Field>
            <Field label={t("type")} htmlFor="type" required error={errors.type?.message}>
              <Select id="type" invalid={!!errors.type} {...r("type")}>
                <option value="tablet">{tt("tablet")}</option>
                <option value="pos">{tt("pos")}</option>
                <option value="kiosk">{tt("kiosk")}</option>
                <option value="backoffice">{tt("backoffice")}</option>
              </Select>
            </Field>
            <Field label={t("platform")} htmlFor="platform" error={errors.platform?.message}>
              <Input id="platform" invalid={!!errors.platform} {...r("platform")} placeholder="iOS / Android / Windows" />
            </Field>
            <Field
              label={t("app_version")}
              htmlFor="app_version"
              error={errors.app_version?.message}
            >
              <Input
                id="app_version"
                invalid={!!errors.app_version}
                {...r("app_version")}
                placeholder="1.0.0"
              />
            </Field>
            <Field
              label={t("department_id")}
              htmlFor="department_id"
              error={errors.department_id?.message}
              className="sm:col-span-2"
            >
              <Select
                id="department_id"
                invalid={!!errors.department_id}
                disabled={!establishmentId}
                {...r("department_id")}
              >
                <option value="">—</option>
                {departments.map((d) => (
                  <option key={d.id} value={d.id}>
                    {d.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field
              label={t("capabilities")}
              htmlFor="capabilities"
              error={errors.capabilities?.message}
              hint={t("capabilitiesHint")}
              className="sm:col-span-2"
            >
              <Textarea
                id="capabilities"
                rows={4}
                invalid={!!errors.capabilities}
                {...r("capabilities")}
              />
            </Field>
          </div>
        </CardContent>
        <CardFooter>
          <Button
            type="button"
            variant="outline"
            onClick={() => router.back()}
            disabled={isSubmitting}
          >
            {tc("cancel")}
          </Button>
          <Button type="submit" isLoading={isSubmitting || register.isPending}>
            {tc("create")}
          </Button>
        </CardFooter>
      </Card>
    </form>
  );
}
