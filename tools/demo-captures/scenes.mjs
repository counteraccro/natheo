/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mise en scène des captures : images d'en-tête 4:3 et fiche produit
 */
import { fileURLToPath } from 'node:url';

const ROOT = fileURLToPath(new URL('../../', import.meta.url));
/** Captures brutes, en double résolution */
export const RAW = `${ROOT}var/demo-captures/`;
/** Images des données de démonstration */
export const DEST = `${ROOT}public/assets/fixtures/`;
export const W = 1600;
export const H = 1200;

const img = (name) => `<img class="shot" src="file://${RAW}${name}.png">`;

// Fonds aux couleurs Modules
const BG = {
    night: `radial-gradient(900px 700px at 70% 30%, rgba(139,92,246,.45), transparent 70%),
    radial-gradient(700px 600px at 15% 90%, rgba(56,189,248,.18), transparent 70%),
    linear-gradient(160deg,#241056 0%,#160a3a 55%,#0d0626 100%)`,
    dusk: `radial-gradient(800px 600px at 20% 20%, rgba(192,132,252,.40), transparent 70%),
    linear-gradient(135deg,#4c1d95 0%,#312e81 50%,#0f0a2e 100%)`,
    lavender: `radial-gradient(800px 700px at 80% 15%, rgba(139,92,246,.35), transparent 70%),
    radial-gradient(600px 500px at 10% 95%, rgba(92,200,240,.30), transparent 70%),
    linear-gradient(170deg,#f3efff 0%,#e4dbff 60%,#d6c9ff 100%)`,
    grid: `linear-gradient(160deg,#1a0f42 0%,#0c0724 100%)`,
};

const CSS = `
*{box-sizing:border-box;margin:0}
body{width:${W}px;height:${H}px;overflow:hidden}
.scene{position:relative;width:100%;height:100%;overflow:hidden}
.grid{position:absolute;inset:0;opacity:.2;background-image:linear-gradient(rgba(201,184,255,.35) 1px,transparent 1px),linear-gradient(90deg,rgba(201,184,255,.35) 1px,transparent 1px);background-size:64px 64px;mask-image:radial-gradient(circle at 55% 45%,#000 0,transparent 75%)}
.shot{display:block;width:100%;height:100%;object-fit:cover;object-position:top}
.abs{position:absolute}
.shadow{filter:drop-shadow(0 40px 60px rgba(5,2,20,.55))}
.light .shadow{filter:drop-shadow(0 35px 50px rgba(60,30,140,.35))}
.win{border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 0 0 1px rgba(201,184,255,.35),0 40px 80px rgba(5,2,20,.45)}
.light .win{box-shadow:0 0 0 1px rgba(101,48,224,.18),0 35px 70px rgba(60,30,140,.30)}
.win .bar{height:34px;background:#ece8f7;display:flex;gap:8px;align-items:center;padding:0 14px}
.win.dark .bar{background:#1d1640}
.win .bar i{width:12px;height:12px;border-radius:50%;background:#c9bfe8}
.win .bar b{flex:1;height:18px;margin-left:16px;border-radius:9px;background:rgba(101,48,224,.10);max-width:46%}
.win .view{position:absolute;inset:34px 0 0 0}
.bezel{background:#0e0b1c;border:1px solid #2c2550}
.monitor .bezel{border-radius:22px;padding:18px 18px 46px}
.monitor .neck{width:180px;height:100px;margin:0 auto;background:linear-gradient(#1c1736,#100c22)}
.monitor .foot{width:360px;height:18px;margin:0 auto;border-radius:10px 10px 4px 4px;background:#1c1736}
.laptop .bezel{border-radius:18px 18px 0 0;padding:14px}
.laptop .base{height:22px;margin:0 -7%;border-radius:0 0 22px 22px;background:linear-gradient(#2a2448,#151129)}
.tablet{border-radius:30px;padding:18px}
.phone{border-radius:38px;padding:11px}
.phone .screen{position:relative;border-radius:28px;overflow:hidden}
.phone .notch{position:absolute;top:9px;left:50%;width:30%;height:20px;transform:translateX(-50%);border-radius:12px;background:#0e0b1c;z-index:2}
.screen{overflow:hidden;border-radius:6px;background:#000}
.stage{position:absolute;inset:0;perspective:2400px}
.p3d{position:absolute;transform-style:preserve-3d}
`;

