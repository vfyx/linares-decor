import crypto from 'node:crypto';
import path from 'node:path';
import bcrypt from 'bcryptjs';
import express from 'express';
import type { NextFunction, Request, Response } from 'express';
import session from 'express-session';
import multer from 'multer';
import {
  CATEGORIES,
  MAX_UPLOAD_BYTES,
  ROOT,
  UPLOAD_DIR,
  adminExists,
  deleteUpload,
  escapeHtml,
  formatDateBr,
  getFaviconDataUri,
  getSettings,
  imgUrl,
  loadData,
  logoFull,
  newId,
  nl2br,
  safeJson,
  saveData,
  saveUploadBuffer,
  setting,
  todaySaoPaulo,
  waLink,
  waNumber,
} from './src/store.ts';
import type {
  AdminAccount,
  FlashMessage,
  ProjectItem,
  ServiceItem,
  TestimonialItem,
} from './src/store.ts';

declare module 'express-session' {
  interface SessionData {
    csrf?: string;
    admin?: string;
    tries?: number;
    lastTry?: number;
    flash?: FlashMessage[];
  }
}

const app = express();
app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(ROOT, 'views'));

app.use('/assets', express.static(path.join(ROOT, 'assets')));
app.use('/uploads', express.static(UPLOAD_DIR));

app.use(express.urlencoded({ extended: true }));

const sessionSecret =
  process.env.SESSION_SECRET || crypto.randomBytes(32).toString('hex');

app.use(
  session({
    name: 'linares.sid',
    secret: sessionSecret,
    resave: false,
    saveUninitialized: false,
    cookie: {
      httpOnly: true,
      sameSite: 'lax',
      secure: false,
      maxAge: 7 * 24 * 60 * 60 * 1000,
    },
  }),
);

// Adapt session cookie for HTTPS cross-site preview iframes while keeping HTTP localhost working
app.use((req, _res, next) => {
  if (req.secure) {
    req.session.cookie.secure = true;
    req.session.cookie.sameSite = 'none';
  }
  next();
});

const upload = multer({
  storage: multer.memoryStorage(),
  limits: { fileSize: MAX_UPLOAD_BYTES },
});

function maybeMultipart(req: Request, res: Response, next: NextFunction): void {
  const ct = req.headers['content-type'] || '';
  if (ct.startsWith('multipart/form-data')) {
    upload.any()(req, res, (err) => {
      if (err) {
        if (err instanceof multer.MulterError && err.code === 'LIMIT_FILE_SIZE') {
          flash(req, 'Um arquivo enviado passa de 8 MB.', 'err');
          res.redirect('/admin/');
          return;
        }
        next(err);
        return;
      }
      next();
    });
    return;
  }
  next();
}

function getCsrfToken(req: Request): string {
  if (!req.session.csrf) {
    req.session.csrf = crypto.randomBytes(32).toString('hex');
  }
  return req.session.csrf;
}

function checkCsrf(req: Request, res: Response): boolean {
  const token = getCsrfToken(req);
  const posted = String(req.body?.csrf ?? '');
  const a = Buffer.from(token);
  const b = Buffer.from(posted);
  if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
    res.status(400).send('Sessão expirada. Volte e tente novamente.');
    return false;
  }
  return true;
}

function flash(req: Request, msg: string, type: 'ok' | 'err' = 'ok'): void {
  if (!req.session.flash) req.session.flash = [];
  req.session.flash.push({ type, msg });
}

function postStr(req: Request, key: string): string {
  const v = req.body?.[key];
  if (Array.isArray(v)) return String(v[0] ?? '').trim();
  return String(v ?? '').trim();
}

function postRaw(req: Request, key: string): string {
  const v = req.body?.[key];
  if (Array.isArray(v)) return String(v[0] ?? '');
  return String(v ?? '');
}

function uploadedFiles(req: Request, field: string): Express.Multer.File[] {
  const files = req.files;
  if (!Array.isArray(files)) return [];
  return files.filter((f) => f.fieldname === field || f.fieldname === `${field}[]`);
}

