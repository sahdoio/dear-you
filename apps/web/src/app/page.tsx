export default function Home() {
  return (
    <main className="flex flex-1 flex-col items-center justify-center gap-6 bg-stone-50 px-6 text-center dark:bg-stone-950">
      <h1 className="font-serif text-5xl tracking-tight text-stone-900 dark:text-stone-50">Dear You</h1>
      <p className="max-w-md text-lg leading-8 text-stone-600 dark:text-stone-400">
        Um diário que conversa com você. Escreva sobre o seu dia — o Dear You pergunta, lembra do que importa e
        te mostra seus próprios padrões.
      </p>
      <p className="text-sm text-stone-400">Em construção · M1 Autenticação</p>
    </main>
  );
}
