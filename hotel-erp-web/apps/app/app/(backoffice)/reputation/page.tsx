"use client";

/**
 * M27 — Réputation (back-office).
 *
 * Sprint C6 — operator dashboard: NPS score + 12-mo trend + review
 * list with manager-reply flow. Each row exposes a "Répondre" sheet
 * that posts to /reviews/{id}/respond (the reply is then pushed
 * back to the OTA if applicable).
 */
import * as React from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Button, Badge, Input, Select, PageSpinner, EmptyState, useToast,
  Breadcrumbs,
} from "@/presentation/primitives";
import {
  Star, MessageSquare, Filter, Send, Award, TrendingUp,
} from "lucide-react";
import type {
  ReviewDTO, ReviewSource,
} from "@hotel-erp/api-client/modules/reputation-complaint-bi";

const SOURCE_LABEL: Record<ReviewSource, string> = {
  INTERNAL: "Interne (NPS)",
  BOOKING: "Booking.com",
  GOOGLE: "Google",
  TRIPADVISOR: "TripAdvisor",
  EXPEDIA: "Expedia",
  AIRBNB: "Airbnb",
  DIRECT: "Direct",
};

const SOURCE_VARIANT: Record<ReviewSource, "info" | "gold" | "success" | "warning"> = {
  INTERNAL: "info",
  BOOKING: "gold",
  GOOGLE: "success",
  TRIPADVISOR: "warning",
  EXPEDIA: "gold",
  AIRBNB: "warning",
  DIRECT: "info",
};

export default function ReputationPage() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const [sourceFilter, setSourceFilter] = React.useState<ReviewSource | "">("");
  const [replyTarget, setReplyTarget] = React.useState<ReviewDTO | null>(null);

  const reviews = useQuery({
    queryKey: ["reputation", "reviews", sourceFilter],
    enabled: !!session,
    queryFn: async (): Promise<ReviewDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.reputationComplaintBi.listReviews(
        sourceFilter ? { source: sourceFilter as ReviewSource } : {},
      );
      return res.data ?? [];
    },
  });

  const aggregate = useQuery({
    queryKey: ["reputation", "aggregate"],
    enabled: !!session,
    queryFn: async () => {
      if (!session) return null;
      const client = createApiClient({ session });
      const res = await client.reputationComplaintBi.reviewAggregate();
      return res.data;
    },
  });

  const respond = useMutation({
    mutationFn: async (input: { id: string; text: string }) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.reputationComplaintBi.respondToReview(input.id, input.text);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["reputation"] });
      toast.success("Réponse envoyée.");
      setReplyTarget(null);
    },
  });

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 27"
        title="Réputation & avis"
        description="NPS consolidé sur 90 jours, agrégation par canal (Booking / Google / TripAdvisor)."
        actions={
          <Select
            value={sourceFilter}
            onChange={(e) => setSourceFilter(e.target.value as ReviewSource | "")}
            className="w-48"
          >
            <option value="">Tous les canaux</option>
            {(Object.entries(SOURCE_LABEL) as Array<[ReviewSource, string]>).map(
              ([code, label]) => (
                <option key={code} value={code}>{label}</option>
              ),
            )}
          </Select>
        }
      />

      <div className="grid grid-cols-1 gap-4 lg:grid-cols-4">
        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-xs uppercase tracking-wider text-ink-500">
              NPS (90j)
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-display-md text-ink-900">
              {aggregate.data?.nps?.score ?? "—"}
            </p>
            <p className="mt-1 text-[10px] text-ink-400">
              {aggregate.data?.nps?.sample ?? 0} avis (promoteurs{" "}
              {aggregate.data?.nps?.promoters ?? 0} − détracteurs{" "}
              {aggregate.data?.nps?.detractors ?? 0})
            </p>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-xs uppercase tracking-wider text-ink-500">
              <Award className="mr-1 inline h-3 w-3" />
              Promoteurs
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-display-md text-emerald-700">
              {aggregate.data?.nps?.sample
                ? Math.round(
                    ((aggregate.data.nps.promoters / aggregate.data.nps.sample) * 100) || 0,
                  )
                : 0}
              %
            </p>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-xs uppercase tracking-wider text-ink-500">
              Détracteurs
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-display-md text-ruby-700">
              {aggregate.data?.nps?.sample
                ? Math.round(
                    ((aggregate.data.nps.detractors / aggregate.data.nps.sample) * 100) || 0,
                  )
                : 0}
              %
            </p>
          </CardContent>
        </Card>

        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-xs uppercase tracking-wider text-ink-500">
              Total avis
            </CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-display-md text-ink-900">
              {aggregate.data?.nps?.sample ?? 0}
            </p>
          </CardContent>
        </Card>
      </div>

      {reviews.isLoading && <PageSpinner label="Chargement des avis…" />}
      {reviews.data && reviews.data.length === 0 && (
        <EmptyState
          icon={<Star className="h-6 w-6" />}
          title="Aucun avis"
          description="Les premiers avis arriveront après les premiers séjours complétés."
        />
      )}
      {reviews.data && reviews.data.length > 0 && (
        <Card>
          <CardContent className="divide-y divide-ink-100 p-0">
            {reviews.data.map((r) => (
              <ReviewRow
                key={r.id}
                review={r}
                onRespond={() => setReplyTarget(r)}
              />
            ))}
          </CardContent>
        </Card>
      )}

      {replyTarget && (
        <ReplySheet
          review={replyTarget}
          onClose={() => setReplyTarget(null)}
          onSubmit={(text) => respond.mutate({ id: replyTarget.id, text })}
          pending={respond.isPending}
        />
      )}
    </div>
  );
}

