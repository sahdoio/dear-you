import type { Metadata } from "next";
import Link from "next/link";
import { RegisterForm } from "./register-form";

export const metadata: Metadata = { title: "Criar conta · Dear You" };

export default function RegisterPage() {
  return (
    <>
      <h1 className="mb-1 text-xl font-semibold text-stone-900 dark:text-stone-50">Crie sua conta</h1>
      <p className="mb-6 text-sm text-stone-500">Seu diário começa com uma conversa.</p>
      <RegisterForm />
      <p className="mt-6 text-center text-sm text-stone-500">
        Já tem conta?{" "}
        <Link href="/entrar" className="font-medium text-stone-900 underline-offset-4 hover:underline dark:text-stone-100">
          Entrar
        </Link>
      </p>
    </>
  );
}
