import Link from "next/link";

export default function Home() {
  return (
    <main className="flex flex-1 flex-col items-center justify-center gap-6 bg-stone-50 px-6 text-center dark:bg-stone-950">
      <h1 className="font-serif text-5xl tracking-tight text-stone-900 dark:text-stone-50">Dear You</h1>
      <p className="max-w-md text-lg leading-8 text-stone-600 dark:text-stone-400">
        Um diário que conversa com você. Escreva sobre o seu dia — o Dear You pergunta, lembra do que importa e
        te mostra seus próprios padrões.
      </p>
      <div className="flex gap-3">
        <Link href="/cadastro" className="rounded-lg bg-stone-900 px-5 py-2.5 font-medium text-stone-50 hover:bg-stone-700 dark:bg-stone-100 dark:text-stone-900">
          Começar a escrever
        </Link>
        <Link href="/entrar" className="rounded-lg border border-stone-300 px-5 py-2.5 font-medium text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:text-stone-300 dark:hover:bg-stone-900">
          Já tenho conta
        </Link>
      </div>
    </main>
  );
}
