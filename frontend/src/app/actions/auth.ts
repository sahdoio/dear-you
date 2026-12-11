"use server";

import { redirect } from "next/navigation";
import { ApiError, auth } from "@/lib/api";
import { describe, type FormState } from "@/lib/auth/problems";
import { safeNext } from "@/lib/auth/redirect";
import { validateLogin, validateRegistration } from "@/lib/auth/validation";
import { clearSession, readSession, saveSession } from "@/lib/session";

const text = (formData: FormData, key: string) => {
  const value = formData.get(key);
  return typeof value === "string" ? value : "";
};

export async function register(_: FormState, formData: FormData): Promise<FormState> {
  const input = { name: text(formData, "name"), email: text(formData, "email"), password: text(formData, "password") };
  const fields = { name: input.name, email: input.email };

  const { valid, errors, data } = validateRegistration(input);
  if (!valid) return { errors, fields };

  try {
    const { tokens } = await auth.register(data);
    await saveSession(tokens);
  } catch (error) {
    if (error instanceof ApiError) return { ...describe(error.problem), fields };
    throw error;
  }

  redirect("/diario");
}

export async function login(_: FormState, formData: FormData): Promise<FormState> {
  const input = { email: text(formData, "email"), password: text(formData, "password") };
  const fields = { email: input.email };

  const { valid, errors, data } = validateLogin(input);
  if (!valid) return { errors, fields };

  try {
    const { tokens } = await auth.login(data);
    await saveSession(tokens);
  } catch (error) {
    if (error instanceof ApiError) return { ...describe(error.problem), fields };
    throw error;
  }

  redirect(safeNext(text(formData, "next")));
}

export async function logout(): Promise<void> {
  const { refresh } = await readSession();
  if (refresh) {
    // ! Best effort — the local session ends even if the API is unreachable
    await auth.logout(refresh).catch(() => undefined);
  }
  await clearSession();

  redirect("/entrar");
}
