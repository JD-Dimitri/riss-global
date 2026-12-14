import { defineConfig, devices } from '@playwright/test'

// Tests de bout en bout sur la version autonome (données DEMO-* fictives, API simulée, hors ligne).
// Prérequis : npm run build:standalone. Aucun réseau : toute requête hors file:, data: et blob: est bloquée.
export default defineConfig({
  testDir: './e2e',
  timeout: 60_000,
  fullyParallel: true,
  forbidOnly: !!process.env.CI,
  retries: 0,
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: {
    trace: 'off',
    screenshot: 'only-on-failure',
    // WebGL logiciel (SwiftShader) : la vue 3D et le mode « Étaler » sont testés aussi sans carte graphique.
    launchOptions: { args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader'] },
  },
  projects: [
    { name: 'pc', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 } } },
    { name: 'mobile', use: { ...devices['Pixel 7'] } },
  ],
})
