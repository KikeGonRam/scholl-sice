import path from 'node:path'
import { devices } from '@playwright/test'
import { session, test, type Role } from './roles'

/**
 * Capturas de la documentación, con la escuela demo:
 *
 *   npm run capturas
 */
const DESKTOP: Array<[file: string, role: Role | null, url: string]> = [
    ['portada', null, '/'],
    ['panel-direccion', 'direccion', '/s/escuela-demo/dashboard'],
    ['alumnos', 'secretaria', '/s/escuela-demo/students'],
    ['expediente', 'secretaria', '/s/escuela-demo/students/1'],
    ['calificaciones', 'coordinacion', '/s/escuela-demo/grades?group_id=1&period_id=1'],
    ['captura-calificaciones', 'docente', '/s/escuela-demo/grades/edit?group_subject_id=1&period_id=2'],
    ['asistencia', 'docente', '/s/escuela-demo/attendance/edit?group_subject_id=1'],
    ['cobranza', 'caja', '/s/escuela-demo/finance/concepts'],
    ['estado-de-cuenta', 'caja', '/s/escuela-demo/finance/students/9'],
    ['reporte-ingresos', 'caja', '/s/escuela-demo/finance/reports/income'],
    ['comunicados', 'direccion', '/s/escuela-demo/announcements'],
    ['super-admin', 'super-admin', '/admin/dashboard'],
    ['portal-tutor', 'tutor', '/parent/dashboard'],
]

const MOBILE: typeof DESKTOP = [
    ['alumno-inicio', 'alumno', '/student/dashboard'],
    ['alumno-calificaciones', 'alumno', '/student/grades'],
    ['alumno-horario', 'alumno', '/student/schedule'],
    ['alumno-pagos', 'alumno', '/student/finance'],
]

for (const [pages, options] of [[DESKTOP, {}], [MOBILE, { ...devices['Pixel 7'], defaultBrowserType: undefined }]] as const) {
    for (const [file, role, url] of pages) {
        test(`captura ${file}`, async ({ browser }) => {
            const context = await browser.newContext({
                viewport: { width: 1440, height: 900 },
                locale: 'es-MX',
                timezoneId: 'America/Mexico_City',
                colorScheme: 'light',
                baseURL: test.info().project.use.baseURL,
                storageState: role ? session(role) : undefined,
                ...options,
            })
            const page = await context.newPage()
            await page.goto(url, { waitUntil: 'networkidle' })
            await page.waitForTimeout(500)
            await page.screenshot({ path: path.join('docs/capturas', `${file}.png`), animations: 'disabled' })
            await context.close()
        })
    }
}
