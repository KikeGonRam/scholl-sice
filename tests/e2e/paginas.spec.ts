import { expect, ROLES, session, test, watchErrors, type Role } from './roles'

/**
 * Recorre cada enlace que ve cada rol. Una página por cada tipo de dirección:
 * /students/5 y /students/9 cuentan como la misma.
 */
for (const role of Object.keys(ROLES) as Role[]) {
    test.describe(role, () => {
        test.use({ storageState: session(role) })

        test('ningún enlace falla ni marca errores', async ({ page }) => {
            test.setTimeout(180_000)
            const problems: string[] = []
            const errors = watchErrors(page)
            const queue: string[] = [ROLES[role].home]
            const seen = new Set<string>()
            const shape = (url: string) => url.replace(/\/\d+(?=\/|$)/g, '/#')

            while (queue.length > 0) {
                const path = queue.shift()!
                if (seen.has(shape(path))) continue
                seen.add(shape(path))

                errors.length = 0
                const response = await page.goto(path, { waitUntil: 'load' })
                await page.waitForFunction(() => (document.getElementById('app')?.innerText.trim().length ?? 0) > 20, null, { timeout: 5_000 })
                    .catch(() => problems.push(`${path} → página vacía`))
                await page.waitForTimeout(150)
                if (!response || response.status() >= 400) problems.push(`${path} → ${response?.status()}`)
                problems.push(...errors.map(error => `${path} → ${error}`))

                const links = await page.locator('a[href]').evaluateAll(anchors => anchors
                    .filter(a => !(a as HTMLAnchorElement).target)
                    .map(a => new URL((a as HTMLAnchorElement).href, location.href))
                    .filter(url => url.origin === location.origin)
                    .map(url => url.pathname))
                queue.push(...links.filter(link => !/\/(pdf|receipt|boleta|documents|logout)(\/|$)/.test(link)))
            }

            test.info().annotations.push({ type: 'páginas', description: [...seen].join(', ') })
            console.log(`${role}: ${seen.size} páginas, ${problems.length} problemas`)
            problems.forEach(problem => console.log(`  - ${problem}`))
            expect(problems).toEqual([])
        })
    })
}
