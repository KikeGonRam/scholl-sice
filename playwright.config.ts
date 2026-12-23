import { defineConfig, devices } from '@playwright/test'

/**
 * Pruebas en navegador contra la escuela demo.
 *
 *   php artisan migrate:fresh --seed && npm run build && php artisan serve
 *   npm run test:e2e
 *
 * E2E_BASE_URL    dirección de la app (por defecto http://127.0.0.1:8000)
 * PW_CHANNEL      usa un navegador ya instalado, por ejemplo "chrome"
 */
export default defineConfig({
    testDir: './tests/e2e',
    outputDir: './storage/logs/e2e',
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    retries: process.env.CI ? 1 : 0,
    workers: process.env.CI ? 2 : 4,
    timeout: 60_000,
    expect: { timeout: 10_000 },
    reporter: process.env.CI
        ? [['github'], ['html', { open: 'never', outputFolder: 'storage/logs/e2e-report' }]]
        : 'list',
    use: {
        baseURL: process.env.E2E_BASE_URL ?? 'http://127.0.0.1:8000',
        channel: process.env.PW_CHANNEL || undefined,
        actionTimeout: 10_000,
        navigationTimeout: 20_000,
        locale: 'es-MX',
        timezoneId: 'America/Mexico_City',
        screenshot: 'only-on-failure',
        trace: 'on-first-retry',
    },
    projects: [
        { name: 'sesiones', testMatch: 'sesiones.setup.ts' },
        {
            name: 'escritorio',
            testMatch: ['paginas.spec.ts', 'flujos.spec.ts', 'acceso.spec.ts'],
            use: { ...devices['Desktop Chrome'], channel: process.env.PW_CHANNEL || undefined },
            dependencies: ['sesiones'],
        },
        {
            name: 'movil',
            testMatch: 'movil.spec.ts',
            use: { ...devices['Pixel 7'], channel: process.env.PW_CHANNEL || undefined },
            dependencies: ['sesiones'],
        },
        {
            // No comprueba nada: genera docs/capturas. Se lanza con `npm run capturas`.
            name: 'capturas',
            testMatch: 'capturas.ts',
            use: { ...devices['Desktop Chrome'], channel: process.env.PW_CHANNEL || undefined },
            dependencies: ['sesiones'],
        },
    ],
})
