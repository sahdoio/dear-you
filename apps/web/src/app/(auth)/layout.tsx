import Link from "next/link";

export default function AuthLayout({ children }: LayoutProps<"/">) {
  return (
    <main className="flex flex-1 items-center justify-center bg-stone-50 px-6 py-16 dark:bg-stone-950">
      <div className="w-full max-w-sm">
        <Link href="/" className="mb-8 block text-center font-serif text-3xl tracking-tight text-stone-900 dark:text-stone-50">
          Dear You
        </Link>
        <div className="rounded-2xl border border-stone-200 bg-white p-8 shadow-sm dark:border-stone-800 dark:bg-stone-900/40">
          {children}
        </div>
      </div>
    </main>
  );
}
