"use client";

import { friendlyApiMessage } from "@/presentation/use-api-error";

export default function GlobalError({ error, reset }: { error: Error; reset: () => void }) {
  return (
    <html>
      <body>
        <h1>Une erreur est survenue</h1>
        <p>{friendlyApiMessage(error)}</p>
        <button onClick={reset}>Réessayer</button>
      </body>
    </html>
  );
}
