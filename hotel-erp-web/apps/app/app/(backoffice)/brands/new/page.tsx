"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { useTranslations } from "next-intl";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { ArrowLeft } from "lucide-react";
import { Card, CardContent, CardFooter } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Field, Input, Select, Textarea } from "@/components/ui/input";
import { useCreateBrand } from "@/hooks/mutations/use-brand-mutations";
import { useAllGroups } from "@/hooks/queries/use-groups";

const schema = z.object({
  group_id: z.string().uuid(),
  name: z.string().min(2).max(120),
  code: z.string().min(2).max(20),
  description: z.string().max(500).optional().or(z.literal("")),
  primary_color: z.string().regex(/^#[0-9a-fA-F]{6}$/).optional().or(z.literal("")),
  logo_url: z.string().url().optional().or(z.literal("")),
});
type Values = z.infer<typeof schema>;

export default function NewBrandPage() {
  const t = useTranslations("brand.form");
  const tc = useTranslations("common");
  const router = useRouter();
  const create = useCreateBrand();
  const { data: groups = [] } = useAllGroups();
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { group_id: "", name: "", code: "", description: "", primary_color: "", logo_url: "" },
  });

  const onSubmit = handleSubmit(async (values) => {
    const result = await create.mutateAsync({
      ...values,
      description: values.description || null,
      primary_color: values.primary_color || null,
      logo_url: values.logo_url || null,
    });
    router.push(`/brands/${result.id}`);
  });

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/brands">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <h1 className="text-2xl font-semibold text-gray-900">{t("name")}</h1>
      </div>
      <form onSubmit={onSubmit} noValidate>
        <Card>
          <CardContent className="pt-5">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field
                label="Groupe"
                htmlFor="group_id"
                required
                error={errors.group_id?.message}
              >
                <Select id="group_id" invalid={!!errors.group_id} {...register("group_id")}>
                  <option value="">—</option>
                  {groups.map((g) => (
                    <option key={g.id} value={g.id}>
                      {g.name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label={t("name")} htmlFor="name" required error={errors.name?.message}>
                <Input id="name" invalid={!!errors.name} {...register("name")} />
              </Field>
              <Field label={t("code")} htmlFor="code" required error={errors.code?.message}>
                <Input id="code" invalid={!!errors.code} {...register("code")} />
              </Field>
              <Field
                label={t("primary_color")}
                htmlFor="primary_color"
                error={errors.primary_color?.message}
                hint="#RRGGBB"
              >
                <Input
                  id="primary_color"
                  invalid={!!errors.primary_color}
                  {...register("primary_color")}
                />
              </Field>
              <Field
                label={t("logo_url")}
                htmlFor="logo_url"
                error={errors.logo_url?.message}
                className="sm:col-span-2"
              >
                <Input
                  id="logo_url"
                  type="url"
                  invalid={!!errors.logo_url}
                  {...register("logo_url")}
                />
              </Field>
              <Field
                label={t("description")}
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
            <Button type="submit" isLoading={isSubmitting || create.isPending}>
              {tc("create")}
            </Button>
          </CardFooter>
        </Card>
      </form>
    </div>
  );
}