function renderField(
  label: string,
  name: string,
  value: string,
  cls: string,
  type = 'text',
  hint = '',
): string {
  const h = hint
    ? `<span class="block text-xs text-stone mt-1.5">${escapeHtml(hint)}</span>`
    : '';
  if (type === 'textarea') {
    return `<label class="block"><span class="label-mono text-stone">${escapeHtml(label)}</span><textarea name="${escapeHtml(name)}" rows="4" class="${cls}">${escapeHtml(value)}</textarea>${h}</label>`;
  }
  return `<label class="block"><span class="label-mono text-stone">${escapeHtml(label)}</span><input type="${escapeHtml(type)}" name="${escapeHtml(name)}" value="${escapeHtml(value)}" class="${cls}">${h}</label>`;
}

/* ======================= SITE PÚBLICO ======================= */

function handleHome(_req: Request, res: Response): void {
  const s = getSettings();
  const services = loadData<ServiceItem[]>('services', []).slice();
  services.sort((a, b) => (Number(a.order) || 0) - (Number(b.order) || 0));

  const projects = loadData<ProjectItem[]>('projects', []).slice();
  projects.sort((a, b) => String(b.date || '').localeCompare(String(a.date || '')));

  let featured = projects.filter((p) => p.featured && p.images && p.images.length > 0);
  if (featured.length === 0) {
    featured = projects.filter((p) => p.images && p.images.length > 0).slice(0, 3);
  }

  const testimonials = loadData<TestimonialItem[]>('testimonials', []);
  const catCount: Record<string, number> = {};
  for (const p of projects) {
    catCount[p.category] = (catCount[p.category] || 0) + 1;
  }

  const waDefault = setting(
    s,
    'wa_default_message',
    'Olá! Vim pelo site e gostaria de fazer um orçamento.',
  );
  const company = setting(s, 'company', 'Linares Decor');
  const mapQuery = `${setting(s, 'address')}, ${setting(s, 'city')}`;
  const pageTitle = `${company} | ${setting(s, 'tagline')}`;

  const jsProjects = projects.map((p) => ({
    id: p.id,
    title: p.title,
    category: p.category,
    categoryLabel: CATEGORIES[p.category] || 'Outros',
    location: p.location || '',
    description: p.description || '',
    images: (p.images || []).map((src) => imgUrl(src)),
  }));

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'HomeGoodsStore',
    name: company,
    telephone: setting(s, 'phone'),
    address: {
      '@type': 'PostalAddress',
      streetAddress: setting(s, 'address'),
      addressLocality: 'Itanhaém',
      addressRegion: 'SP',
      postalCode: '11740-000',
      addressCountry: 'BR',
    },
    openingHours: 'Mo-Sa 09:00-17:00',
  };

  res.render('index', {
    s,
    setting: (key: string, def = '') => setting(s, key, def),
    services,
    projects,
    featured,
    testimonials,
    cats: CATEGORIES,
    catCount,
    waDefault,
    company,
    mapQuery,
    pageTitle,
    jsProjects,
    jsonLd,
    currentYear: new Date().getFullYear(),
    faviconDataUri: getFaviconDataUri(),
    imgUrl,
    waNumber: waNumber(s),
    waLink: (msg = '') => waLink(s, msg),
    logoFull,
    nl2br,
    safeJson,
  });
}

app.get(['/', '/index.php'], handleHome);

/* ======================= ADMIN LOGIN & LOGOUT ======================= */

function renderLogin(req: Request, res: Response, error = '', userInput = ''): void {
  const setup = !adminExists();
  if (req.session.admin && !setup) {
    res.redirect('/admin/');
    return;
  }
  const s = getSettings();
  const pageTitle = `Painel — ${setting(s, 'company', 'Linares Decor')}`;
  res.render('admin/login', {
    setup,
    error,
    userInput,
    pageTitle,
    csrfToken: getCsrfToken(req),
    setting: (key: string, def = '') => setting(s, key, def),
    faviconDataUri: getFaviconDataUri(),
    imgUrl,
    logoFull,
  });
}

app.get(['/admin/login', '/admin/login.php'], (req, res) => {
  renderLogin(req, res);
});

