import { ReservationFolioPage } from "@/features/folio/presentation/reservation-folio-page";

export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <ReservationFolioPage reservationId={id} />;
}