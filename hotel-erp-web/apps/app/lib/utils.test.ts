import { describe, it, expect } from "vitest";
import { cn, formatDate, formatDateTime, initials, truncate } from "./utils";

describe("cn", () => {
  it("merges class names", () => {
    expect(cn("foo", "bar")).toBe("foo bar");
  });
  it("deduplicates conflicting tailwind classes", () => {
    expect(cn("px-2", "px-4")).toBe("px-4");
  });
  it("ignores falsy values", () => {
    expect(cn("foo", false, null, undefined, "bar")).toBe("foo bar");
  });
});

describe("formatDate", () => {
  it("returns — for null/undefined", () => {
    expect(formatDate(null)).toBe("—");
    expect(formatDate(undefined)).toBe("—");
  });
  it("formats a valid ISO date", () => {
    const out = formatDate("2026-01-15T00:00:00.000Z", "en-US");
    expect(out).toContain("2026");
  });
});

describe("formatDateTime", () => {
  it("returns — for null/undefined", () => {
    expect(formatDateTime(null)).toBe("—");
  });
  it("formats a valid ISO datetime", () => {
    const out = formatDateTime("2026-01-15T10:30:00.000Z", "en-US");
    expect(out).toContain("2026");
  });
});

describe("initials", () => {
  it("returns ?? for empty input", () => {
    expect(initials(null)).toBe("??");
    expect(initials("")).toBe("??");
  });
  it("takes the first letter of each word", () => {
    expect(initials("Jean-Luc Picard")).toBe("JLP");
  });
  it("caps at 3 letters", () => {
    expect(initials("A B C D E")).toBe("ABC");
  });
});

describe("truncate", () => {
  it("returns input unchanged if short enough", () => {
    expect(truncate("hello", 10)).toBe("hello");
  });
  it("truncates with an ellipsis past max length", () => {
    const out = truncate("Hello world this is long", 10);
    expect(out.length).toBe(10);
    expect(out.endsWith("…")).toBe(true);
  });
});
