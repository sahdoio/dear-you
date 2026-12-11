"use client";

import { useActionState } from "react";
import { login } from "@/app/actions/auth";
import { Field, FormMessage, Submit } from "@/components/field";

export function LoginForm({ next }: { next?: string }) {
  const [state, action, pending] = useActionState(login, undefined);

  return (
    <form action={action} noValidate className="flex flex-col gap-4">
      <FormMessage message={state?.message} />
      {next && <input type="hidden" name="next" value={next} />}
      <Field name="email" label="E-mail" type="email" autoComplete="email" defaultValue={state?.fields?.email} errors={state?.errors?.email} />
      <Field name="password" label="Senha" type="password" autoComplete="current-password" errors={state?.errors?.password} />
      <Submit pending={pending}>Entrar</Submit>
    </form>
  );
}
