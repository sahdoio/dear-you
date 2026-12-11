import { NextResponse, type NextRequest } from "next/server";
import { ACCESS_COOKIE, REFRESH_COOKIE } from "@/lib/auth/cookies";

/** The API rejected a token the proxy believed valid: drop the session and go to login. */
export function GET(request: NextRequest) {
  const response = NextResponse.redirect(new URL("/entrar", request.url));
  response.cookies.delete(ACCESS_COOKIE);
  response.cookies.delete(REFRESH_COOKIE);
  return response;
}
