import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

export const ROOT = path.resolve(__dirname, '..');
export const DATA_DIR = path.join(ROOT, 'data');
export const SEED_DIR = path.join(ROOT, 'seed');
export const UPLOAD_DIR = path.join(ROOT, 'uploads');
export const UPLOAD_URL = 'uploads';
export const MAX_UPLOAD_BYTES = 8 * 1024 * 1024;

export interface Settings {
  company: string;
  tagline: string;
  whatsapp: string;
  phone: string;
  email: string;
  address: string;
  city: string;
  hours: string;
  instagram: string;
  facebook: string;
  region: string;
  hero_title_1: string;
  hero_title_2: string;
  hero_subtitle: string;
  hero_image: string;
  about_title: string;
  about_text: string;
  about_quote: string;
  about_image: string;
  stat1_value: string;
  stat1_label: string;
  stat2_value: string;
  stat2_label: string;
  stat3_value: string;
  stat3_label: string;
  notice: string;
  wa_default_message: string;
  [key: string]: string;
}

export interface ServiceItem {
  id: string;
  title: string;
  subtitle: string;
  text: string;
  image: string;
  order: number;
}

export interface ProjectItem {
  id: string;
  title: string;
  category: string;
  location: string;
  description: string;
  images: string[];
  featured: boolean;
  date: string;
}

export interface TestimonialItem {
  id: string;
  name: string;
  place: string;
  text: string;
  rating: number;
}

export interface AdminAccount {
  user?: string;
  hash?: string;
}

export interface FlashMessage {
  type: 'ok' | 'err';
  msg: string;
}

export const CATEGORIES: Record<string, string> = {
  cortinas: 'Cortinas',
  persianas: 'Persianas',
  toldos: 'Toldos',
  tapecaria: 'Tapeçaria',
  outros: 'Outros',
};

function safeName(name: string): string {
  return name.replace(/[^a-z0-9_-]/gi, '');
}

function dataPath(name: string): string {
  return path.join(DATA_DIR, `${safeName(name)}.json`);
}

export function loadData<T>(name: string, fallback: T): T {
  const file = dataPath(name);
  if (!fs.existsSync(file)) {
    const seedFile = path.join(SEED_DIR, `${safeName(name)}.json`);
    if (!fs.existsSync(seedFile)) return fallback;
    try {
      const parsed = JSON.parse(fs.readFileSync(seedFile, 'utf-8')) as T;
      saveData(name, parsed);
      return parsed;
    } catch {
      return fallback;
    }
  }
  try {
    return JSON.parse(fs.readFileSync(file, 'utf-8')) as T;
  } catch {
    return fallback;
  }
}

export function saveData(name: string, data: unknown): void {
  if (!fs.existsSync(DATA_DIR)) {
    fs.mkdirSync(DATA_DIR, { recursive: true });
  }
  const file = dataPath(name);
  const tmp = `${file}.tmp`;
  fs.writeFileSync(tmp, JSON.stringify(data, null, 2), 'utf-8');
  fs.renameSync(tmp, file);
}

export function getSettings(): Settings {
  return loadData<Settings>('settings', {
    company: 'Linares Decor',
    tagline: '',
    whatsapp: '5513997455425',
    phone: '',
    email: '',
    address: '',
    city: '',
    hours: '',
    instagram: '',
    facebook: '',
    region: '',
    hero_title_1: 'LINARES',
    hero_title_2: 'DECOR',
    hero_subtitle: '',
    hero_image: '',
    about_title: '',
    about_text: '',
    about_quote: '',
    about_image: '',
    stat1_value: '',
    stat1_label: '',
    stat2_value: '',
    stat2_label: '',
    stat3_value: '',
    stat3_label: '',
    notice: '',
    wa_default_message: 'Olá! Vim pelo site e gostaria de fazer um orçamento.',
  });
}

export function setting(s: Settings, key: string, defaultVal = ''): string {
  const v = s[key];
  return v !== undefined && v !== null ? String(v) : defaultVal;
}

export function newId(): string {
  return crypto.randomBytes(6).toString('hex');
}

