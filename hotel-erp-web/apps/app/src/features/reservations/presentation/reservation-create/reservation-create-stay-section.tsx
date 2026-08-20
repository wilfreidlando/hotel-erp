"use client";

/**
 * StaySection — dates d'arrivée/départ, occupants, catégorie de
 * chambre (jamais une chambre précise — M9-3, l'attribution se fait
 * au check-in).
 */

import { Field, Input, Select } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import type { RoomCategory } from "@hotel-erp/domain-types";

export interface StaySectionProps {
  checkInDate: string;
  checkOutDate: string;
  adults: number;
  childrenCount: number;
  roomCategoryId: string;
  onChangeCheckIn: (v: string) => void;
  onChangeCheckOut: (v: string) => void;
  onChangeAdults: (v: number) => void;
  onChangeChildren: (v: number) => void;
  onChangeRoomCategory: (v: string) => void;
}

export function StaySection({
  checkInDate,
  checkOutDate,
  adults,
  childrenCount,
  roomCategoryId,
  onChangeCheckIn,
  onChangeCheckOut,
  onChangeAdults,
  onChangeChildren,
  onChangeRoomCategory,
}: StaySectionProps) {
  const { session } = useSessionContext();

  const categoriesQuery = useQuery<RoomCategory[]>({
    queryKey: ["room-categories", "list", "active"],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.roomCategories.list({ status: "active" });
      return res.data ?? [];
    },
    enabled: !!session,
  });
  const categories = categoriesQuery.data ?? [];

  return (
    <div className="space-y-3">
      <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <Field label="Arrivée" required htmlFor="check_in_date">
          <Input
            id="check_in_date"
            type="date"
            value={checkInDate}
            onChange={(e) => onChangeCheckIn(e.target.value)}
          />
        </Field>
        <Field label="Départ" required htmlFor="check_out_date">
          <Input
            id="check_out_date"
            type="date"
            value={checkOutDate}
            onChange={(e) => onChangeCheckOut(e.target.value)}
          />
        </Field>
        <Field label="Adultes" required htmlFor="adults">
          <Input
            id="adults"
            type="number"
            min={1}
            max={20}
            value={adults}
            onChange={(e) => onChangeAdults(Number(e.target.value) || 1)}
          />
        </Field>
        <Field label="Enfants" optional htmlFor="children">
          <Input
            id="children"
            type="number"
            min={0}
            max={20}
            value={childrenCount}
            onChange={(e) => onChangeChildren(Number(e.target.value) || 0)}
          />
        </Field>
      </div>

      <Field label="Catégorie de chambre" required htmlFor="room_category_id">
        {categoriesQuery.isLoading ? (
          <p className="text-xs text-ink-500">Chargement des catégories…</p>
        ) : categories.length === 0 ? (
          <p className="text-xs text-ruby-600">
            Aucune catégorie de chambre active. Configurez-en une avant de créer une
            réservation.
          </p>
        ) : (
          <Select
            id="room_category_id"
            value={roomCategoryId}
            onChange={(e) => onChangeRoomCategory(e.target.value)}
          >
            <option value="">— Sélectionner —</option>
            {categories.map((c) => (
              <option key={c.id} value={c.id}>
                {c.name} (max {c.max_occupancy} pers.)
              </option>
            ))}
          </Select>
        )}
      </Field>
    </div>
  );
}
