// Makes the website's pictures and videos from the studio's originals.
//
//   node scripts/optimise-media.mjs
//
// Needs `sharp` and `ffmpeg-static`, which are NOT project dependencies (they
// are big and only needed here). Install them once, anywhere outside the repo:
//   mkdir Q:\tools\media; cd Q:\tools\media; npm init -y; npm i sharp ffmpeg-static
// Environment: MEDIA_TOOLS (that folder, default Q:/tools/media) and
// MEDIA_SOURCES (the originals, default Q:/tools/ig). The originals stay out of git.
//
// Output (committed): public/images/work/<name>-<width>.{avif,webp,jpg},
// public/images/manifest.json (sizes, read by App\Support\Photo) and
// public/video/work/<name>.mp4 (silent, 480x854, at most 20 seconds).
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, readFileSync, statSync, rmSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const tools = process.env.MEDIA_TOOLS ?? 'Q:/tools/media';
const sources = process.env.MEDIA_SOURCES ?? 'Q:/tools/ig';
const require = createRequire(join(tools, 'package.json'));
const sharp = require('sharp');
const ffmpeg = require('ffmpeg-static');

const images = join(root, 'public/images/work');
const videos = join(root, 'public/video/work');
const scratch = join(sources, 'scratch');
for (const dir of [images, videos, scratch]) mkdirSync(dir, { recursive: true });

// Stills. `from` is a video and a second to take a frame at, or an image file.
// `crop` is [aspect width, aspect height] for a centred crop, with `y` (0 to 1)
// moving it up or down. `widths` are the sizes to make.
const stills = [
    { name: 'hero-garage', from: ['Dbk', 5], crop: [1, 1], y: 0.45, widths: [480, 720] },
    { name: 'interior-white-suv', from: ['Dah0', 1], crop: [4, 3], y: 0.55, widths: [480, 720] },
    { name: 'foam-wash-pickup', from: ['Dbo', 12], crop: [4, 3], y: 0.6, widths: [480, 720] },
    { name: 'pressure-rinse-pickup', from: ['Dbo', 5], crop: [4, 3], y: 0.55, widths: [480, 720] },
    { name: 'headlight-work', from: ['Dal9', 8], crop: [4, 3], y: 0.55, widths: [480, 720] },
    // Poster pictures for the videos: the cover pictures Instagram made, whole.
    { name: 'poster-interior-white-suv', file: 'raw/Dah0s5GRCg4.jpg', widths: [360, 540] },
    { name: 'poster-headlight-restoration', file: 'raw/Dal9ozntOMk.jpg', widths: [360, 540] },
    { name: 'poster-interior-white-sedan', file: 'raw/DbbvxKeNK8w.jpg', widths: [360, 540] },
    { name: 'poster-yellow-sports-car', file: 'raw/DbkKQhdgOC5.jpg', widths: [360, 540] },
    { name: 'poster-foam-wash-pickup', file: 'raw/DboS9JWt49j.jpg', widths: [360, 540] },
];

const clips = [
    { name: 'interior-white-suv', code: 'Dah0s5GRCg4' },
    { name: 'headlight-restoration', code: 'Dal9ozntOMk' },
    { name: 'interior-white-sedan', code: 'DbbvxKeNK8w' },
    { name: 'yellow-sports-car', code: 'DbkKQhdgOC5' },
    { name: 'foam-wash-pickup', code: 'DboS9JWt49j' },
];

const manifest = {};
const sizes = {};

for (const still of stills) {
    let input = still.file ? join(sources, still.file) : join(scratch, `${still.name}.png`);

    if (!still.file) {
        const [prefix, second] = still.from;
        const code = clips.find((clip) => clip.code.startsWith(prefix)).code;
        execFileSync(ffmpeg, ['-loglevel', 'error', '-y', '-ss', String(second), '-i', join(sources, `raw/${code}.mp4`), '-frames:v', '1', input]);
    }

    const meta = await sharp(input).metadata();
    let pipeline = sharp(input).rotate();
    let width = meta.width;
    let height = meta.height;

    if (still.crop) {
        const [aw, ah] = still.crop;
        height = Math.min(meta.height, Math.round((meta.width * ah) / aw));
        width = Math.min(meta.width, Math.round((height * aw) / ah));
        const top = Math.round((meta.height - height) * still.y);
        const left = Math.round((meta.width - width) / 2);
        pipeline = sharp(await pipeline.extract({ left, top, width, height }).toBuffer());
    }

    const widths = still.widths.filter((w) => w <= width);
    const entry = { width: widths.at(-1), height: Math.round((widths.at(-1) * height) / width), widths };

    for (const w of widths) {
        const resized = pipeline.clone().resize({ width: w, withoutEnlargement: true });
        const base = join(images, `${still.name}-${w}`);
        await resized.clone().avif({ quality: 48, effort: 5 }).toFile(`${base}.avif`);
        await resized.clone().webp({ quality: 72, effort: 5 }).toFile(`${base}.webp`);
        await resized.clone().jpeg({ quality: 76, mozjpeg: true }).toFile(`${base}.jpg`);
        for (const ext of ['avif', 'webp', 'jpg']) sizes[`${still.name}-${w}.${ext}`] = statSync(`${base}.${ext}`).size;
    }

    manifest[`images/work/${still.name}`] = entry;
}

for (const clip of clips) {
    const out = join(videos, `${clip.name}.mp4`);
    // Silent: the music in the originals belongs to Instagram, not to the studio.
    execFileSync(ffmpeg, ['-loglevel', 'error', '-y', '-i', join(sources, `raw/${clip.code}.mp4`), '-t', '20', '-an',
        '-vf', 'scale=480:854:flags=lanczos', '-c:v', 'libx264', '-profile:v', 'main', '-preset', 'slow', '-crf', '34',
        '-pix_fmt', 'yuv420p', '-movflags', '+faststart', out]);
    sizes[`${clip.name}.mp4`] = statSync(out).size;
}

// The logo's entries are made by scripts/make-brand.mjs; keep them.
const manifestFile = join(root, 'public/images/manifest.json');
if (existsSync(manifestFile)) {
    for (const [key, value] of Object.entries(JSON.parse(readFileSync(manifestFile, 'utf8')))) {
        if (key.startsWith('images/brand/')) manifest[key] = value;
    }
}
writeFileSync(manifestFile, JSON.stringify(manifest, null, 2) + '\n');
rmSync(scratch, { recursive: true, force: true });

let total = 0;
for (const [file, size] of Object.entries(sizes)) {
    total += size;
    console.log(String(Math.round(size / 1024)).padStart(6), 'KB', file);
}
console.log(String(Math.round(total / 1024)).padStart(6), 'KB total');
