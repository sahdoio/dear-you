/**
 * Maps the API's RFC 9457 `code` (and transport failures) to pt-BR messages.
 */

export type FormState = {
  message?: string;
  errors?: Partial<Record<"name" | "email" | "password", string[]>>;
  fields?: { name?: string; email?: string };
} | undefined;

const FIELD: Record<string, string> = {
  name: "name",
  email: "email",
  password: "password",
};

const MESSAGES: Record<string, string> = {
  invalid_credentials: "E-mail ou senha inválidos.",
  unauthenticated: "Sua sessão expirou. Entre de novo.",
  invalid_refresh_token: "Sua sessão expirou. Entre de novo.",
  refresh_token_reused: "Por segurança, encerramos suas sessões. Entre de novo.",
  rate_limited: "Muitas tentativas. Aguarde um minuto e tente de novo.",
  network: "Não foi possível falar com o servidor. Tente de novo.",
};

export const FALLBACK = "Algo deu errado. Tente de novo.";

export function describe(problem: { code?: string; status?: number; errors?: Record<string, string[]> }): FormState {
  if (problem.code === "email_taken") {
    return { errors: { email: ["Este e-mail já está cadastrado."] } };
  }
  if (problem.code === "validation_failed" && problem.errors) {
    const errors: NonNullable<FormState>["errors"] = {};
    for (const [field, messages] of Object.entries(problem.errors)) {
      const key = FIELD[field] as "name" | "email" | "password" | undefined;
      if (key) errors[key] = messages;
    }
    return { errors, message: "Confira os campos destacados." };
  }
  if (problem.status === 429) return { message: MESSAGES.rate_limited };

  return { message: (problem.code && MESSAGES[problem.code]) || FALLBACK };
}
