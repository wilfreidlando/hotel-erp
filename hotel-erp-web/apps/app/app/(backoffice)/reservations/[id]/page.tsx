import { ReservationDetailPage } from "@/features/reservations/presentation/reservation-detail-page";

export default function Page({ params }: { params: { id: string } }) {
  return <ReservationDetailPage reservationId={params.id} />;
}