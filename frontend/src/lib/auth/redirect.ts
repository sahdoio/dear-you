/** Only same-origin paths are allowed as post-login targets (no open redirect). */
export function safeNext(next: unknown, fallback = "/diario"): string {
  if (typeof next !== "string") return fallback;
  if (!next.startsWith("/") || next.startsWith("//") || next.startsWith("/\\")) return fallback;
  return next;
}
