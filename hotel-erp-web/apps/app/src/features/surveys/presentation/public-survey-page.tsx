"use client";

/**
 * Public satisfaction survey page — Sprint F3-T5.
 *
 * The guest receives an email/SMS with a non-devinable token URL like
 * `/surveys/abc123def`. This page:
 *   - Loads the survey shell (no auth required)
 *   - Lets the guest rate 1-10 + add an optional comment
 *   - Submits via `client.surveys.submitSurvey`
 *
 * Architecture: the page is reachable without authentication. The
 * backend endpoint `/surveys/{token}` (public) verifies the token
 * uniqueness + expiration.
 */

import * as React from "react";
import { z } from "zod";
import { Card, CardBody, Button, Spinner, EmptyState } from "@/presentation/primitives";
import { PageHeader } from "@/presentation/primitives/page-header";
import { createApiClient } from "@hotel-erp/auth";
import { ApiError } from "@hotel-erp/api-client";
import type { ApiResponse, Survey, SubmitSurveyInput } from "@hotel-erp/domain-types";
import { useToast } from "@/presentation/primitives";

const submitSchema = z.object({
  score: z.coerce
    .number({ invalid_type_error: "Veuillez sélectionner une note." })
    .int()
    .min(1)
    .max(10),
  comment: z.string().max(2000).optional(),
});

export function PublicSurveyPage({ token }: { token: string }) {
  const [survey, setSurvey] = React.useState<Survey | null>(null);
  const [loading, setLoading] = React.useState(true);
  const [submitting, setSubmitting] = React.useState(false);
  const [submitted, setSubmitted] = React.useState(false);
  const [score, setScore] = React.useState<number | null>(null);
  const [comment, setComment] = React.useState("");
  const [error, setError] = React.useState<string | null>(null);
  const toast = useToast();

  React.useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const client = createApiClient({ session: null });
        const res = await client.surveys.getPublicSurvey(token);
        if (!cancelled) {
          setSurvey(res.data);
          if (res.data.submitted) setSubmitted(true);
        }
      } catch (e) {
        if (!cancelled) {
          setError(
            e instanceof ApiError
              ? `Erreur : ${e.message}`
              : "Impossible de charger l'enquête.",
          );
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [token]);

  const handleSubmit = async (ev: React.FormEvent) => {
    ev.preventDefault();
    if (score === null) {
      toast.error("Veuillez sélectionner une note.");
      return;
    }
    const parsed = submitSchema.safeParse({ score, comment });
    if (!parsed.success) {
      toast.error(parsed.error.errors[0]?.message ?? "Formulaire invalide.");
      return;
    }

    setSubmitting(true);
    try {
      const client = createApiClient({ session: null });
      const payload: SubmitSurveyInput = {
        score: parsed.data.score,
        comment: parsed.data.comment,
        anonymous: true,
      };
      await client.surveys.submitSurvey(token, payload);
      setSubmitted(true);
      toast.success("Merci pour votre retour !");
    } catch (e) {
      toast.error(e instanceof ApiError ? e.message : "Erreur lors de l'envoi.");
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) return <Spinner />;

  if (error) {
    return (
      <div className="mx-auto max-w-2xl p-6">
        <PageHeader title="Enquête de satisfaction" />
        <EmptyState title="Enquête indisponible" description={error} />
      </div>
    );
  }

  if (!survey) {
    return (
      <div className="mx-auto max-w-2xl p-6">
        <PageHeader title="Enquête de satisfaction" />
        <EmptyState title="Enquête introuvable" />
      </div>
    );
  }

  if (submitted) {
    return (
      <div className="mx-auto max-w-2xl p-6">
        <PageHeader title="Merci pour votre séjour !" />
        <Card>
          <CardBody>
            <p className="text-ink-700">
              Votre retour a bien été enregistré. Votre avis nous aide à
              améliorer la qualité de nos services pour les futurs
              séjours.
            </p>
          </CardBody>
        </Card>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-2xl space-y-6 p-6">
      <PageHeader
        title={`Comment était votre séjour chez ${survey.establishment_name} ?`}
        subtitle={`Séjour terminé le ${new Date(survey.check_out_date).toLocaleDateString("fr-FR")}`}
      />

      <Card>
        <CardBody>
          <form onSubmit={handleSubmit} className="space-y-6">
            <div>
              <label className="mb-3 block text-sm font-medium text-ink-700">
                Note globale (1 = très mauvais, 10 = excellent)
              </label>
              <div className="flex flex-wrap gap-2">
                {Array.from({ length: 10 }, (_, i) => i + 1).map((n) => {
                  const selected = score === n;
                  return (
                    <button
                      key={n}
                      type="button"
                      onClick={() => setScore(n)}
                      className={`h-12 w-12 rounded-lg border text-base font-semibold transition-colors ${
                        selected
                          ? "border-royal-500 bg-royal-500 text-white"
                          : "border-ink-200 bg-canvas text-ink-700 hover:border-royal-300"
                      }`}
                      aria-label={`Note ${n}`}
                    >
                      {n}
                    </button>
                  );
                })}
              </div>
              {score !== null && (
                <p className="mt-2 text-xs text-ink-500">
                  Vous avez sélectionné {score}/10.
                </p>
              )}
            </div>

            <div>
              <label
                htmlFor="comment"
                className="mb-2 block text-sm font-medium text-ink-700"
              >
                Commentaire (facultatif)
              </label>
              <textarea
                id="comment"
                value={comment}
                onChange={(e) => setComment(e.target.value)}
                maxLength={2000}
                rows={4}
                className="w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-sm"
                placeholder="Qu'avez-vous apprécié ? Que pourrions-nous améliorer ?"
              />
              <p className="mt-1 text-xs text-ink-500">
                {comment.length}/2000 caractères.
              </p>
            </div>

            <Button
              type="submit"
              variant="primary"
              disabled={submitting || score === null}
              className="w-full"
            >
              {submitting ? "Envoi en cours..." : "Envoyer mon retour"}
            </Button>

            <p className="text-xs text-ink-500">
              Vos retours sont anonymes par défaut et utilisés uniquement
              pour améliorer la qualité de service.
            </p>
          </form>
        </CardBody>
      </Card>
    </div>
  );
}