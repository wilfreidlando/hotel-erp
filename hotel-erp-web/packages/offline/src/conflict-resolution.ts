/**
 * Conflict resolution — LWW via Lamport clock (ADR-0004).
 */

export interface LwwRow {
  id: string;
  lamport_seq: number;
  updated_at: string;
}

export function applyLWW<R extends LwwRow>(local: R, remote: R): R {
  if (remote.lamport_seq > local.lamport_seq) return remote;
  if (remote.lamport_seq < local.lamport_seq) return local;
  return remote.id > local.id ? remote : local;
}

export class LamportClock {
  private value = 0;
  bump(): number {
    this.value += 1;
    return this.value;
  }
  observe(remote: number): number {
    if (remote > this.value) this.value = remote;
    return this.value;
  }
  current(): number {
    return this.value;
  }
}