// Fenêtre de navigateur : largeur w, ratio 16:10 de la capture
const browser = (shot, w, { dark = false, style = '' } = {}) => {
    const h = Math.round((w * 10) / 16) + 34;
    return `<div class="win abs ${dark ? 'dark' : ''}" style="width:${w}px;height:${h}px;${style}"><div class="bar"><i></i><i></i><i></i><b></b></div><div class="view">${img(shot)}</div></div>`;
};
const monitor = (shot, w, style = '') =>
    `<div class="abs monitor shadow" style="width:${w}px;${style}"><div class="bezel"><div class="screen" style="height:${Math.round(((w - 36) * 10) / 16)}px">${img(shot)}</div></div><div class="neck"></div><div class="foot"></div></div>`;
const laptop = (shot, w, style = '') =>
    `<div class="abs laptop shadow" style="width:${w}px;${style}"><div class="bezel"><div class="screen" style="height:${Math.round(((w - 28) * 10) / 16)}px">${img(shot)}</div></div><div class="base"></div></div>`;
const tablet = (shot, w, style = '') =>
    `<div class="abs tablet bezel shadow" style="width:${w}px;${style}"><div class="screen" style="height:${Math.round(((w - 36) * 1024) / 768)}px">${img(shot)}</div></div>`;
const phone = (shot, w, style = '') =>
    `<div class="abs phone bezel shadow" style="width:${w}px;${style}"><div class="screen" style="height:${Math.round(((w - 22) * 844) / 390)}px"><div class="notch"></div>${img(shot)}</div></div>`;
const plane = (transform, inner, style = '') =>
    `<div class="stage"><div class="p3d" style="left:50%;top:50%;transform:${transform};${style}">${inner}</div></div>`;

const scene = (bg, inner, { grid = false } = {}) =>
    `<!doctype html><style>${CSS}</style><div class="scene ${bg === 'lavender' ? 'light' : ''}" style="background:${BG[bg]}">${grid ? '<div class="grid"></div>' : ''}${inner}</div>`;

