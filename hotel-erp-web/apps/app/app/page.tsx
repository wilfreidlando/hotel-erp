import { redirect } from "next/navigation";

/**
 * Root route — single entry point. The landing just bounces to
 * the back-office dashboard; the back-office layout will redirect
 * to /login if no session is present.
 */
export default function RootPage() {
  redirect("/dashboard");
}
