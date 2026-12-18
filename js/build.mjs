// Gera dist/unobase.js e os CSS dos temas, e copia para o conector PHP (php/dist) e o plugin WordPress.
import { execFileSync } from 'node:child_process';
import { cpSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { build } from 'esbuild';

const { version } = JSON.parse(readFileSync('package.json', 'utf8'));

mkdirSync('dist', { recursive: true });
await build({
  entryPoints: ['src/index.js'], bundle: true, minify: true, format: 'iife', target: ['es2019'],
  outfile: 'dist/unobase.js', legalComments: 'eof', banner: { js: `/* Unobase Imóveis — componentes ${version} */` },
  define: { __UNOBASE_VERSAO__: JSON.stringify(version) },
});

execFileSync(process.execPath, ['node_modules/@tailwindcss/cli/dist/index.mjs', '-i', 'src/tailwind.css', '-o', 'dist/.tailwind.css', '--minify'], { stdio: 'inherit' });

const base = readFileSync('src/base.css', 'utf8');
writeFileSync('dist/unobase-tailwind.css', base + '\n' + readFileSync('dist/.tailwind.css', 'utf8'));
writeFileSync('dist/unobase-bootstrap5.css', base);
writeFileSync('dist/unobase-bootstrap4.css', base);

// Avisos de licença do que vai dentro do unobase.js (MIT pede o texto com o copyright). O pacote do Alpine no npm não
// traz o arquivo: o aviso é o do repositório oficial (github.com/alpinejs/alpine/blob/main/LICENSE.md).
const MIT = readFileSync('node_modules/@vue/shared/LICENSE', 'utf8').replace(/^[\s\S]*?\n\n[^\n]*\n\n/, '');
const avisos = [
  `Alpine.js ${JSON.parse(readFileSync('node_modules/alpinejs/package.json', 'utf8')).version}\n\nThe MIT License (MIT)\n\nCopyright © 2019-2021 Caleb Porzio and contributors\n\n${MIT}`,
  `@vue/reactivity\n\n${readFileSync('node_modules/@vue/reactivity/LICENSE', 'utf8')}`,
  `@vue/shared\n\n${readFileSync('node_modules/@vue/shared/LICENSE', 'utf8')}`,
];
writeFileSync('dist/AVISOS-TERCEIROS.txt', `O arquivo unobase.js inclui os componentes abaixo, com as licenças deles.\n\n${avisos.map((a) => a.trim()).join('\n\n' + '-'.repeat(70) + '\n\n')}\n`);

for (const destino of ['../php/dist', '../wordpress/unobase/conector/dist']) {
  mkdirSync(destino, { recursive: true });
  for (const arquivo of ['unobase.js', 'unobase-tailwind.css', 'unobase-bootstrap4.css', 'unobase-bootstrap5.css', 'AVISOS-TERCEIROS.txt']) {
    cpSync(`dist/${arquivo}`, `${destino}/${arquivo}`);
  }
}
// O plugin do WordPress leva o conector PHP junto (o freelancer instala um .zip só).
cpSync('../php/src', '../wordpress/unobase/conector/src', { recursive: true });
cpSync('../php/autoload.php', '../wordpress/unobase/conector/autoload.php');
console.log('ok: dist/ e cópias em php/dist e wordpress (com o conector)');
