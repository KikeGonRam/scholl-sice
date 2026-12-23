import { expect, login, session, test } from './roles'

test('la portada presenta SICE y lleva a la entrada', async ({ page }) => {
    await page.goto('/')
    await expect(page.getByRole('heading', { level: 1 })).toContainText('control escolar')
    await page.getByRole('link', { name: 'Entrar' }).click()
    await expect(page).toHaveURL(/\/login$/)
})

test('una contraseña incorrecta muestra el error en español', async ({ page }) => {
    await login(page, 'nadie@sice.test', 'incorrecta')
    await expect(page.getByText('El correo o la contraseña no son correctos.')).toBeVisible()
})

test('sin sesión, el panel pide entrar', async ({ page }) => {
    await page.goto('/s/escuela-demo/students')
    await expect(page).toHaveURL(/\/login$/)
})

test.describe('docente', () => {
    test.use({ storageState: session('docente') })

    test('no ve ni puede abrir la cobranza', async ({ page }) => {
        await page.goto('/s/escuela-demo/dashboard')
        await expect(page.getByRole('link', { name: 'Calificaciones' }).first()).toBeVisible()
        await expect(page.getByRole('link', { name: 'Cobranza' })).toHaveCount(0)
        expect((await page.goto('/s/escuela-demo/finance/concepts'))?.status()).toBe(403)
    })
})

test.describe('alumno', () => {
    test.use({ storageState: session('alumno') })

    test('no entra al panel de la escuela', async ({ page }) => {
        expect((await page.goto('/s/escuela-demo/students'))?.status()).toBe(403)
    })
})

test('el tema oscuro se conserva al recargar', async ({ page }) => {
    await page.goto('/')
    const html = page.locator('html')
    const button = page.getByRole('button', { name: 'Cambiar tema' })

    // El botón pasa por: sistema, claro y oscuro.
    await button.click()
    await expect(html).not.toHaveClass(/dark/)
    await button.click()
    await expect(html).toHaveClass(/dark/)
    await page.reload()
    await expect(html).toHaveClass(/dark/)
})
