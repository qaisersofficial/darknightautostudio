// Makes the logo pictures and icons from the studio's logo file.
//
//   node scripts/make-brand.mjs
//
// Needs `sharp`, which is NOT a project dependency (see scripts/optimise-media.mjs).
// Environment: MEDIA_TOOLS (default Q:/tools/media) and LOGO_SOURCE (the original,
// default Q:/tools/logo/source-logo.png). The original stays out of git.
//
// The original is a 300 px wide picture with a soft transparent edge, so every
// size here is enlarged from it and is only as sharp as it allows. Replace the
// source with a vector (SVG) or a file at least 1500 px wide, run this again and
// commit the result.
//
// Output (committed):
//   public/images/brand/logo-<width>.{avif,webp,png}   the whole logo on transparent
//   public/images/brand/logo-plate-440.webp            the logo on a dark plate, for light backgrounds (admin)
//   public/images/brand/shield-<size>.png              the shield only, on a dark tile
//   public/favicon.ico, favicon-16.png, favicon-32.png, apple-touch-icon.png,
//   public/android-chrome-192x192.png, android-chrome-512x512.png, maskable-512x512.png
//   public/images/manifest.json  (the "images/brand/logo" entry is added, the rest is kept)
import { createRequire } from 'node:module';
import { mkdirSync, writeFileSync, readFileSync, statSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const tools = process.env.MEDIA_TOOLS ?? 'Q:/tools/media';
const source = process.env.LOGO_SOURCE ?? 'Q:/tools/logo/source-logo.png';
const sharp = createRequire(join(tools, 'package.json'))('sharp');

const brand = join(root, 'public/images/brand');
const pub = join(root, 'public');
mkdirSync(brand, { recursive: true });

const INK = '#0d141a';
const sizes = {};
const note = (file) => { sizes[file.replace(root, '').replace(/\\/g, '/')] = statSync(file).size; };

// 1. Clean: the original's opacity tops out at 253 of 255, so make solid parts solid.
const meta = await sharp(source).metadata();
const raw = await sharp(source).ensureAlpha().raw().toBuffer({ resolveWithObject: true });
const { data, info } = raw;
let [x0, y0, x1, y1] = [info.width, info.height, 0, 0];
for (let i = 0; i < info.width * info.height; i++) {
    const a = data[i * 4 + 3];
    data[i * 4 + 3] = a === 0 ? 0 : Math.min(255, Math.round((a * 255) / 252));
    if (a > 12) {
        const x = i % info.width, y = Math.floor(i / info.width);
        x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y);
    }
}
const pad = 2;
const crop = { left: Math.max(0, x0 - pad), top: Math.max(0, y0 - pad) };
crop.width = Math.min(info.width, x1 + pad + 1) - crop.left;
crop.height = Math.min(info.height, y1 + pad + 1) - crop.top;
const clean = sharp(data, { raw: info }).extract(crop);
const cleanPng = await clean.png().toBuffer();

// 2. Enlarge twice over (the original is small), then a light sharpen.
const widths = [180, 360, 534];
const scale = (w) => sharp(cleanPng).resize({ width: w, kernel: 'lanczos3' }).sharpen({ sigma: 0.7, m1: 0.6, m2: 1.2 });
const full = widths.at(-1);
const height = Math.round((full * crop.height) / crop.width);
await sharp(cleanPng).resize({ width: full * 2, kernel: 'lanczos3' }).png().toFile(join(dirname(source), 'logo-clean-enlarged.png'));

for (const w of widths) {
    const base = join(brand, `logo-${w}`);
    await scale(w).avif({ quality: 62, effort: 7 }).toFile(`${base}.avif`);
    await scale(w).webp({ quality: 86, alphaQuality: 90, effort: 6 }).toFile(`${base}.webp`);
    await scale(w).png({ compressionLevel: 9, palette: true, quality: 90, effort: 10 }).toFile(`${base}.png`);
    for (const ext of ['avif', 'webp', 'png']) note(`${base}.${ext}`);
}

// 3. The logo on a dark plate with round corners, for light backgrounds, where the
//    logo's soft black shadow would look dirty and its small print would vanish.
{
    const w = 440, margin = 26, inner = w - margin * 2;
    const logo = await scale(inner).toBuffer();
    const innerH = (await sharp(logo).metadata()).height;
    const h = innerH + margin * 2;
    const plate = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}"><rect width="${w}" height="${h}" rx="30" fill="${INK}"/></svg>`);
    const out = join(brand, 'logo-plate-440.webp');
    await sharp(plate).composite([{ input: logo, left: margin, top: margin }]).webp({ quality: 88, effort: 6 }).toFile(out);
    note(out);
    sizes.plate = { width: w, height: h };
}

