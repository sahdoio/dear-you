import { defineConfig, devices } from "@playwright/test";

/**
 * E2E against the real stack: `docker compose up -d` (API on :8787) must be running.
 * Next is built and served on :3100 to avoid clashing with `npm run dev`.
 */
export default defineConfig({
  testDir: "./e2e",
  fullyParallel: false,
  workers: 1,
  reporter: [["list"]],
  use: {
    baseURL: "http://localhost:3100",
    trace: "retain-on-failure",
  },
  projects: [{ name: "chromium", use: { ...devices["Desktop Chrome"] } }],
  webServer: {
    command: "npm run build && npx next start -p 3100",
    url: "http://localhost:3100",
    reuseExistingServer: !process.env.CI,
    timeout: 180_000,
    env: { API_URL: process.env.API_URL ?? "http://localhost:8787" },
  },
});
