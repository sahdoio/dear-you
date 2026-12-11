import { expect, test, type Page } from "@playwright/test";

const PASSWORD = "segredo-forte-1";
const unique = () => `e2e-${Date.now()}-${Math.random().toString(36).slice(2, 8)}@dearyou.test`;

async function register(page: Page, name: string, email: string, password = PASSWORD) {
  await page.goto("/cadastro");
  await page.getByLabel("Nome").fill(name);
  await page.getByLabel("E-mail").fill(email);
  await page.getByLabel("Senha").fill(password);
  await page.getByRole("button", { name: "Criar conta" }).click();
}

async function login(page: Page, email: string, password = PASSWORD) {
  await page.getByLabel("E-mail").fill(email);
  await page.getByLabel("Senha").fill(password);
  await page.getByRole("button", { name: "Entrar" }).click();
}

test.describe("US1 — criar conta", () => {
  test("cadastro válido cai no diário já logado", async ({ page }) => {
    const email = unique();
    await register(page, "Ana Clara", email);

    await expect(page).toHaveURL(/\/diario$/);
    await expect(page.getByRole("heading", { name: "Olá, Ana." })).toBeVisible();
    await expect(page.getByTestId("user-email")).toHaveText(email);
  });

  test("e-mail duplicado mostra erro no campo e preserva nome/e-mail", async ({ page, browser }) => {
    const email = unique();
    await register(page, "Bia", email);
    await expect(page).toHaveURL(/\/diario$/);

    const fresh = await browser.newPage();
    await register(fresh, "Outra Bia", email.toUpperCase());
    await expect(fresh).toHaveURL(/\/cadastro$/);
    await expect(fresh.getByText("Este e-mail já está cadastrado.")).toBeVisible();
    await expect(fresh.getByLabel("Nome")).toHaveValue("Outra Bia");
    await expect(fresh.getByLabel("E-mail")).toHaveValue(email.toUpperCase());
    await expect(fresh.getByLabel("Senha")).toHaveValue("");
    await fresh.close();
  });

  test("dados inválidos mostram erros por campo sem chamar a API", async ({ page }) => {
    const calls: string[] = [];
    page.on("request", (request) => calls.push(request.url()));

    await register(page, " ", "nope", "1234567");

    await expect(page).toHaveURL(/\/cadastro$/);
    await expect(page.getByText("Informe seu nome.")).toBeVisible();
    await expect(page.getByText("Informe um e-mail válido.")).toBeVisible();
    await expect(page.getByText("A senha precisa ter pelo menos 8 caracteres.")).toBeVisible();
    expect(calls.some((url) => url.includes(":8787"))).toBe(false); // browser never talks to the API
  });
});

test.describe("US2 — entrar e área logada", () => {
  let email: string;

  test.beforeAll(async ({ browser }) => {
    email = unique();
    const page = await browser.newPage();
    await register(page, "Carla Dias", email);
    await expect(page).toHaveURL(/\/diario$/);
    await page.close();
  });

  test("sem sessão, /diario redireciona para /entrar?next=/diario", async ({ page }) => {
    await page.goto("/diario");
    await expect(page).toHaveURL(/\/entrar\?next=%2Fdiario$/);
  });

  test("credenciais erradas e e-mail inexistente dão a mesma mensagem", async ({ page }) => {
    await page.goto("/entrar");
    await login(page, email, "senha-errada-123");
    await expect(page.getByRole("alert").filter({ hasText: "E-mail" })).toHaveText("E-mail ou senha inválidos.");
    await expect(page.getByLabel("E-mail")).toHaveValue(email);

    await login(page, unique(), PASSWORD);
    await expect(page.getByRole("alert").filter({ hasText: "E-mail" })).toHaveText("E-mail ou senha inválidos.");
  });

  test("login volta para a página pedida e tokens ficam em cookies httpOnly", async ({ page, context }) => {
    await page.goto("/diario");
    await login(page, email);
    await expect(page).toHaveURL(/\/diario$/);
    await expect(page.getByRole("heading", { name: "Olá, Carla." })).toBeVisible();

    const cookies = await context.cookies();
    for (const name of ["dy_access", "dy_refresh"]) {
      const cookie = cookies.find((c) => c.name === name);
      expect(cookie, name).toBeDefined();
      expect(cookie!.httpOnly).toBe(true);
      expect(cookie!.sameSite).toBe("Lax");
    }
    expect(await page.evaluate(() => document.cookie)).not.toMatch(/dy_/);
  });

  test("logado, /entrar e /cadastro mandam para /diario", async ({ page }) => {
    await page.goto("/entrar");
    await login(page, email);
    await expect(page).toHaveURL(/\/diario$/);

    await page.goto("/entrar");
    await expect(page).toHaveURL(/\/diario$/);
    await page.goto("/cadastro");
    await expect(page).toHaveURL(/\/diario$/);
  });

  test("next externo é ignorado (sem open redirect)", async ({ page }) => {
    await page.goto("/entrar?next=//evil.example.com");
    await login(page, email);
    await expect(page).toHaveURL(/localhost:3100\/diario$/);
  });
});

test.describe("US3 — sessão contínua e sair", () => {
  test("access expirado é renovado via refresh (rotação)", async ({ page, context }) => {
    await register(page, "Duda", unique());
    await expect(page).toHaveURL(/\/diario$/);

    const before = (await context.cookies()).find((c) => c.name === "dy_refresh")!.value;
    await context.clearCookies({ name: "dy_access" });

    await page.goto("/diario");
    await expect(page).toHaveURL(/\/diario$/);
    await expect(page.getByRole("heading", { name: "Olá, Duda." })).toBeVisible();

    const after = await context.cookies();
    expect(after.find((c) => c.name === "dy_access")).toBeDefined();
    expect(after.find((c) => c.name === "dy_refresh")!.value).not.toBe(before);
  });

  test("refresh inválido manda para /entrar", async ({ page, context }) => {
    await context.addCookies([
      { name: "dy_refresh", value: `${"0".repeat(16)}.${"0".repeat(64)}`, domain: "localhost", path: "/", httpOnly: true, sameSite: "Lax" },
    ]);
    await page.goto("/diario");
    await expect(page).toHaveURL(/\/entrar\?next=%2Fdiario$/);
  });

  test("sair encerra a sessão na API e apaga os cookies", async ({ page, context }) => {
    await register(page, "Eva", unique());
    await expect(page).toHaveURL(/\/diario$/);
    const refresh = (await context.cookies()).find((c) => c.name === "dy_refresh")!.value;

    await page.getByRole("button", { name: "Sair" }).click();
    await expect(page).toHaveURL(/\/entrar$/);
    expect((await context.cookies()).filter((c) => c.name.startsWith("dy_"))).toHaveLength(0);

    // The old refresh token was revoked server-side, not just forgotten by the browser
    await context.addCookies([{ name: "dy_refresh", value: refresh, domain: "localhost", path: "/", httpOnly: true, sameSite: "Lax" }]);
    await page.goto("/diario");
    await expect(page).toHaveURL(/\/entrar\?next=%2Fdiario$/);
  });
});
