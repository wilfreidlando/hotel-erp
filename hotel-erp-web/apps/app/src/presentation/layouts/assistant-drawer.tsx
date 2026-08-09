"use client";

import * as React from "react";
import { Sparkles, Send } from "lucide-react";
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetDescription } from "@/presentation/primitives";

interface ChatMessage {
  id: string;
  role: "user" | "assistant";
  text: string;
}

/**
 * Assistant IA — panneau latéral.
 *
 * Coquille d'interface uniquement : aucun back-end n'est branché
 * encore (pas de route API assistant côté `hotel-erp-api`). La
 * réponse affichée est un accusé de réception statique, pas une
 * réponse générée — ne pas présenter ce panneau comme opérationnel
 * tant qu'un vrai point d'entrée n'existe pas.
 */
export function AssistantDrawer({ open, onClose }: { open: boolean; onClose: () => void }) {
  const [draft, setDraft] = React.useState("");
  const [messages, setMessages] = React.useState<ChatMessage[]>([]);
  const listRef = React.useRef<HTMLDivElement>(null);

  React.useEffect(() => {
    listRef.current?.scrollTo({ top: listRef.current.scrollHeight });
  }, [messages]);

  const onSubmit = (e: React.FormEvent): void => {
    e.preventDefault();
    const text = draft.trim();
    if (!text) return;
    setMessages((prev) => [
      ...prev,
      { id: crypto.randomUUID(), role: "user", text },
      {
        id: crypto.randomUUID(),
        role: "assistant",
        text: "L'assistant n'est pas encore raccordé à un service — cette réponse est un espace réservé. Votre demande a bien été notée localement.",
      },
    ]);
    setDraft("");
  };

  return (
    <Sheet open={open} onClose={onClose} className="max-w-sm">
      <SheetContent>
        <SheetHeader>
          <div className="flex items-center gap-2.5">
            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-gold-100 text-gold-700">
              <Sparkles className="h-4 w-4" />
            </span>
            <div>
              <SheetTitle className="text-lg">Assistant</SheetTitle>
              <SheetDescription className="mt-0">Aide contextuelle sur cet écran</SheetDescription>
            </div>
          </div>
        </SheetHeader>

        <div ref={listRef} className="flex-1 space-y-3 overflow-y-auto px-6 py-5">
          {messages.length === 0 ? (
            <div className="rounded-lg border border-dashed border-line px-4 py-6 text-center">
              <p className="text-sm text-ink-600">
                Posez une question sur une réservation, une chambre ou une procédure — l'assistant répond ici, sans quitter l'écran.
              </p>
            </div>
          ) : (
            messages.map((m) => (
              <div
                key={m.id}
                className={
                  m.role === "user"
                    ? "ml-auto max-w-[85%] rounded-lg rounded-br-sm bg-gold-500 px-3.5 py-2.5 text-sm text-onGold"
                    : "mr-auto max-w-[85%] rounded-lg rounded-bl-sm border border-line bg-paper-raised px-3.5 py-2.5 text-sm text-ink-800"
                }
              >
                {m.text}
              </div>
            ))
          )}
        </div>

        <form onSubmit={onSubmit} className="flex items-center gap-2 border-t border-line px-4 py-3">
          <input
            type="text"
            value={draft}
            onChange={(e) => setDraft(e.target.value)}
            placeholder="Écrivez votre question…"
            className="h-10 flex-1 rounded-md border border-line-strong bg-canvas px-3 text-sm placeholder:text-ink-faint focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
          />
          <button
            type="submit"
            aria-label="Envoyer"
            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-gold-500 text-onGold transition-colors hover:bg-gold-600 disabled:opacity-40"
            disabled={!draft.trim()}
          >
            <Send className="h-4 w-4" />
          </button>
        </form>
      </SheetContent>
    </Sheet>
  );
}