/** Images d'en-tête, sauf hdr-blog-2-0 qui montre le back-office de la 2.0 */
export const HEADERS = {
    'hdr-home': scene(
        'night',
        monitor('cap-front-horizon', 1080, 'left:260px;top:90px') +
            laptop('front-home-laptop', 660, 'left:850px;top:640px') +
            tablet('front-home-tablet', 360, 'left:80px;top:540px') +
            phone('front-home-phone', 200, 'left:380px;top:720px'),
        { grid: true }
    ),
    'hdr-features': scene(
        'dusk',
        plane(
            'translate(-50%,-50%) scale(.78) rotateX(18deg) rotateY(-26deg) rotateZ(4deg)',
            browser('cap-admin-menu-en', 1120, { style: 'transform:translate3d(300px,-260px,-260px)' }) +
                browser('admin-pages', 1120, { style: 'transform:translate3d(150px,-130px,-130px)' }) +
                browser('cap-admin-dashboard-en', 1120),
            'width:1120px;height:734px;margin-left:-40px;margin-top:40px'
        )
    ),
    'hdr-pages': scene(
        'lavender',
        plane(
            'translate(-50%,-50%) rotateY(22deg) rotateX(8deg)',
            browser('cap-admin-page-en', 1240),
            'width:1240px;height:809px;margin-left:30px'
        )
    ),
    'hdr-menus': scene(
        'night',
        plane(
            'translate(-50%,-50%) rotateY(-18deg) rotateX(6deg)',
            browser('cap-front-megamenu-en', 1180),
            'width:1180px;height:771px;margin-left:-110px;margin-top:-90px'
        ) + browser('cap-admin-menu-en', 760, { style: 'right:50px;bottom:60px' }),
        { grid: true }
    ),
    'hdr-faq': scene(
        'lavender',
        plane(
            'translate(-50%,-50%) rotateY(16deg) rotateX(5deg)',
            browser('cap-admin-faq-en', 1180),
            'width:1180px;height:771px;margin-left:-120px'
        ) + phone('front-faq-phone', 300, 'right:110px;top:300px;transform:rotate(4deg)')
    ),
    'hdr-languages': scene(
        'dusk',
        browser('front-lang-es', 1000, { style: 'left:420px;top:150px;transform:rotate(7deg)' }) +
            browser('front-lang-en', 1000, { style: 'left:300px;top:300px;transform:rotate(0deg)' }) +
            browser('front-lang-fr', 1000, { style: 'left:170px;top:450px;transform:rotate(-7deg)' })
    ),
    'hdr-media': scene(
        'grid',
        plane(
            'translate(-50%,-50%) scale(.86) rotateX(42deg) rotateZ(-24deg)',
            browser('cap-admin-media-en', 1300),
            'width:1300px;height:847px;margin-top:20px'
        ),
        { grid: true }
    ),
    'hdr-rights': scene(
        'lavender',
        browser('admin-comments', 1080, { style: 'left:60px;top:90px' }) +
            browser('cap-admin-dashboard-en', 1080, { style: 'left:460px;top:420px' })
    ),
    'hdr-api': scene(
        'night',
        plane(
            'translate(-50%,-50%) rotateY(-22deg) rotateX(10deg) rotateZ(-2deg)',
            browser('cap-api-docs', 1260),
            'width:1260px;height:822px;margin-left:-20px'
        ),
        { grid: true }
    ),
    'hdr-docs': scene(
        'dusk',
        tablet('front-docs-tablet', 600, 'left:170px;top:200px;transform:rotate(-6deg)') +
            phone('front-docs-phone', 330, 'left:880px;top:300px;transform:rotate(5deg)')
    ),
    'hdr-blog': scene(
        'lavender',
        browser('front-blog-desktop', 1040, { style: 'left:70px;top:130px' }) +
            browser('front-blog-desktop-dark', 1040, { dark: true, style: 'left:490px;top:430px' })
    ),
    'hdr-blog-2-1': scene(
        'night',
        plane(
            'translate(-50%,-50%) rotateY(28deg) rotateX(6deg)',
            laptop('cap-front-horizon-dark', 1220, 'position:relative'),
            'width:1220px;margin-left:40px;margin-top:-20px'
        ),
        { grid: true }
    ),
    'hdr-blog-db': scene(
        'grid',
        plane(
            'translate(-50%,-50%) scale(.84) rotateX(38deg) rotateZ(22deg)',
            browser('cap-admin-options-en', 1300),
            'width:1300px;height:847px;margin-top:10px'
        ),
        { grid: true }
    ),
    'hdr-blog-1-0': scene(
        'lavender',
        browser('cap-front-base', 1300, { style: 'left:150px;top:180px;transform:rotate(-3deg)' })
    ),
    'hdr-faq-page': scene(
        'dusk',
        phone('front-home-phone-dark', 380, 'left:470px;top:150px;transform:rotate(-10deg);opacity:.9') +
            phone('front-faq-phone', 400, 'left:760px;top:190px;transform:rotate(6deg)')
    ),
    'hdr-about': scene(
        'night',
        monitor('cap-front-horizon-dark', 880, 'left:60px;top:150px') +
            laptop('cap-admin-dashboard-en', 760, 'left:790px;top:520px'),
        { grid: true }
    ),
    'hdr-docs-install': scene('grid', laptop('front-docs-install-desktop', 1300, 'left:150px;top:230px'), {
        grid: true,
    }),
    'hdr-docs-config': scene(
        'lavender',
        laptop('front-docs-config-laptop', 1060, 'left:70px;top:330px') +
            browser('cap-admin-options-en', 780, { style: 'right:60px;top:110px;transform:rotate(3deg)' })
    ),
    'hdr-docs-theme': scene(
        'night',
        plane(
            'translate(-50%,-50%) rotateY(24deg) rotateX(4deg)',
            browser('cap-front-base', 900),
            'width:900px;height:597px;margin-left:-300px;margin-top:-120px'
        ) +
            plane(
                'translate(-50%,-50%) rotateY(-24deg) rotateX(4deg)',
                browser('cap-front-horizon-dark', 900, { dark: true }),
                'width:900px;height:597px;margin-left:300px;margin-top:140px'
            ),
        { grid: true }
    ),
    'hdr-docs-api': scene(
        'dusk',
        plane(
            'translate(-50%,-50%) rotateY(18deg) rotateX(6deg)',
            browser('front-docs-api-desktop-dark', 1120, { dark: true }),
            'width:1120px;height:734px;margin-left:-130px'
        ) + phone('front-docs-api-phone', 300, 'right:120px;top:330px;transform:rotate(-5deg)')
    ),
    'hdr-roadmap': scene(
        'lavender',
        monitor('front-roadmap-desktop', 1020, 'left:110px;top:120px') +
            phone('front-roadmap-phone-dark', 280, 'left:1170px;top:520px;transform:rotate(6deg)')
    ),
    'hdr-contribute': scene(
        'night',
        browser('front-contribute-desktop-dark', 1080, {
            dark: true,
            style: 'left:70px;top:150px;transform:rotate(-2deg)',
        }) + tablet('front-contribute-tablet', 470, 'left:1040px;top:420px;transform:rotate(5deg)'),
        { grid: true }
    ),
    'hdr-blog-2-2': scene(
        'dusk',
        plane(
            'translate(-50%,-50%) scale(.9) rotateX(30deg) rotateZ(-14deg)',
            browser('admin-page-pending', 1300),
            'width:1300px;height:847px;margin-top:20px'
        )
    ),
};