// 4. The shield alone: the gold roof, the car and the lights, centred on a dark tile.
//    The wordmark band and the tools are left out; they turn to mush at 16 px.
const sx = 89 - crop.left, sy = 4 - crop.top, sw = 122, sh = 84;
// Fade the bottom and the sides into nothing, so the cut doesn't show.
const fade = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${sw}" height="${sh}"><defs>
<linearGradient id="v" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="0.55" stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
</defs><rect width="100%" height="100%" fill="url(#v)"/></svg>`);
const shield = await sharp(await sharp(cleanPng).extract({ left: sx, top: sy, width: sw, height: sh }).toBuffer())
    .composite([{ input: fade, blend: 'dest-in' }]).png().toBuffer();

async function tile(size, { round = 0.2, art = 0.8, bg = INK } = {}) {
    const artW = Math.round(size * art);
    const art1 = await sharp(shield).resize({ width: artW, kernel: 'lanczos3' }).sharpen({ sigma: size < 64 ? 0.6 : 0.8 }).toBuffer();
    const artH = (await sharp(art1).metadata()).height;
    const r = Math.round(size * round);
    const base = Buffer.from(`<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}"><rect width="${size}" height="${size}" rx="${r}" fill="${bg}"/></svg>`);
    return sharp(base).composite([{ input: art1, left: Math.round((size - artW) / 2), top: Math.round((size - artH) / 2) }]).png({ compressionLevel: 9, palette: true, quality: 92, effort: 10 }).toBuffer();
}

const write = async (file, buffer) => { writeFileSync(file, buffer); note(file); };
await write(join(pub, 'favicon-16.png'), await tile(16, { round: 0.18, art: 0.96 }));
await write(join(pub, 'favicon-32.png'), await tile(32, { round: 0.18, art: 0.94 }));
const png48 = await tile(48, { round: 0.18, art: 0.94 });
await write(join(pub, 'apple-touch-icon.png'), await tile(180, { round: 0, art: 0.74 })); // iOS rounds it itself
await write(join(pub, 'android-chrome-192x192.png'), await tile(192, { round: 0.2, art: 0.8 }));
await write(join(pub, 'android-chrome-512x512.png'), await tile(512, { round: 0.2, art: 0.8 }));
await write(join(pub, 'maskable-512x512.png'), await tile(512, { round: 0, art: 0.56 })); // inside the 80% safe circle
await write(join(brand, 'shield-256.png'), await tile(256, { round: 0.2, art: 0.84 }));

// favicon.ico: three PNG pictures in one file (16, 32, 48).
{
    const pics = [await tile(16, { round: 0.18, art: 0.96 }), await tile(32, { round: 0.18, art: 0.94 }), png48];
    const dims = [16, 32, 48];
    const header = Buffer.alloc(6 + 16 * pics.length);
    header.writeUInt16LE(0, 0); header.writeUInt16LE(1, 2); header.writeUInt16LE(pics.length, 4);
    let offset = header.length;
    pics.forEach((pic, i) => {
        const e = 6 + 16 * i;
        header.writeUInt8(dims[i], e); header.writeUInt8(dims[i], e + 1);
        header.writeUInt8(0, e + 2); header.writeUInt8(0, e + 3);
        header.writeUInt16LE(1, e + 4); header.writeUInt16LE(32, e + 6);
        header.writeUInt32LE(pics[i].length, e + 8); header.writeUInt32LE(offset, e + 12);
        offset += pics[i].length;
    });
    await write(join(pub, 'favicon.ico'), Buffer.concat([header, ...pics]));
}

// 5. Tell App\Support\Photo about the logo (png is its fallback, as the files have an alpha channel).
const manifestFile = join(pub, 'images/manifest.json');
const manifest = existsSync(manifestFile) ? JSON.parse(readFileSync(manifestFile, 'utf8')) : {};
manifest['images/brand/logo'] = { width: full, height, widths, fallback: 'png' };
writeFileSync(manifestFile, JSON.stringify(manifest, null, 2) + '\n');

console.log(`source ${meta.width}x${meta.height}, cropped to ${crop.width}x${crop.height}; logo ${full}x${height}`);
let total = 0;
for (const [file, size] of Object.entries(sizes)) {
    if (typeof size !== 'number') continue;
    total += size;
    console.log(String(Math.round((size / 1024) * 10) / 10).padStart(7), 'KB', file);
}
console.log(String(Math.round(total / 1024)).padStart(7), 'KB total');
