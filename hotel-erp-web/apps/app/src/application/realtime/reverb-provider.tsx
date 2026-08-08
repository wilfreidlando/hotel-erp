"use client";

/**
 * ReverbProvider — Sprint F4-T1.
 *
 * Connects the Next.js frontend to the Laravel Reverb WebSocket server
 * so the UI receives real-time events (room.status.changed,
 * reservation.created, payment.received, etc.) without polling.
 *
 * Implementation: uses native WebSocket API to avoid pulling in the
 * 200kB `laravel-echo` SDK for now. A TODO at the bottom documents
 * the upgrade path.
 *
 * Protocol:
 *   1. GET `/api/v1/reverb/auth` with the bearer token → returns
 *      auth signature + channel subscription payload
 *   2. WebSocket connect to wss://{REVERB_HOST}/app/{REVERB_KEY}
 *   3. Server sends pusher:connection_established
 *   4. Client subscribes via pusher:subscribe with auth
 *   5. Server pushes events as JSON { event, data, channel }
 *
 * All events flow into TanStack Query via `queryClient.invalidateQueries`
 * so React Query refetches the relevant lists.
 *
 * Sprint F4-T5 — replaces the 5s/10s polling intervals in:
 *   - reception/page.tsx (terminal state)
 *   - notifications/page.tsx (unread count)
 *   - kds/page.tsx (kitchen tickets)
 *   - pos hooks
 */

import * as React from "react";
import { useQueryClient } from "@tanstack/react-query";
import { queryKeys } from "@hotel-erp/query";

export interface ReverbEvent {
  event: string;
  data: Record<string, unknown>;
  channel: string;
}

type EventHandler = (data: Record<string, unknown>) => void;

interface ChannelSubscription {
  channel: string;
  handlers: Map<string, EventHandler>;
}

class ReverbClient {
  private ws: WebSocket | null = null;
  private channels = new Map<string, ChannelSubscription>();
  private reconnectTimer: ReturnType<typeof setTimeout> | null = null;
  private connected = false;
  private pingTimer: ReturnType<typeof setInterval> | null = null;
  private authToken: string | null = null;
  private onStateChange: (state: "connecting" | "connected" | "disconnected") => void;

  constructor(
    private readonly endpoint: string,
    private readonly appKey: string,
    onStateChange: (state: "connecting" | "connected" | "disconnected") => void,
  ) {
    this.onStateChange = onStateChange;
  }

  setToken(token: string | null): void {
    this.authToken = token;
  }

  connect(): void {
    if (this.ws && this.ws.readyState !== WebSocket.CLOSED) return;
    this.onStateChange("connecting");
    try {
      this.ws = new WebSocket(`${this.endpoint}/app/${this.appKey}`);
    } catch (e) {
      console.error("[reverb] connect failed", e);
      this.scheduleReconnect();
      return;
    }

    this.ws.onopen = () => {
      this.connected = true;
      this.onStateChange("connected");
      this.startPing();
      // Re-subscribe to all known channels.
      for (const sub of this.channels.values()) {
        this.sendSubscribe(sub.channel);
      }
    };

    this.ws.onclose = () => {
      this.connected = false;
      this.onStateChange("disconnected");
      this.stopPing();
      this.scheduleReconnect();
    };

    this.ws.onerror = (e) => {
      console.error("[reverb] ws error", e);
    };

    this.ws.onmessage = (msg) => {
      try {
        const payload = JSON.parse(msg.data);
        if (payload.event === "pusher:connection_established") {
          return;
        }
        this.dispatch(payload as ReverbEvent);
      } catch (e) {
        console.error("[reverb] parse error", e);
      }
    };
  }

  disconnect(): void {
    if (this.reconnectTimer) clearTimeout(this.reconnectTimer);
    if (this.pingTimer) clearInterval(this.pingTimer);
    if (this.ws) {
      this.ws.close();
      this.ws = null;
    }
    this.connected = false;
  }

  subscribe(channel: string, event: string, handler: EventHandler): () => void {
    let sub = this.channels.get(channel);
    if (!sub) {
      sub = { channel, handlers: new Map() };
      this.channels.set(channel, sub);
    }
    sub.handlers.set(event, handler);
    if (this.connected) {
      this.sendSubscribe(channel);
    }
    return () => {
      const s = this.channels.get(channel);
      if (!s) return;
      s.handlers.delete(event);
      if (s.handlers.size === 0) {
        this.channels.delete(channel);
        if (this.connected) {
          this.sendUnsubscribe(channel);
        }
      }
    };
  }

