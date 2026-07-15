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
import { Field, Input, Select } from "@/components/ui/input";
import { useCreateGroup } from "@/hooks/mutations/use-group-mutations";

const schema = z.object({
  name: z.string().min(2).max(120),
  legal_name: z.string().max(180).optional().or(z.literal("")),
  tax_id: z.string().max(40).optional().or(z.literal("")),
  country_code: z.string().length(2),
});
type Values = z.infer<typeof schema>;

export default function NewGroupPage() {
  const t = useTranslations("group.form");
  const tc = useTranslations("common");
  const router = useRouter();
  const create = useCreateGroup();
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { name: "", legal_name: "", tax_id: "", country_code: "FR" },
  });

  const onSubmit = handleSubmit(async (values) => {
    const result = await create.mutateAsync(values);
    router.push(`/groups/${result.id}`);
  });

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/groups">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <h1 className="text-2xl font-semibold text-gray-900">{t("name")}</h1>
      </div>
      <form onSubmit={onSubmit} noValidate>
        <Card>
          <CardContent className="pt-5">
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Field label={t("name")} htmlFor="name" required error={errors.name?.message}>
                <Input id="name" invalid={!!errors.name} {...register("name")} />
              </Field>
              <Field label={t("legal_name")} htmlFor="legal_name" error={errors.legal_name?.message}>
                <Input id="legal_name" invalid={!!errors.legal_name} {...register("legal_name")} />
              </Field>
              <Field label={t("tax_id")} htmlFor="tax_id" error={errors.tax_id?.message}>
                <Input id="tax_id" invalid={!!errors.tax_id} {...register("tax_id")} />
              </Field>
              <Field
                label={t("country_code")}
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
