/**
 * Reads a JWT's `exp` claim WITHOUT verifying it — only to decide whether to
 * refresh before calling the API, which does the real verification.
 */

export function readExpiry(token: string): number | null {
  const payload = token.split(".")[1];
  if (!payload) return null;
  try {
    const json = JSON.parse(atob(payload.replace(/-/g, "+").replace(/_/g, "/")));
    return typeof json.exp === "number" ? json.exp : null;
  } catch {
    return null;
  }
}

/** True when the token is missing, unreadable or expires within `leeway` seconds. */
export function isExpired(token: string | undefined, now = Date.now() / 1000, leeway = 30): boolean {
  if (!token) return true;
  const exp = readExpiry(token);
  return exp === null || exp - leeway <= now;
}