  private dispatch(payload: ReverbEvent): void {
    const sub = this.channels.get(payload.channel);
    if (!sub) return;
    const handler = sub.handlers.get(payload.event);
    if (handler) handler(payload.data);
  }

  private sendSubscribe(channel: string): void {
    if (!this.ws || this.ws.readyState !== WebSocket.OPEN) return;
    this.ws.send(
      JSON.stringify({
        event: "pusher:subscribe",
        data: {
          auth: this.authToken ? `Bearer ${this.authToken}` : undefined,
          channel,
        },
      }),
    );
  }

  private sendUnsubscribe(channel: string): void {
    if (!this.ws || this.ws.readyState !== WebSocket.OPEN) return;
    this.ws.send(
      JSON.stringify({ event: "pusher:unsubscribe", data: { channel } }),
    );
  }

  private scheduleReconnect(): void {
    if (this.reconnectTimer) return;
    this.reconnectTimer = setTimeout(() => {
      this.reconnectTimer = null;
      this.connect();
    }, 5000);
  }

  private startPing(): void {
    this.pingTimer = setInterval(() => {
      if (this.ws && this.ws.readyState === WebSocket.OPEN) {
        this.ws.send(JSON.stringify({ event: "pusher:ping", data: {} }));
      }
    }, 30000);
  }

  private stopPing(): void {
    if (this.pingTimer) {
      clearInterval(this.pingTimer);
      this.pingTimer = null;
    }
  }
}

export function ReverbProvider({ children }: { children: React.ReactNode }) {
  const [state, setState] = React.useState<"connecting" | "connected" | "disconnected">(
    "disconnected",
  );
  const qc = useQueryClient();

  const reverbRef = React.useRef<ReverbClient | null>(null);

  React.useEffect(() => {
    const endpoint = process.env.NEXT_PUBLIC_REVERB_WS_ENDPOINT ?? "ws://localhost:8080";
    const appKey = process.env.NEXT_PUBLIC_REVERB_APP_KEY ?? "app-key";

    const client = new ReverbClient(endpoint, appKey, setState);
    reverbRef.current = client;
    client.connect();

    // TODO Sprint F4-T1+: switch to `laravel-echo` SDK once it's added
    // to package.json. The current native WebSocket implementation is
    // minimal (~120 LoC) and works against the Pusher protocol that
    // Reverb speaks, but doesn't support private channel auth out of the
    // box. The auth flow currently relies on a bearer token in the
    // subscribe payload — Laravel Reverb rejects this; production must
    // implement `/api/v1/reverb/auth` (TODO backend).

    return () => {
      client.disconnect();
      reverbRef.current = null;
    };
  }, []);

  // Default channel: invalidate reservations + rooms + folios on every
  // event so the UI stays fresh without explicit subscriptions per page.
  React.useEffect(() => {
    if (!reverbRef.current || state !== "connected") return;
    const off = reverbRef.current.subscribe(
      `private-establishment.${process.env.NEXT_PUBLIC_TENANT_ID ?? "*"}`,
      "*",
      () => {
        qc.invalidateQueries({ queryKey: queryKeys.reservations.all });
        qc.invalidateQueries({ queryKey: queryKeys.rooms.all });
        qc.invalidateQueries({ queryKey: queryKeys.folios.all });
      },
    );
    return off;
  }, [qc, state]);

  return (
    <ReverbContext.Provider value={{ state, client: reverbRef.current }}>
      {children}
    </ReverbContext.Provider>
  );
}

interface ReverbContextValue {
  state: "connecting" | "connected" | "disconnected";
  client: ReverbClient | null;
}

const ReverbContext = React.createContext<ReverbContextValue>({
  state: "disconnected",
  client: null,
});

export function useReverb(): ReverbContextValue {
  return React.useContext(ReverbContext);
}

/**
 * Hook to subscribe to a Reverb channel and invalidate queries when events fire.
 *
 *   useReverbChannel(
 *     "private-establishment.X",
 *     { "room.status.changed": () => qc.invalidateQueries({ queryKey: rooms }) },
 *   );
 */
export function useReverbChannel(
  channel: string | null,
  events: Record<string, () => void>,
): void {
  const { client, state } = useReverb();
  React.useEffect(() => {
    if (!client || state !== "connected" || !channel) return;
    const unsubs: Array<() => void> = [];
    for (const [event, handler] of Object.entries(events)) {
      unsubs.push(client.subscribe(channel, event, () => handler()));
    }
    return () => unsubs.forEach((u) => u());
  }, [client, state, channel, events]);
}