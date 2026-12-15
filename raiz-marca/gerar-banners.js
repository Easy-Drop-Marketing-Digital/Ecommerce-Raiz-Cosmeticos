// Banners próprios da Raiz Cosméticos para a página inicial (sem fotos de terceiros).
// Cada banner = foto de pessoa gerada por IA (pasta fotos-ia/, feitas no Canva para a Raiz)
// + fotos reais dos nossos produtos (fundo recortado) na frente, nas cores da marca.
//
// Uso (na pasta raiz-marca, com Chrome e PHP instalados):
//   node gerar-banners.js
// Saída: arquivos/home/*.png  →  depois rode no app: php artisan db:seed --class=RaizStorefrontSeeder
//
// O texto e o botão NÃO ficam na imagem: a loja escreve por cima (dá para trocar no admin).
// Por isso o lado esquerdo/baixo de cada banner fica livre e mais escuro.
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const CHROME = ['C:/Program Files/Google/Chrome/Application/chrome.exe', 'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe', 'C:/Program Files/Microsoft/Edge/Application/msedge.exe'].find(fs.existsSync);
const ROOT = __dirname;
const TMP = path.join(ROOT, '.render');
const CUT = path.join(TMP, 'recortes');
const OUT = path.join(ROOT, 'arquivos', 'home');
const FOTOS = path.join(ROOT, '..', 'app', 'storage', 'app', 'public', 'products');
fs.mkdirSync(CUT, { recursive: true });
fs.mkdirSync(OUT, { recursive: true });

const C = { vinhoEscuro: '#2E1219', vinho: '#4A202A', vinhoClaro: '#76172C', framboesa: '#D33464', rosa: '#F1DFDD', rosaFundo: '#F7EEED', borda: '#E8CDD5' };

// ---------- 1. Recortes dos produtos (foto da própria loja → PNG sem fundo) ----------
// nome: [foto em storage/app/public/products, quanto cortar embaixo (reflexo da foto), em %]
const PRODUTOS = {
  'eucerin-par': ['12/57', 19], 'eucerin-duo': ['2/10', 21], 'eucerin-noturno': ['6/24', 14], 'eucerin-gold': ['26/138', 5],
  'celimax-serum': ['21/114', 10], 'celimax-tubo': ['23/125', 6], 'celimax-kit': ['22/120', 9],
  'medicube-jelly': ['9/42', 2], 'medicube-vitc': ['10/45', 2], 'medicube-txa': ['16/86', 4], 'medicube-pdrn': ['19/102', 14], 'medicube-serum': ['17/91', 12],
};
for (const [nome, [foto]] of Object.entries(PRODUTOS)) {
  const out = path.join(CUT, nome + '.png');
  if (!fs.existsSync(out)) execFileSync('php', ['-d', 'memory_limit=1G', path.join(ROOT, 'recortar.php'), path.join(FOTOS, foto + '-r1200.webp'), out], { stdio: 'inherit' });
}
const tam = (f) => { const b = fs.readFileSync(f); return [b.readUInt32BE(16), b.readUInt32BE(20)]; }; // largura/altura do PNG

// ---------- 2. Peças do desenho ----------
// Produto em pé: x = centro, y = chão, h = altura visível
function prod(nome, x, y, h, { z = 3, sombra = 1 } = {}) {
  const [w0, h0] = tam(path.join(CUT, nome + '.png'));
  const corte = PRODUTOS[nome][1] / 100;
  const hImg = h / (1 - corte);
  const w = (w0 / h0) * hImg;
  return `<div style="position:absolute;left:${x - w / 2}px;top:${y - h}px;width:${w}px;height:${h}px;overflow:hidden;z-index:${z};
      filter:drop-shadow(0 ${h * .05}px ${h * .06}px rgba(30,8,14,${.35 * sombra})) drop-shadow(0 2px 3px rgba(30,8,14,.25))">
      <img src="recortes/${nome}.png" style="width:${w}px;height:${hImg}px;display:block"></div>
    <div style="position:absolute;left:${x - w * .55}px;top:${y - h * .025}px;width:${w * 1.1}px;height:${h * .06}px;border-radius:50%;
      background:radial-gradient(closest-side,rgba(30,8,14,${.45 * sombra}),rgba(30,8,14,0));z-index:${z - 1}"></div>`;
}

