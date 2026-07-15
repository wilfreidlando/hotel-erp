import { Building2, Users, BedDouble, AlertCircle } from "lucide-react";

/**
 * High-level dashboard. Server Component — receives aggregated data
 * from the back-office page and renders the layout. Concrete data
 * fetching happens in the route's Server Component using the
 * generated api-client.
 */
export function Dashboard() {
  return (
    <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
      <Card icon={<Building2 className="h-5 w-5" />} label="Établissements" value="—" />
      <Card icon={<BedDouble className="h-5 w-5" />} label="Chambres totales" value="—" />
      <Card icon={<Users className="h-5 w-5" />} label="Clients (ce mois)" value="—" />
      <Card icon={<AlertCircle className="h-5 w-5" />} label="Alertes actives" value="—" />
    </div>
  );
}

function Card({ icon, label, value }: { icon: React.ReactNode; label: string; value: string }) {
  return (
    <div className="border rounded-lg p-4">
      <div className="flex items-center gap-2 text-gray-500 text-sm">
        {icon}
        <span>{label}</span>
      </div>
      <div className="text-2xl font-semibold mt-2">{value}</div>
    </div>
  );
}
