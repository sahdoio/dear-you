/**
 * Field rules of spec 001 (sahdoio/dear-you#6) and docs/openapi.yaml, in pt-BR.
 * Mirrors the API so most mistakes never leave the server.
 */

export type FieldErrors<K extends string> = Partial<Record<K, string[]>>;

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function normalizeEmail(email: string): string {
  return email.trim().toLowerCase();
}

export function validateRegistration(input: { name: string; email: string; password: string }) {
  const errors: FieldErrors<"name" | "email" | "password"> = {};
  const name = input.name.trim();
  const email = normalizeEmail(input.email);

  if (name.length === 0) errors.name = ["Informe seu nome."];
  else if ([...name].length > 120) errors.name = ["O nome pode ter no máximo 120 caracteres."];

  if (email.length === 0) errors.email = ["Informe seu e-mail."];
  else if (email.length > 254 || !EMAIL.test(email)) errors.email = ["Informe um e-mail válido."];

  const size = [...input.password].length;
  if (size < 8) errors.password = ["A senha precisa ter pelo menos 8 caracteres."];
  else if (size > 1024) errors.password = ["A senha pode ter no máximo 1024 caracteres."];

  return { valid: Object.keys(errors).length === 0, errors, data: { name, email, password: input.password } };
}

export function validateLogin(input: { email: string; password: string }) {
  const errors: FieldErrors<"email" | "password"> = {};
  const email = normalizeEmail(input.email);

  if (email.length === 0) errors.email = ["Informe seu e-mail."];
  else if (!EMAIL.test(email)) errors.email = ["Informe um e-mail válido."];
  if (input.password.length === 0) errors.password = ["Informe sua senha."];

  return { valid: Object.keys(errors).length === 0, errors, data: { email, password: input.password } };
}
