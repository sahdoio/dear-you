/**
 * Typed client for the Dear You API — mirrors specs/001-user-auth/contracts/openapi.yaml.
 * Server-side only (Server Actions, proxy, Server Components): tokens never reach the browser.
 */

export const API_URL = process.env.API_URL ?? "http://localhost:8787";

export type User = {
  id: string;
  name: string;
  email: string;
  email_verified: boolean;
  created_at: string | null;
};

export type Tokens = {
  access_token: string;
  token_type: "Bearer";
  expires_in: number;
  refresh_token: string;
};

export type AuthResponse = { user: User; tokens: Tokens };

/** RFC 9457 problem (`code` is the API's stable machine code; `network` = API unreachable). */
export type Problem = {
  type?: string;
  title?: string;
  status: number;
  detail?: string;
  code?: string;
  errors?: Record<string, string[]>;
};

export class ApiError extends Error {
  constructor(public readonly problem: Problem) {
    super(problem.detail ?? problem.title ?? `API error ${problem.status}`);
  }
}

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`${API_URL}${path}`, {
      ...init,
      cache: "no-store",
      headers: { "Content-Type": "application/json", ...init.headers },
    });
  } catch {
    throw new ApiError({ status: 0, code: "network" });
  }

  if (response.status === 204) return undefined as T;

  const text = await response.text();
  let body: unknown = null;
  try {
    body = text ? JSON.parse(text) : null;
  } catch {
    // ? Non-JSON answers (e.g. the rate limiter's plain 429)
  }

  if (!response.ok) {
    const problem = (body && typeof body === "object" ? body : {}) as Problem;
    throw new ApiError({ ...problem, status: response.status, code: problem.code ?? (response.status === 429 ? "rate_limited" : undefined) });
  }

  return body as T;
}

export const auth = {
  register: (input: { name: string; email: string; password: string }) =>
    request<AuthResponse>("/v1/auth/register", { method: "POST", body: JSON.stringify(input) }),
  login: (input: { email: string; password: string }) =>
    request<AuthResponse>("/v1/auth/login", { method: "POST", body: JSON.stringify(input) }),
  refresh: (refresh_token: string) =>
    request<{ tokens: Tokens }>("/v1/auth/refresh", { method: "POST", body: JSON.stringify({ refresh_token }) }),
  logout: (refresh_token: string) =>
    request<void>("/v1/auth/logout", { method: "POST", body: JSON.stringify({ refresh_token }) }),
  me: (accessToken: string) =>
    request<{ user: User }>("/v1/auth/me", { headers: { Authorization: `Bearer ${accessToken}` } }),
};
