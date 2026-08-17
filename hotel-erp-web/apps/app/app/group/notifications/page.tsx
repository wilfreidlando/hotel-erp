import { GroupShell } from "@/presentation/layouts/group/group-shell";
import GroupNotificationsPage from "@/features/group-notifications/group-notifications-page";

export default function Page() {
  return (
    <GroupShell>
      <GroupNotificationsPage />
    </GroupShell>
  );
}
