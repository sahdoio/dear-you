"use client";

import { useActionState } from "react";
import { register } from "@/app/actions/auth";
import { Field, FormMessage, Submit } from "@/components/field";

export function RegisterForm() {
  const [state, action, pending] = useActionState(register, undefined);

  return (
    <form action={action} noValidate className="flex flex-col gap-4">
      <FormMessage message={state?.message} />
      <Field name="name" label="Nome" autoComplete="name" defaultValue={state?.fields?.name} errors={state?.errors?.name} />
      <Field name="email" label="E-mail" type="email" autoComplete="email" defaultValue={state?.fields?.email} errors={state?.errors?.email} />
      <Field name="password" label="Senha" type="password" autoComplete="new-password" errors={state?.errors?.password} />
      <Submit pending={pending}>Criar conta</Submit>
    </form>
  );
}
