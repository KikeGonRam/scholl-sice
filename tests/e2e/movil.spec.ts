import { expectNoOverflow, session, test, type Role } from './roles'

/** Los portales se usan sobre todo desde el teléfono. */
const PAGES: Partial<Record<Role, string[]>> = {
    alumno: ['dashboard', 'grades', 'attendance', 'schedule', 'finance', 'announcements', 'messages', 'profile'].map(p => `/student/${p}`),
    tutor: ['/parent/dashboard', '/parent/announcements', '/parent/students/1/grades', '/parent/students/1/attendance', '/parent/students/1/finance'],
}

for (const [role, pages] of Object.entries(PAGES)) {
    test.describe(role, () => {
        test.use({ storageState: session(role as Role) })

        test('ninguna página se sale de la pantalla', async ({ page }) => {
            for (const path of pages) {
                await page.goto(path)
                await expectNoOverflow(page)
            }
        })
    })
}

test('la portada y la entrada caben en el teléfono', async ({ page }) => {
    for (const path of ['/', '/login']) {
        await page.goto(path)
        await expectNoOverflow(page)
    }
})