const LOGO = `<svg viewBox="0 0 64 64" width="56" height="56"><rect x="4" y="4" width="56" height="17" rx="3" fill="#c9b8ff"/><rect x="4" y="24" width="26.5" height="17" rx="3" fill="#8f6cff"/><rect x="33.5" y="24" width="26.5" height="17" rx="3" fill="#8f6cff"/><rect x="4" y="44" width="16.6" height="16" rx="3" fill="#6a45ec"/><rect x="23.7" y="44" width="16.6" height="16" rx="3" fill="#6a45ec"/><rect x="43.4" y="44" width="16.6" height="16" rx="3" fill="#5cc8f0"/></svg>`;
/** Fiche produit, une page A4 en anglais */
export const SHEET = `<!doctype html><html lang="en"><style>
@page{size:A4;margin:0}body{margin:0;font-family:system-ui,-apple-system,sans-serif;color:#1d1640}
header{background:linear-gradient(160deg,#241056,#0d0626);color:#fff;padding:48px 56px}
header div{display:flex;align-items:center;gap:16px;font-size:30px;font-weight:800}
header p{margin:18px 0 0;font-size:17px;color:#d9ccff;max-width:520px;line-height:1.5}
main{padding:36px 56px}h2{font-size:18px;color:#6530e0;margin:26px 0 8px}
ul{margin:0;padding-left:18px;line-height:1.7;font-size:14px}img{width:100%;border-radius:10px;margin-top:8px;box-shadow:0 10px 30px rgba(60,30,140,.25)}
footer{position:absolute;bottom:28px;left:56px;right:56px;font-size:12px;color:#6b6290;display:flex;justify-content:space-between}
</style><header><div>${LOGO} Nathéo CMS</div><p>The open-source, multilingual CMS built on Symfony 8, with an administration and a public site running on its API.</p></header>
<main><img src="file://${DEST}hdr-home.jpg">
<h2>Content</h2><ul><li>Pages built from 8 layouts and text, FAQ and list blocks</li><li>Drafts of live pages, preview and page validation</li><li>11 menu types, FAQ, media library, moderated comments</li><li>Visual text editor that saves Markdown</li></ul>
<h2>Multilingual</h2><ul><li>Content and administration in French, English and Spanish</li></ul>
<h2>Technical</h2><ul><li>API v2 with API Platform: JSON-LD / Hydra, OpenAPI, user sessions, administration</li><li>MySQL / MariaDB or PostgreSQL, PHP 8.4, Vue 3 and TypeScript</li><li>Free software under the GNU GPL v3</li></ul></main>
<footer><span>github.com/counteraccro/natheo</span><span>counteraccro.github.io/natheo.doc</span></footer></html>`;
