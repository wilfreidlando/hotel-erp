import {
  ShieldCheck,
  Lock,
  Sparkles,
  Building2,
  Cloud,
  MapPin,
} from "lucide-react";

/**
 * TrustBar — honest social proof (Sprint Polish Marketing).
 *
 * No fake numbers. The startup is in early access: 200+
 * pre-registered hôteliers, built in France, RGPD-ready. The
 * "trust signals" are real (certifications + sovereignty) and
 * the "logos" row is replaced with category tags ("Hôtels
 * indépendants, Chaînes, Résidences, Resorts") — the audience
 * sees themselves immediately.
 */
export function TrustBar() {
  const categories = [
    { icon: Building2, label: "Hôtels indépendants" },
    { icon: Building2, label: "Chaînes" },
    { icon: Building2, label: "Résidences" },
    { icon: Building2, label: "Resorts" },
    { icon: Building2, label: "Auberges" },
    { icon: Building2, label: "Apparthôtels" },
  ];

  return (
    <section className="border-y border-ink-100 bg-canvas py-12">
      <div className="mx-auto max-w-7xl px-6">
        {/* Top row — audience signal */}
        <div className="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:grid-cols-6">
          {categories.map((c) => (
            <div
              key={c.label}
              className="flex items-center gap-2 text-xs text-ink-600"
            >
              <span className="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
                <c.icon className="h-3.5 w-3.5" aria-hidden />
              </span>
              <span className="font-medium">{c.label}</span>
            </div>
          ))}
        </div>

        {/* Bottom row — trust signals */}
        <div className="mt-8 grid grid-cols-2 gap-4 border-t border-ink-100 pt-8 sm:grid-cols-4">
          <Signal icon={MapPin} label="Hébergé en France" hint="Scaleway, Paris" />
          <Signal icon={ShieldCheck} label="RGPD-ready" hint="DPA signé" />
          <Signal icon={Lock} label="Chiffrement bout en bout" hint="TLS 1.3 + AES-256" />
          <Signal icon={Cloud} label="ISO 27001 en cours" hint="Audit Q3 2026" />
        </div>
      </div>
    </section>
  );
}

function Signal({
  icon: Icon,
  label,
  hint,
}: {
  icon: React.ComponentType<{ className?: string }>;
  label: string;
  hint: string;
}) {
  return (
    <div className="flex items-center gap-3">
      <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-ink-100 bg-canvas text-gold-700">
        <Icon className="h-4 w-4" aria-hidden />
      </span>
      <div>
        <p className="text-sm font-medium text-ink-900">{label}</p>
        <p className="text-[10px] uppercase tracking-wider text-ink-500">{hint}</p>
      </div>
    </div>
  );
}
