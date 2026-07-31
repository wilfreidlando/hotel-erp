/**
 * Architecture tests — they enforce the project conventions rather
 * than test business logic. Any future contributor must keep these
 * tests green.
 *
 * Two pillars:
 *   1. Frontend never imports the api-client directly in components.
 *      All HTTP traffic goes through `createApiClient({ session })` from
 *      `@hotel-erp/auth`, inside hooks living in `features/<module>/`.
 *   2. Frontend never uses `Math.random()` for IDs (breaks idempotency
 *      — must use crypto.randomUUID for offline-writeable records).
 *   3. No `as any` casts in committed code (debt marker — exception
 *      cases must justify in code review).
 *
 * The whole point: blast radius of a hack is contained.
 */
import { describe, expect, it } from "vitest";
import { glob } from "node:fs/promises";
import { readFile } from "node:fs/promises";
import path from "node:path";

const appRoot = path.resolve(__dirname, "..");

async function readAppTsxFiles() {
  const files: string[] = [];
  const patterns = [
    "apps/app/app/**/*.tsx",
    "apps/app/src/features/**/*.tsx",
    "apps/app/src/features/**/*.ts",
  ];
  for (const pattern of patterns) {
    for await (const entry of glob(pattern, { cwd: appRoot })) {
      files.push(path.join(appRoot, entry as string));
    }
  }
  return files;
}

describe("Architecture rules", () => {
  it("No `as any` casts in frontend code", async () => {
    const files = await readAppTsxFiles();
    const offenders: string[] = [];
    for (const file of files) {
      const content = await readFile(file, "utf8");
      // Allow JSDoc comments (`* @example ... any`) by scanning
      // only for actual `as any` tokens on code lines.
      if (/^[^/*\n]*\bas\s+any\b/m.test(content)) {
        offenders.push(file);
      }
    }
    expect(offenders, `Found \`as any\` in: ${offenders.join(", ")}`).toEqual([]);
  });

  it("No `Math.random()` — use crypto.randomUUID() for idempotency", async () => {
    const files = await readAppTsxFiles();
    const offenders: string[] = [];
    for (const file of files) {
      const content = await readFile(file, "utf8");
      if (/Math\.random\s*\(\s*\)/.test(content)) {
        offenders.push(file);
      }
    }
    expect(offenders, `Found Math.random() in: ${offenders.join(", ")}`).toEqual([]);
  });

  it("No direct api-client imports inside `presentation/` subfolders (hooks only)", async () => {
    const files = await readAppTsxFiles();
    const offenders: string[] = [];
    for (const file of files) {
      const content = await readFile(file, "utf8");
      // Allow pure-type imports (`import type`). Reject value imports.
      if (/@hotel-erp\/api-client['"]/.test(content)
        && /from\s+['"]@hotel-erp\/api-client['"]/.test(content)
        && !/from\s+['"]@hotel-erp\/api-client\/http-client['"]/.test(content)) {
        // presentation/ files should not import api-client directly.
        // They should consume hooks that wrap the api-client.
        const rel = path.relative(appRoot, file);
        if (/features\/[^/]+\/presentation\//.test(rel)) {
          offenders.push(file);
        }
      }
    }
    expect(
      offenders,
      `presentation/ files must import hooks, not api-client directly. Offenders: ${offenders.join(", ")}`,
    ).toEqual([]);
  });

  it("No `as unknown as` casts in production code", async () => {
    // `as unknown as` is the JavaScript equivalent of an "I give up"
    // cast — it bypasses the type system twice. It hides real bugs.
    // Allowed only in test files, type definitions, and the legacy
    // `components/offline/hooks.ts` shim (kept until PowerSync
    // repositories cover reservations/maintenance/housekeeping — see
    // Sprint B4).
    const files = await readAppTsxFiles();
    const offenders: string[] = [];
    for (const file of files) {
      const rel = path.relative(appRoot, file);
      if (rel.includes("__tests__") || rel.includes(".test.") || rel.includes(".spec.")) continue;
      if (rel.includes("components/offline/hooks.ts")) continue;
      const content = await readFile(file, "utf8");
      if (/^[^/*\n]*\bas\s+unknown\s+as\b/m.test(content)) {
        offenders.push(file);
      }
    }
    expect(
      offenders,
      `\`as unknown as\` is banned in production code. Offenders: ${offenders.join(", ")}`,
    ).toEqual([]);
  });

  it("No `as never` casts in production code", async () => {
    // `as never` is even worse than `as unknown as` — it lies to the
    // compiler that the value is of an uninhabited type. Always a sign
    // that the type contract is wrong.
    const files = await readAppTsxFiles();
    const offenders: string[] = [];
    for (const file of files) {
      const rel = path.relative(appRoot, file);
      if (rel.includes("__tests__") || rel.includes(".test.") || rel.includes(".spec.")) continue;
      if (rel.includes("components/offline/hooks.ts")) continue;
      const content = await readFile(file, "utf8");
      if (/^[^/*\n]*\bas\s+never\b/m.test(content)) {
        offenders.push(file);
      }
    }
    expect(
      offenders,
      `\`as never\` is banned in production code. Offenders: ${offenders.join(", ")}`,
    ).toEqual([]);
  });
});
