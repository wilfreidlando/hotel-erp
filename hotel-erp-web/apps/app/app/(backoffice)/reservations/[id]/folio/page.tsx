import { ReservationFolioPage } from "@/features/folio/presentation/reservation-folio-page";

export default function Page({ params }: { params: { id: string } }) {
  return <ReservationFolioPage reservationId={params.id} />;
}