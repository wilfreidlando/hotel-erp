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
import { useCreateDepartment } from "@/hooks/mutations/use-department-mutations";
import { useEstablishments } from "@/hooks/queries/use-establishments";

const schema = z.object({
  establishment_id: z.string().uuid(),
  name: z.string().min(2).max(120),
  code: z.string().min(2).max(20),
  description: z.string().max(500).optional().or(z.literal("")),
  parent_id: z.string().uuid().optional().or(z.literal("")),
});
type Values = z.infer<typeof schema>;

export default function NewDepartmentPage() {
  const t = useTranslations("department.form");
  const tc = useTranslations("common");
  const router = useRouter();
  const create = useCreateDepartment();
  const { data: establishmentsResult } = useEstablishments({ per_page: 200 });
  const establishments = establishmentsResult?.data ?? [];

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: {
      establishment_id: "",
      name: "",
      code: "",
      description: "",
      parent_id: "",
    },
  });

  const onSubmit = handleSubmit(async (values) => {
    const result = await create.mutateAsync({
      ...values,
      description: values.description || null,
      parent_id: values.parent_id || null,
    });
    router.push(`/departments/${result.id}`);
  });

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/departments">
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
                label="Établissement"
                htmlFor="establishment_id"
                required
                error={errors.establishment_id?.message}
              >
                <Select
                  id="establishment_id"
                  invalid={!!errors.establishment_id}
                  {...register("establishment_id")}
                >
                  <option value="">—</option>
                  {establishments.map((e) => (
                    <option key={e.id} value={e.id}>
                      {e.name}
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
                label={t("parent_id")}
                htmlFor="parent_id"
                error={errors.parent_id?.message}
              >
                <Input
                  id="parent_id"
                  invalid={!!errors.parent_id}
                  {...register("parent_id")}
                  placeholder="UUID (optionnel)"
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
