import { describe, it, expect, vi, beforeEach } from "vitest";
import { renderHook, waitFor } from "@testing-library/react";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import * as React from "react";
import { useEstablishments, useEstablishment } from "./use-establishments";
import { ApiError } from "@/lib/api-client";

const mockClient = {
  listEstablishments: vi.fn(),
  getEstablishment: vi.fn(),
};

vi.mock("@/lib/api-client", async () => {
  const actual = await vi.importActual<typeof import("@/lib/api-client")>("@/lib/api-client");
  return {
    ...actual,
    getApiClient: () => mockClient,
  };
});

function makeWrapper() {
  const qc = new QueryClient({
    defaultOptions: { queries: { retry: false, gcTime: 0 } },
  });
  return function Wrapper({ children }: { children: React.ReactNode }) {
    return <QueryClientProvider client={qc}>{children}</QueryClientProvider>;
  };
}

const SAMPLE = {
  data: { id: "abc" },
  meta: { request_id: "r1" },
};

describe("useEstablishments", () => {
  beforeEach(() => {
    mockClient.listEstablishments.mockReset();
    mockClient.getEstablishment.mockReset();
  });

  it("calls listEstablishments and returns the data", async () => {
    mockClient.listEstablishments.mockResolvedValueOnce(SAMPLE);
    const { result } = renderHook(() => useEstablishments({ status: "active" }), {
      wrapper: makeWrapper(),
    });
    await waitFor(() => expect(result.current.isSuccess).toBe(true));
    expect(mockClient.listEstablishments).toHaveBeenCalledWith({ status: "active" });
    expect(result.current.data).toEqual(SAMPLE);
  });

  it("propagates API errors", async () => {
    mockClient.listEstablishments.mockRejectedValueOnce(
      new ApiError(500, { data: null, errors: [{ code: "INTERNAL_ERROR", message: "boom" }] }),
    );
    const { result } = renderHook(() => useEstablishments(), { wrapper: makeWrapper() });
    await waitFor(() => expect(result.current.isError).toBe(true));
    expect((result.current.error as ApiError).status).toBe(500);
  });
});

describe("useEstablishment", () => {
  it("does not run the query when id is undefined", () => {
    const { result } = renderHook(() => useEstablishment(undefined), { wrapper: makeWrapper() });
    expect(result.current.fetchStatus).toBe("idle");
    expect(mockClient.getEstablishment).not.toHaveBeenCalled();
  });

  it("fetches when id is provided", async () => {
    mockClient.getEstablishment.mockResolvedValueOnce(SAMPLE);
    const { result } = renderHook(() => useEstablishment("id-1"), { wrapper: makeWrapper() });
    await waitFor(() => expect(result.current.isSuccess).toBe(true));
    expect(mockClient.getEstablishment).toHaveBeenCalledWith("id-1");
  });
});
