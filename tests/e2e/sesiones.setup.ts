import { expect, login, ROLES, session, test as setup, type Role } from './roles'

for (const [role, account] of Object.entries(ROLES)) {
    setup(`entra como ${role}`, async ({ page }) => {
        await login(page, account.email)
        await expect(page).toHaveURL(new RegExp(account.home))
        await page.context().storageState({ path: session(role as Role) })
    })
}
