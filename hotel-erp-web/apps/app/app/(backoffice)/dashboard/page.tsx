import { useTranslations } from "next-intl";
import { Dashboard } from "@hotel-erp/ui";

/**
 * Back-office dashboard — online-only.
 *
 * Uses OnlineRepository implementations (TanStack Query) under the hood.
 * No PowerSync upload queue, no offline data.
 */
export default function Page() {
  const t = useTranslations("nav");
  const td = useTranslations("dashboard");
  return (
    <main className="p-8">
      <h1 className="text-2xl font-semibold">{t("dashboard")}</h1>
      <p className="text-gray-500">{td("subtitle")}</p>
      <Dashboard />
    </main>
  );
}