// Pedestal redondo (cilindro): x = centro, y = topo, w = largura, h = altura do corpo
function pedestal(x, y, w, h, { topo = '#F7EEED', corpo = ['#E8CDD5', '#C9A1AB'], z = 2 } = {}) {
  const e = w * .2;
  return `<div style="position:absolute;left:${x - w / 2}px;top:${y}px;width:${w}px;height:${h}px;z-index:${z};
      background:linear-gradient(90deg,${corpo[1]} 0%,${corpo[0]} 38%,${corpo[0]} 55%,${corpo[1]} 100%);border-radius:0 0 ${w / 2}px ${w / 2}px / 0 0 ${e / 2}px ${e / 2}px"></div>
    <div style="position:absolute;left:${x - w / 2}px;top:${y - e / 2}px;width:${w}px;height:${e}px;border-radius:50%;z-index:${z};
      background:radial-gradient(ellipse at 45% 40%,#fff 0%,${topo} 55%,${corpo[0]} 100%)"></div>`;
}

// Assinatura "raiz": ramos finos que se dividem (sempre iguais — semente fixa)
function raizes(w, h, { cor = C.rosa, op = .22, semente = 7, origens = [[w * .8, -20]], dir = 1, passos = 9 } = {}) {
  let s = semente;
  const rnd = () => ((s = (s * 16807) % 2147483647) / 2147483647);
  let d = '';
  const galho = (x, y, ang, comp, larg, n) => {
    if (n <= 0 || larg < .4) return;
    const x2 = x + Math.cos(ang) * comp, y2 = y + Math.sin(ang) * comp * dir;
    const cx = x + Math.cos(ang + (rnd() - .5)) * comp * .6, cy = y + Math.sin(ang + (rnd() - .5)) * comp * .6 * dir;
    d += `<path d="M${x.toFixed(1)} ${y.toFixed(1)} Q${cx.toFixed(1)} ${cy.toFixed(1)} ${x2.toFixed(1)} ${y2.toFixed(1)}" stroke-width="${larg.toFixed(2)}"/>`;
    galho(x2, y2, ang + (rnd() - .5) * .7, comp * (.78 + rnd() * .15), larg * .82, n - 1);
    if (rnd() < .55) galho(x2, y2, ang + (rnd() < .5 ? -1 : 1) * (.5 + rnd() * .6), comp * .7, larg * .6, n - 2);
  };
  for (const [ox, oy, ang = Math.PI / 2] of origens) for (let i = 0; i < 3; i++) galho(ox, oy, ang + (i - 1) * .45, h * .1, 3.2, passos);
  return `<svg width="${w}" height="${h}" style="position:absolute;inset:0;z-index:1" fill="none" stroke="${cor}" stroke-linecap="round" opacity="${op}">${d}</svg>`;
}

// Textura leve de papel (granulado), dá acabamento de foto
const grao = (w, h, op = .07) => `<svg width="${w}" height="${h}" style="position:absolute;inset:0;z-index:9;mix-blend-mode:overlay;opacity:${op}">
  <filter id="g"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" stitchTiles="stitch"/></filter><rect width="100%" height="100%" filter="url(#g)"/></svg>`;
const luz = (x, y, r, cor, op = 1) => `<div style="position:absolute;left:${x - r}px;top:${y - r}px;width:${r * 2}px;height:${r * 2}px;border-radius:50%;
  background:radial-gradient(closest-side,${cor},transparent);opacity:${op};z-index:1"></div>`;

function render(nome, w, h, fundo, corpo) {
  const html = path.join(TMP, `banner-${nome}.html`);
  fs.writeFileSync(html, `<!doctype html><html><head><meta charset="utf-8"><style>*{margin:0;padding:0;box-sizing:border-box}
    html,body{width:${w}px;height:${h}px;overflow:hidden}body{position:relative;background:${fundo}}</style></head><body>${corpo}${grao(w, h)}</body></html>`);
  const out = path.join(OUT, nome + '.png');
  execFileSync(CHROME, ['--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1', '--allow-file-access-from-files',
    `--window-size=${w},${h}`, '--virtual-time-budget=4000', `--screenshot=${out}`, 'file:///' + html.replace(/\\/g, '/')], { stdio: 'ignore' });
  console.log('✓ arquivos/home/' + nome + '.png', `${w}×${h}`);
}

