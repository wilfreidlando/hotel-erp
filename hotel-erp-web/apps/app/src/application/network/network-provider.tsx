/**
 * Network provider — subscribes to browser online/offline events
 * and writes them to `@hotel-erp/state`'s `network-store`.
 */

"use client";

import * as React from "react";
import { setNetworkOnline } from "@hotel-erp/state";

export function NetworkProvider({ children }: { children: React.ReactNode }) {
  React.useEffect(() => {
    const onOnline = (): void => setNetworkOnline(true);
    const onOffline = (): void => setNetworkOnline(false);
    window.addEventListener("online", onOnline);
    window.addEventListener("offline", onOffline);
    return () => {
      window.removeEventListener("online", onOnline);
      window.removeEventListener("offline", onOffline);
    };
  }, []);
  return <>{children}</>;
}
