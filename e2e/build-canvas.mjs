// Builds a self-contained canvas page: per page, Before | Proposed | After phone screens (+ desktop check).
// Usage: node build-canvas.mjs <m1308 dir> <out.html>
import { readFileSync, existsSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const [dir, out] = process.argv.slice(2);
const img = (p) => (existsSync(p) ? `data:image/png;base64,${readFileSync(p).toString('base64')}` : '');

const rows = [
  ['Sign in', 'login', 'b-login'],
  ['Dashboard', 'index', 'b-dashboard'],
  ['GAD Repository', 'repository', 'b-repository'],
  ['Record detail sheet', 'state-record-dialog', 'b-record-sheet', 'state-row-sheet'],
  ['Excel Upload', 'upload', 'b-upload'],
  ['DRRM Module', 'drrm', 'b-drrm'],
  ['DRRM encode sheet', 'state-drrm-encode', null],
  ['Internal Office', 'internal_office', 'b-io'],
  ['Staffing edit sheet', 'state-io-dialog', null],
  ['Reports & Export', 'reports', 'b-reports'],
  ['Admin & Backups', 'admin', 'b-admin'],
  ['Navigation (menu / More)', 'state-menu', 'b-more', 'state-more'],
  ['403 page', 'state-403', null],
];

const cell = (label, src) => `<figure><figcaption>${label}</figcaption>${src ? `<img src="${src}" alt="${label}">` : '<div class="empty">Not drawn: same pattern as the page above</div>'}</figure>`;

const sections = rows.map(([title, shot, board, afterShot]) => `
<section><h2>${title}</h2><div class="cols">
${cell('Before · 390', img(join(dir, 'before', `${shot}-390.png`)))}
${cell('Proposed', board ? img(join(dir, 'proposed', `${board}.png`)) : '')}
${cell('After · 390', img(join(dir, 'after', `${afterShot ?? shot}-390.png`)))}
</div></section>`).join('');

const desk = ['index', 'repository', 'drrm', 'admin'].map((p) => `
<section><h2>Desktop 1440 unchanged · ${p}</h2><div class="cols wide">
${cell('Before · 1440', img(join(dir, 'desk-before', `${p}-1440.png`)))}
${cell('After · 1440', img(join(dir, 'desk-after', `${p}-1440.png`)))}
</div></section>`).join('');

writeFileSync(out, `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>GAD demo · phone redesign (#1308)</title><style>
body{margin:0;padding:32px;background:#e9e9e7;font-family:system-ui,-apple-system,sans-serif;color:#0f1113}
header{max-width:1300px;margin:0 auto 24px}header h1{margin:0 0 6px;font-weight:500}header p{margin:0;color:#5d6166;font-size:14px}
blockquote{margin:12px 0 0;padding:10px 14px;background:#fff;border-radius:14px;font-size:14px}
section{max-width:1300px;margin:0 auto 36px}h2{font-size:18px;font-weight:500;margin:0 0 12px}
.cols{display:grid;grid-template-columns:repeat(3,390px);gap:28px;align-items:start}.cols.wide{grid-template-columns:repeat(2,minmax(0,1fr))}
figure{margin:0}figcaption{font-size:13px;color:#5d6166;margin-bottom:6px}
img{display:block;width:100%;border-radius:18px;box-shadow:0 18px 40px -24px rgba(0,0,0,.4);max-height:2600px;object-fit:cover;object-position:top}
.empty{height:120px;border-radius:18px;border:1.5px dashed rgba(15,17,19,.25);display:grid;place-items:center;color:#5d6166;font-size:13px;padding:12px;text-align:center}
</style></head><body><header><h1>GAD demo · phone redesign</h1>
<p>@gad #1308 · Before (390×844, live demo as of 2026-12-20), Proposed (House Glass phone patterns), After (built). Desktop 1440 before/after at the end.</p>
<blockquote>Nayu: "adjust the mobile version of the demo because its not a good mobile version. directly have it apply the shit once it puts the shit in the canvas"</blockquote></header>
${sections}${desk}</body></html>`);
console.log('wrote', out);
