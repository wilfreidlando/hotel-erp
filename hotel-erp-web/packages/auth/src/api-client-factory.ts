import { HotelErpClient } from "@hotel-erp/api-client";
import type { Session } from "./session";

export interface ApiClientFactoryOptions {
  session: Session | null;
  baseUrl?: string;
}

export function createApiClient(opts: ApiClientFactoryOptions): HotelErpClient {
  return new HotelErpClient({
    baseUrl: opts.baseUrl,
    token: opts.session?.token ?? null,
    locale: opts.session?.locale ?? "fr",
    extraHeaders: opts.session?.establishmentId
      ? { "X-Establishment-Id": opts.session.establishmentId }
      : {},
  });
}