app.post(['/admin/login', '/admin/login.php'], async (req, res) => {
  if (!checkCsrf(req, res)) return;
  const setup = !adminExists();
  const user = postStr(req, 'user');
  const pass = postRaw(req, 'pass');

  if (setup) {
    const pass2 = postRaw(req, 'pass2');
    if (user.length < 3) {
      renderLogin(req, res, 'O usuário precisa ter pelo menos 3 caracteres.', user);
      return;
    }
    if (pass.length < 8) {
      renderLogin(req, res, 'A senha precisa ter pelo menos 8 caracteres.', user);
      return;
    }
    if (pass !== pass2) {
      renderLogin(req, res, 'As senhas não conferem.', user);
      return;
    }
    const hash = await bcrypt.hash(pass, 10);
    saveData('admin', { user, hash });
    req.session.admin = user;
    req.session.save(() => res.redirect('/admin/'));
    return;
  }

  const tries = req.session.tries ?? 0;
  const lastTry = req.session.lastTry ?? 0;
  if (tries >= 5 && Date.now() - lastTry < 300_000) {
    renderLogin(req, res, 'Muitas tentativas. Aguarde 5 minutos.', user);
    return;
  }

  const account = loadData<AdminAccount>('admin', {});
  const storedUser = String(account.user ?? '');
  const storedHash = String(account.hash ?? '');
  const userBuf = Buffer.from(user);
  const storedBuf = Buffer.from(storedUser);
  const userMatches =
    userBuf.length === storedBuf.length && crypto.timingSafeEqual(userBuf, storedBuf);
  const passMatches = storedHash ? await bcrypt.compare(pass, storedHash) : false;

  if (userMatches && passMatches) {
    req.session.admin = user;
    req.session.tries = 0;
    req.session.lastTry = 0;
    req.session.save(() => res.redirect('/admin/'));
    return;
  }

  req.session.tries = tries + 1;
  req.session.lastTry = Date.now();
  renderLogin(req, res, 'Usuário ou senha incorretos.', user);
});

app.get(['/admin/logout', '/admin/logout.php'], (req, res) => {
  req.session.destroy(() => {
    res.redirect('/admin/login');
  });
});

/* ======================= ADMIN PANEL ======================= */

function requireAdmin(req: Request, res: Response): boolean {
  if (!adminExists() || !req.session.admin) {
    res.redirect('/admin/login');
    return false;
  }
  return true;
}

app.get(['/admin', '/admin/', '/admin/index.php'], (req, res) => {
  if (!requireAdmin(req, res)) return;

  const rawPage = String(req.query.p ?? 'dashboard').replace(/[^a-z_]/g, '');
  const page = rawPage || 'dashboard';
  const queryId = String(req.query.id ?? '');

  const projects = loadData<ProjectItem[]>('projects', []).slice();
  projects.sort((a, b) => String(b.date || '').localeCompare(String(a.date || '')));

  const services = loadData<ServiceItem[]>('services', []).slice();
  services.sort((a, b) => (Number(a.order) || 0) - (Number(b.order) || 0));

  const testimonials = loadData<TestimonialItem[]>('testimonials', []);
  const s = getSettings();
  const flashes = req.session.flash ?? [];
  req.session.flash = [];

  const nav: Record<string, string> = {
    dashboard: 'Visão geral',
    projects: 'Trabalhos',
    services: 'Serviços',
    testimonials: 'Depoimentos',
    settings: 'Informações do site',
    account: 'Acesso',
  };
  const active = page === 'project' ? 'projects' : page;
  const pageTitle = `Painel — ${setting(s, 'company', 'Linares Decor')}`;

  const foundProject = queryId ? projects.find((p) => p.id === queryId) : undefined;
  const currentProject: ProjectItem = foundProject ?? {
    id: '',
    title: '',
    category: 'cortinas',
    location: 'Itanhaém, SP',
    description: '',
    images: [],
    featured: false,
    date: todaySaoPaulo(),
  };

  let currentService: ServiceItem | null = null;
  if (page === 'services' && queryId !== '') {
    const foundSvc = services.find((sv) => sv.id === queryId);
    currentService = foundSvc ?? {
      id: '',
      title: '',
      subtitle: '',
      text: '',
      image: '',
      order: services.length + 1,
    };
  }

  const foundTestimonial = queryId
    ? testimonials.find((t) => t.id === queryId)
    : undefined;
  const currentTestimonial: TestimonialItem = foundTestimonial ?? {
    id: '',
    name: '',
    place: '',
    text: '',
    rating: 5,
  };

  res.render('admin/index', {
    page,
    active,
    nav,
    pageTitle,
    adminUser: req.session.admin,
    csrfToken: getCsrfToken(req),
    flashes,
    projects,
    services,
    testimonials,
    currentProject,
    currentService,
    currentTestimonial,
    cats: CATEGORIES,
    s,
    setting: (key: string, def = '') => setting(s, key, def),
    faviconDataUri: getFaviconDataUri(),
    imgUrl,
    logoFull,
    formatDateBr,
    field: renderField,
  });
});

