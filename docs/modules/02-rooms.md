# Module 2 — Room Management

**Source spec**: Volume 1 §Module 2, Volume 3 §6.2
**Status**: 🟡 In progress (Phase 0)
**Bounded context**: `app/Domain/Room/`
**Offline contract**: **Offline-first** (status changes from housekeeping and reception are queued and synced)

## Business purpose

Build the physical room inventory (rooms, types, status) and track the operational state in real-time. This is the heart of the PMS — every other operational module reads room status.

## Data model

| Table | Purpose | Key fields |
|---|---|---|
| `room_types` | Commercial categories (Standard, Deluxe, Suite, ...) | code, capacity, base_rate, default_amenities |
| `rooms` | Physical inventory | room_type_id, number, floor, status |
| `room_status_history` | Append-only journal of every status change | from_status, to_status, source, actor_id, terminal_id |

Room status values: `vacant_clean`, `vacant_dirty`, `occupied_clean`, `occupied_dirty`, `out_of_order`, `out_of_service`, `blocked`, `inspected`.

## API endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/api/v1/rooms` | List (paginated, filterable by status, floor, type) |
| GET | `/api/v1/rooms/{id}` | Show with type and history |
| PATCH | `/api/v1/rooms/{id}/status` | Change status (writes history, emits event) |
| GET | `/api/v1/room-types` | List room types |
| GET | `/api/v1/room-types/{id}` | Show |

## Events emitted

- `RoomStatusChanged` — every status change. Listeners push the update to the room rack and cartography in real-time, notify housekeeping of newly dirty rooms.

## Offline contract

**Read + write local** for `rooms` (status changes originate from offline terminals). The `created_offline` / `terminal_id` / `synced_at` columns let the sync engine track offline-originated changes. PowerSync sync rule (per `docker/powersync/config.yml`):

```yaml
- name: room_status
  bucket_parameters:
    - SELECT establishment_id FROM terminals WHERE id = token_parameters.terminal_id
  data:
    - SELECT * FROM rooms WHERE establishment_id = bucket.establishment_id AND deleted_at IS NULL
    - SELECT * FROM room_status_history WHERE changed_at > now() - interval '7 days'
```

## Acceptance criteria (Phase 0)

- [x] `rooms`, `room_types`, `room_status_history` tables with RLS
- [x] `ChangeRoomStatusAction` writes history + emits `RoomStatusChanged` (idempotent: no-op if same status)
- [x] PowerSync sync rule projects the establishment's rooms to each terminal
- [x] `Room.isAssignable()` returns true only for `vacant_clean` and `inspected`

## Future work (Phase 1+)

- Room rack + cartography UI
- Housekeeping cycle (Module 15) — drives `vacant_dirty` → `vacant_clean` transitions
- Maintenance blocking (Module 16) — drives `out_of_order` / `out_of_service`
- Floor / wing / building hierarchy (currently flat)
