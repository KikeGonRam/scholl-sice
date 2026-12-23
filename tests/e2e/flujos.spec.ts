import { expect, session, test } from './roles'

/** Tareas completas, tal como las hace cada persona en pantalla. */

test.describe('secretaría', () => {
    test.use({ storageState: session('secretaria') })

    test('inscribe a un alumno y corrige un dato inválido', async ({ page }) => {
        const lastName = `Prueba ${Date.now()}`
        await page.goto('/s/escuela-demo/students/create')
        await page.getByLabel('Nombre(s) *').fill('Alumno')
        await page.getByLabel('Apellidos *').fill(lastName)
        await page.getByLabel('CURP', { exact: true }).fill('INVALIDA')
        await page.getByRole('button', { name: /guardar|registrar|inscribir/i }).click()
        await expect(page.getByText('La CURP debe tener exactamente 18 caracteres.')).toBeVisible()

        await page.getByLabel('CURP', { exact: true }).fill('')
        await page.getByRole('button', { name: /guardar|registrar|inscribir/i }).click()
        await expect(page.getByRole('heading', { name: `Alumno ${lastName}` })).toBeVisible()
    })
})

test.describe('dirección', () => {
    test.use({ storageState: session('direccion') })

    test('crea la cuenta de un docente', async ({ page }) => {
        const email = `docente.${Date.now()}@sice.test`
        await page.goto('/s/escuela-demo/settings')
        await page.getByRole('tab', { name: 'Usuarios' }).click()
        await page.getByRole('button', { name: 'Nuevo usuario' }).click()
        const dialog = page.getByRole('dialog')
        await dialog.getByLabel('Nombre *').fill('Docente de Prueba')
        await dialog.getByLabel('Email *').fill(email)
        await dialog.getByLabel('Contraseña *', { exact: true }).fill('Clave-segura-1')
        await dialog.getByLabel('Confirmar contraseña *').fill('Clave-segura-1')
        await dialog.getByLabel('Rol *').click()
        await page.getByRole('option', { name: 'Docente' }).click()
        await dialog.getByRole('button', { name: 'Crear usuario' }).click()

        await expect(dialog).toBeHidden()
        await expect(page.getByRole('row').filter({ hasText: email })).toContainText('Docente')
    })
})

test.describe('caja', () => {
    test.use({ storageState: session('caja') })

    test('registra un cargo, lo cobra y descarga el recibo', async ({ page }) => {
        await page.goto('/s/escuela-demo/finance/students/9')
        await page.getByLabel('Concepto *').selectOption({ label: 'Colegiatura' })
        await expect(page.getByLabel('Importe *')).toHaveValue(/1800/)
        await page.getByLabel('Importe *').fill('321.50')
        await page.getByRole('button', { name: 'Registrar cargo' }).click()

        const row = page.getByRole('row').filter({ hasText: '$321.50' }).first()
        await row.getByRole('button', { name: 'Registrar pago' }).click()
        const dialog = page.getByRole('dialog')
        await expect(dialog.getByLabel('Monto *')).toHaveValue('321.5')

        await dialog.getByLabel('Monto *').fill('9999')
        await dialog.getByRole('button', { name: 'Guardar pago' }).click()
        await expect(dialog.getByText('El campo monto no puede ser mayor que 321.5.')).toBeVisible()

        await dialog.getByLabel('Monto *').fill('321.50')
        await dialog.getByRole('button', { name: 'Guardar pago' }).click()
        await expect(dialog).toBeHidden()
        await expect(row.getByText('Pagado')).toBeVisible()

        const url = await row.getByRole('link', { name: 'Recibo PDF' }).getAttribute('href')
        const receipt = await page.request.get(url!)
        expect(receipt.headers()['content-type']).toContain('application/pdf')
    })
})

test.describe('docente', () => {
    test.use({ storageState: session('docente') })

    test('captura una calificación y se conserva al recargar', async ({ page }) => {
        await page.goto('/s/escuela-demo/grades')
        for (const [filter, option] of [['Grupo', /1° "A"/], ['Materia', /Matemáticas/], ['Período', 'Segundo Trimestre']] as const) {
            await page.getByLabel(filter).click()
            await page.getByRole('option', { name: option }).click()
        }
        await page.getByRole('button', { name: 'Gestionar Calificaciones' }).click()
        const score = page.getByRole('spinbutton').first()
        await expect(score).toBeVisible()
        await expect(page.getByRole('button', { name: /bloquear/i })).toHaveCount(0)

        const value = (await score.inputValue()) === '8.7' ? '9.1' : '8.7'
        await score.fill(value)
        await page.getByRole('button', { name: /guardar/i }).click()
        await expect(page.getByText(/calificaciones guardadas/i).first()).toBeVisible()
        await page.reload()
        await expect(page.getByRole('spinbutton').first()).toHaveValue(new RegExp(`^${value}`))
    })
})

test.describe('alumno', () => {
    test.use({ storageState: session('alumno') })

    test('escribe a un docente', async ({ page }) => {
        await page.goto('/student/messages')
        await page.getByRole('button', { name: 'Nuevo mensaje' }).click()
        const dialog = page.getByRole('dialog')
        await dialog.getByLabel('Docente').selectOption({ label: 'Juan Pérez · Matemáticas' })
        await dialog.getByLabel('Asunto').fill('Consulta')
        await dialog.getByLabel('Mensaje').fill('¿Cuándo es el examen?')
        await dialog.getByRole('button', { name: 'Enviar' }).click()
        await expect(page.getByText('¿Cuándo es el examen?').first()).toBeVisible()
    })

    test('descarga su boleta', async ({ page }) => {
        const file = await page.request.get('/student/boleta')
        expect(file.headers()['content-type']).toContain('application/pdf')
    })
})

test.describe('tutor', () => {
    test.use({ storageState: session('tutor') })

    test('ve a sus dos hijos y las calificaciones de cada uno', async ({ page }) => {
        await page.goto('/parent/dashboard')
        await expect(page.getByText('Sofía Aguilar Ríos').first()).toBeVisible()
        await expect(page.getByText('Natalia Navarro Cruz').first()).toBeVisible()
        await page.getByRole('link', { name: /calificaciones/i }).first().click()
        await expect(page.getByText('Matemáticas').first()).toBeVisible()
    })
})