app.post(['/admin', '/admin/', '/admin/index.php'], maybeMultipart, async (req, res) => {
  if (!requireAdmin(req, res)) return;
  if (!checkCsrf(req, res)) return;

  const action = postStr(req, 'action');
  const errors: string[] = [];

  switch (action) {
    case 'save_project': {
      const list = loadData<ProjectItem[]>('projects', []);
      const id = postStr(req, 'id');
      const idx = id ? list.findIndex((it) => it.id === id) : -1;
      const old: ProjectItem =
        idx !== -1
          ? list[idx]
          : {
              id: newId(),
              title: '',
              category: 'outros',
              location: '',
              description: '',
              images: [],
              featured: false,
              date: todaySaoPaulo(),
            };

      const rawKeep = req.body?.['images_keep[]'] ?? req.body?.images_keep ?? [];
      const keepCandidates = Array.isArray(rawKeep)
        ? rawKeep.map(String)
        : rawKeep
          ? [String(rawKeep)]
          : [];
      const keep = keepCandidates.filter((src) => old.images.includes(src));
      for (const removed of old.images) {
        if (!keep.includes(removed)) deleteUpload(removed);
      }
      for (const file of uploadedFiles(req, 'images')) {
        const saved = saveUploadBuffer(file, errors);
        if (saved) keep.push(saved);
      }

      const category = postStr(req, 'category');
      const dateStr = postStr(req, 'date');
      const item: ProjectItem = {
        id: old.id,
        title: postStr(req, 'title') || 'Sem título',
        category: Object.prototype.hasOwnProperty.call(CATEGORIES, category)
          ? category
          : 'outros',
        location: postStr(req, 'location'),
        description: postStr(req, 'description'),
        images: keep,
        featured: Boolean(req.body?.featured),
        date: /^\d{4}-\d{2}-\d{2}$/.test(dateStr) ? dateStr : todaySaoPaulo(),
      };
      if (idx !== -1) list[idx] = item;
      else list.unshift(item);
      saveData('projects', list);
      errors.forEach((er) => flash(req, er, 'err'));
      flash(req, 'Trabalho salvo.');
      res.redirect(`/admin/?p=project&id=${encodeURIComponent(item.id)}`);
      return;
    }

    case 'delete_project': {
      const list = loadData<ProjectItem[]>('projects', []);
      const idx = list.findIndex((it) => it.id === postStr(req, 'id'));
      if (idx !== -1) {
        for (const src of list[idx].images || []) deleteUpload(src);
        list.splice(idx, 1);
        saveData('projects', list);
        flash(req, 'Trabalho excluído.');
      }
      res.redirect('/admin/?p=projects');
      return;
    }

    case 'toggle_featured': {
      const list = loadData<ProjectItem[]>('projects', []);
      const idx = list.findIndex((it) => it.id === postStr(req, 'id'));
      if (idx !== -1) {
        list[idx].featured = !list[idx].featured;
        saveData('projects', list);
      }
      res.redirect('/admin/?p=projects');
      return;
    }

    case 'save_service': {
      const list = loadData<ServiceItem[]>('services', []);
      const id = postStr(req, 'id');
      const idx = id ? list.findIndex((it) => it.id === id) : -1;
      const old: ServiceItem =
        idx !== -1
          ? list[idx]
          : { id: newId(), title: '', subtitle: '', text: '', image: '', order: list.length + 1 };

      let image = old.image || '';
      if (req.body?.remove_image) {
        deleteUpload(image);
        image = '';
      }
      const files = uploadedFiles(req, 'image');
      if (files.length > 0) {
        const saved = saveUploadBuffer(files[0], errors);
        if (saved) {
          deleteUpload(image);
          image = saved;
        }
      }
      const item: ServiceItem = {
        id: old.id,
        title: postStr(req, 'title') || 'Serviço',
        subtitle: postStr(req, 'subtitle'),
        text: postStr(req, 'text'),
        image,
        order: Number.parseInt(postStr(req, 'order'), 10) || 0,
      };
      if (idx !== -1) list[idx] = item;
      else list.push(item);
      saveData('services', list);
      errors.forEach((er) => flash(req, er, 'err'));
      flash(req, 'Serviço salvo.');
      res.redirect('/admin/?p=services');
      return;
    }

    case 'delete_service': {
      const list = loadData<ServiceItem[]>('services', []);
      const idx = list.findIndex((it) => it.id === postStr(req, 'id'));
      if (idx !== -1) {
        deleteUpload(list[idx].image);
        list.splice(idx, 1);
        saveData('services', list);
        flash(req, 'Serviço excluído.');
      }
      res.redirect('/admin/?p=services');
      return;
    }

    case 'save_testimonial': {
      const list = loadData<TestimonialItem[]>('testimonials', []);
      const id = postStr(req, 'id');
      const idx = id ? list.findIndex((it) => it.id === id) : -1;
      const ratingNum = Number.parseInt(postStr(req, 'rating'), 10) || 5;
      const item: TestimonialItem = {
        id: idx !== -1 ? list[idx].id : newId(),
        name: postStr(req, 'name') || 'Cliente',
        place: postStr(req, 'place'),
        text: postStr(req, 'text'),
        rating: Math.max(1, Math.min(5, ratingNum)),
      };
      if (idx !== -1) list[idx] = item;
      else list.push(item);
      saveData('testimonials', list);
      flash(req, 'Depoimento salvo.');
      res.redirect('/admin/?p=testimonials');
      return;
    }

    case 'delete_testimonial': {
      const list = loadData<TestimonialItem[]>('testimonials', []);
      const idx = list.findIndex((it) => it.id === postStr(req, 'id'));
      if (idx !== -1) {
        list.splice(idx, 1);
        saveData('testimonials', list);
        flash(req, 'Depoimento excluído.');
      }
      res.redirect('/admin/?p=testimonials');
      return;
    }

    case 'save_settings': {
      const s = getSettings();
      const fields = [
        'company',
        'tagline',
        'whatsapp',
        'phone',
        'email',
        'address',
        'city',
        'hours',
        'instagram',
        'facebook',
        'region',
        'hero_title_1',
        'hero_title_2',
        'hero_subtitle',
        'about_title',
        'about_text',
        'about_quote',
        'stat1_value',
        'stat1_label',
        'stat2_value',
        'stat2_label',
        'stat3_value',
        'stat3_label',
        'notice',
        'wa_default_message',
      ];
      for (const f of fields) {
        s[f] = postStr(req, f);
      }
      s.whatsapp = s.whatsapp.replace(/\D/g, '');
      if (s.whatsapp.length <= 11 && s.whatsapp !== '') {
        s.whatsapp = `55${s.whatsapp}`;
      }
      for (const imgField of ['hero_image', 'about_image']) {
        const files = uploadedFiles(req, imgField);
        if (files.length > 0) {
          const saved = saveUploadBuffer(files[0], errors);
          if (saved) {
            deleteUpload(s[imgField]);
            s[imgField] = saved;
          }
        }
      }
      saveData('settings', s);
      errors.forEach((er) => flash(req, er, 'err'));
      flash(req, 'Informações do site atualizadas.');
      res.redirect('/admin/?p=settings');
      return;
    }

    case 'change_password': {
      const account = loadData<AdminAccount>('admin', {});
      const current = postRaw(req, 'current');
      const nextPass = postRaw(req, 'new');
      const nextPass2 = postRaw(req, 'new2');
      const ok = account.hash ? await bcrypt.compare(current, account.hash) : false;

      if (!ok) {
        flash(req, 'Senha atual incorreta.', 'err');
      } else if (nextPass.length < 8) {
        flash(req, 'A nova senha precisa ter pelo menos 8 caracteres.', 'err');
      } else if (nextPass !== nextPass2) {
        flash(req, 'As senhas novas não conferem.', 'err');
      } else {
        account.hash = await bcrypt.hash(nextPass, 10);
        const newUser = postStr(req, 'user');
        if (newUser !== '') {
          account.user = newUser;
          req.session.admin = newUser;
        }
        saveData('admin', account);
        flash(req, 'Acesso atualizado.');
      }
      res.redirect('/admin/?p=account');
      return;
    }

    default:
      res.redirect('/admin/?p=dashboard');
  }
});

const port = Number(process.env.PORT) || 3000;
app.listen(port, '0.0.0.0', () => {
  console.log(`Linares Decor listening on http://0.0.0.0:${port}`);
});
