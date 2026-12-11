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

test.describe("US1 — create an account", () => {
  test("valid registration lands in the journal already signed in", async ({ page }) => {
    const email = unique();
    await register(page, "Ana Clara", email);

    await expect(page).toHaveURL(/\/diario$/);
    await expect(page.getByRole("heading", { name: "Olá, Ana." })).toBeVisible();
    await expect(page.getByTestId("user-email")).toHaveText(email);
  });

  test("duplicate e-mail shows a field error and preserves name/e-mail", async ({ page, browser }) => {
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

  test("invalid data shows per-field errors without calling the API", async ({ page }) => {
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

test.describe("US2 — sign in and signed-in area", () => {
  let email: string;

  test.beforeAll(async ({ browser }) => {
    email = unique();
    const page = await browser.newPage();
    await register(page, "Carla Dias", email);
    await expect(page).toHaveURL(/\/diario$/);
    await page.close();
  });

  test("without a session, /diario redirects to /entrar?next=/diario", async ({ page }) => {
    await page.goto("/diario");
    await expect(page).toHaveURL(/\/entrar\?next=%2Fdiario$/);
  });

  test("wrong credentials and unknown e-mail give the same message", async ({ page }) => {
    await page.goto("/entrar");
    await login(page, email, "senha-errada-123");
    await expect(page.getByRole("alert").filter({ hasText: "E-mail" })).toHaveText("E-mail ou senha inválidos.");
    await expect(page.getByLabel("E-mail")).toHaveValue(email);

    await login(page, unique(), PASSWORD);
    await expect(page.getByRole("alert").filter({ hasText: "E-mail" })).toHaveText("E-mail ou senha inválidos.");
  });

  test("login returns to the requested page and tokens live in httpOnly cookies", async ({ page, context }) => {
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

  test("when signed in, /entrar and /cadastro redirect to /diario", async ({ page }) => {
    await page.goto("/entrar");
    await login(page, email);
    await expect(page).toHaveURL(/\/diario$/);

    await page.goto("/entrar");
    await expect(page).toHaveURL(/\/diario$/);
    await page.goto("/cadastro");
    await expect(page).toHaveURL(/\/diario$/);
  });

  test("external next is ignored (no open redirect)", async ({ page }) => {
    await page.goto("/entrar?next=//evil.example.com");
    await login(page, email);
    await expect(page).toHaveURL(/localhost:3100\/diario$/);
  });
});

test.describe("US3 — continuous session and sign out", () => {
  test("expired access token is renewed via refresh (rotation)", async ({ page, context }) => {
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

  test("invalid refresh token redirects to /entrar", async ({ page, context }) => {
    await context.addCookies([
      { name: "dy_refresh", value: `${"0".repeat(16)}.${"0".repeat(64)}`, domain: "localhost", path: "/", httpOnly: true, sameSite: "Lax" },
    ]);
    await page.goto("/diario");
    await expect(page).toHaveURL(/\/entrar\?next=%2Fdiario$/);
  });

  test("signing out ends the API session and clears the cookies", async ({ page, context }) => {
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
