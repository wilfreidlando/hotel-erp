import { Database, FileLock, KeyRound, Lock, ServerCrash, ShieldCheck } from "lucide-react";

/**
 * Security & RGPD section — a small grid of trust signals. We
 * don't make up certifications: the items shown are *actual*
 * capabilities the platform ships (RGPD endpoints, audit log,
 * encryption at rest, app-level encrypted fields).
 */
export function SecuritySection() {
  const items = [
    {
      icon: <ShieldCheck className="h-5 w-5" />,
      title: "RGPD by design",
      body: "Droit à l'oubli, export de données, registre des traitements, durée de rétention paramétrable.",
    },
    {
      icon: <FileLock className="h-5 w-5" />,
      title: "Journal d'audit append-only",
      body: "Chaque action sensible est tracée. UPDATE et DELETE révoqués au niveau base de données.",
    },
    {
      icon: <Lock className="h-5 w-5" />,
      title: "Chiffrement de bout en bout",
      body: "TLS 1.3 sur tous les flux, chiffrement at rest (S3 + PostgreSQL), champs sensibles chiffrés applicativement.",
    },
    {
      icon: <KeyRound className="h-5 w-5" />,
      title: "MFA obligatoire pour le staff",
      body: "TOTP, codes de secours, verrouillage après 5 tentatives, sessions révocables individuellement.",
    },
    {
      icon: <ServerCrash className="h-5 w-5" />,
      title: "Sauvegardes 3-2-1",
      body: "Snapshots quotidiens, rétention 30 jours, restoration testée mensuellement, RPO < 1h.",
    },
    {
      icon: <Database className="h-5 w-5" />,
      title: "Cloisonnement strict entre établissements",
      body: "Isolation à 2 niveaux (PostgreSQL RLS + middleware applicatif). Aucune fuite d'un hôtel à l'autre, y compris au sein d'un même groupe.",
    },
  ];

  return (
    <section className="bg-ink-950 py-24 text-ivory">
      <div className="mx-auto max-w-7xl px-6">
        <header className="mx-auto max-w-2xl text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-300">
            Sécurité & conformité
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ivory-50">
            Vos données clients méritent mieux qu&apos;un tableur partagé.
          </h2>
          <p className="mt-4 text-base text-ivory-200">
            Maison est conçu selon les standards de sécurité de l&apos;industrie
            hôtelière — RGPD, ISO 27001 (en cours), et hébergement souverain
            (FR / UE).
          </p>
        </header>

        <div className="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
          {items.map((it) => (
            <div
              key={it.title}
              className="rounded-xl border border-ink-800 bg-ink-900/40 p-5"
            >
              <div className="flex h-10 w-10 items-center justify-center rounded-md bg-gold-500/10 text-gold-300">
                {it.icon}
              </div>
              <h3 className="mt-4 font-display text-lg text-ivory-50">
                {it.title}
              </h3>
              <p className="mt-1.5 text-sm leading-relaxed text-ivory-200">
                {it.body}
              </p>
            </div>
          ))}
        </div>

        <p className="mt-10 text-center text-xs text-ivory-400">
          Certificat ISO 27001 en cours d&apos;obtention. Hébergement Scaleway
          (FR) ou AWS Frankfurt (UE).
        </p>
      </div>
    </section>
  );
}
