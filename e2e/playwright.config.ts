import { defineConfig } from '@playwright/test';

// Приложение поднимается через `docker compose up -d`. В e2e-контейнере BASE_URL
// указывает на `host.docker.internal:8080` (проброс порта Docker Desktop);
// локально можно переопределить через BASE_URL=http://localhost:8080.
export default defineConfig({
    testDir: './tests',
    timeout: 30_000,
    fullyParallel: false,
    retries: 0,
    reporter: [['list']],
    use: {
        baseURL: process.env.BASE_URL ?? 'http://localhost:8080',
        trace: 'on-first-retry',
    },
});