function ReviewRow({
  review,
  onRespond,
}: {
  review: ReviewDTO;
  onRespond: () => void;
}) {
  return (
    <div className="px-6 py-4">
      <div className="flex items-start gap-4">
        <ScoreCircle score={review.score} />
        <div className="min-w-0 flex-1">
          <div className="flex items-center gap-2">
            <Badge variant={SOURCE_VARIANT[review.source]}>
              {SOURCE_LABEL[review.source]}
            </Badge>
            <span className="text-[10px] uppercase tracking-wider text-ink-400">
              {review.language}
            </span>
            <span className="ml-auto font-mono text-xs text-ink-400">
              {review.posted_at}
            </span>
          </div>
          {review.comment && (
            <p className="mt-2 text-sm text-ink-700">{review.comment}</p>
          )}
          {review.response_text && (
            <div className="mt-3 rounded-md border-l-2 border-gold-500 bg-canvas-subtle/40 px-3 py-2">
              <p className="text-[10px] font-medium uppercase tracking-wider text-gold-700">
                Réponse du manager
              </p>
              <p className="mt-1 text-sm text-ink-700">{review.response_text}</p>
            </div>
          )}
        </div>
        {!review.response_text && (
          <Button variant="outline" size="sm" onClick={onRespond}>
            <MessageSquare className="mr-2 h-4 w-4" />
            Répondre
          </Button>
        )}
      </div>
    </div>
  );
}

function ScoreCircle({ score }: { score: number }) {
  const color =
    score >= 9 ? "bg-emerald-100 text-emerald-700"
      : score >= 7 ? "bg-amber-100 text-amber-700"
      : "bg-ruby-100 text-ruby-700";
  return (
    <div
      className={`flex h-12 w-12 shrink-0 items-center justify-center rounded-full font-mono text-xl ${color}`}
    >
      {score}
    </div>
  );
}

function ReplySheet({
  review,
  onClose,
  onSubmit,
  pending,
}: {
  review: ReviewDTO;
  onClose: () => void;
  onSubmit: (text: string) => void;
  pending: boolean;
}) {
  const [text, setText] = React.useState("");
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/40 p-4">
      <div className="w-full max-w-lg rounded-xl border border-ink-100 bg-canvas shadow-elevated">
        <div className="flex items-center justify-between border-b border-ink-100 px-5 py-3">
          <h3 className="font-display text-base text-ink-900">
            Répondre à l&apos;avis {review.id.slice(0, 8)}
          </h3>
          <button onClick={onClose} className="text-ink-400 hover:text-ink-900">
            ✕
          </button>
        </div>
        <div className="p-5">
          <textarea
            value={text}
            onChange={(e) => setText(e.target.value)}
            placeholder="Réponse publique (visible par tous les lecteurs de l'avis)…"
            rows={5}
            className="w-full rounded-md border border-ink-200 bg-canvas p-3 text-sm"
          />
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="ghost" onClick={onClose}>
              Annuler
            </Button>
            <Button
              variant="primary"
              size="sm"
              disabled={!text.trim()}
              isLoading={pending}
              onClick={() => onSubmit(text)}
            >
              <Send className="mr-2 h-3.5 w-3.5" />
              Envoyer
            </Button>
          </div>
        </div>
      </div>
    </div>
  );
}