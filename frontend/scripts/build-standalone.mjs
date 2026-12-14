// Produit dist-standalone/riss-global-demo.html : un fichier unique, ouvrable hors ligne (file://).
import { readFileSync, readdirSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'

const dir = 'dist-standalone'
let html = readFileSync(join(dir, 'standalone.html'), 'utf8')
const assets = join(dir, 'assets')
for (const file of readdirSync(assets)) {
  const content = readFileSync(join(assets, file), 'utf8')
  if (file.endsWith('.css')) {
    html = html.replace(
      new RegExp(`<link rel="stylesheet"[^>]*${file}[^>]*>`),
      () => `<style>${content}</style>`,
    )
  } else if (file.endsWith('.js')) {
    // Le script est placé en fin de document (après #root) ; </script> éventuel neutralisé.
    html = html.replace(new RegExp(`<script type="module"[^>]*${file}[^>]*></script>`), '')
    const safe = content.replace(/<\/script/gi, '<\\/script')
    html = html.replace('</body>', () => `<script type="module">${safe}</script>\n</body>`)
  }
}
if (/assets\//.test(html)) throw new Error('Une ressource externe subsiste dans le HTML.')
const out = join(dir, 'riss-global-demo.html')
writeFileSync(out, html)
console.log(`${out} : ${(html.length / 1024 / 1024).toFixed(2)} Mo`)
