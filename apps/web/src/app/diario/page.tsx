import type { Metadata } from "next";
import { Suspense } from "react";
import { redirect } from "next/navigation";
import { logout } from "@/app/actions/auth";
import { ApiError, auth, type User } from "@/lib/api";
import { readSession } from "@/lib/session";

export const metadata: Metadata = { title: "Seu diário · Dear You" };

export default function DiaryPage() {
  return (
    <main className="flex flex-1 flex-col bg-stone-50 dark:bg-stone-950">
      <Suspense fallback={<p className="m-auto text-sm text-stone-400">Abrindo seu diário…</p>}>
        <Diary />
      </Suspense>
    </main>
  );
}

/** Reads the session at request time — streams in behind the Suspense boundary. */
async function Diary() {
  const { access } = await readSession();
  if (!access) redirect("/entrar?next=/diario");

  let user: User;
  try {
    ({ user } = await auth.me(access));
  } catch (error) {
    if (error instanceof ApiError && error.problem.status === 401) redirect("/sessao/expirada");
    throw error;
  }

  const firstName = user.name.split(" ")[0];

  return (
    <>
      <header className="flex items-center justify-between border-b border-stone-200 px-6 py-4 dark:border-stone-800">
        <span className="font-serif text-xl text-stone-900 dark:text-stone-50">Dear You</span>
        <div className="flex items-center gap-4 text-sm">
          <span className="text-stone-500" data-testid="user-email">{user.email}</span>
          <form action={logout}>
            <button type="submit" className="rounded-lg border border-stone-300 px-3 py-1.5 text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-900">
              Sair
            </button>
          </form>
        </div>
      </header>
      <section className="mx-auto flex w-full max-w-2xl flex-1 flex-col justify-center gap-4 px-6 py-16">
        <h1 className="font-serif text-4xl tracking-tight text-stone-900 dark:text-stone-50">Olá, {firstName}.</h1>
        <p className="text-lg leading-8 text-stone-600 dark:text-stone-400">Como foi o seu dia?</p>
        <p className="rounded-xl border border-dashed border-stone-300 p-6 text-sm text-stone-500 dark:border-stone-700">
          Em breve você vai conversar com o Dear You aqui — cada conversa vira uma entrada no seu diário.
        </p>
      </section>
    </>
  );
}
