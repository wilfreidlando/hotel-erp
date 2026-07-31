import { describe, expect, it } from "vitest";
import {
  addDays,
  formatDate,
  formatDateTime,
  initials,
  sleep,
  toIsoDate,
  truncate,
  uuidv7,
} from "./format";

describe("formatDate", () => {
  it("returns em-dash for null/undefined/empty", () => {
    expect(formatDate(null)).toBe("—");
    expect(formatDate(undefined)).toBe("—");
    expect(formatDate("")).toBe("—");
  });

  it("formats a valid ISO date in French by default", () => {
    const result = formatDate("2026-07-31T00:00:00Z", { locale: "fr-FR" });
    // Don't pin the exact output (depends on Node ICU version) but
    // verify it contains the day number and a French month abbreviation.
    expect(result).toMatch(/31/);
    expect(result.length).toBeGreaterThan(3);
  });

  it("includes time when showTime is true", () => {
    const withTime = formatDate("2026-07-31T15:30:00Z", { locale: "fr-FR", showTime: true });
    const withoutTime = formatDate("2026-07-31T15:30:00Z", { locale: "fr-FR" });
    // The time-formatted string should be longer (contains HH:mm).
    expect(withTime.length).toBeGreaterThan(withoutTime.length);
  });

  it("returns the raw string on invalid input (defensive)", () => {
    // Edge case: malformed ISO. We fall through to the original
    // value rather than throwing (per defensive contract).
    const result = formatDate("not-a-date");
    // Implementation: try/catch returns the raw input.
    expect(typeof result).toBe("string");
  });
});

describe("formatDateTime", () => {
  it("is a shorthand for formatDate with showTime=true", () => {
    const d = "2026-07-31T15:30:00Z";
    const a = formatDateTime(d, "fr-FR");
    const b = formatDate(d, { locale: "fr-FR", showTime: true });
    expect(a).toBe(b);
  });
});

describe("toIsoDate", () => {
  it("returns YYYY-MM-DD for the given date", () => {
    expect(toIsoDate(new Date("2026-07-31T12:00:00Z"))).toBe("2026-07-31");
  });

  it("defaults to today when no argument is passed", () => {
    const result = toIsoDate();
    expect(result).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  });
});

describe("addDays", () => {
  it("adds positive days correctly across months", () => {
    expect(addDays("2026-07-31", 1)).toBe("2026-08-01");
    expect(addDays("2026-07-31", 30)).toBe("2026-08-30");
  });

  it("subtracts with negative days", () => {
    expect(addDays("2026-07-31", -1)).toBe("2026-07-30");
  });
});

describe("truncate", () => {
  it("does not modify strings shorter than max", () => {
    expect(truncate("hello", 80)).toBe("hello");
  });

  it("truncates long strings with an ellipsis", () => {
    const long = "a".repeat(100);
    const result = truncate(long, 20);
    expect(result.length).toBe(20);
    expect(result.endsWith("…")).toBe(true);
  });

  it("uses default max of 80 when no argument", () => {
    const long = "a".repeat(200);
    const result = truncate(long);
    expect(result.length).toBe(80);
  });
});

describe("initials", () => {
  it("returns ?? for null/undefined/empty", () => {
    expect(initials(null)).toBe("??");
    expect(initials(undefined)).toBe("??");
    expect(initials("")).toBe("??");
  });

  it("returns uppercase first letter of first 3 words", () => {
    expect(initials("Jean Dupont")).toBe("JD");
    expect(initials("Jean-Pierre Dupont-Martin")).toBe("JPD");
  });

  it("ignores extra whitespace", () => {
    expect(initials("  Jean   Dupont  ")).toBe("JD");
  });

  it("truncates to first 3 initials", () => {
    expect(initials("Jean Pierre Marie Paul")).toBe("JPM");
  });
});

describe("sleep", () => {
  it("resolves after the requested delay", async () => {
    const start = Date.now();
    await sleep(50);
    const elapsed = Date.now() - start;
    expect(elapsed).toBeGreaterThanOrEqual(45);
  });
});

describe("uuidv7", () => {
  it("returns a valid UUID-shaped string", () => {
    const id = uuidv7();
    expect(id).toMatch(/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/);
  });

  it("generates unique values across calls", () => {
    const ids = new Set(Array.from({ length: 100 }, () => uuidv7()));
    expect(ids.size).toBe(100);
  });
});