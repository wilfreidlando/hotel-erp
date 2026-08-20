"use client";

/**
 * ChannelSection — canal d'origine de la réservation (M9-2). Libellés
 * issus du registre canonique (`status-registry.ts`), jamais d'une
 * constante locale.
 */

import { Field, Select } from "@/presentation/primitives";
import { RESERVATION_CHANNEL_LABEL } from "@/presentation/status/status-registry";
import type { ReservationSource } from "@hotel-erp/domain-types";

const CHANNEL_KEYS = Object.keys(RESERVATION_CHANNEL_LABEL) as ReservationSource[];

export interface ChannelSectionProps {
  source: ReservationSource | "";
  onChangeSource: (v: ReservationSource | "") => void;
}

export function ChannelSection({ source, onChangeSource }: ChannelSectionProps) {
  return (
    <Field label="Canal d'origine" required htmlFor="source">
      <Select
        id="source"
        value={source}
        onChange={(e) => onChangeSource(e.target.value as ReservationSource)}
      >
        <option value="">— Sélectionner —</option>
        {CHANNEL_KEYS.map((s) => (
          <option key={s} value={s}>
            {RESERVATION_CHANNEL_LABEL[s]}
          </option>
        ))}
      </Select>
    </Field>
  );
}
