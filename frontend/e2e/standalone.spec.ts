import { expect, test, type Page } from '@playwright/test'
import { existsSync } from 'node:fs'
import { resolve } from 'node:path'
import { pathToFileURL } from 'node:url'

const file = resolve(import.meta.dirname, '../dist-standalone/riss-global-demo.html')
const base = pathToFileURL(file).href

type Watch = { external: string[]; errors: string[] }

/** Bloque toute requête externe et collecte les erreurs de la page. */
async function open(page: Page, path: string): Promise<Watch> {
  const watch: Watch = { external: [], errors: [] }
  await page.route('**/*', (route) => {
    const url = route.request().url()
    if (/^(file|data|blob):/.test(url)) return route.continue()
    watch.external.push(url)
    return route.abort()
  })
  page.on('pageerror', (e) => watch.errors.push(String(e)))
  page.on('console', (m) => {
    if (m.type() === 'error') watch.errors.push(m.text())
  })
  await page.goto(`${base}#${path}`)
  return watch
}

test.beforeAll(() => {
  expect(existsSync(file), 'Construire d’abord la version autonome : npm run build:standalone').toBe(true)
})

test('l’accueil s’ouvre hors ligne avec l’avertissement de démonstration', async ({ page }) => {
  const watch = await open(page, '/')
  await expect(page.getByRole('complementary', { name: 'Avertissement de démonstration' })).toBeVisible()
  await expect(page.getByRole('link', { name: /Réseau neuronal/ })).toBeVisible()
  await expect(page.getByRole('link', { name: /Encyclopédie/ })).toBeVisible()
  expect(watch.external).toEqual([])
  expect(watch.errors).toEqual([])
})

test('RISS NEURAL : vue texte, fiche d’un nœud, relation et recherche', async ({ page }) => {
  const watch = await open(page, '/neural/DEMO-G001')
  await expect(page.locator('#node-title')).toHaveText('Pollution maritime', { timeout: 20_000 })
  await expect(page.getByRole('img', { name: /QR code/ })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Ajouter une relation' })).toHaveCount(0)

  await page.getByRole('button', { name: 'Vue texte' }).click()
  const links = page.getByRole('list', { name: 'Liens du graphe' })
  await links.getByRole('button').first().click()
  await expect(page.locator('#link-title')).toBeVisible()

  // Sur mobile, la recherche est repliée derrière un bouton.
  const toggle = page.getByRole('button', { name: 'Recherche et filtres' })
  if (await toggle.isVisible()) await toggle.click()
  await page.locator('#neural-search').fill('pollution')
  await page.getByRole('button', { name: 'OK' }).click()
  await expect(
    page.getByRole('list', { name: 'Résultats de recherche' }).getByRole('listitem').first(),
  ).toBeVisible()
  expect(watch.external).toEqual([])
  expect(watch.errors).toEqual([])
})

test('lien permanent, article et retour au graphe', async ({ page }) => {
  const watch = await open(page, '/n/DEMO-G001')
  await expect(page).toHaveURL(/#\/neural\/DEMO-G001$/, { timeout: 20_000 })
  await page.getByText('Lire l’article').click()
  await expect(page.locator('#article-title')).toBeVisible()
  await page.getByText('Voir dans RISS NEURAL').click()
  await expect(page).toHaveURL(/#\/neural\/DEMO-G001$/)
  expect(watch.external).toEqual([])
  expect(watch.errors).toEqual([])
})

test('vue 3D « Étaler » : titres des thèmes sans chevauchement et boîte informative', async ({ page }) => {
  const watch = await open(page, '/neural')
  const spread = page.getByRole('button', { name: 'Étaler' })
  await expect(spread).toBeEnabled({ timeout: 20_000 })
  await spread.click()
  const titles = page.getByRole('list', { name: 'Thèmes' }).getByRole('listitem')
  await expect(titles.first()).toBeAttached()
  // Les titres sont placés à l'image suivante ; au moins un est visible, aucun n'en recouvre un autre.
  await expect
    .poll(() => page.locator('ul[aria-label="Thèmes"] li[style*="visible"]').count(), { timeout: 15_000 })
    .toBeGreaterThan(0)
  const rects = await page
    .locator('ul[aria-label="Thèmes"] li[style*="visible"]')
    .evaluateAll((items) => items.map((i) => i.getBoundingClientRect().toJSON() as DOMRect))
  for (let i = 0; i < rects.length; i++)
    for (let j = i + 1; j < rects.length; j++) {
      const [a, b] = [rects[i]!, rects[j]!]
      const overlap = a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top
      expect(overlap, `titres ${i} et ${j}`).toBe(false)
    }
  await page.locator('ul[aria-label="Thèmes"] li[style*="visible"] button').first().click()
  const dialog = page.getByRole('dialog')
  await expect(dialog).toBeVisible()
  await expect(dialog.getByText(/sphère\(s\) rattachée\(s\)/)).toBeVisible()
  await dialog.getByRole('button', { name: 'Fermer la boîte informative' }).click()
  await expect(dialog).toHaveCount(0)
  await page.getByRole('button', { name: 'Regrouper' }).click()
  await expect(page.getByRole('list', { name: 'Thèmes' })).toHaveCount(0)
  expect(watch.external).toEqual([])
  expect(watch.errors).toEqual([])
})

test('aucun débordement horizontal', async ({ page }) => {
  await open(page, '/neural/DEMO-G001')
  await expect(page.locator('#node-title')).toBeVisible({ timeout: 20_000 })
  for (const path of ['/neural/DEMO-G001', '/encyclopedia', '/']) {
    await page.goto(`${base}#${path}`)
    await page.waitForLoadState('load')
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
    expect(overflow, path).toBeLessThanOrEqual(1)
  }
})
