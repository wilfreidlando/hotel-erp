import Image from "next/image";
import { Spinner } from "@/components/ui/spinner";

/**
 * Loading boundary for the `(auth)` route group (login, password
 * reset, MFA challenge, etc.).
 *
 * Centered card with the brand logo + a spinner. Lives inside the
 * right-hand column of the existing `(auth)/layout.tsx` (which
 * already provides the editorial hero on the left), so the loading
 * state stays visually balanced with the form it replaces.
 *
 * Server Component — no client hooks needed; the spinner is a
 * pure CSS animation.
 */
export default function AuthLoading() {
  return (
    <div
      className="flex min-h-[60vh] w-full flex-col items-center justify-center gap-6"
      role="status"
      aria-live="polite"
      aria-label="Chargement"
    >
      <Image
        src="/logo.svg"
        alt="Hotel ERP"
        width={56}
        height={56}
        className="h-14 w-14"
        priority
      />
      <Spinner size={28} label="Chargement…" />
    </div>
  );
}