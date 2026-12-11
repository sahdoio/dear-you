import type { Metadata } from "next";
import Link from "next/link";
import { Suspense } from "react";
import { safeNext } from "@/lib/auth/redirect";
import { LoginForm } from "./login-form";

export const metadata: Metadata = { title: "Entrar · Dear You" };

/** Reads `?next=` at request time — kept behind a Suspense boundary. */
async function Form({ searchParams }: { searchParams: PageProps<"/entrar">["searchParams"] }) {
  const { next } = await searchParams;
  return <LoginForm next={typeof next === "string" ? safeNext(next) : undefined} />;
}

export default function LoginPage({ searchParams }: PageProps<"/entrar">) {
  return (
    <>
      <h1 className="mb-1 text-xl font-semibold text-stone-900 dark:text-stone-50">Bem-vindo de volta</h1>
      <p className="mb-6 text-sm text-stone-500">Entre para continuar escrevendo.</p>
      <Suspense fallback={<LoginForm />}>
        <Form searchParams={searchParams} />
      </Suspense>
      <p className="mt-6 text-center text-sm text-stone-500">
        Ainda não tem conta?{" "}
        <Link href="/cadastro" className="font-medium text-stone-900 underline-offset-4 hover:underline dark:text-stone-100">
          Criar conta
        </Link>
      </p>
    </>
  );
}