// ---------- 3. Banners ----------
// Foto de fundo (pessoa gerada por IA). pos = qual parte da foto fica visível quando o banner corta.
const foto = (arq, pos = 'center') => `<img src="../fotos-ia/${arq}" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:${pos};z-index:0">`;
const rosaPed = { topo: '#FBF3F2', corpo: ['#EED7DA', '#C99AA5'] };
const vinhoPed = { topo: '#9C4A5E', corpo: ['#76172C', '#3D1620'] };

// Banner 1 — "Os favoritos da rotina anti-idade" (computador 1920×720; texto à esquerda, produtos no meio, modelo à direita)
render('hero-favoritos', 1920, 720, C.vinho,
  foto('pessoa-hero-favoritos.png', 'center 30%') + raizes(1920, 720, { origens: [[120, -10], [520, -10]], op: .1 }) +
  pedestal(1030, 580, 250, 160, rosaPed) +
  prod('eucerin-par', 1030, 582, 270, { z: 4 }) + prod('eucerin-gold', 1165, 700, 240, { z: 5 }));
render('hero-favoritos-mobile', 828, 1240, C.vinho,
  foto('pessoa-hero-favoritos-mobile.png', 'center top') +
  pedestal(600, 640, 240, 150, rosaPed) +
  prod('eucerin-par', 585, 642, 250, { z: 4 }) + prod('eucerin-gold', 720, 700, 220, { z: 5 }));

// Banner 2 — "Os dermocosméticos mais desejados"
render('hero-desejados', 1920, 720, C.vinho,
  foto('pessoa-hero-desejados.png', 'center 30%') + raizes(1920, 720, { origens: [[200, -10], [600, -10]], op: .1, semente: 21 }) +
  pedestal(1040, 590, 250, 150, vinhoPed) +
  prod('medicube-serum', 990, 592, 270) + prod('medicube-pdrn', 1110, 592, 150, { z: 4 }) + prod('eucerin-noturno', 1060, 712, 135, { z: 5 }));
render('hero-desejados-mobile', 828, 1240, C.vinho,
  foto('pessoa-hero-desejados-mobile.png', 'center top') +
  pedestal(620, 650, 230, 140, vinhoPed) +
  prod('medicube-serum', 570, 652, 260) + prod('medicube-pdrn', 690, 700, 140, { z: 5 }));

// Blocos lado a lado (1100×810): modelo no centro, produtos à direita (o texto fica embaixo à esquerda)
render('bloco-eucerin', 1100, 810, C.vinho, foto('pessoa-bloco-eucerin.png') +
  pedestal(820, 560, 300, 160, rosaPed) +
  prod('eucerin-duo', 780, 540, 260) + prod('eucerin-noturno', 860, 600, 150, { z: 5 }));
render('bloco-celimax', 1100, 810, C.vinho, foto('pessoa-bloco-celimax.png') +
  pedestal(820, 560, 250, 150, { topo: '#FFFDF2', corpo: ['#EDE6C8', '#BFAF86'] }) +
  prod('celimax-serum', 785, 562, 300) + prod('celimax-tubo', 880, 562, 270, { z: 4 }));
render('bloco-retinol', 1100, 810, C.vinho, foto('pessoa-bloco-retinol.png') +
  pedestal(830, 570, 270, 150, { topo: '#FFF6EA', corpo: ['#F0D9BD', '#C49A77'] }) +
  prod('celimax-kit', 830, 572, 330, { z: 4 }));
render('bloco-kbeauty', 1100, 810, C.vinho, foto('pessoa-bloco-kbeauty.png') +
  pedestal(840, 560, 280, 160, rosaPed) +
  prod('medicube-serum', 880, 562, 290, { z: 4 }) + prod('medicube-pdrn', 790, 610, 140, { z: 5 }));
