"use client";

import { useEffect, useState } from "react";
import { WifiOff, Wifi, CloudUpload } from "lucide-react";
import { cn } from "../lib/cn";

/**
 * Persistent indicator showing network status + pending sync items.
 * Visible in (terminal) routes — back-office hides it.
 */
export function OfflineIndicator() {
  const [online, setOnline] = useState(true);
  const [pending, setPending] = useState(0);

  useEffect(() => {
    const update = () => setOnline(typeof navigator !== "undefined" ? navigator.onLine : true);
    update();
    window.addEventListener("online", update);
    window.addEventListener("offline", update);
    return () => {
      window.removeEventListener("online", update);
      window.removeEventListener("offline", update);
    };
  }, []);

  if (online && pending === 0) return null;

  return (
    <div
      className={cn(
        "fixed top-4 right-4 z-50 flex items-center gap-2 rounded-md px-3 py-2 text-sm shadow-lg",
        online ? "bg-yellow-100 text-yellow-900" : "bg-red-100 text-red-900",
      )}
      role="status"
      aria-live="polite"
    >
      {online ? <CloudUpload className="h-4 w-4" /> : <WifiOff className="h-4 w-4" />}
      <span>
        {online ? `${pending} en attente de synchronisation` : "Hors ligne — vos modifications sont enregistrées"}
      </span>
    </div>
  );
}
