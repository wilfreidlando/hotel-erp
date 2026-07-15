"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useTranslations } from "next-intl";
import { useRouter } from "next/navigation";
import { Card, CardContent, CardFooter } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Field, Input, Textarea } from "@/components/ui/input";
import { useCreatePolicy, useUpdatePolicy } from "@/hooks/mutations/use-policy-mutations";
import type { Policy, PolicyType } from "@hotel-erp/domain-types";

/**
 * Zod schema for the policy form. `rules` is a free-form JSON object
 * stored as a string in the form, validated as a JSON object on submit.
 */
export const policyFormSchema = z.object({
  code: z.string().min(2).max(40),
  name: z.string().min(2).max(120),
  description: z.string().max(500).optional().or(z.literal("")),
  priority: z.coerce.number().int().min(0).max(1000).default(100),
  rules: z
    .string()
    .optional()
    .refine(
      (v) => {
        if (!v || v.trim() === "") return true;
        try {
          JSON.parse(v);
          return true;
        } catch {
          return false;
        }
      },
      { message: "JSON invalide" },
    ),
  effective_from: z.string().optional().or(z.literal("")),
  effective_to: z.string().optional().or(z.literal("")),
  is_active: z.boolean().default(true),
  establishment_id: z.string().uuid().optional().or(z.literal("")),
});
export type PolicyFormValues = z.infer<typeof policyFormSchema>;

export interface PolicyFormProps {
  type: PolicyType;
  initial?: Policy;
  mode: "create" | "edit";
  /** Override the redirect target after a successful save. */
  onSaved?: (policy: Policy) => void;
}

export function PolicyForm({ type, initial, mode, onSaved }: PolicyFormProps) {
  const t = useTranslations("configuration");
  const tc = useTranslations("common");
  const router = useRouter();
  const create = useCreatePolicy(type);
  const update = useUpdatePolicy(type);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<PolicyFormValues>({
    resolver: zodResolver(policyFormSchema),
    defaultValues: initial
      ? {
          code: initial.code,
          name: initial.name,
          description: initial.description ?? "",
          priority: initial.priority,
          rules: initial.rules ? JSON.stringify(initial.rules, null, 2) : "",
          effective_from: initial.effective_from ?? "",
          effective_to: initial.effective_to ?? "",
          is_active: initial.is_active,
          establishment_id: initial.establishment_id ?? "",
        }
      : {
          code: "",
          name: "",
          description: "",
          priority: 100,
          rules: "",
          effective_from: "",
          effective_to: "",
          is_active: true,
          establishment_id: "",
        },
  });

  const onSubmit = handleSubmit(async (values) => {
    const payload = {
      type,
      code: values.code,
      name: values.name,
      description: values.description || null,
      priority: values.priority,
      rules: values.rules && values.rules.trim() !== "" ? JSON.parse(values.rules) : {},
      effective_from: values.effective_from || null,
      effective_to: values.effective_to || null,
      is_active: values.is_active,
      establishment_id: values.establishment_id || null,
    };
    if (mode === "create") {
      const result = await create.mutateAsync(payload as never);
      if (onSaved) onSaved(result);
      else router.push(`/configuration/policies/${type}/${result.id}`);
    } else if (initial) {
      const { type: _t, ...rest } = payload;
      const result = await update.mutateAsync({ id: initial.id, input: rest as never });
      if (onSaved) onSaved(result);
      else router.push(`/configuration/policies/${type}/${result.id}`);
    }
  });

  return (
    <form onSubmit={onSubmit} noValidate aria-label={mode === "create" ? t("sections.policies.new") : t("policyForm.name")}>
      <Card>
        <CardContent className="pt-5">
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Field
              label={t("policyForm.code")}
              htmlFor="code"
              required
              error={errors.code?.message}
            >
              <Input id="code" invalid={!!errors.code} {...register("code")} />
            </Field>
            <Field
              label={t("policyForm.name")}
              htmlFor="name"
              required
              error={errors.name?.message}
            >
              <Input id="name" invalid={!!errors.name} {...register("name")} />
            </Field>
            <Field
              label={t("policyForm.priority")}
              htmlFor="priority"
              error={errors.priority?.message}
            >
              <Input
                id="priority"
                type="number"
                min={0}
                max={1000}
                invalid={!!errors.priority}
                {...register("priority")}
              />
            </Field>
            <Field
              label={t("policyForm.is_active")}
              htmlFor="is_active"
              className="flex-row items-center gap-2"
            >
              <input
                id="is_active"
                type="checkbox"
                className="h-4 w-4 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                {...register("is_active")}
              />
              <span className="text-sm text-gray-600">{tc("active")}</span>
            </Field>
            <Field
              label={t("policyForm.effective_from")}
              htmlFor="effective_from"
              error={errors.effective_from?.message}
            >
              <Input
                id="effective_from"
                type="date"
                invalid={!!errors.effective_from}
                {...register("effective_from")}
              />
            </Field>
            <Field
              label={t("policyForm.effective_to")}
              htmlFor="effective_to"
              error={errors.effective_to?.message}
            >
              <Input
                id="effective_to"
                type="date"
                invalid={!!errors.effective_to}
                {...register("effective_to")}
              />
            </Field>
            <Field
              label={t("policyForm.description")}
              htmlFor="description"
              error={errors.description?.message}
              className="sm:col-span-2"
            >
              <Textarea
                id="description"
                rows={3}
                invalid={!!errors.description}
                {...register("description")}
              />
            </Field>
            <Field
              label={t("policyForm.rules")}
              htmlFor="rules"
              hint={t("policyForm.rulesHint")}
              error={errors.rules?.message}
              className="sm:col-span-2"
            >
              <Textarea
                id="rules"
                rows={6}
                invalid={!!errors.rules}
                className="font-mono text-xs"
                {...register("rules")}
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
          <Button
            type="submit"
            isLoading={isSubmitting || create.isPending || update.isPending}
          >
            {mode === "create" ? tc("create") : tc("save")}
          </Button>
        </CardFooter>
      </Card>
    </form>
  );
}
