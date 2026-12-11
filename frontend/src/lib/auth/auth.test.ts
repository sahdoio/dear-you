import { describe as suite, expect, it } from "vitest";
import { describe, FALLBACK } from "./problems";
import { safeNext } from "./redirect";
import { isExpired, readExpiry } from "./token";
import { normalizeEmail, validateLogin, validateRegistration } from "./validation";

const jwt = (claims: object) =>
  `eyJhbGciOiJIUzI1NiJ9.${btoa(JSON.stringify(claims)).replace(/=+$/, "").replace(/\+/g, "-").replace(/\//g, "_")}.sig`;

suite("validation", () => {
  it("normalizes e-mails", () => {
    expect(normalizeEmail("  Ana@DearYou.TEST ")).toBe("ana@dearyou.test");
  });

  it("accepts a valid registration and trims the name", () => {
    const result = validateRegistration({ name: "  Ana  ", email: "ANA@x.com", password: "segredo-forte-1" });
    expect(result.valid).toBe(true);
    expect(result.data).toEqual({ name: "Ana", email: "ana@x.com", password: "segredo-forte-1" });
  });

  it("rejects empty name, bad e-mail and short password", () => {
    const result = validateRegistration({ name: " ", email: "nope", password: "1234567" });
    expect(result.valid).toBe(false);
    expect(Object.keys(result.errors).sort()).toEqual(["email", "name", "password"]);
  });

  it("enforces the 120 / 1024 upper bounds", () => {
    const result = validateRegistration({ name: "a".repeat(121), email: "a@b.co", password: "x".repeat(1025) });
    expect(result.errors.name).toBeDefined();
    expect(result.errors.password).toBeDefined();
  });

  it("requires e-mail and password on login", () => {
    expect(validateLogin({ email: "", password: "" }).errors).toHaveProperty("email");
    expect(validateLogin({ email: "a@b.co", password: "" }).errors).toHaveProperty("password");
    expect(validateLogin({ email: "a@b.co", password: "x" }).valid).toBe(true);
  });
});

suite("problems", () => {
  it("maps email_taken to the e-mail field", () => {
    expect(describe({ code: "email_taken", status: 409 })).toEqual({ errors: { email: ["Este e-mail já está cadastrado."] } });
  });

  it("maps invalid_credentials uniformly", () => {
    expect(describe({ code: "invalid_credentials", status: 401 })?.message).toBe("E-mail ou senha inválidos.");
  });

  it("maps 429 and unknown codes", () => {
    expect(describe({ status: 429 })?.message).toMatch(/Muitas tentativas/);
    expect(describe({ code: "weird", status: 500 })?.message).toBe(FALLBACK);
  });

  it("keeps API field errors", () => {
    expect(describe({ code: "validation_failed", status: 422, errors: { email: ["x"] } })?.errors).toEqual({ email: ["x"] });
  });
});

suite("token", () => {
  it("reads exp", () => {
    expect(readExpiry(jwt({ exp: 123 }))).toBe(123);
    expect(readExpiry("garbage")).toBeNull();
  });

  it("treats missing, expired and near-expiry tokens as expired", () => {
    expect(isExpired(undefined)).toBe(true);
    expect(isExpired(jwt({ exp: 1000 }), 2000)).toBe(true);
    expect(isExpired(jwt({ exp: 1020 }), 1000)).toBe(true); // within 30 s leeway
    expect(isExpired(jwt({ exp: 1100 }), 1000)).toBe(false);
  });
});

suite("safeNext", () => {
  it("allows internal paths only", () => {
    expect(safeNext("/diario?x=1")).toBe("/diario?x=1");
    expect(safeNext("//evil.com")).toBe("/diario");
    expect(safeNext("https://evil.com")).toBe("/diario");
    expect(safeNext("/\\evil.com")).toBe("/diario");
    expect(safeNext(null)).toBe("/diario");
  });
});
