import { ReservationDetailPage } from "@/features/reservations/presentation/reservation-detail-page";

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <ReservationDetailPage reservationId={id} />;
}