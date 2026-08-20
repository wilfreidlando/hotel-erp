import { InvoiceDetailPage } from "@/features/billing/presentation/invoice-detail-page";

export default function Page({ params }: { params: { id: string } }) {
  return <InvoiceDetailPage invoiceId={params.id} />;
}
