/**
 * Typed client for the Dear You API — mirrors specs/001-user-auth/contracts/openapi.yaml.
 */

export const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8787";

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

/** RFC 9457 problem with the API's stable machine code. */
export type Problem = {
  type: string;
  title: string;
  status: number;
  detail?: string;
  code:
    | "validation_failed"
    | "email_taken"
    | "invalid_credentials"
    | "unauthenticated"
    | "invalid_refresh_token"
    | "refresh_token_reused"
    | "not_found";
  errors?: Record<string, string[]>;
};

export class ApiError extends Error {
  constructor(public readonly problem: Problem) {
    super(problem.detail ?? problem.title);
  }
}

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const response = await fetch(`${API_URL}${path}`, {
    ...init,
    headers: { "Content-Type": "application/json", ...init.headers },
  });
  if (response.status === 204) return undefined as T;
  const body = await response.json();
  if (!response.ok) throw new ApiError(body as Problem);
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
