/**
 * IANA timezone list — curated for the hotel-erp product's target markets.
 *
 * The hotel-erp front-end needs a closed list of timezones so operators
 * do not type a free-form string (which silently falls back to UTC or
 * PHP's default). The list is Africa-first (D-027 — Cameroon is the
 * first market), then covers the rest of the world in regions.
 *
 * Each entry is `{ value, label }`. The value is the IANA canonical
 * name — what `Carbon::setTimezone()` / `AT` / `Intl.DateTimeFormat`
 * understand. The label is a human-readable form with the UTC offset.
 *
 * Closed list — a tenant with a niche timezone (e.g. an island) is
 * served by the closest match here. If we ever need to extend this,
 * add to the appropriate region rather than growing it ad-hoc.
 */

export interface TimezoneOption {
  value: string;
  label: string;
  region: "Africa" | "Europe" | "Americas" | "Asia" | "Oceania";
}

export const TIMEZONES: TimezoneOption[] = [
  // ─── Africa (D-027 — first market) ───────────────────────────────────
  { value: "Africa/Douala", label: "Douala (UTC+01:00)", region: "Africa" },
  { value: "Africa/Yaounde", label: "Yaoundé (UTC+01:00)", region: "Africa" },
  { value: "Africa/Libreville", label: "Libreville (UTC+01:00)", region: "Africa" },
  { value: "Africa/Brazzaville", label: "Brazzaville (UTC+01:00)", region: "Africa" },
  { value: "Africa/Ndjamena", label: "N'Djamena (UTC+01:00)", region: "Africa" },
  { value: "Africa/Bangui", label: "Bangui (UTC+01:00)", region: "Africa" },
  { value: "Africa/Malabo", label: "Malabo (UTC+01:00)", region: "Africa" },
  { value: "Africa/Lagos", label: "Lagos (UTC+01:00)", region: "Africa" },
  { value: "Africa/Abidjan", label: "Abidjan (UTC+00:00)", region: "Africa" },
  { value: "Africa/Dakar", label: "Dakar (UTC+00:00)", region: "Africa" },
  { value: "Africa/Bamako", label: "Bamako (UTC+00:00)", region: "Africa" },
  { value: "Africa/Ouagadougou", label: "Ouagadougou (UTC+00:00)", region: "Africa" },
  { value: "Africa/Conakry", label: "Conakry (UTC+00:00)", region: "Africa" },
  { value: "Africa/Accra", label: "Accra (UTC+00:00)", region: "Africa" },
  { value: "Africa/Casablanca", label: "Casablanca (UTC+01:00)", region: "Africa" },
  { value: "Africa/Algiers", label: "Alger (UTC+01:00)", region: "Africa" },
  { value: "Africa/Tunis", label: "Tunis (UTC+01:00)", region: "Africa" },
  { value: "Africa/Tripoli", label: "Tripoli (UTC+02:00)", region: "Africa" },
  { value: "Africa/Cairo", label: "Le Caire (UTC+02:00)", region: "Africa" },
  { value: "Africa/Nairobi", label: "Nairobi (UTC+03:00)", region: "Africa" },
  { value: "Africa/Dar_es_Salaam", label: "Dar es Salaam (UTC+03:00)", region: "Africa" },
  { value: "Africa/Addis_Ababa", label: "Addis-Abeba (UTC+03:00)", region: "Africa" },
  { value: "Africa/Khartoum", label: "Khartoum (UTC+02:00)", region: "Africa" },
  { value: "Africa/Johannesburg", label: "Johannesburg (UTC+02:00)", region: "Africa" },

  // ─── Europe ──────────────────────────────────────────────────────────
  { value: "Europe/Paris", label: "Paris (UTC+01:00)", region: "Europe" },
  { value: "Europe/London", label: "Londres (UTC+00:00)", region: "Europe" },
  { value: "Europe/Brussels", label: "Bruxelles (UTC+01:00)", region: "Europe" },
  { value: "Europe/Berlin", label: "Berlin (UTC+01:00)", region: "Europe" },
  { value: "Europe/Madrid", label: "Madrid (UTC+01:00)", region: "Europe" },
  { value: "Europe/Rome", label: "Rome (UTC+01:00)", region: "Europe" },
  { value: "Europe/Lisbon", label: "Lisbonne (UTC+00:00)", region: "Europe" },
  { value: "Europe/Amsterdam", label: "Amsterdam (UTC+01:00)", region: "Europe" },
  { value: "Europe/Zurich", label: "Zurich (UTC+01:00)", region: "Europe" },
  { value: "Europe/Istanbul", label: "Istanbul (UTC+03:00)", region: "Europe" },
  { value: "Europe/Moscow", label: "Moscou (UTC+03:00)", region: "Europe" },

  // ─── Americas ───────────────────────────────────────────────────────
  { value: "America/New_York", label: "New York (UTC−05:00)", region: "Americas" },
  { value: "America/Chicago", label: "Chicago (UTC−06:00)", region: "Americas" },
  { value: "America/Denver", label: "Denver (UTC−07:00)", region: "Americas" },
  { value: "America/Los_Angeles", label: "Los Angeles (UTC−08:00)", region: "Americas" },
  { value: "America/Toronto", label: "Toronto (UTC−05:00)", region: "Americas" },
  { value: "America/Mexico_City", label: "Mexico (UTC−06:00)", region: "Americas" },
  { value: "America/Sao_Paulo", label: "São Paulo (UTC−03:00)", region: "Americas" },
  { value: "America/Buenos_Aires", label: "Buenos Aires (UTC−03:00)", region: "Americas" },

  // ─── Asia ────────────────────────────────────────────────────────────
  { value: "Asia/Dubai", label: "Dubaï (UTC+04:00)", region: "Asia" },
  { value: "Asia/Riyadh", label: "Riyad (UTC+03:00)", region: "Asia" },
  { value: "Asia/Tehran", label: "Téhéran (UTC+03:30)", region: "Asia" },
  { value: "Asia/Kolkata", label: "Inde (UTC+05:30)", region: "Asia" },
  { value: "Asia/Singapore", label: "Singapour (UTC+08:00)", region: "Asia" },
  { value: "Asia/Hong_Kong", label: "Hong Kong (UTC+08:00)", region: "Asia" },
  { value: "Asia/Shanghai", label: "Shanghai (UTC+08:00)", region: "Asia" },
  { value: "Asia/Tokyo", label: "Tokyo (UTC+09:00)", region: "Asia" },
  { value: "Asia/Seoul", label: "Séoul (UTC+09:00)", region: "Asia" },

  // ─── Oceania ────────────────────────────────────────────────────────
  { value: "Australia/Perth", label: "Perth (UTC+08:00)", region: "Oceania" },
  { value: "Australia/Sydney", label: "Sydney (UTC+10:00)", region: "Oceania" },
  { value: "Pacific/Auckland", label: "Auckland (UTC+12:00)", region: "Oceania" },
];

/**
 * Lookup for `TIMEZONES` by IANA value. O(n) — fine for our ~50 entries
 * and a small form. Cache only if profiling proves it matters.
 */
export function findTimezone(value: string | null | undefined): TimezoneOption | undefined {
  if (!value) return undefined;
  return TIMEZONES.find((tz) => tz.value === value);
}
