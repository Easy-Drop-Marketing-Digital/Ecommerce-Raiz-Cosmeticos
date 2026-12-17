// Gera a identidade visual da Kaizen Cosméticos: logos, símbolo, favicon, ícones e imagem de compartilhamento.
// Uso: node gerar-marca.js   (precisa do Google Chrome instalado e de internet para as fontes)
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const CHROME = ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', 'C:/Program Files/Microsoft/Edge/Application/msedge.exe'].find(fs.existsSync);
const ROOT = __dirname;
const OUT = path.join(ROOT, 'arquivos');
const TMP = path.join(ROOT, '.render');
fs.mkdirSync(path.join(OUT, 'home'), { recursive: true });
fs.mkdirSync(TMP, { recursive: true });

// Paleta enviada pelo cliente
const C = { vinho: '#4A202A', vinhoClaro: '#76172C', framboesa: '#D33464', rosa: '#F1DFDD', rosaForte: '#F7EEED', borda: '#E8CDD5' };
const FONTS = `
@import url('https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700|dm-sans:400,500,600');
*{margin:0;padding:0;box-sizing:border-box}html,body{background:transparent;overflow:hidden}`;

function render(name, w, h, body, css = '', transparent = true) {
  const file = path.join(TMP, name.replace(/[\\/]/g, '_') + '.html');
  fs.writeFileSync(file, `<!doctype html><html><head><meta charset="utf-8"><style>${FONTS}body{width:${w}px;height:${h}px}${css}</style></head><body>${body}</body></html>`);
  const out = path.join(OUT, name + '.png');
  execFileSync(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1', `--window-size=${w},${h}`,
    ...(transparent ? ['--default-background-color=00000000'] : []), '--virtual-time-budget=6000', `--screenshot=${out}`, 'file:///' + file.replace(/\\/g, '/')], { stdio: 'ignore' });
  console.log('✓', path.relative(ROOT, out), `${w}×${h}`);
  return out;
}

// ---------- Logotipo: KAIZEN (letras espaçadas) + COSMÉTICOS, no padrão "EVORA / CUIDADOS ANTI-IDADE" ----------
const logo = ({ cor = C.vinho, sub = C.vinhoClaro, h = 240, tagline = true } = {}) => `
<div style="height:${h}px;display:flex;flex-direction:column;align-items:center;justify-content:center;line-height:1">
  <div style="font-family:'Bricolage Grotesque';font-weight:600;font-size:${h * 0.5}px;letter-spacing:.16em;margin-right:-.16em;color:${cor}">KAIZEN</div>
  ${tagline ? `<div style="font-family:'DM Sans';font-weight:500;font-size:${h * 0.1}px;letter-spacing:.42em;margin-right:-.42em;color:${sub};margin-top:${h * 0.07}px">COSMÉTICOS</div>` : ''}
</div>`;
const center = 'body{display:flex;align-items:center;justify-content:center}';
render('logo-kaizen', 600, 160, logo({ h: 160 }), center);
render('logo-kaizen-clara', 600, 160, logo({ cor: C.rosa, sub: C.rosa, h: 160 }), center);
render('logo-kaizen-sem-slogan', 760, 200, logo({ h: 200, tagline: false }), center);

// ---------- Símbolo: monograma "K" ----------
const simbolo = (size, { fundo = C.vinho, letra = C.rosa, raio = 0.5 } = {}) => `
<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 100 100">
  <rect width="100" height="100" rx="${100 * raio}" fill="${fundo}"/>
  <text x="50" y="70" text-anchor="middle" font-family="Bricolage Grotesque" font-weight="600" font-size="60" fill="${letra}">K</text>
</svg>`;
for (const s of [16, 32, 48, 180, 192, 512]) render(`simbolo-${s}`, s, s, simbolo(s, { raio: s <= 48 ? 0.22 : 0.5 }));
render('perfil-redes-500', 500, 500, `<div style="width:500px;height:500px;background:${C.vinho};display:grid;place-items:center">${logo({ cor: C.rosa, sub: C.rosa, h: 200 })}</div>`, '', false);

// favicon.ico (16, 32, 48 em PNG dentro do ICO)
const ico = (files) => {
  const pngs = files.map((f) => fs.readFileSync(f));
  const head = Buffer.alloc(6 + 16 * pngs.length);
  head.writeUInt16LE(0, 0); head.writeUInt16LE(1, 2); head.writeUInt16LE(pngs.length, 4);
  let off = head.length;
  pngs.forEach((p, i) => {
    const s = [16, 32, 48][i]; const o = 6 + i * 16;
    head.writeUInt8(s, o); head.writeUInt8(s, o + 1); head.writeUInt16LE(1, o + 4); head.writeUInt16LE(32, o + 6);
    head.writeUInt32LE(p.length, o + 8); head.writeUInt32LE(off, o + 12); off += p.length;
  });
  return Buffer.concat([head, ...pngs]);
};
fs.writeFileSync(path.join(OUT, 'favicon.ico'), ico([16, 32, 48].map((s) => path.join(OUT, `simbolo-${s}.png`))));
fs.copyFileSync(path.join(OUT, 'simbolo-180.png'), path.join(OUT, 'apple-touch-icon.png'));
console.log('✓ arquivos/favicon.ico');

// ---------- Imagem de compartilhamento (WhatsApp/Facebook) ----------
render('compartilhamento-1200x630', 1200, 630, `
<div style="width:1200px;height:630px;background:${C.rosa};display:flex;flex-direction:column;align-items:center;justify-content:center;gap:34px">
  ${logo({ h: 260 })}
  <div style="font-family:'DM Sans';font-size:30px;color:${C.vinhoClaro};letter-spacing:.04em">Skincare e dermocosméticos para pele madura</div>
</div>`, '', false);

// Banners da página inicial: veja gerar-banners.js (criações próprias, sem fotos de terceiros)
