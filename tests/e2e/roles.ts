import path from 'node:path'
import { expect, test as base, type Page } from '@playwright/test'

/**
 * Los archivos de public/build se leen del disco: el servidor de desarrollo de
 * PHP atiende pocas conexiones y con varios navegadores a la vez las rechaza.
 */
export const test = base.extend({
    page: async ({ page }, use) => {
        await page.route('**/build/assets/**', route => route.fulfill({
            path: path.join('public', new URL(route.request().url()).pathname),
        }))
        await use(page)
    },
})

export { expect }

/** Cuentas que crean los seeders; todas usan la contraseña "password". */
export const ROLES = {
    'super-admin': { email: 'admin@sice.test', home: '/admin/dashboard' },
    direccion: { email: 'admin.escuela@sice.test', home: '/s/escuela-demo/dashboard' },
    coordinacion: { email: 'coordinator.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    secretaria: { email: 'secretary.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    caja: { email: 'cashier.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    docente: { email: 'teacher.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    prefectura: { email: 'prefect.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    orientacion: { email: 'counselor.demo@sice.test', home: '/s/escuela-demo/dashboard' },
    alumno: { email: 'alumno.demo@sice.test', home: '/student/dashboard' },
    tutor: { email: 'tutor.demo@sice.test', home: '/parent/dashboard' },
} as const

export type Role = keyof typeof ROLES

export const session = (role: Role): string => `storage/logs/e2e-sesiones/${role}.json`

export async function login(page: Page, email: string, password = 'password'): Promise<void> {
    await page.goto('/login')
    await page.locator('#email').fill(email)
    await page.locator('#password').fill(password)
    await page.locator('form button').last().click()
}

/** Junta los errores de JavaScript y de red que muestra la página. */
export function watchErrors(page: Page): string[] {
    const errors: string[] = []
    page.on('pageerror', error => errors.push(`JavaScript: ${error.message}`))
    page.on('console', message => {
        if (['error', 'warning'].includes(message.type())) errors.push(`${message.type()}: ${message.text()}`)
    })
    page.on('response', response => {
        if (response.status() >= 400) errors.push(`HTTP ${response.status()}: ${response.url()}`)
    })

    return errors
}

export async function expectNoOverflow(page: Page): Promise<void> {
    const extra = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
    expect(extra, `la página se sale ${extra}px a lo ancho en ${page.url()}`).toBeLessThanOrEqual(1)
}
