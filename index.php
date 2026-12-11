<?php
require __DIR__ . '/includes/bootstrap.php';

$s = settings();
$services = load_data('services');
usort($services, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$projects = load_data('projects');
usort($projects, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
$featured = array_values(array_filter($projects, fn($p) => !empty($p['featured']) && !empty($p['images'])));
if (!$featured) $featured = array_slice(array_values(array_filter($projects, fn($p) => !empty($p['images']))), 0, 3);
$beforeAfter = array_values(array_filter($projects, fn($p) => !empty($p['before']) && !empty($p['images'])));
$testimonials = load_data('testimonials');
$cats = categories();
$catCount = [];
foreach ($projects as $p) $catCount[$p['category']] = ($catCount[$p['category']] ?? 0) + 1;

$waDefault = setting('wa_default_message', 'Olá! Vim pelo site e gostaria de fazer um orçamento.');
$company = setting('company', 'Linares Decor');
$mapQuery = setting('address') . ', ' . setting('city');
$pageTitle = $company . ' | ' . setting('tagline');

/** Texto em caixa alta digitado no painel vira "Primeira maiúscula", que combina com a fonte serifada. */
function soft_case(string $t): string
{
    return ($t !== '' && $t === mb_strtoupper($t)) ? mb_convert_case(mb_strtolower($t), MB_CASE_TITLE) : $t;
}

/** Ícone de traço fino para cada tipo de serviço, escolhido pelo título. */
function service_icon(string $title): string
{
    $t = mb_strtolower($title);
    $paths = match (true) {
        str_contains($t, 'manuten') || str_contains($t, 'conserto') =>
            '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        str_contains($t, 'persiana') =>
            '<path d="M3 3.5h18"/><path d="M4.5 7h15M4.5 10.5h15M4.5 14h15M4.5 17.5h15"/><path d="M18 3.5v14"/><circle cx="18" cy="19.6" r="1.1"/>',
        str_contains($t, 'toldo') =>
            '<path d="M2.5 4h19"/><path d="M3 4l2 7h14l2-7"/><path d="M5 11q1.75 2.6 3.5 0q1.75 2.6 3.5 0q1.75 2.6 3.5 0q1.75 2.6 3.5 0"/><path d="M8 4l1 7M16 4l-1 7M12 4v7"/>',
        default =>
            '<path d="M2 3.5h20"/><path d="M4 3.5v17h3.5C8 14 9.5 8 11 3.5"/><path d="M20 3.5v17h-3.5C16 14 14.5 8 13 3.5"/><path d="M6 7v10M18 7v10"/>',
    };
    return '<svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}

// Alterna fundo claro/escuro nas seções opcionais do fim da página.
$dark = false; // "Como funciona" é clara
$flip = function () use (&$dark): bool { $dark = !$dark; return $dark; };

// Dados enviados ao JavaScript (galeria, filtros, lightbox).
$jsProjects = array_map(fn($p) => [
    'id' => $p['id'],
    'title' => $p['title'],
    'category' => $p['category'],
    'categoryLabel' => $cats[$p['category']] ?? 'Outros',
    'location' => $p['location'] ?? '',
    'description' => $p['description'] ?? '',
    'images' => array_map('img_url', $p['images'] ?? []),
], $projects);

$waIcon = '<svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.3-1.7A11.8 11.8 0 0 0 24 12a11.7 11.7 0 0 0-3.6-8.4z"/></svg>';
$h2 = 'font-display font-light text-4xl sm:text-5xl lg:text-[3.6rem] leading-[1.04]';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($company) ?> em <?= e(setting('city')) ?>: <?= e(setting('tagline')) ?>. Orçamento pelo WhatsApp <?= e(setting('phone')) ?>.">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e(setting('hero_subtitle')) ?>">
<?php if (setting('hero_image')): ?><meta property="og:image" content="<?= e(img_url(setting('hero_image'))) ?>"><?php endif; ?>
<script>
  // Abertura de cortina: só na primeira visita da sessão e só para quem não pediu menos movimento.
  try {
    if (!sessionStorage.getItem('ldCurtain') && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      document.documentElement.classList.add('curtain');
      sessionStorage.setItem('ldCurtain', '1');
    }
  } catch (e) {}
</script>
<?php include __DIR__ . '/includes/head.php'; ?>
<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'HomeGoodsStore',
    'name' => $company,
    'telephone' => setting('phone'),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => setting('address'), 'addressLocality' => 'Itanhaém', 'addressRegion' => 'SP', 'postalCode' => '11740-000', 'addressCountry' => 'BR'],
    'openingHours' => 'Mo-Sa 09:00-17:00',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>
<style>
  .reveal { opacity: 0; transform: translateY(28px); transition: opacity .9s cubic-bezier(.2,.7,.2,1), transform .9s cubic-bezier(.2,.7,.2,1); }
  .reveal.in { opacity: 1; transform: none; }
  @keyframes marquee { to { transform: translateX(-50%); } }
  .marquee { animation: marquee 42s linear infinite; }
  @keyframes kenburns { from { transform: scale(1.08); } to { transform: scale(1); } }
  .kenburns { animation: kenburns 9s ease-out both; }
  .grain::after { content:""; position:absolute; inset:0; pointer-events:none; opacity:.06;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
  .no-scrollbar::-webkit-scrollbar { display:none; } .no-scrollbar { scrollbar-width:none; }

  /* Cortina de abertura */
  #curtain { display: none; }
  html.curtain #curtain { display: block; position: fixed; inset: 0; z-index: 100; pointer-events: none; animation: curtainGone 0s linear 2.7s forwards; }
  .curtain-panel { position: absolute; top: 0; bottom: 0; width: 50.5%;
    background:
      linear-gradient(180deg, rgba(0,0,0,.45) 0, transparent 18%, transparent 80%, rgba(0,0,0,.35) 100%),
      repeating-linear-gradient(90deg, #2a1e17 0, #4a3326 14px, #6a4a37 26px, #4a3326 38px, #2a1e17 52px);
    box-shadow: inset 0 0 80px rgba(0,0,0,.55); will-change: transform; }
  .curtain-panel.l { left: 0; transform-origin: left center; animation: openL 1.6s cubic-bezier(.75,0,.25,1) .85s forwards; }
  .curtain-panel.r { right: 0; transform-origin: right center; animation: openR 1.6s cubic-bezier(.75,0,.25,1) .85s forwards; }
  .curtain-rod { position: absolute; top: 0; inset-inline: 0; height: 14px; background: linear-gradient(#1b1411, #3b2a20); box-shadow: 0 6px 18px rgba(0,0,0,.5); animation: fadeOut .5s ease 1.9s forwards; }
  .curtain-logo { position: absolute; inset: 0; display: grid; place-items: center; animation: fadeOut .45s ease .6s forwards; }
  .curtain-logo img { width: min(62vw, 380px); height: auto; filter: drop-shadow(0 6px 24px rgba(0,0,0,.6)); animation: logoIn .7s ease both; }
  @keyframes openL { 70% { transform: scaleX(.14); } 100% { transform: translateX(-100%) scaleX(.14); } }
  @keyframes openR { 70% { transform: scaleX(.14); } 100% { transform: translateX(100%) scaleX(.14); } }
  @keyframes fadeOut { to { opacity: 0; } }
  @keyframes logoIn { from { opacity: 0; transform: translateY(8px) scale(.97); } }
  @keyframes curtainGone { to { visibility: hidden; } }

  /* Menu do celular: painel de tela cheia sob o cabeçalho */
  .burger { position: relative; width: 18px; height: 12px; display: block; }
  .burger span { position: absolute; left: 0; width: 100%; height: 1.5px; background: currentColor; border-radius: 2px; transition: transform .35s cubic-bezier(.6,0,.2,1), opacity .2s, top .35s cubic-bezier(.6,0,.2,1); }
  .burger span:nth-child(1) { top: 0; } .burger span:nth-child(2) { top: 5.25px; } .burger span:nth-child(3) { top: 10.5px; }
  .menu-open .burger span:nth-child(1) { top: 5.25px; transform: rotate(45deg); }
  .menu-open .burger span:nth-child(2) { opacity: 0; }
  .menu-open .burger span:nth-child(3) { top: 5.25px; transform: rotate(-45deg); }
  #mobileMenu { position: absolute; top: 100%; left: 0; right: 0; height: calc(100dvh - 4rem); overflow-y: auto; overscroll-behavior: contain;
    background: radial-gradient(120% 60% at 100% 0%, rgba(184,121,79,.16), transparent 60%), var(--color-ink);
    clip-path: inset(0 0 100% 0); visibility: hidden; transition: clip-path .5s cubic-bezier(.7,0,.2,1), visibility 0s linear .5s; }
  .menu-open #mobileMenu { clip-path: inset(0 0 0 0); visibility: visible; transition: clip-path .5s cubic-bezier(.7,0,.2,1); }
  #mobileMenu .mm-item { opacity: 0; transform: translateY(14px); transition: opacity .4s ease, transform .5s cubic-bezier(.2,.7,.2,1); }
  .menu-open #mobileMenu .mm-item { opacity: 1; transform: none; }
  <?php for ($n = 1; $n <= 7; $n++): ?>.menu-open #mobileMenu .mm-item:nth-child(<?= $n ?>) { transition-delay: <?= 120 + $n * 45 ?>ms; }
  <?php endfor; ?>
  @media (min-width: 1024px) { #mobileMenu { display: none; } }
  body:has(.menu-open) #waFloat { opacity: 0; pointer-events: none; }
  #waFloat { transition: opacity .25s; }

  /* Comparador antes/depois */
  .ba { --pos: 50%; }
  .ba .ba-before { clip-path: inset(0 calc(100% - var(--pos)) 0 0); }
  .ba .ba-line { left: var(--pos); }
  .ba input[type=range] { -webkit-appearance: none; appearance: none; background: transparent; cursor: ew-resize; }
  .ba input[type=range]::-webkit-slider-thumb { -webkit-appearance: none; width: 48px; height: 100vh; background: transparent; }
  .ba input[type=range]::-moz-range-thumb { width: 48px; height: 100vh; background: transparent; border: 0; }

  @media (prefers-reduced-motion: reduce) { .reveal { opacity:1; transform:none; transition:none; } .marquee, .kenburns { animation:none; } }
</style>
</head>
<body class="bg-ink text-cream overflow-x-clip selection:bg-clay selection:text-ink">

<div id="curtain" aria-hidden="true">
  <div class="curtain-panel l"></div>
  <div class="curtain-panel r"></div>
  <div class="curtain-rod"></div>
  <div class="curtain-logo"><img src="assets/logo-linares-branca.png" alt=""></div>
</div>

<?php if (setting('notice')): ?>
<div class="bg-clay text-ink text-center text-sm font-medium px-4 py-2 relative z-50"><?= e(setting('notice')) ?></div>
<?php endif; ?>

<!-- ============ CABEÇALHO ============ -->
<header id="topo" class="sticky top-0 z-40 border-b border-white/10 bg-ink/85 backdrop-blur-md">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 h-16 flex items-center justify-between gap-6">
    <a href="#inicio" class="hover:opacity-85 transition" aria-label="<?= e($company) ?> — início">
      <?= logo_full($company) ?>
    </a>
    <nav class="hidden lg:flex items-center gap-8 text-sm text-cream/75 whitespace-nowrap">
      <a href="#servicos" class="hover:text-cream transition">Serviços</a>
      <a href="#trabalhos" class="hover:text-cream transition">Trabalhos</a>
      <a href="#empresa" class="hover:text-cream transition">Empresa</a>
      <a href="#processo" class="hover:text-cream transition">Como funciona</a>
      <a href="#contato" class="hover:text-cream transition">Contato</a>
    </nav>
    <div class="flex items-center gap-3">
      <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="hidden sm:inline-flex items-center gap-2 rounded-full bg-cream text-ink px-5 py-2.5 text-sm font-semibold hover:bg-clay transition">
        <?= $waIcon ?> Orçamento
      </a>
      <button id="menuBtn" class="lg:hidden size-11 grid place-items-center rounded-full border border-white/20 hover:border-cream transition" aria-label="Abrir menu" aria-expanded="false" aria-controls="mobileMenu">
        <span class="burger" aria-hidden="true"><span></span><span></span><span></span></span>
      </button>
    </div>
  </div>
  <div id="mobileMenu" class="lg:hidden" aria-hidden="true">
    <nav class="mm-inner mx-auto max-w-7xl px-6 pt-6 pb-8 flex flex-col min-h-full" aria-label="Menu">
      <p class="mm-item eyebrow text-clay mb-4">Menu</p>
      <?php foreach ([['#servicos', 'Serviços', 'Cortinas, persianas, toldos e manutenção'], ['#trabalhos', 'Trabalhos', 'Galeria de serviços já realizados'], ['#empresa', 'Empresa', 'Quem somos e onde estamos'], ['#processo', 'Como funciona', 'Do primeiro contato à instalação'], ['#contato', 'Contato', 'Orçamento, endereço e horário']] as [$href, $label, $hint]): ?>
      <a href="<?= $href ?>" class="mm-item mm-link group flex items-center justify-between gap-4 py-3.5 border-b border-white/10">
        <span>
          <span class="block font-display text-[1.75rem] leading-tight group-hover:text-clay transition"><?= e($label) ?></span>
          <span class="block text-sm text-cream/45 mt-0.5"><?= e($hint) ?></span>
        </span>
        <span class="size-10 shrink-0 grid place-items-center rounded-full border border-white/15 text-cream/60 group-hover:bg-clay group-hover:border-clay group-hover:text-ink transition" aria-hidden="true">→</span>
      </a>
      <?php endforeach; ?>

      <div class="mm-item mt-auto pt-8">
        <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="flex items-center justify-center gap-3 rounded-full bg-wa text-ink px-6 py-4 font-semibold">
          <?= $waIcon ?> Pedir orçamento no WhatsApp
        </a>
        <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
          <div>
            <p class="eyebrow text-stone mb-1">Telefone</p>
            <a href="tel:+<?= e(wa_number()) ?>" class="text-cream/85"><?= e(setting('phone')) ?></a>
          </div>
          <div>
            <p class="eyebrow text-stone mb-1">Horário</p>
            <p class="text-cream/85"><?= e(setting('hours')) ?></p>
          </div>
        </div>
        <?php if (setting('instagram')): ?>
        <a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener" class="mt-6 inline-flex items-center gap-2 text-sm text-cream/70 hover:text-cream">
          <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor"/></svg>
          @<?= e(trim((string) parse_url(setting('instagram'), PHP_URL_PATH), '/')) ?>
        </a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<main>
<!-- ============ HERO (escuro) ============ -->
<section id="inicio" class="relative min-h-[calc(100svh-4rem)] flex flex-col overflow-hidden grain">
  <?php if (setting('hero_image')): ?>
  <img src="<?= e(img_url(setting('hero_image'))) ?>" alt="" class="kenburns absolute inset-0 size-full object-cover" fetchpriority="high">
  <?php endif; ?>
  <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/65 to-ink/25"></div>
  <div class="absolute inset-0 bg-gradient-to-r from-ink/85 via-ink/25 to-transparent"></div>

  <div class="relative border-b border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-3 flex flex-wrap gap-x-8 gap-y-1 eyebrow text-cream/60">
      <span><?= e(setting('region')) ?></span>
      <span class="hidden sm:inline">Projeto, produção e instalação</span>
      <span class="ml-auto hidden md:inline"><?= e(setting('hours')) ?></span>
    </div>
  </div>

  <div class="relative flex-1 mx-auto w-full max-w-7xl px-5 lg:px-8 flex flex-col justify-end pb-14 pt-24">
    <p class="eyebrow text-clay mb-6 reveal">Decoração sob medida no litoral paulista</p>
    <h1 class="font-display font-light leading-[0.95] text-[clamp(3.2rem,10vw,8.6rem)] reveal">
      <?= e(soft_case(setting('hero_title_1', 'Seu ambiente,'))) ?><br>
      <em class="italic font-normal text-clay"><?= e(soft_case(setting('hero_title_2', 'sob medida.'))) ?></em>
    </h1>
    <div class="mt-10 grid lg:grid-cols-12 gap-10 items-end">
      <p class="lg:col-span-5 text-lg text-cream/80 leading-relaxed reveal"><?= e(setting('hero_subtitle')) ?></p>
      <div class="lg:col-span-7 flex flex-col sm:flex-row lg:justify-end gap-3 reveal">
        <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full bg-wa text-ink px-7 py-4 font-semibold hover:brightness-110 transition">
          <?= $waIcon ?> Pedir orçamento no WhatsApp
        </a>
        <a href="#trabalhos" class="inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full border border-cream/40 px-7 py-4 font-medium hover:bg-cream hover:text-ink transition">
          Ver trabalhos feitos <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>
    <dl class="mt-14 grid grid-cols-3 max-w-xl border-t border-white/15 reveal">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <div class="pt-5 <?= $i > 1 ? 'pl-5 border-l border-white/15' : '' ?>">
        <dt class="font-display text-2xl sm:text-3xl"><?= e(setting("stat{$i}_value")) ?></dt>
        <dd class="text-sm text-cream/55 mt-1"><?= e(setting("stat{$i}_label")) ?></dd>
      </div>
      <?php endfor; ?>
    </dl>
  </div>
</section>

<!-- ============ FAIXA ============ -->
<div class="bg-clay text-ink overflow-hidden" aria-hidden="true">
  <div class="marquee flex w-max items-center whitespace-nowrap py-4 font-display italic text-2xl">
    <?php for ($k = 0; $k < 2; $k++): foreach (['Cortinas', 'Persianas', 'Toldos', 'Manutenção', 'Blackout', 'Rolô', 'Double Vision', 'Cortina Wave', 'Instalação', 'Conserto'] as $w): ?>
      <span class="px-7"><?= e($w) ?></span><span class="text-sm opacity-50">✦</span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- ============ SERVIÇOS (claro) ============ -->
<section id="servicos" class="py-24 lg:py-32 bg-linen text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-16">
      <div class="lg:col-span-6 reveal">
        <p class="eyebrow text-clay-dark mb-5">O que fazemos</p>
        <h2 class="<?= $h2 ?>">Tudo para janelas e varandas, <em class="italic text-clay-dark">da instalação à manutenção.</em></h2>
      </div>
      <p class="lg:col-span-5 lg:col-start-8 self-end text-ink/65 text-lg leading-relaxed reveal">Escolha o serviço e chame no WhatsApp: a mensagem já vai pronta. Fazemos visita técnica para medir e mostrar amostras de tecidos e modelos.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($services as $sv): ?>
      <article class="group bg-white flex flex-col shadow-[0_1px_0_rgba(0,0,0,.04),0_20px_40px_-28px_rgba(40,25,15,.35)] reveal">
        <div class="relative">
          <div class="aspect-[4/3] overflow-hidden bg-sand">
            <?php if (!empty($sv['image'])): ?>
            <img src="<?= e(img_url($sv['image'])) ?>" alt="<?= e($sv['title']) ?>" loading="lazy" class="size-full object-cover group-hover:scale-105 transition duration-700">
            <?php endif; ?>
          </div>
          <span class="absolute -bottom-6 left-7 size-12 rounded-full bg-ink text-cream grid place-items-center ring-4 ring-white group-hover:bg-clay group-hover:text-ink transition"><?= service_icon($sv['title']) ?></span>
        </div>
        <div class="px-7 pt-11 pb-7 flex flex-col flex-1">
          <p class="eyebrow text-stone mb-2"><?= e($sv['subtitle'] ?? '') ?></p>
          <h3 class="font-display text-[1.7rem] leading-tight mb-3"><?= e($sv['title']) ?></h3>
          <p class="text-ink/65 leading-relaxed flex-1"><?= e($sv['text'] ?? '') ?></p>
          <a href="<?= e(wa_link('Olá, Linares Decor! Gostaria de um orçamento de ' . mb_strtolower($sv['title']) . '.')) ?>" target="_blank" rel="noopener"
             class="mt-6 inline-flex items-center justify-between border-t border-ink/10 pt-5 text-sm font-semibold group-hover:text-clay-dark transition">
            Orçar <?= e(mb_strtolower($sv['title'])) ?> <span class="transition group-hover:translate-x-1">→</span>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($featured): ?>
<!-- ============ DESTAQUES (escuro) ============ -->
<section class="py-24 lg:py-32 bg-ink" id="destaques">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="flex flex-wrap items-end justify-between gap-6 mb-12 reveal">
      <div>
        <p class="eyebrow text-clay mb-5">Trabalhos em destaque</p>
        <h2 class="<?= $h2 ?>">Projetos <em class="italic text-clay">entregues</em></h2>
      </div>
      <div class="flex items-center gap-4">
        <span class="font-display italic text-cream/60"><span id="featIdx">1</span> de <?= count($featured) ?></span>
        <button id="featPrev" class="size-12 grid place-items-center rounded-full border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Anterior">←</button>
        <button id="featNext" class="size-12 grid place-items-center rounded-full border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Próximo">→</button>
      </div>
    </div>

    <div id="featTrack" class="relative">
      <?php foreach ($featured as $i => $p): ?>
      <article class="feat-slide grid lg:grid-cols-12 gap-0 bg-ink-2 <?= $i ? 'hidden' : '' ?>" data-index="<?= $i ?>">
        <button type="button" class="lg:col-span-7 relative aspect-[4/3] lg:aspect-auto lg:min-h-[540px] overflow-hidden group" data-open="<?= e($p['id']) ?>" aria-label="Ver fotos de <?= e($p['title']) ?>">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="absolute inset-0 size-full object-cover group-hover:scale-105 transition duration-700">
          <span class="absolute bottom-4 left-4 rounded-full bg-ink/75 backdrop-blur text-sm px-4 py-1.5"><?= count($p['images']) ?> foto<?= count($p['images']) > 1 ? 's' : '' ?> · ampliar</span>
        </button>
        <div class="lg:col-span-5 p-8 lg:p-12 flex flex-col">
          <div class="flex items-center gap-2 text-sm text-cream/60 mb-8">
            <span class="size-2 rounded-full bg-wa"></span> Concluído · <?= e($cats[$p['category']] ?? 'Outros') ?>
          </div>
          <p class="eyebrow text-clay mb-3"><?= e($p['location'] ?? '') ?></p>
          <h3 class="font-display text-3xl lg:text-[2.6rem] leading-[1.08] mb-6"><?= e($p['title']) ?></h3>
          <p class="text-cream/70 leading-relaxed"><?= e($p['description'] ?? '') ?></p>
          <div class="mt-auto pt-10 flex flex-col sm:flex-row gap-3">
            <button type="button" data-open="<?= e($p['id']) ?>" class="flex-1 whitespace-nowrap rounded-full border border-cream/30 px-5 py-3.5 font-medium hover:bg-cream hover:text-ink transition">Ver fotos</button>
            <a href="<?= e(wa_link('Olá! Vi o trabalho "' . $p['title'] . '" no site e quero um orçamento parecido.')) ?>" target="_blank" rel="noopener" class="flex-1 text-center whitespace-nowrap rounded-full bg-cream text-ink px-5 py-3.5 font-semibold hover:bg-clay transition">Quero um igual</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ PORTFÓLIO (claro) ============ -->
<section id="trabalhos" class="py-24 lg:py-32 bg-cream text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-12">
      <div class="lg:col-span-7 reveal">
        <p class="eyebrow text-clay-dark mb-5">Serviços já realizados</p>
        <h2 class="<?= $h2 ?>">Galeria de <em class="italic text-clay-dark">trabalhos</em></h2>
      </div>
      <p class="lg:col-span-4 lg:col-start-9 self-end text-ink/60 leading-relaxed reveal">Clique em um trabalho para ver todas as fotos. Gostou? Peça um orçamento parecido direto pelo WhatsApp.</p>
    </div>

    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 mb-10 reveal" role="tablist" aria-label="Filtrar por categoria">
      <button class="filter-btn is-active shrink-0 rounded-full border border-ink/20 px-5 py-2.5 text-sm font-medium transition" data-filter="all">Todos <span class="opacity-50"><?= count($projects) ?></span></button>
      <?php foreach ($cats as $key => $label): if (empty($catCount[$key])) continue; ?>
      <button class="filter-btn shrink-0 rounded-full border border-ink/20 px-5 py-2.5 text-sm font-medium transition" data-filter="<?= e($key) ?>"><?= e($label) ?> <span class="opacity-50"><?= $catCount[$key] ?></span></button>
      <?php endforeach; ?>
    </div>

    <?php if (!$projects): ?>
      <p class="text-ink/50 border border-dashed border-ink/15 p-12 text-center">Em breve, fotos dos nossos trabalhos.</p>
    <?php endif; ?>

    <div id="grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-12">
      <?php foreach ($projects as $p): if (empty($p['images'])) continue; ?>
      <button type="button" class="project-card group text-left reveal" data-cat="<?= e($p['category']) ?>" data-open="<?= e($p['id']) ?>">
        <div class="relative aspect-[4/5] overflow-hidden bg-sand">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="size-full object-cover group-hover:scale-[1.06] transition duration-[900ms] ease-out">
          <div class="absolute inset-0 bg-ink/0 group-hover:bg-ink/35 transition duration-500"></div>
          <span class="absolute inset-0 m-auto size-24 rounded-full bg-cream/95 text-ink grid place-items-center text-sm font-semibold scale-75 opacity-0 group-hover:scale-100 group-hover:opacity-100 transition duration-500">Ver fotos</span>
          <?php if (count($p['images']) > 1): ?><span class="absolute top-4 right-4 rounded-full bg-cream/90 text-ink text-xs font-semibold px-3 py-1"><?= count($p['images']) ?> fotos</span><?php endif; ?>
        </div>
        <div class="pt-5">
          <p class="eyebrow text-clay-dark mb-2"><?= e($cats[$p['category']] ?? 'Outros') ?><?php if (!empty($p['location'])): ?> <span class="text-stone">· <?= e($p['location']) ?></span><?php endif; ?></p>
          <h3 class="font-display text-2xl leading-snug group-hover:text-clay-dark transition"><?= e($p['title']) ?></h3>
        </div>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ EMPRESA (escuro) ============ -->
<section id="empresa" class="py-24 lg:py-32 bg-ink-2">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
    <div class="lg:col-span-5 relative reveal">
      <?php if (setting('about_image')): ?>
      <img src="<?= e(img_url(setting('about_image'))) ?>" alt="Ambiente decorado pela <?= e($company) ?>" loading="lazy" class="w-full aspect-[4/5] object-cover rounded-t-[999px]">
      <?php endif; ?>
      <div class="absolute -bottom-6 -right-4 sm:-right-8 bg-clay text-ink p-6 max-w-[16rem]">
        <p class="eyebrow mb-2">Loja física</p>
        <p class="text-sm leading-relaxed"><?= e(setting('address')) ?><br><?= e(setting('city')) ?></p>
      </div>
    </div>
    <div class="lg:col-span-7 reveal">
      <p class="eyebrow text-clay mb-5">Sobre a <?= e($company) ?></p>
      <h2 class="<?= $h2 ?> mb-8"><?= e(soft_case(setting('about_title'))) ?></h2>
      <div class="text-lg text-cream/70 leading-relaxed space-y-4"><?= nl(setting('about_text')) ?></div>
      <?php if (setting('about_quote')): ?>
      <blockquote class="mt-10 border-l-2 border-clay pl-6">
        <p class="font-display italic text-2xl leading-snug">“<?= e(setting('about_quote')) ?>”</p>
        <footer class="text-sm text-cream/50 mt-3">— <?= e($company) ?></footer>
      </blockquote>
      <?php endif; ?>
      <ul class="mt-10 grid sm:grid-cols-2 gap-x-6 gap-y-3 text-cream/80">
        <?php foreach (['Visita técnica e medição no local', 'Amostras de tecidos e modelos', 'Produção sob medida', 'Instalação com equipe própria', 'Manutenção de cortinas, persianas e toldos', 'Atendimento em Itanhaém e região'] as $item): ?>
        <li class="flex items-start gap-3"><svg class="size-5 mt-0.5 text-clay shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg><?= e($item) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<!-- ============ PROCESSO (claro) ============ -->
<section id="processo" class="py-24 lg:py-32 bg-linen text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="max-w-2xl mb-16 reveal">
      <p class="eyebrow text-clay-dark mb-5">Como funciona</p>
      <h2 class="<?= $h2 ?>">Simples, do primeiro oi <em class="italic text-clay-dark">ao acabamento.</em></h2>
    </div>
    <ol class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
      <?php foreach ([
        ['Contato', 'Você chama no WhatsApp, conta o que precisa e manda fotos do ambiente, se quiser.'],
        ['Visita e medição', 'Vamos até o local, medimos com precisão e mostramos tecidos, cores e modelos.'],
        ['Orçamento e produção', 'Você aprova o orçamento e produzimos tudo sob medida para o seu espaço.'],
        ['Instalação', 'Nossa equipe instala, confere o acabamento e explica os cuidados de uso.'],
      ] as $i => [$t, $d]): ?>
      <li class="relative border-t border-ink/15 pt-8 reveal">
        <span class="font-display italic text-6xl text-clay leading-none"><?= $i + 1 ?></span>
        <h3 class="font-display text-2xl mt-5 mb-3"><?= e($t) ?></h3>
        <p class="text-ink/60 leading-relaxed"><?= e($d) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($beforeAfter): $d = $flip(); ?>
<!-- ============ ANTES E DEPOIS ============ -->
<section id="antes-depois" class="py-24 lg:py-32 <?= $d ? 'bg-ink' : 'bg-cream text-ink' ?>">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-12">
      <div class="lg:col-span-7 reveal">
        <p class="eyebrow <?= $d ? 'text-clay' : 'text-clay-dark' ?> mb-5">Reformas e manutenção</p>
        <h2 class="<?= $h2 ?>">Antes <em class="italic <?= $d ? 'text-clay' : 'text-clay-dark' ?>">e depois</em></h2>
      </div>
      <p class="lg:col-span-4 lg:col-start-9 self-end <?= $d ? 'text-cream/60' : 'text-ink/60' ?> leading-relaxed reveal">Arraste a linha no meio da foto para comparar como estava e como ficou.</p>
    </div>
    <div class="grid md:grid-cols-2 gap-x-6 gap-y-12">
      <?php foreach ($beforeAfter as $p): ?>
      <figure class="reveal">
        <div class="ba relative aspect-[4/3] overflow-hidden select-none bg-ink-3">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?> — depois" loading="lazy" class="absolute inset-0 size-full object-cover" draggable="false">
          <img src="<?= e(img_url($p['before'])) ?>" alt="<?= e($p['title']) ?> — antes" loading="lazy" class="ba-before absolute inset-0 size-full object-cover" draggable="false">
          <span class="absolute top-4 left-4 rounded-full bg-ink/75 text-cream text-xs font-semibold px-3 py-1 pointer-events-none">Antes</span>
          <span class="absolute top-4 right-4 rounded-full bg-cream/90 text-ink text-xs font-semibold px-3 py-1 pointer-events-none">Depois</span>
          <div class="ba-line absolute inset-y-0 w-0.5 -ml-px bg-cream pointer-events-none">
            <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 size-11 rounded-full bg-cream text-ink grid place-items-center shadow-lg text-sm">⇆</span>
          </div>
          <input type="range" min="0" max="100" value="50" class="absolute inset-0 size-full opacity-0" aria-label="Comparar antes e depois: <?= e($p['title']) ?>">
        </div>
        <figcaption class="pt-5">
          <p class="eyebrow <?= $d ? 'text-clay' : 'text-clay-dark' ?> mb-2"><?= e($cats[$p['category']] ?? 'Outros') ?></p>
          <h3 class="font-display text-2xl"><?= e($p['title']) ?></h3>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($testimonials): $d = $flip(); ?>
<!-- ============ DEPOIMENTOS ============ -->
<section class="py-24 lg:py-32 <?= $d ? 'bg-ink' : 'bg-sand text-ink' ?>">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <p class="eyebrow <?= $d ? 'text-clay' : 'text-clay-dark' ?> mb-5 reveal">Depoimentos</p>
    <h2 class="<?= $h2 ?> mb-14 reveal">O que dizem <em class="italic <?= $d ? 'text-clay' : 'text-clay-dark' ?>">nossos clientes</em></h2>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($testimonials as $t): ?>
      <figure class="<?= $d ? 'bg-ink-2' : 'bg-linen' ?> p-8 flex flex-col reveal">
        <div class="text-clay tracking-widest mb-5" aria-label="<?= (int) ($t['rating'] ?? 5) ?> de 5 estrelas"><?= str_repeat('★', (int) ($t['rating'] ?? 5)) ?><span class="opacity-20"><?= str_repeat('★', 5 - (int) ($t['rating'] ?? 5)) ?></span></div>
        <blockquote class="font-display text-xl leading-snug flex-1">“<?= e($t['text']) ?>”</blockquote>
        <figcaption class="mt-6 pt-5 border-t <?= $d ? 'border-white/10' : 'border-ink/10' ?>">
          <span class="font-semibold"><?= e($t['name']) ?></span>
          <?php if (!empty($t['place'])): ?><span class="block text-sm opacity-60 mt-1"><?= e($t['place']) ?></span><?php endif; ?>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
// Contato: tom oposto ao da seção anterior; o formulário fica no tom contrário ao da seção.
$cd = $flip();
$formBox = $cd ? 'bg-linen text-ink' : 'bg-ink text-cream';
$line = $cd ? 'border-ink/20' : 'border-white/25';
$chip = $cd ? 'border-ink/20' : 'border-white/20';
?>
<!-- ============ ORÇAMENTO + CONTATO ============ -->
<section id="contato" class="py-24 lg:py-32 <?= $cd ? 'bg-ink' : 'bg-cream text-ink' ?>">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-12">
    <div class="lg:col-span-5 reveal">
      <p class="eyebrow <?= $cd ? 'text-clay' : 'text-clay-dark' ?> mb-5">Orçamento sem compromisso</p>
      <h2 class="<?= $h2 ?> mb-6">Vamos deixar seu ambiente <em class="italic <?= $cd ? 'text-clay' : 'text-clay-dark' ?>">do seu jeito?</em></h2>
      <p class="<?= $cd ? 'text-cream/65' : 'text-ink/65' ?> text-lg leading-relaxed mb-10">Preencha e envie: a mensagem abre pronta no WhatsApp da <?= e($company) ?>.</p>

      <dl class="divide-y <?= $cd ? 'divide-white/10 border-white/10' : 'divide-ink/10 border-ink/10' ?> border-y">
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="eyebrow text-stone pt-1">WhatsApp</dt><dd class="col-span-2"><a class="font-semibold hover:text-clay" href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener"><?= e(setting('phone')) ?></a></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="eyebrow text-stone pt-1">Endereço</dt><dd class="col-span-2"><?= e(setting('address')) ?><br><?= e(setting('city')) ?></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="eyebrow text-stone pt-1">Horário</dt><dd class="col-span-2"><?= e(setting('hours')) ?></dd></div>
        <?php if (setting('email')): ?><div class="py-4 grid grid-cols-3 gap-4"><dt class="eyebrow text-stone pt-1">E-mail</dt><dd class="col-span-2"><a class="hover:text-clay" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></dd></div><?php endif; ?>
      </dl>
      <?php $pill = 'rounded-full border px-5 py-2.5 text-sm font-medium transition ' . ($cd ? 'border-white/25 hover:bg-cream hover:text-ink' : 'border-ink/25 hover:bg-ink hover:text-cream'); ?>
      <div class="flex flex-wrap gap-3 mt-8">
        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Como chegar</a>
        <a href="tel:+<?= e(wa_number()) ?>" class="<?= $pill ?>">Ligar</a>
        <?php if (setting('instagram')): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Instagram</a><?php endif; ?>
        <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Facebook</a><?php endif; ?>
      </div>
    </div>

    <div class="lg:col-span-7 space-y-6 reveal">
      <form id="quoteForm" class="<?= $formBox ?> p-7 sm:p-10 grid sm:grid-cols-2 gap-6">
        <p class="sm:col-span-2 font-display text-2xl">Pedido de orçamento</p>
        <label class="block sm:col-span-1">
          <span class="eyebrow text-stone">Seu nome</span>
          <input name="nome" required autocomplete="name" class="mt-2 w-full bg-transparent border-b <?= $line ?> py-3 outline-none focus:border-clay transition placeholder:opacity-50" placeholder="Como podemos te chamar?">
        </label>
        <label class="block sm:col-span-1">
          <span class="eyebrow text-stone">Bairro / cidade</span>
          <input name="local" autocomplete="address-level2" class="mt-2 w-full bg-transparent border-b <?= $line ?> py-3 outline-none focus:border-clay transition placeholder:opacity-50" placeholder="Ex.: Centro, Itanhaém">
        </label>
        <fieldset class="sm:col-span-2">
          <legend class="eyebrow text-stone mb-3">O que você precisa?</legend>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($services as $sv): ?>
            <label class="cursor-pointer">
              <input type="checkbox" name="servico" value="<?= e($sv['title']) ?>" class="peer sr-only">
              <span class="inline-block rounded-full border <?= $chip ?> px-4 py-2 text-sm peer-checked:bg-clay peer-checked:border-clay peer-checked:text-ink peer-focus-visible:ring-2 ring-clay transition"><?= e($sv['title']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="block sm:col-span-2">
          <span class="eyebrow text-stone">Detalhes (opcional)</span>
          <textarea name="msg" rows="3" class="mt-2 w-full bg-transparent border-b <?= $line ?> py-3 outline-none focus:border-clay transition resize-none placeholder:opacity-50" placeholder="Quantas janelas, medidas aproximadas, cor desejada..."></textarea>
        </label>
        <button class="sm:col-span-2 mt-2 inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full bg-wa text-ink px-7 py-4 font-semibold hover:brightness-110 transition">
          <?= $waIcon ?> Enviar pelo WhatsApp
        </button>
      </form>
      <iframe title="Mapa da <?= e($company) ?>" class="w-full h-72 grayscale-[60%] border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q=<?= e(rawurlencode($mapQuery)) ?>&output=embed"></iframe>
    </div>
  </div>
</section>
</main>

<!-- ============ RODAPÉ ============ -->
<footer class="bg-ink border-t border-white/10">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 py-16 grid md:grid-cols-12 gap-10">
    <div class="md:col-span-5">
      <?= logo_full($company, 'lg') ?>
      <p class="font-display italic text-lg text-clay mt-6">Instalação · Manutenção · Orçamento grátis</p>
      <p class="text-cream/60 mt-3 max-w-sm"><?= e(setting('tagline')) ?> em <?= e(setting('city')) ?>.</p>
    </div>
    <div class="md:col-span-3 text-cream/60 space-y-3 text-sm">
      <p class="eyebrow text-cream">Navegação</p>
      <a class="block hover:text-cream" href="#servicos">Serviços</a>
      <a class="block hover:text-cream" href="#trabalhos">Trabalhos</a>
      <a class="block hover:text-cream" href="#empresa">Empresa</a>
      <a class="block hover:text-cream" href="#contato">Contato</a>
    </div>
    <div class="md:col-span-4 text-cream/60 space-y-2 text-sm">
      <p class="eyebrow text-cream mb-3">Contato</p>
      <p><?= e(setting('address')) ?> — <?= e(setting('city')) ?></p>
      <p><?= e(setting('phone')) ?></p>
      <p><?= e(setting('hours')) ?></p>
    </div>
  </div>
  <div class="border-t border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-6 flex flex-wrap justify-between gap-3 text-xs text-cream/40">
      <span>© <?= date('Y') ?> <?= e($company) ?></span>
      <a href="admin/" class="hover:text-cream/70">Área administrativa</a>
    </div>
  </div>
</footer>

<!-- WhatsApp flutuante -->
<a id="waFloat" href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
   class="fixed bottom-5 right-5 z-40 flex items-center gap-3 rounded-full bg-ink/90 backdrop-blur border border-white/15 pl-2 pr-2 sm:pr-5 py-2 shadow-2xl hover:border-wa transition group">
  <span class="relative grid place-items-center size-11 rounded-full bg-wa text-ink">
    <span class="absolute inset-0 rounded-full bg-wa animate-ping opacity-30"></span>
    <svg class="size-6 relative" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.3-1.7A11.8 11.8 0 0 0 24 12a11.7 11.7 0 0 0-3.6-8.4z"/></svg>
  </span>
  <span class="hidden sm:block leading-tight">
    <span class="block text-sm font-semibold">Fale com a gente</span>
    <span class="block text-xs text-cream/50">Orçamento grátis</span>
  </span>
</a>

<!-- Lightbox -->
<div id="lightbox" class="fixed inset-0 z-50 hidden bg-ink/97 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="lbTitle">
  <div class="h-full flex flex-col lg:flex-row">
    <div class="relative flex-1 min-h-0 flex items-center justify-center p-4 lg:p-10">
      <img id="lbImg" src="" alt="" class="max-h-full max-w-full object-contain">
      <button id="lbPrev" class="absolute left-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center rounded-full bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Foto anterior">←</button>
      <button id="lbNext" class="absolute right-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center rounded-full bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Próxima foto">→</button>
      <span id="lbCount" class="absolute bottom-4 left-1/2 -translate-x-1/2 font-display italic text-cream/60"></span>
    </div>
    <aside class="lg:w-[400px] shrink-0 border-t lg:border-t-0 lg:border-l border-white/10 p-6 lg:p-10 flex flex-col max-h-[45vh] lg:max-h-none overflow-y-auto">
      <button id="lbClose" class="self-end text-sm text-cream/60 hover:text-cream mb-6">Fechar ✕</button>
      <p id="lbCat" class="eyebrow text-clay mb-2"></p>
      <h3 id="lbTitle" class="font-display text-3xl leading-tight mb-2"></h3>
      <p id="lbLoc" class="text-sm text-stone mb-6"></p>
      <p id="lbDesc" class="text-cream/70 leading-relaxed"></p>
      <div id="lbThumbs" class="grid grid-cols-4 gap-2 mt-8"></div>
      <a id="lbWa" href="#" target="_blank" rel="noopener" class="mt-auto pt-8">
        <span class="flex items-center justify-center gap-2 rounded-full bg-wa text-ink px-5 py-4 font-semibold hover:brightness-110 transition"><?= $waIcon ?> Quero um orçamento parecido</span>
      </a>
    </aside>
  </div>
</div>

<style>
  .filter-btn.is-active { background: var(--color-ink); color: var(--color-cream); border-color: var(--color-ink); }
  .filter-btn:not(.is-active):hover { border-color: var(--color-ink); }
</style>
<script>
  window.LD = {
    projects: <?= json_encode($jsProjects, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    wa: <?= json_encode(wa_number()) ?>,
    company: <?= json_encode($company, JSON_UNESCAPED_UNICODE) ?>
  };
</script>
<script src="assets/site.js" defer></script>
</body>
</html>
