"use client";

import * as React from "react";
import Link from "next/link";
import { useParams, useRouter } from "next/navigation";
import { useTranslations } from "next-intl";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import { ArrowLeft, Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from "@/components/ui/card";
import { Field, Input, Textarea } from "@/components/ui/input";
import { PageSpinner } from "@/components/ui/spinner";
import { EmptyState } from "@/components/ui/empty-state";
import { Badge } from "@/components/ui/badge";
import { useRoom } from "@/hooks/queries/use-rooms";
import { useAssignRoom, useMarkHousekeepingDone, useSetRoomStatus } from "@/hooks/mutations/use-room-mutations";
import { formatDateTime } from "@/lib/utils";
import { cn } from "@/lib/utils";
import type { RoomStatus } from "@hotel-erp/domain-types";

const assignSchema = z.object({
  guest_name: z.string().min(1, "Nom du client requis").max(120),
  guest_email: z.string().email().optional().or(z.literal("")),
  check_in_date: z.string().min(1, "Date d'arrivée requise"),
  check_out_date: z.string().min(1, "Date de départ requise"),
  reservation_id: z.string().uuid().optional().or(z.literal("")),
  notes: z.string().max(500).optional().or(z.literal("")),
});
type AssignValues = z.infer<typeof assignSchema>;

const STATUS_TINTS: Record<RoomStatus, string> = {
  vacant_clean: "bg-green-100 text-green-800",
  vacant_dirty: "bg-amber-100 text-amber-900",
  occupied_clean: "bg-blue-100 text-blue-900",
  occupied_dirty: "bg-rose-100 text-rose-900",
  out_of_order: "bg-gray-200 text-gray-700",
  out_of_service: "bg-gray-200 text-gray-700",
  blocked: "bg-purple-100 text-purple-900",
  inspected: "bg-teal-100 text-teal-900",
};

export default function AssignRoomPage() {
  const t = useTranslations("room.assign");
  const tH = useTranslations("room.housekeeping");
  const tStatus = useTranslations("room.status");
  const tc = useTranslations("common");
  const params = useParams<{ id: string }>();
  const router = useRouter();
  const { data, isLoading, error } = useRoom(params.id);
  const assign = useAssignRoom();
  const setStatus = useSetRoomStatus();
  const markClean = useMarkHousekeepingDone();

  const room = data?.data;

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<AssignValues>({
    resolver: zodResolver(assignSchema),
    defaultValues: {
      guest_name: "",
      guest_email: "",
      check_in_date: new Date().toISOString().slice(0, 10),
      check_out_date: new Date(Date.now() + 86_400_000).toISOString().slice(0, 10),
      reservation_id: "",
      notes: "",
    },
  });

  if (isLoading) {
    return (
      <div className="container-page">
        <PageSpinner />
      </div>
    );
  }
  if (error || !room) {
    return (
      <div className="container-page">
        <EmptyState
          variant="error"
          title={tc("error")}
          description={error?.message ?? "Not found"}
        />
      </div>
    );
  }

  const onSubmit = handleSubmit(async (values) => {
    await assign.mutateAsync({
      id: room.id,
      input: {
        guest_name: values.guest_name,
        guest_email: values.guest_email || null,
        check_in_date: values.check_in_date,
        check_out_date: values.check_out_date,
        reservation_id: values.reservation_id || null,
        notes: values.notes || null,
      },
    });
    router.push("/rooms");
  });

  return (
    <div className="container-page space-y-6">
      <div className="flex items-center gap-2">
        <Button asChild variant="ghost" size="icon" aria-label={tc("back")}>
          <Link href="/rooms">
            <ArrowLeft className="h-4 w-4" />
          </Link>
        </Button>
        <div>
          <h1 className="text-2xl font-semibold text-gray-900">
            {t("title")} — Chambre {room.number}
          </h1>
          <div className="mt-1 flex items-center gap-2 text-sm text-gray-500">
            <span>{room.type?.name ?? room.room_type_id}</span>
            {room.floor != null && <span>· Étage {room.floor}</span>}
            <span
              className={cn(
                "rounded-md px-2 py-0.5 text-xs font-medium",
                STATUS_TINTS[room.status],
              )}
            >
              {tStatus(room.status)}
            </span>
          </div>
        </div>
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <div className="lg:col-span-2">
          <form onSubmit={onSubmit} noValidate aria-label={t("title")}>
            <Card>
              <CardHeader>
                <CardTitle>{t("title")}</CardTitle>
              </CardHeader>
              <CardContent className="pt-2">
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                  <Field
                    label={t("guest_name")}
                    htmlFor="guest_name"
                    required
                    error={errors.guest_name?.message}
                  >
                    <Input
                      id="guest_name"
                      invalid={!!errors.guest_name}
                      {...register("guest_name")}
                    />
                  </Field>
                  <Field
                    label={t("guest_email")}
                    htmlFor="guest_email"
                    error={errors.guest_email?.message}
                  >
                    <Input
                      id="guest_email"
                      type="email"
                      invalid={!!errors.guest_email}
                      {...register("guest_email")}
                    />
                  </Field>
                  <Field
                    label={t("check_in_date")}
                    htmlFor="check_in_date"
                    required
                    error={errors.check_in_date?.message}
                  >
                    <Input
                      id="check_in_date"
                      type="date"
                      invalid={!!errors.check_in_date}
                      {...register("check_in_date")}
                    />
                  </Field>
                  <Field
                    label={t("check_out_date")}
                    htmlFor="check_out_date"
                    required
                    error={errors.check_out_date?.message}
                  >
                    <Input
                      id="check_out_date"
                      type="date"
                      invalid={!!errors.check_out_date}
                      {...register("check_out_date")}
                    />
                  </Field>
                  <Field
                    label={t("reservation_id")}
                    htmlFor="reservation_id"
                    error={errors.reservation_id?.message}
                    className="sm:col-span-2"
                  >
                    <Input
                      id="reservation_id"
                      invalid={!!errors.reservation_id}
                      {...register("reservation_id")}
                      placeholder="00000000-0000-0000-0000-000000000000"
                    />
                  </Field>
                  <Field
                    label={t("notes")}
                    htmlFor="notes"
                    error={errors.notes?.message}
                    className="sm:col-span-2"
                  >
                    <Textarea
                      id="notes"
                      rows={3}
                      invalid={!!errors.notes}
                      {...register("notes")}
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
                  isLoading={isSubmitting || assign.isPending}
                >
                  {t("submit")}
                </Button>
              </CardFooter>
            </Card>
          </form>
        </div>

        <div className="space-y-4">
          <Card>
            <CardHeader>
              <CardTitle>{tH("title")}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
              <Button
                variant="outline"
                className="w-full"
                isLoading={markClean.isPending}
                onClick={() => markClean.mutate(room.id)}
                disabled={room.status === "occupied_clean" || room.status === "occupied_dirty"}
              >
                <Sparkles className="h-4 w-4 text-primary-600" />
                {tH("markDone")}
              </Button>
              <div className="space-y-1">
                <p className="text-xs font-medium text-gray-500">Changer le statut</p>
                <div className="grid grid-cols-2 gap-1.5">
                  {(
                    [
                      "vacant_clean",
                      "vacant_dirty",
                      "out_of_order",
                      "out_of_service",
                      "blocked",
                      "inspected",
                    ] as RoomStatus[]
                  ).map((s) => (
                    <Button
                      key={s}
                      variant="ghost"
                      size="sm"
                      disabled={room.status === s || setStatus.isPending}
                      onClick={() => setStatus.mutate({ id: room.id, status: s })}
                    >
                      {tStatus(s)}
                    </Button>
                  ))}
                </div>
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Détails</CardTitle>
            </CardHeader>
            <CardContent>
              <dl className="space-y-2 text-sm">
                <Row label="Numéro" value={room.number} />
                <Row label="Type" value={room.type?.name ?? room.room_type_id} />
                <Row label="Bâtiment" value={room.building ?? "—"} />
                <Row label="Aile" value={room.wing ?? "—"} />
                <Row label="Étage" value={room.floor ?? "—"} />
                <Row
                  label="Dernière maj"
                  value={room.status_changed_at ? formatDateTime(room.status_changed_at) : "—"}
                />
                <div className="flex flex-wrap gap-1.5 pt-2">
                  {room.is_accessible_pmr && <Badge variant="info">PMR</Badge>}
                  {room.is_connecting && <Badge variant="neutral">Communicante</Badge>}
                  {room.is_assignable && <Badge variant="active">Distribuable</Badge>}
                  {!room.is_active && <Badge variant="archived">Inactive</Badge>}
                </div>
              </dl>
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  );
}

function Row({ label, value }: { label: string; value: React.ReactNode }) {
  return (
    <div>
      <dt className="text-xs uppercase tracking-wide text-gray-500">{label}</dt>
      <dd className="text-sm text-gray-900">{value}</dd>
    </div>
  );
}