export function escapeHtml(v: unknown): string {
  return String(v ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export function nl2br(v: unknown): string {
  return escapeHtml(v).replace(/\r?\n/g, '<br>');
}

export function safeJson(value: unknown): string {
  return JSON.stringify(value)
    .replace(/</g, '\\u003c')
    .replace(/>/g, '\\u003e')
    .replace(/&/g, '\\u0026');
}

export function imgUrl(src?: string): string {
  const s = String(src ?? '');
  if (!s) return '';
  if (/^https?:\/\//i.test(s)) return s;
  return '/' + s.replace(/^\/+/, '');
}

export function waNumber(s: Settings): string {
  return setting(s, 'whatsapp', '5513997455425').replace(/\D/g, '');
}

export function waLink(s: Settings, message = ''): string {
  const base = `https://wa.me/${waNumber(s)}`;
  if (!message) return base;
  return `${base}?text=${encodeURIComponent(message)}`;
}

export function logoMark(cls = 'size-10', accent = '#b8794f'): string {
  return `<svg class="${cls}" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <path d="M5 6.5h38v8a4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0z" fill="${accent}"/>
  <path d="M8.5 22.5h31v20h-31z" stroke="currentColor" stroke-width="2.2"/>
  <path d="M8.5 22.5h12.5c-.6 6.4-3.3 10.4-7.6 12.2 1.6 2.3 2.4 4.9 2.4 7.8H8.5z" fill="currentColor"/>
  <path d="M25.5 27.5h11M25.5 31.5h11M25.5 35.5h11M25.5 39.5h11" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
</svg>`;
}

export function logoFull(company: string, size: 'sm' | 'lg' = 'sm'): string {
  const big = size === 'lg';
  const mark = logoMark(big ? 'size-14 shrink-0' : 'size-10 shrink-0');
  const upper = escapeHtml(company.toUpperCase());
  const spaceIdx = upper.indexOf(' ');
  const first = spaceIdx === -1 ? upper : upper.slice(0, spaceIdx);
  const rest = spaceIdx === -1 ? '' : upper.slice(spaceIdx + 1);
  const nameCls = big ? 'text-3xl xl:text-4xl' : 'text-[17px]';
  const subCls = big ? 'text-[12px] tracking-[0.5em] mt-2' : 'text-[9px] tracking-[0.42em] mt-1';
  return `<span class="inline-flex items-center gap-3">
  ${mark}
  <span class="leading-none">
    <span class="block font-display font-extrabold tracking-[0.06em] ${nameCls}">${first}</span>
    <span class="block font-mono uppercase text-clay ${subCls}">${rest}</span>
  </span>
</span>`;
}

let cachedFavicon: string | null = null;
export function getFaviconDataUri(): string {
  if (cachedFavicon !== null) return cachedFavicon;
  const favPath = path.join(ROOT, 'assets', 'favicon.svg');
  try {
    const svg = fs.readFileSync(favPath, 'utf-8');
    cachedFavicon = `data:image/svg+xml,${encodeURIComponent(svg)}`;
  } catch {
    cachedFavicon = '';
  }
  return cachedFavicon;
}

export function adminExists(): boolean {
  const a = loadData<AdminAccount>('admin', {});
  return Boolean(a.user && a.hash);
}

export function todaySaoPaulo(): string {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Sao_Paulo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(new Date());
  const y = parts.find((p) => p.type === 'year')?.value ?? '2025';
  const m = parts.find((p) => p.type === 'month')?.value ?? '01';
  const d = parts.find((p) => p.type === 'day')?.value ?? '01';
  return `${y}-${m}-${d}`;
}

export function formatDateBr(isoDate?: string): string {
  const raw = String(isoDate ?? '');
  const m = raw.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (m) return `${m[3]}/${m[2]}/${m[1]}`;
  const d = new Date();
  return new Intl.DateTimeFormat('pt-BR', { timeZone: 'America/Sao_Paulo' }).format(d);
}

function detectImageExt(buf: Buffer): 'jpg' | 'png' | 'webp' | null {
  if (buf.length < 12) return null;
  // JPEG: FF D8 FF
  if (buf[0] === 0xff && buf[1] === 0xd8 && buf[2] === 0xff) return 'jpg';
  // PNG: 89 50 4E 47 0D 0A 1A 0A
  if (
    buf[0] === 0x89 &&
    buf[1] === 0x50 &&
    buf[2] === 0x4e &&
    buf[3] === 0x47 &&
    buf[4] === 0x0d &&
    buf[5] === 0x0a &&
    buf[6] === 0x1a &&
    buf[7] === 0x0a
  ) {
    return 'png';
  }
  // WEBP: RIFF....WEBP
  if (buf.toString('ascii', 0, 4) === 'RIFF' && buf.toString('ascii', 8, 12) === 'WEBP') {
    return 'webp';
  }
  return null;
}

export function saveUploadBuffer(
  file: { originalname: string; size: number; buffer: Buffer },
  errors: string[],
): string | null {
  if (!file || !file.buffer || file.size === 0) return null;
  if (file.size > MAX_UPLOAD_BYTES) {
    errors.push(`"${file.originalname}" passa de 8 MB.`);
    return null;
  }
  const ext = detectImageExt(file.buffer);
  if (!ext) {
    errors.push(`"${file.originalname}" não é uma imagem JPG, PNG ou WEBP.`);
    return null;
  }
  if (!fs.existsSync(UPLOAD_DIR)) {
    fs.mkdirSync(UPLOAD_DIR, { recursive: true });
  }
  const dateStamp = todaySaoPaulo().replace(/-/g, '');
  const filename = `${dateStamp}-${crypto.randomBytes(8).toString('hex')}.${ext}`;
  fs.writeFileSync(path.join(UPLOAD_DIR, filename), file.buffer);
  return `${UPLOAD_URL}/${filename}`;
}

export function deleteUpload(src?: string): void {
  const s = String(src ?? '');
  if (!s.startsWith(`${UPLOAD_URL}/`)) return;
  const full = path.join(UPLOAD_DIR, path.basename(s));
  if (fs.existsSync(full)) {
    try {
      fs.unlinkSync(full);
    } catch {
      // ignore
    }
  }
}
