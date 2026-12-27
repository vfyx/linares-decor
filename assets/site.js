(() => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const waUrl = (msg) => `https://wa.me/${LD.wa}?text=${encodeURIComponent(msg)}`;

  /* Menu mobile */
  const menuBtn = $('#menuBtn'), menu = $('#mobileMenu');
  const header = $('#topo');
  const setMenu = (open) => {
    if (!menu) return;
    if (open) {
      // Ocupa exatamente o espaço visível abaixo do cabeçalho (mesmo com o aviso no topo).
      menu.style.height = `${window.innerHeight - header.getBoundingClientRect().bottom}px`;
    }
    header.classList.toggle('menu-open', open);
    document.body.style.overflow = open ? 'hidden' : '';
    menu.setAttribute('aria-hidden', String(!open));
    menuBtn.setAttribute('aria-expanded', String(open));
    menuBtn.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
  };
  menuBtn?.addEventListener('click', () => setMenu(!header.classList.contains('menu-open')));
  $$('#mobileMenu a').forEach(a => a.addEventListener('click', () => setMenu(false)));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && header.classList.contains('menu-open')) { setMenu(false); menuBtn.focus(); } });
  window.addEventListener('resize', () => { if (window.innerWidth >= 1024 && header.classList.contains('menu-open')) setMenu(false); });

  /* Animação ao rolar */
  const io = new IntersectionObserver(entries => entries.forEach(en => {
    if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
  }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  $$('.reveal').forEach(el => io.observe(el));

  /* Botão flutuante: no celular e no tablet, some onde já há um botão de WhatsApp (topo, contato e rodapé). No computador fica sempre visível (ver CSS). */
  const waFloat = $('#waFloat'), covered = new Set();
  const waIo = new IntersectionObserver(entries => {
    entries.forEach(en => covered[en.isIntersecting ? 'add' : 'delete'](en.target));
    waFloat.classList.toggle('wa-off', covered.size > 0);
  });
  if (waFloat) $$('#inicio, #contato, body > footer').forEach(el => waIo.observe(el));

  /* Galeria: filtro e "Ver mais" */
  const cards = $$('.project-card'), moreBtn = $('#moreBtn');
  const pageSize = Number(moreBtn?.dataset.step) || 9;
  let filter = 'all', limit = pageSize;
  const drawGallery = () => {
    const match = cards.filter(c => filter === 'all' || c.dataset.cat === filter);
    const shown = match.slice(0, limit);
    // Mesma regra do PHP: o primeiro fica grande a partir de 3; no celular, o que sobra ocupa a linha.
    const big = shown.length >= 3, rest = big ? shown.length - 1 : shown.length;
    cards.forEach(c => { c.classList.toggle('is-off', !shown.includes(c)); c.classList.remove('is-big', 'is-wide'); });
    shown.forEach(c => c.classList.add('in'));
    if (big) shown[0].classList.add('is-big');
    if (rest % 2) shown[shown.length - 1].classList.add('is-wide');
    $('#moreBox')?.classList.toggle('hidden', match.length <= limit);
    return shown;
  };
  $$('.filter-btn').forEach(btn => btn.addEventListener('click', () => {
    $$('.filter-btn').forEach(b => {
      b.classList.toggle('is-active', b === btn);
      b.setAttribute('aria-pressed', String(b === btn));
    });
    filter = btn.dataset.filter; limit = pageSize;
    drawGallery();
  }));
  moreBtn?.addEventListener('click', () => {
    const before = limit;
    limit += pageSize;
    drawGallery()[before]?.focus({ preventScroll: true });
  });

  /* Lightbox */
  const lb = $('#lightbox');
  let cur = null, img = 0, lastFocus = null;
  const render = () => {
    const p = cur, total = p.images.length;
    $('#lbImg').src = p.images[img];
    $('#lbImg').alt = `${p.title} — foto ${img + 1}`;
    $('#lbCount').textContent = total > 1 ? `${img + 1} de ${total}` : '';
    $('#lbPrev').classList.toggle('hidden', total < 2);
    $('#lbNext').classList.toggle('hidden', total < 2);
    $$('#lbThumbs button').forEach((b, k) => b.classList.toggle('ring-2', k === img));
  };
  const open = (id) => {
    cur = LD.projects.find(p => p.id === id);
    if (!cur || !cur.images.length) return;
    img = 0; lastFocus = document.activeElement;
    $('#lbTitle').textContent = cur.title;
    $('#lbCat').textContent = cur.categoryLabel;
    $('#lbLoc').textContent = cur.location ? ` · ${cur.location}` : '';
    $('#lbDesc').textContent = cur.description;
    $('#lbWa').href = waUrl(`Olá! Vi o trabalho "${cur.title}" no site da ${LD.company} e quero um orçamento parecido.`);
    const thumbs = $('#lbThumbs'); thumbs.innerHTML = '';
    if (cur.images.length > 1) cur.images.forEach((src, k) => {
      const b = document.createElement('button');
      b.className = 'aspect-square overflow-hidden ring-clay';
      b.setAttribute('aria-label', `Foto ${k + 1}`);
      const t = document.createElement('img'); t.src = src; t.alt = ''; t.className = 'size-full object-cover';
      b.append(t); b.addEventListener('click', () => { img = k; render(); });
      thumbs.append(b);
    });
    render();
    lb.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    history.pushState({ foto: true }, ''); // o Voltar do celular fecha a foto em vez de sair do site
    $('#lbClose').focus();
  };
  const hide = () => {
    if (lb.classList.contains('hidden')) return;
    lb.classList.add('hidden'); document.body.style.overflow = ''; lastFocus?.focus({ preventScroll: true });
  };
  const close = () => { hide(); if (history.state?.foto) history.back(); };
  window.addEventListener('popstate', hide);
  const step = (d) => { if (!cur) return; img = (img + d + cur.images.length) % cur.images.length; render(); };

  document.addEventListener('click', e => {
    const t = e.target.closest('[data-open]');
    if (t) open(t.dataset.open);
  });
  $('#lbClose').addEventListener('click', close);
  $('#lbPrev').addEventListener('click', () => step(-1));
  $('#lbNext').addEventListener('click', () => step(1));
  lb.addEventListener('click', e => { if (e.target === lb || e.target.id === 'lbStage') close(); });
  document.addEventListener('keydown', e => {
    if (lb.classList.contains('hidden')) return;
    if (e.key === 'Escape') close();
    if (e.key === 'Tab') { // mantém o foco dentro da foto ampliada
      const f = $$('button, a', lb).filter(el => el.offsetParent !== null);
      const first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
    if (e.key === 'ArrowLeft') step(-1);
    if (e.key === 'ArrowRight') step(1);
  });
  let tx = 0;
  lb.addEventListener('touchstart', e => { tx = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', e => { const dx = e.changedTouches[0].clientX - tx; if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1); });

  /* Comparador antes/depois */
  $$('.ba').forEach(box => {
    const range = $('input[type=range]', box);
    const set = () => box.style.setProperty('--pos', range.value + '%');
    range.addEventListener('input', set); set();
  });

  /* Formulário de orçamento → WhatsApp */
  $('#quoteForm')?.addEventListener('submit', e => {
    e.preventDefault();
    const f = new FormData(e.target);
    const servicos = f.getAll('servico');
    const lines = [`Olá, ${LD.company}! Vim pelo site e gostaria de um orçamento.`, ''];
    lines.push(`*Nome:* ${f.get('nome')}`);
    if (f.get('local')) lines.push(`*Local:* ${f.get('local')}`);
    if (servicos.length) lines.push(`*Serviço(s):* ${servicos.join(', ')}`);
    if (f.get('msg')) lines.push(`*Detalhes:* ${f.get('msg')}`);
    window.open(waUrl(lines.join('\n')), '_blank', 'noopener');
  });
})();
