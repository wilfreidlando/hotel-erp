/**
 * Core repository contracts.
 *
 * ADR-0014 §3.5: every page / hook consumes data through a
 * `Repository` interface. The concrete implementation is chosen once
 * per route group (backoffice → Http, terminal → PowerSync).
 *
 * Conventions:
 *   - Methods return the domain shape (never `{ data, meta }`).
 *   - Read methods take a single `Query<T>` object — no positional args.
 *   - Mutations take a single input object.
 *   - The `watch()` method is only available on PowerSync implementations.
 */

export interface Query<T> {
  filter?: Partial<T>;
  cursor?: string;
  limit?: number;
}

export interface Paginated<T> {
  items: T[];
  nextCursor: string | null;
}

export interface Repository<T, TId = string> {
  findById(id: TId): Promise<T | null>;
  list(query?: Query<T>): Promise<Paginated<T>>;
}

export interface ObservableRepository<T> {
  watch(query?: Query<T>): AsyncIterable<T[]>;
}
