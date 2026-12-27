<?php
require __DIR__ . '/includes/bootstrap.php';

$s = settings();
$services = load_data('services');
usort($services, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$projects = load_data('projects');
usort($projects, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
// Na galeria, os trabalhos marcados como destaque vêm primeiro (o primeiro de todos aparece grande).
usort($projects, fn($a, $b) => (int) !empty($b['featured']) <=> (int) !empty($a['featured']));
$gallery = array_values(array_filter($projects, fn($p) => !empty($p['images'])));
// As manutenções ficam juntas em uma faixa; os demais serviços ganham cartão com foto.
$isRepair = fn($sv) => (bool) preg_match('/manuten|conserto/iu', $sv['title']);
$repairs = array_values(array_filter($services, $isRepair));
$mainServices = array_values(array_filter($services, fn($sv) => !$isRepair($sv)));
$beforeAfter = array_values(array_filter($projects, fn($p) => !empty($p['before']) && !empty($p['images'])));
$testimonials = load_data('testimonials');
$cats = categories();
$catCount = [];
foreach ($gallery as $p) $catCount[$p['category']] = ($catCount[$p['category']] ?? 0) + 1;

$waDefault = setting('wa_default_message', 'Olá! Vim pelo site e gostaria de fazer um orçamento.');
$company = setting('company', 'Linares Decor');
$mapQuery = setting('address') . ', ' . setting('city');
$pageTitle = $company . ' | ' . setting('tagline');

/** Texto em caixa alta digitado no painel vira "Primeira maiúscula", que combina com a fonte serifada. */
function soft_case(string $t): string
{
    return ($t !== '' && $t === mb_strtoupper($t)) ? mb_convert_case(mb_strtolower($t), MB_CASE_TITLE) : $t;
}

/** Local do trabalho. "Litoral Sul" vale para todos, então só aparece quando há bairro ou cidade. */
function place(array $p): string
{
    $l = trim($p['location'] ?? '');
    return preg_match('/^litoral\b/iu', $l) ? '' : $l;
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
    'location' => place($p),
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
  @keyframes kenburns { from { transform: scale(1.08); } to { transform: scale(1); } }
  .kenburns { animation: kenburns 9s ease-out both; }
  .grain::after { content:""; position:absolute; inset:0; pointer-events:none; opacity:.06;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }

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
  #waFloat { transition: opacity .25s, visibility .25s; }
  #waFloat.wa-off { opacity: 0; visibility: hidden; }

  /* Comparador antes/depois */
  .ba { --pos: 50%; }
  .ba .ba-before { clip-path: inset(0 calc(100% - var(--pos)) 0 0); }
  .ba .ba-line { left: var(--pos); }
  .ba input[type=range] { -webkit-appearance: none; appearance: none; background: transparent; cursor: ew-resize; }
  .ba input[type=range]::-webkit-slider-thumb { -webkit-appearance: none; width: 48px; height: 100vh; background: transparent; }
  .ba input[type=range]::-moz-range-thumb { width: 48px; height: 100vh; background: transparent; border: 0; }

  @media (prefers-reduced-motion: reduce) { .reveal { opacity:1; transform:none; transition:none; } .kenburns { animation:none; } }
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
<header id="topo" class="sticky top-0 z-40 border-b border-white/10 bg-ink">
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
  <img src="<?= e(img_url(setting('hero_image'))) ?>" alt="" class="kenburns absolute inset-0 size-full object-cover object-[86%_50%] lg:object-center" fetchpriority="high">
  <?php endif; ?>
  <div class="absolute inset-0 bg-gradient-to-t from-ink from-10% via-ink/80 via-55% to-ink/10 lg:from-0% lg:via-ink/65 lg:via-50% lg:to-ink/25"></div>
  <div class="absolute inset-0 bg-gradient-to-r from-ink/45 via-ink/20 to-transparent lg:from-ink/85 lg:via-ink/25"></div>

  <div class="relative border-b border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-3 flex flex-wrap gap-x-8 gap-y-1 text-sm text-cream/75">
      <span><?= e(setting('region')) ?></span>
      <span class="hidden sm:inline">Projeto, produção e instalação</span>
      <span class="ml-auto hidden md:inline"><?= e(setting('hours')) ?></span>
    </div>
  </div>

  <div class="relative flex-1 mx-auto w-full max-w-7xl px-5 lg:px-8 flex flex-col justify-end pb-14 pt-24">
    <h1 class="font-display font-light leading-[0.95] text-[clamp(3.2rem,10vw,8.6rem)] reveal">
      <?= e(soft_case(setting('hero_title_1', 'Seu ambiente,'))) ?><br>
      <em class="italic font-normal text-clay-light"><?= e(soft_case(setting('hero_title_2', 'sob medida.'))) ?></em>
    </h1>
    <div class="mt-10 grid lg:grid-cols-12 gap-10 items-end">
      <p class="lg:col-span-5 text-lg text-cream/80 leading-relaxed reveal"><?= e(setting('hero_subtitle')) ?></p>
      <div class="lg:col-span-7 flex flex-col sm:flex-row lg:justify-end gap-3 reveal">
        <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full bg-wa text-ink px-4 sm:px-7 py-4 font-semibold hover:brightness-110 transition">
          <?= $waIcon ?> Pedir orçamento no WhatsApp
        </a>
        <a href="#trabalhos" class="inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full border border-cream/40 px-4 sm:px-7 py-4 font-medium hover:bg-cream hover:text-ink transition">
          Ver trabalhos feitos <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- ============ SERVIÇOS (claro) ============ -->
<section id="servicos" class="py-24 lg:py-32 bg-linen text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-16">
      <div class="lg:col-span-6 reveal">
        <h2 class="<?= $h2 ?>">Tudo para janelas e varandas, da instalação à manutenção.</h2>
      </div>
      <p class="lg:col-span-5 lg:col-start-8 self-end text-ink/65 text-lg leading-relaxed reveal">Escolha o serviço e chame no WhatsApp: a mensagem já vai pronta. Fazemos visita técnica para medir e mostrar amostras de tecidos e modelos.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php foreach ($mainServices as $sv): ?>
      <article class="group bg-white flex flex-col shadow-[0_1px_0_rgba(0,0,0,.04),0_20px_40px_-28px_rgba(40,25,15,.35)] reveal">
        <div class="aspect-[16/10] sm:aspect-[4/3] overflow-hidden bg-sand">
          <?php if (!empty($sv['image'])): ?>
          <img src="<?= e(img_url($sv['image'])) ?>" alt="<?= e($sv['title']) ?>" loading="lazy" class="size-full object-cover group-hover:scale-105 transition duration-700">
          <?php endif; ?>
        </div>
        <div class="px-6 pt-6 pb-3 sm:px-7 sm:pt-7 flex flex-col flex-1">
          <p class="text-sm text-ink/65 mb-2"><?= e($sv['subtitle'] ?? '') ?></p>
          <h3 class="font-display text-[1.7rem] leading-tight mb-3"><?= e($sv['title']) ?></h3>
          <p class="text-ink/65 leading-relaxed flex-1"><?= e($sv['text'] ?? '') ?></p>
          <a href="<?= e(wa_link('Olá, Linares Decor! Gostaria de um orçamento de ' . mb_strtolower($sv['title']) . '.')) ?>" target="_blank" rel="noopener"
             class="mt-5 flex items-center gap-2 border-t border-ink/10 py-4 font-semibold group-hover:text-clay-dark transition">
            Orçar <?= e(mb_strtolower($sv['title'])) ?> <span class="transition group-hover:translate-x-1">→</span>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($repairs): ?>
<!-- ============ MANUTENÇÃO (faixa escura) ============ -->
<section id="manutencao" class="py-14 lg:py-20 bg-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-8 lg:gap-12">
    <div class="lg:col-span-4 reveal">
      <h2 class="font-display font-light text-3xl sm:text-4xl leading-tight">Já tem e precisa de conserto?</h2>
      <p class="mt-4 text-cream/70 leading-relaxed">Também fazemos a manutenção. Mande uma foto do problema pelo WhatsApp.</p>
    </div>
    <ul class="lg:col-span-8 border-t border-white/15 reveal">
      <?php foreach ($repairs as $sv): ?>
      <li class="border-b border-white/15">
        <a href="<?= e(wa_link('Olá, Linares Decor! Preciso de ' . mb_strtolower($sv['title']) . '.')) ?>" target="_blank" rel="noopener"
           class="group grid sm:grid-cols-[13rem_1fr_auto] items-baseline gap-x-6 gap-y-1 py-5">
          <span class="font-display text-2xl group-hover:text-clay-light transition"><?= e(preg_replace('/^(manutenção|conserto)\s+d[eao]s?\s+/iu', '', $sv['title'])) ?></span>
          <span class="text-cream/70"><?= e(($sv['subtitle'] ?? '') ?: ($sv['text'] ?? '')) ?></span>
          <span class="mt-1 sm:mt-0 font-semibold text-clay-light whitespace-nowrap">Pedir conserto <span aria-hidden="true">→</span></span>
        </a>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<!-- ============ PORTFÓLIO (claro) ============ -->
<section id="trabalhos" class="py-24 lg:py-32 bg-cream text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-12">
      <div class="lg:col-span-7 reveal">
        <h2 class="<?= $h2 ?>">Galeria de trabalhos</h2>
      </div>
      <p class="lg:col-span-4 lg:col-start-9 self-end text-ink/60 leading-relaxed reveal">Clique em um trabalho para ver todas as fotos. Gostou? Peça um orçamento parecido direto pelo WhatsApp.</p>
    </div>

    <?php $filter = 'filter-btn flex-auto sm:flex-none inline-flex items-center justify-center gap-1.5 min-h-11 rounded-full border border-ink/25 px-2.5 sm:px-5 text-sm font-medium transition'; ?>
    <div class="flex flex-wrap gap-1.5 sm:gap-2 mb-8 lg:mb-10 reveal" role="group" aria-label="Filtrar por categoria">
      <button class="<?= $filter ?> is-active" data-filter="all" aria-pressed="true">Todos <span class="hidden sm:inline opacity-60"><?= count($gallery) ?></span></button>
      <?php foreach ($cats as $key => $label): if (empty($catCount[$key])) continue; ?>
      <button class="<?= $filter ?>" data-filter="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?> <span class="hidden sm:inline opacity-60"><?= $catCount[$key] ?></span></button>
      <?php endforeach; ?>
    </div>

    <?php if (!$gallery): ?>
      <p class="text-ink/50 border border-dashed border-ink/15 p-12 text-center">Em breve, fotos dos nossos trabalhos.</p>
    <?php endif; ?>

    <?php
    // O primeiro trabalho aparece grande. No celular são 2 colunas, e o último ocupa a linha toda quando sobra sozinho.
    // Só os primeiros aparecem de início; o botão "Ver mais" mostra o resto.
    $limit = 9;
    $total = min(count($gallery), $limit);
    $rest = $total >= 3 ? $total - 1 : $total;
    ?>
    <div id="grid" class="grid grid-cols-2 lg:grid-cols-3 gap-x-4 gap-y-8 lg:gap-x-6 lg:gap-y-10">
      <?php foreach ($gallery as $i => $p): ?>
      <button type="button" class="project-card group reveal <?= $total >= 3 && $i === 0 ? 'is-big' : '' ?> <?= $rest % 2 && $i === $total - 1 ? 'is-wide' : '' ?> <?= $i >= $limit ? 'is-off' : '' ?>" data-cat="<?= e($p['category']) ?>" data-open="<?= e($p['id']) ?>">
        <span class="card-photo relative block overflow-hidden bg-sand">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="absolute inset-0 size-full object-cover group-hover:scale-[1.04] transition duration-[900ms] ease-out">
          <?php if (count($p['images']) > 1): ?><span class="absolute top-3 right-3 rounded-full bg-cream/90 text-ink text-xs font-semibold px-3 py-1"><?= count($p['images']) ?> fotos</span><?php endif; ?>
        </span>
        <span class="block pt-3 lg:pt-4">
          <span class="block text-sm text-ink/70 mb-1"><?= e($cats[$p['category']] ?? 'Outros') ?><?= place($p) !== '' ? ' · ' . e(place($p)) : '' ?></span>
          <span class="card-title block font-display leading-snug group-hover:text-clay-dark transition"><?= e($p['title']) ?></span>
        </span>
      </button>
      <?php endforeach; ?>
    </div>
    <div id="moreBox" class="mt-10 lg:mt-14 text-center <?= count($gallery) > $limit ? '' : 'hidden' ?>">
      <button type="button" id="moreBtn" data-step="<?= $limit ?>" class="inline-flex items-center justify-center rounded-full border border-ink/40 px-7 py-4 font-semibold hover:bg-ink hover:text-cream transition">Ver mais trabalhos</button>
    </div>
  </div>
</section>

<!-- ============ EMPRESA (escuro) ============ -->
<?php $photo = img_url(setting('about_image')); ?>
<section id="empresa" class="py-20 lg:py-28 bg-ink-2">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-10 lg:gap-16">
      <?php if ($photo !== ''): ?>
      <img src="<?= e($photo) ?>" alt="<?= e($company) ?>: loja e equipe" loading="lazy" class="lg:col-span-6 self-center w-full aspect-[4/3] object-cover reveal">
      <?php endif; ?>
      <div class="<?= $photo !== '' ? 'lg:col-span-6' : 'lg:col-span-7' ?> reveal">
        <h2 class="<?= $h2 ?> mb-7"><?= e(soft_case(setting('about_title'))) ?></h2>
        <div class="text-lg text-cream/75 leading-relaxed max-w-2xl"><?= nl(setting('about_text')) ?></div>
      </div>
      <ul class="self-end border-t border-white/15 <?= $photo !== '' ? 'lg:col-span-12 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-x-8' : 'lg:col-span-4 lg:col-start-9' ?> reveal">
        <?php foreach (['Visita técnica e medição no local', 'Amostras de tecidos e modelos', 'Instalação com equipe própria', 'Manutenção e conserto'] as $item): ?>
        <li class="border-b border-white/15 py-3.5 text-cream/90"><?= e($item) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="mt-12 lg:mt-16 bg-clay text-ink px-6 py-6 lg:px-8 flex flex-col lg:flex-row lg:items-center gap-x-10 gap-y-4 reveal">
      <p class="font-display text-2xl whitespace-nowrap">Visite a loja</p>
      <p class="lg:flex-1 font-medium leading-relaxed"><?= e(setting('address')) ?>, <?= e(preg_replace('/[\s,]*\d{5}-?\d{3}\s*$/', '', setting('city'))) ?><br><?= e(setting('hours')) ?></p>
      <a href="https://www.google.com/maps/dir/?api=1&destination=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener" class="self-start lg:self-auto inline-flex items-center gap-2 min-h-11 rounded-full bg-ink text-cream px-6 font-semibold whitespace-nowrap hover:bg-ink-3 transition">Como chegar <span aria-hidden="true">→</span></a>
    </div>
  </div>
</section>

<!-- ============ PROCESSO (claro) ============ -->
<section id="processo" class="py-24 lg:py-32 bg-linen text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="max-w-2xl mb-16 reveal">
      <h2 class="<?= $h2 ?>">Simples, do primeiro oi ao acabamento.</h2>
    </div>
    <ol class="grid md:grid-cols-2 lg:grid-cols-4 gap-6">
      <?php foreach ([
        ['Contato', 'Você chama no WhatsApp, conta o que precisa e manda fotos do ambiente, se quiser.'],
        ['Visita e medição', 'Vamos até o local, medimos com precisão e mostramos tecidos, cores e modelos.'],
        ['Orçamento e produção', 'Você aprova o orçamento e produzimos tudo sob medida para o seu espaço.'],
        ['Instalação', 'Nossa equipe instala, confere o acabamento e explica os cuidados de uso.'],
      ] as $i => [$t, $d]): ?>
      <li class="relative border-t border-ink/15 pt-8 reveal">
        <span class="font-display text-6xl text-clay leading-none"><?= $i + 1 ?></span>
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
        <h2 class="<?= $h2 ?>">Antes e depois</h2>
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
          <p class="text-sm opacity-70 mb-1.5"><?= e($cats[$p['category']] ?? 'Outros') ?></p>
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
    <h2 class="<?= $h2 ?> mb-14 reveal">O que dizem nossos clientes</h2>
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
$line = $cd ? 'border-ink/60 focus:border-clay-dark placeholder:text-ink/65' : 'border-white/55 focus:border-clay placeholder:text-cream/65';
$chip = $cd ? 'border-ink/50' : 'border-white/50';
$label = 'text-[15px] font-semibold';
?>
<!-- ============ ORÇAMENTO + CONTATO ============ -->
<section id="contato" class="py-24 lg:py-32 <?= $cd ? 'bg-ink' : 'bg-cream text-ink' ?>">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-12">
    <div class="lg:col-span-5 reveal">
      <h2 class="<?= $h2 ?> mb-6">Vamos deixar seu ambiente do seu jeito?</h2>
      <p class="<?= $cd ? 'text-cream/65' : 'text-ink/65' ?> text-lg leading-relaxed mb-10">Preencha e envie: a mensagem abre pronta no WhatsApp da <?= e($company) ?>.</p>

      <dl class="divide-y <?= $cd ? 'divide-white/10 border-white/10' : 'divide-ink/10 border-ink/10' ?> border-y">
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="text-sm opacity-70 pt-0.5">WhatsApp</dt><dd class="col-span-2"><a class="inline-block py-2.5 -my-2.5 font-semibold hover:text-clay" href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener"><?= e(setting('phone')) ?></a></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="text-sm opacity-70 pt-0.5">Endereço</dt><dd class="col-span-2"><?= e(setting('address')) ?><br><?= e(setting('city')) ?></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="text-sm opacity-70 pt-0.5">Horário</dt><dd class="col-span-2"><?= e(setting('hours')) ?></dd></div>
        <?php if (setting('email')): ?><div class="py-4 grid grid-cols-3 gap-4"><dt class="text-sm opacity-70 pt-0.5">E-mail</dt><dd class="col-span-2"><a class="hover:text-clay" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></dd></div><?php endif; ?>
      </dl>
      <?php $pill = 'inline-flex items-center min-h-11 rounded-full border px-5 text-sm font-medium transition ' . ($cd ? 'border-white/25 hover:bg-cream hover:text-ink' : 'border-ink/25 hover:bg-ink hover:text-cream'); ?>
      <div class="flex flex-wrap gap-3 mt-8">
        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Como chegar</a>
        <a href="tel:+<?= e(wa_number()) ?>" class="<?= $pill ?>">Ligar</a>
        <?php if (setting('instagram')): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Instagram</a><?php endif; ?>
        <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener" class="<?= $pill ?>">Facebook</a><?php endif; ?>
      </div>
    </div>

    <div class="lg:col-span-7 space-y-6 reveal">
      <form id="quoteForm" class="<?= $formBox ?> p-5 min-[375px]:p-7 sm:p-10 grid sm:grid-cols-2 gap-6">
        <p class="sm:col-span-2 font-display text-2xl">Pedido de orçamento</p>
        <label class="block sm:col-span-1">
          <span class="<?= $label ?>">Seu nome</span>
          <input name="nome" required autocomplete="name" class="mt-2 w-full rounded-md bg-transparent border <?= $line ?> px-4 py-3 focus:outline-2 focus:outline-offset-1 focus:outline-clay-dark transition" placeholder="Como podemos te chamar?">
        </label>
        <label class="block sm:col-span-1">
          <span class="<?= $label ?>">Bairro / cidade</span>
          <input name="local" autocomplete="address-level2" class="mt-2 w-full rounded-md bg-transparent border <?= $line ?> px-4 py-3 focus:outline-2 focus:outline-offset-1 focus:outline-clay-dark transition" placeholder="Ex.: Centro, Itanhaém">
        </label>
        <fieldset class="sm:col-span-2">
          <legend class="<?= $label ?> mb-3">O que você precisa?</legend>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($services as $sv): ?>
            <label class="cursor-pointer">
              <input type="checkbox" name="servico" value="<?= e($sv['title']) ?>" class="peer sr-only">
              <span class="inline-flex items-center min-h-11 rounded-full border <?= $chip ?> px-4 text-[15px] peer-checked:bg-clay peer-checked:border-clay peer-checked:text-ink peer-focus-visible:ring-2 ring-offset-2 ring-clay-dark transition"><?= e($sv['title']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="block sm:col-span-2">
          <span class="<?= $label ?>">Detalhes (opcional)</span>
          <textarea name="msg" rows="3" class="mt-2 w-full rounded-md bg-transparent border <?= $line ?> px-4 py-3 focus:outline-2 focus:outline-offset-1 focus:outline-clay-dark transition resize-none" placeholder="Quantas janelas, medidas aproximadas, cor desejada..."></textarea>
        </label>
        <button class="sm:col-span-2 mt-2 inline-flex items-center justify-center gap-3 whitespace-nowrap rounded-full bg-wa text-ink px-4 sm:px-7 py-4 font-semibold hover:brightness-110 transition">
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
      <p class="text-cream/80 mt-6">Instalação · Manutenção · Orçamento grátis</p>
      <p class="text-cream/60 mt-3 max-w-sm"><?= e(setting('tagline')) ?> em <?= e(preg_replace('/[\s,]*\d{5}-?\d{3}\s*$/', '', setting('city'))) ?>.</p>
    </div>
    <?php $fl = 'flex items-center min-h-11 md:min-h-9 hover:text-cream transition'; ?>
    <nav class="md:col-span-3 text-cream/70" aria-label="Rodapé">
      <p class="font-semibold text-cream mb-2">Navegação</p>
      <a class="<?= $fl ?>" href="#servicos">Serviços</a>
      <a class="<?= $fl ?>" href="#trabalhos">Trabalhos</a>
      <a class="<?= $fl ?>" href="#empresa">Empresa</a>
      <a class="<?= $fl ?>" href="#contato">Contato</a>
    </nav>
    <div class="md:col-span-4 text-cream/70">
      <p class="font-semibold text-cream mb-2">Contato</p>
      <a class="<?= $fl ?>" href="tel:+<?= e(wa_number()) ?>"><?= e(setting('phone')) ?></a>
      <a class="<?= $fl ?> py-2 leading-relaxed" href="https://www.google.com/maps/dir/?api=1&destination=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener"><?= e(setting('address')) ?>, <?= e(setting('city')) ?></a>
      <p class="py-2"><?= e(setting('hours')) ?></p>
    </div>
  </div>
  <div class="border-t border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-6 flex flex-wrap items-center justify-between gap-3 text-sm text-cream/60">
      <span>© <?= date('Y') ?> <?= e($company) ?></span>
      <a href="admin/" class="inline-flex items-center min-h-11 hover:text-cream">Área administrativa</a>
    </div>
  </div>
</footer>

<!-- WhatsApp flutuante -->
<a id="waFloat" href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
   class="wa-off fixed bottom-5 right-5 z-30 rounded-full shadow-xl">
  <span class="grid place-items-center size-14 rounded-full bg-wa text-ink hover:brightness-110 transition">
    <svg class="size-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.3-1.7A11.8 11.8 0 0 0 24 12a11.7 11.7 0 0 0-3.6-8.4z"/></svg>
  </span>
</a>

<!-- Lightbox -->
<div id="lightbox" class="fixed inset-0 z-50 hidden bg-ink/97 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="lbTitle">
  <div class="h-full flex flex-col lg:flex-row">
    <button id="lbClose" class="absolute top-3 right-3 z-10 size-12 grid place-items-center rounded-full bg-ink/85 border border-white/30 text-xl hover:bg-cream hover:text-ink transition" aria-label="Fechar">✕</button>
    <div id="lbStage" class="relative flex-1 min-h-0 flex items-center justify-center p-4 pt-18 lg:p-10">
      <img id="lbImg" src="" alt="" class="max-h-full max-w-full object-contain">
      <button id="lbPrev" class="absolute left-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center rounded-full bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Foto anterior">←</button>
      <button id="lbNext" class="absolute right-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center rounded-full bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Próxima foto">→</button>
      <span id="lbCount" class="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-ink/75 px-3 py-1 text-sm text-cream"></span>
    </div>
    <aside class="lg:w-[400px] shrink-0 border-t lg:border-t-0 lg:border-l border-white/10 flex flex-col max-h-[48dvh] lg:max-h-none lg:h-full bg-ink">
      <div class="flex-1 min-h-0 overflow-y-auto p-6 lg:p-10 lg:pt-20">
        <h3 id="lbTitle" class="font-display text-2xl lg:text-3xl leading-tight mb-1 lg:pr-6"></h3>
        <p class="text-sm text-cream/70 mb-4"><span id="lbCat"></span><span id="lbLoc"></span></p>
        <p id="lbDesc" class="text-cream/80 leading-relaxed"></p>
        <div id="lbThumbs" class="grid grid-cols-4 gap-2 mt-6 p-0.5"></div>
      </div>
      <div class="shrink-0 border-t border-white/10 p-4 lg:p-6">
        <a id="lbWa" href="#" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-full bg-wa text-ink px-5 py-4 font-semibold hover:brightness-110 transition"><?= $waIcon ?> Quero um orçamento parecido</a>
      </div>
    </aside>
  </div>
</div>

<style>
  .filter-btn.is-active { background: var(--color-ink); color: var(--color-cream); border-color: var(--color-ink); }
  .filter-btn:not(.is-active):hover { border-color: var(--color-ink); }
  /* Galeria: um trabalho grande e os outros menores */
  .project-card { display: flex; flex-direction: column; text-align: left; }
  .project-card.is-off { display: none; }
  .card-photo { width: 100%; aspect-ratio: 4 / 5; }
  .card-title { font-size: 1.125rem; }
  .project-card.is-big, .project-card.is-wide { grid-column: span 2; }
  .is-big .card-photo { aspect-ratio: 1; }
  .is-wide .card-photo { aspect-ratio: 16 / 10; }
  .is-big .card-title { font-size: 1.6rem; }
  @media (min-width: 1024px) {
    .card-photo, .is-wide .card-photo { aspect-ratio: 1; }
    .card-title { font-size: 1.35rem; }
    .project-card.is-wide { grid-column: auto; }
    .project-card.is-big { grid-row: span 2; }
    .is-big .card-photo { aspect-ratio: auto; flex: 1; }
    .is-big .card-title { font-size: 2.1rem; }
  }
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
