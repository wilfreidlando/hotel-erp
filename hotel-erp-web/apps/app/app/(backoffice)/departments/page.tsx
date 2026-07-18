import { BackofficeLayout } from "@/presentation/layouts/backoffice-layout";
import DepartmentsPage from "@/features/departments/presentation/departments-page";

export default function Page() {
  return (
    <BackofficeLayout>
      <DepartmentsPage />
    </BackofficeLayout>
  );
}
