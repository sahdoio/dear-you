/** Session cookie names and options (shared by Server Actions and the proxy). */

export const ACCESS_COOKIE = "dy_access";
export const REFRESH_COOKIE = "dy_refresh";
export const REFRESH_MAX_AGE = 60 * 60 * 24 * 30;

export function cookieOptions(maxAge: number) {
  return {
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax" as const,
    path: "/",
    maxAge,
  };
}
