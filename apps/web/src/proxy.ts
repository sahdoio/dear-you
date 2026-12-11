import { NextResponse, type NextRequest } from "next/server";
import { auth, type Tokens } from "@/lib/api";
import { ACCESS_COOKIE, cookieOptions, REFRESH_COOKIE, REFRESH_MAX_AGE } from "@/lib/auth/cookies";
import { isExpired } from "@/lib/auth/token";

const PROTECTED = ["/diario"];
const GUEST = ["/entrar", "/cadastro"];

function persist(response: NextResponse, tokens: Tokens) {
  response.cookies.set(ACCESS_COOKIE, tokens.access_token, cookieOptions(tokens.expires_in));
  response.cookies.set(REFRESH_COOKIE, tokens.refresh_token, cookieOptions(REFRESH_MAX_AGE));
  return response;
}

/**
 * Route guard + transparent session renewal.
 *
 * Server Components cannot write cookies, so the refresh-token rotation
 * happens here: the new pair is forwarded to this render (request cookies)
 * and persisted in the browser (response cookies).
 */
export async function proxy(request: NextRequest) {
  const path = request.nextUrl.pathname;
  const isProtected = PROTECTED.some((prefix) => path === prefix || path.startsWith(`${prefix}/`));
  const isGuest = GUEST.includes(path);

  const access = request.cookies.get(ACCESS_COOKIE)?.value;
  const refresh = request.cookies.get(REFRESH_COOKIE)?.value;
  // ? Prefetches never rotate tokens (two concurrent rotations would race)
  const prefetch = request.headers.has("next-router-prefetch") || request.headers.get("purpose") === "prefetch";

  let active = !isExpired(access);
  let renewed: Tokens | null = null;
  let rejected = false;

  if (!active && refresh && !prefetch) {
    try {
      renewed = (await auth.refresh(refresh)).tokens;
      active = true;
    } catch {
      rejected = true;
    }
  }

  // # Guest pages (login / register)
  if (isGuest) {
    if (active) {
      const response = NextResponse.redirect(new URL("/diario", request.url));
      return renewed ? persist(response, renewed) : response;
    }
    const response = NextResponse.next();
    if (rejected) {
      response.cookies.delete(ACCESS_COOKIE);
      response.cookies.delete(REFRESH_COOKIE);
    }
    return response;
  }

  // ? Matcher already limits the proxy to guest + protected paths
  if (!isProtected) return NextResponse.next();

  // # Protected pages
  if (!active) {
    // ! Cookies are left untouched: a losing concurrent rotation must not
    //   wipe the pair the winning response just stored
    const login = new URL("/entrar", request.url);
    login.searchParams.set("next", `${path}${request.nextUrl.search}`);
    return NextResponse.redirect(login);
  }

  if (!renewed) return NextResponse.next();

  request.cookies.set(ACCESS_COOKIE, renewed.access_token);
  request.cookies.set(REFRESH_COOKIE, renewed.refresh_token);
  return persist(NextResponse.next({ request: { headers: request.headers } }), renewed);
}

export const config = {
  matcher: ["/diario/:path*", "/entrar", "/cadastro"],
};
