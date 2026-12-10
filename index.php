<?php
require __DIR__ . '/includes/bootstrap.php';

$s = settings();
$services = load_data('services');
usort($services, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
$projects = load_data('projects');
usort($projects, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));
$featured = array_values(array_filter($projects, fn($p) => !empty($p['featured']) && !empty($p['images'])));
if (!$featured) $featured = array_slice(array_values(array_filter($projects, fn($p) => !empty($p['images']))), 0, 3);
$testimonials = load_data('testimonials');
$cats = categories();
$catCount = [];
foreach ($projects as $p) $catCount[$p['category']] = ($catCount[$p['category']] ?? 0) + 1;

$waDefault = setting('wa_default_message', 'Olá! Vim pelo site e gostaria de fazer um orçamento.');
$company = setting('company', 'Linares Decor');
$mapQuery = setting('address') . ', ' . setting('city');
$pageTitle = $company . ' | ' . setting('tagline');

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
?>
<!doctype html>
<html lang="pt-BR">
<head>
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($company) ?> em <?= e(setting('city')) ?>: <?= e(setting('tagline')) ?>. Orçamento pelo WhatsApp <?= e(setting('phone')) ?>.">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e(setting('hero_subtitle')) ?>">
<?php if (setting('hero_image')): ?><meta property="og:image" content="<?= e(img_url(setting('hero_image'))) ?>"><?php endif; ?>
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
  .marquee { animation: marquee 38s linear infinite; }
  @keyframes kenburns { from { transform: scale(1.08); } to { transform: scale(1); } }
  .kenburns { animation: kenburns 9s ease-out both; }
  .grain::after { content:""; position:absolute; inset:0; pointer-events:none; opacity:.07;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E"); }
  .no-scrollbar::-webkit-scrollbar { display:none; } .no-scrollbar { scrollbar-width:none; }
  @media (prefers-reduced-motion: reduce) { .reveal { opacity:1; transform:none; transition:none; } .marquee, .kenburns { animation:none; } }
</style>
</head>
<body class="bg-ink text-cream overflow-x-clip selection:bg-clay selection:text-ink">

<?php if (setting('notice')): ?>
<div class="bg-clay text-ink text-center text-sm font-medium px-4 py-2 relative z-50"><?= e(setting('notice')) ?></div>
<?php endif; ?>

<!-- ============ CABEÇALHO ============ -->
<header id="topo" class="sticky top-0 z-40 border-b border-white/10 bg-ink/85 backdrop-blur-md">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 h-16 flex items-center justify-between gap-6">
    <a href="#inicio" class="hover:opacity-85 transition" aria-label="<?= e($company) ?> — início">
      <?= logo_full($company) ?>
    </a>
    <nav class="hidden lg:flex items-center gap-7 label-mono text-cream/70 whitespace-nowrap">
      <a href="#servicos" class="hover:text-cream transition">Serviços</a>
      <a href="#trabalhos" class="hover:text-cream transition">Trabalhos</a>
      <a href="#empresa" class="hover:text-cream transition">Empresa</a>
      <a href="#processo" class="hover:text-cream transition">Como funciona</a>
      <a href="#contato" class="hover:text-cream transition">Contato</a>
    </nav>
    <div class="flex items-center gap-3">
      <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="hidden sm:inline-flex items-center gap-2 bg-cream text-ink px-4 py-2.5 label-mono font-medium hover:bg-clay transition">
        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.3-1.7A11.8 11.8 0 0 0 24 12a11.7 11.7 0 0 0-3.6-8.4z"/></svg>
        Orçamento
      </a>
      <button id="menuBtn" class="lg:hidden size-10 grid place-items-center border border-white/20" aria-label="Abrir menu" aria-expanded="false">
        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
    </div>
  </div>
  <nav id="mobileMenu" class="hidden lg:hidden border-t border-white/10 bg-ink px-5 py-4 flex-col gap-1 label-mono">
    <a href="#servicos" class="py-3 border-b border-white/5">Serviços</a>
    <a href="#trabalhos" class="py-3 border-b border-white/5">Trabalhos</a>
    <a href="#empresa" class="py-3 border-b border-white/5">Empresa</a>
    <a href="#processo" class="py-3 border-b border-white/5">Como funciona</a>
    <a href="#contato" class="py-3">Contato</a>
  </nav>
</header>

<main>
<!-- ============ HERO ============ -->
<section id="inicio" class="relative min-h-[calc(100svh-4rem)] flex flex-col overflow-hidden grain">
  <?php if (setting('hero_image')): ?>
  <img src="<?= e(img_url(setting('hero_image'))) ?>" alt="" class="kenburns absolute inset-0 size-full object-cover" fetchpriority="high">
  <?php endif; ?>
  <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/70 to-ink/30"></div>
  <div class="absolute inset-0 bg-gradient-to-r from-ink/80 via-ink/20 to-transparent"></div>

  <div class="relative border-b border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-3 flex flex-wrap gap-x-6 gap-y-1 label-mono text-cream/60">
      <span><?= e(setting('region')) ?></span>
      <span class="hidden sm:inline text-cream/25">|</span>
      <span class="hidden sm:inline">Projeto, produção e instalação</span>
      <span class="ml-auto hidden md:inline"><?= e(setting('hours')) ?></span>
    </div>
  </div>

  <div class="relative flex-1 mx-auto w-full max-w-7xl px-5 lg:px-8 flex flex-col justify-end pb-14 pt-24">
    <p class="label-mono text-clay mb-6 reveal">Decoração sob medida no litoral paulista</p>
    <h1 class="font-display font-extrabold leading-[0.86] tracking-tight text-[clamp(3.4rem,13vw,11rem)] reveal">
      <?= e(setting('hero_title_1', 'LINARES')) ?><br>
      <span class="text-transparent [-webkit-text-stroke:1.5px_var(--color-cream)]"><?= e(setting('hero_title_2', 'DECOR')) ?></span>
    </h1>
    <div class="mt-10 grid lg:grid-cols-12 gap-10 items-end">
      <p class="lg:col-span-5 text-lg text-cream/80 leading-relaxed reveal"><?= e(setting('hero_subtitle')) ?></p>
      <div class="lg:col-span-7 flex flex-col sm:flex-row lg:justify-end gap-3 reveal">
        <a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-3 bg-wa text-ink px-7 py-4 label-mono font-semibold hover:brightness-110 transition">
          <span class="size-2 rounded-full bg-ink animate-pulse"></span> Pedir orçamento no WhatsApp
        </a>
        <a href="#trabalhos" class="inline-flex items-center justify-center gap-3 border border-cream/40 px-7 py-4 label-mono hover:bg-cream hover:text-ink transition">
          Ver trabalhos feitos <span aria-hidden="true">→</span>
        </a>
      </div>
    </div>
    <dl class="mt-14 grid grid-cols-3 max-w-xl border-t border-white/15 reveal">
      <?php for ($i = 1; $i <= 3; $i++): ?>
      <div class="pt-5 <?= $i > 1 ? 'pl-5 border-l border-white/15' : '' ?>">
        <dt class="font-display text-2xl sm:text-3xl font-bold"><?= e(setting("stat{$i}_value")) ?></dt>
        <dd class="label-mono text-stone mt-1"><?= e(setting("stat{$i}_label")) ?></dd>
      </div>
      <?php endfor; ?>
    </dl>
  </div>
</section>

<!-- ============ FAIXA ============ -->
<div class="bg-clay text-ink overflow-hidden border-y border-black/20" aria-hidden="true">
  <div class="marquee flex w-max whitespace-nowrap py-4 font-display font-bold text-xl tracking-wide">
    <?php for ($k = 0; $k < 2; $k++): foreach (['Cortinas', 'Persianas', 'Toldos', 'Manutenção', 'Blackout', 'Rolô', 'Double Vision', 'Cortina Wave', 'Instalação', 'Conserto'] as $w): ?>
      <span class="px-6"><?= e($w) ?></span><span class="opacity-50">✦</span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- ============ SERVIÇOS ============ -->
<section id="servicos" class="py-24 lg:py-32 bg-cream text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-16">
      <div class="lg:col-span-5 reveal">
        <p class="label-mono text-clay-dark mb-4">Serviços // O que fazemos</p>
        <h2 class="font-display font-bold text-4xl sm:text-5xl leading-[1.02] tracking-tight">TUDO PARA JANELAS E VARANDAS, DA INSTALAÇÃO À MANUTENÇÃO.</h2>
      </div>
      <p class="lg:col-span-5 lg:col-start-8 self-end text-ink/70 text-lg leading-relaxed reveal">Escolha o serviço e chame no WhatsApp: a mensagem já vai pronta. Fazemos visita técnica para medir e mostrar amostras de tecidos e modelos.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-px bg-ink/15 border border-ink/15">
      <?php foreach ($services as $i => $sv): ?>
      <article class="group bg-cream flex flex-col reveal">
        <div class="relative aspect-[4/3] overflow-hidden bg-sand">
          <?php if (!empty($sv['image'])): ?>
          <img src="<?= e(img_url($sv['image'])) ?>" alt="<?= e($sv['title']) ?>" loading="lazy" class="size-full object-cover grayscale-[35%] group-hover:grayscale-0 group-hover:scale-105 transition duration-700">
          <?php endif; ?>
          <span class="absolute top-4 left-4 bg-ink text-cream label-mono px-2.5 py-1"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="p-7 flex flex-col flex-1">
          <p class="label-mono text-stone mb-2"><?= e($sv['subtitle'] ?? '') ?></p>
          <h3 class="font-display font-bold text-2xl mb-3"><?= e($sv['title']) ?></h3>
          <p class="text-ink/70 leading-relaxed flex-1"><?= e($sv['text'] ?? '') ?></p>
          <a href="<?= e(wa_link('Olá, Linares Decor! Gostaria de um orçamento de ' . mb_strtolower($sv['title']) . '.')) ?>" target="_blank" rel="noopener"
             class="mt-6 inline-flex items-center justify-between border-t border-ink/15 pt-5 label-mono font-medium group-hover:text-clay-dark transition">
            Orçar <?= e(mb_strtolower($sv['title'])) ?> <span class="transition group-hover:translate-x-1">→</span>
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($featured): ?>
<!-- ============ DESTAQUES ============ -->
<section class="py-24 lg:py-32 bg-ink-2 border-b border-white/10" id="destaques">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="flex flex-wrap items-end justify-between gap-6 mb-12 reveal">
      <div>
        <p class="label-mono text-clay mb-4">Curadoria // Trabalhos em destaque</p>
        <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight">PROJETOS ENTREGUES</h2>
      </div>
      <div class="flex items-center gap-5">
        <span class="label-mono text-cream/60"><span id="featIdx">01</span> / <?= str_pad((string) count($featured), 2, '0', STR_PAD_LEFT) ?></span>
        <button id="featPrev" class="size-12 grid place-items-center border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Anterior">←</button>
        <button id="featNext" class="size-12 grid place-items-center border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Próximo">→</button>
      </div>
    </div>

    <div id="featTrack" class="relative">
      <?php foreach ($featured as $i => $p): ?>
      <article class="feat-slide grid lg:grid-cols-12 gap-0 border border-white/10 <?= $i ? 'hidden' : '' ?>" data-index="<?= $i ?>">
        <button type="button" class="lg:col-span-7 relative aspect-[4/3] lg:aspect-auto lg:min-h-[520px] overflow-hidden group" data-open="<?= e($p['id']) ?>" aria-label="Ver fotos de <?= e($p['title']) ?>">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="absolute inset-0 size-full object-cover group-hover:scale-105 transition duration-700">
          <span class="absolute bottom-4 left-4 bg-ink/80 backdrop-blur label-mono px-3 py-1.5"><?= count($p['images']) ?> foto<?= count($p['images']) > 1 ? 's' : '' ?> // ampliar</span>
        </button>
        <div class="lg:col-span-5 p-8 lg:p-12 flex flex-col">
          <div class="flex items-center gap-3 label-mono text-cream/60 mb-8">
            <span class="size-2 rounded-full bg-wa"></span> Concluído
            <span class="text-cream/25">|</span> <?= e($cats[$p['category']] ?? 'Outros') ?>
          </div>
          <p class="label-mono text-clay mb-3"><?= e($p['location'] ?? '') ?></p>
          <h3 class="font-display font-bold text-3xl lg:text-4xl leading-tight mb-6"><?= e(mb_strtoupper($p['title'])) ?></h3>
          <p class="text-cream/70 leading-relaxed"><?= e($p['description'] ?? '') ?></p>
          <dl class="grid grid-cols-2 gap-px bg-white/10 border border-white/10 mt-8">
            <div class="bg-ink-2 p-4"><dt class="label-mono text-stone">Categoria</dt><dd class="mt-1 font-medium"><?= e($cats[$p['category']] ?? 'Outros') ?></dd></div>
            <div class="bg-ink-2 p-4"><dt class="label-mono text-stone">Execução</dt><dd class="mt-1 font-medium"><?= e($company) ?></dd></div>
          </dl>
          <div class="mt-auto pt-10 flex flex-col sm:flex-row gap-3">
            <button type="button" data-open="<?= e($p['id']) ?>" class="flex-1 border border-cream/30 px-5 py-3.5 label-mono hover:bg-cream hover:text-ink transition">Ver fotos</button>
            <a href="<?= e(wa_link('Olá! Vi o trabalho "' . $p['title'] . '" no site e quero um orçamento parecido.')) ?>" target="_blank" rel="noopener" class="flex-1 text-center bg-cream text-ink px-5 py-3.5 label-mono font-medium hover:bg-clay transition">Quero um igual</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ PORTFÓLIO ============ -->
<section id="trabalhos" class="py-24 lg:py-32">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="grid lg:grid-cols-12 gap-8 mb-12">
      <div class="lg:col-span-7 reveal">
        <p class="label-mono text-clay mb-4">Acervo // Serviços já realizados</p>
        <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight leading-[1.02]">GALERIA DE TRABALHOS</h2>
      </div>
      <p class="lg:col-span-4 lg:col-start-9 self-end text-cream/60 leading-relaxed reveal">Clique em um trabalho para ver todas as fotos. Gostou? Peça um orçamento parecido direto pelo WhatsApp.</p>
    </div>

    <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 mb-10 reveal" role="tablist" aria-label="Filtrar por categoria">
      <button class="filter-btn is-active shrink-0 border border-white/20 px-4 py-2.5 label-mono transition" data-filter="all">Todos <sup class="text-clay"><?= count($projects) ?></sup></button>
      <?php foreach ($cats as $key => $label): if (empty($catCount[$key])) continue; ?>
      <button class="filter-btn shrink-0 border border-white/20 px-4 py-2.5 label-mono transition" data-filter="<?= e($key) ?>"><?= e($label) ?> <sup class="text-clay"><?= $catCount[$key] ?></sup></button>
      <?php endforeach; ?>
    </div>

    <?php if (!$projects): ?>
      <p class="text-cream/50 border border-dashed border-white/15 p-12 text-center">Em breve, fotos dos nossos trabalhos.</p>
    <?php endif; ?>

    <div id="grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($projects as $p): if (empty($p['images'])) continue; ?>
      <button type="button" class="project-card group text-left reveal" data-cat="<?= e($p['category']) ?>" data-open="<?= e($p['id']) ?>">
        <div class="relative aspect-[4/5] overflow-hidden bg-ink-3">
          <img src="<?= e(img_url($p['images'][0])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="size-full object-cover group-hover:scale-105 transition duration-700">
          <div class="absolute inset-0 bg-gradient-to-t from-ink/90 via-ink/10 to-transparent opacity-80 group-hover:opacity-100 transition"></div>
          <span class="absolute top-4 left-4 bg-cream text-ink label-mono px-2.5 py-1"><?= e($cats[$p['category']] ?? 'Outros') ?></span>
          <?php if (count($p['images']) > 1): ?><span class="absolute top-4 right-4 bg-ink/70 backdrop-blur label-mono px-2.5 py-1">+<?= count($p['images']) - 1 ?></span><?php endif; ?>
          <div class="absolute bottom-0 inset-x-0 p-5">
            <p class="label-mono text-cream/60 mb-1"><?= e($p['location'] ?? '') ?></p>
            <h3 class="font-display font-bold text-xl leading-tight"><?= e($p['title']) ?></h3>
            <span class="mt-3 inline-flex label-mono text-clay opacity-0 -translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 transition">Ver fotos →</span>
          </div>
        </div>
      </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ EMPRESA ============ -->
<section id="empresa" class="py-24 lg:py-32 bg-cream text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
    <div class="lg:col-span-5 relative reveal">
      <?php if (setting('about_image')): ?>
      <img src="<?= e(img_url(setting('about_image'))) ?>" alt="Ambiente decorado pela <?= e($company) ?>" loading="lazy" class="w-full aspect-[4/5] object-cover">
      <?php endif; ?>
      <div class="absolute -bottom-6 -right-4 sm:-right-8 bg-ink text-cream p-6 max-w-[16rem]">
        <p class="label-mono text-clay mb-2">Loja física</p>
        <p class="text-sm leading-relaxed"><?= e(setting('address')) ?><br><?= e(setting('city')) ?></p>
      </div>
    </div>
    <div class="lg:col-span-7 reveal">
      <p class="label-mono text-clay-dark mb-4">A empresa // <?= e($company) ?></p>
      <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight leading-[1.02] mb-8"><?= e(mb_strtoupper(setting('about_title'))) ?></h2>
      <div class="text-lg text-ink/75 leading-relaxed space-y-4"><?= nl(setting('about_text')) ?></div>
      <?php if (setting('about_quote')): ?>
      <blockquote class="mt-10 border-l-2 border-clay pl-6">
        <p class="font-display text-2xl leading-snug">“<?= e(setting('about_quote')) ?>”</p>
        <footer class="label-mono text-stone mt-3">— <?= e($company) ?></footer>
      </blockquote>
      <?php endif; ?>
      <ul class="mt-10 grid sm:grid-cols-2 gap-3 text-ink/80">
        <?php foreach (['Visita técnica e medição no local', 'Amostras de tecidos e modelos', 'Produção sob medida', 'Instalação com equipe própria', 'Manutenção de cortinas, persianas e toldos', 'Atendimento em Itanhaém e região'] as $item): ?>
        <li class="flex items-start gap-3"><span class="mt-2 size-1.5 bg-clay shrink-0"></span><?= e($item) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<!-- ============ PROCESSO ============ -->
<section id="processo" class="py-24 lg:py-32">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <div class="max-w-2xl mb-16 reveal">
      <p class="label-mono text-clay mb-4">Como funciona // Do contato à instalação</p>
      <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight leading-[1.02]">SIMPLES, DO PRIMEIRO OI AO ACABAMENTO.</h2>
    </div>
    <ol class="grid md:grid-cols-2 lg:grid-cols-4 border-t border-white/15">
      <?php foreach ([
        ['Contato', 'Você chama no WhatsApp, conta o que precisa e manda fotos do ambiente, se quiser.'],
        ['Visita & medição', 'Vamos até o local, medimos com precisão e mostramos tecidos, cores e modelos.'],
        ['Orçamento & produção', 'Você aprova o orçamento e produzimos tudo sob medida para o seu espaço.'],
        ['Instalação', 'Nossa equipe instala, confere o acabamento e explica os cuidados de uso.'],
      ] as $i => [$t, $d]): ?>
      <li class="py-10 pr-8 <?= $i ? 'lg:pl-8 lg:border-l' : '' ?> border-white/15 border-b lg:border-b-0 reveal">
        <span class="font-display text-6xl font-bold text-clay/90"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h3 class="font-display font-bold text-xl mt-6 mb-3 uppercase"><?= e($t) ?></h3>
        <p class="text-cream/60 leading-relaxed"><?= e($d) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<?php if ($testimonials): ?>
<!-- ============ DEPOIMENTOS ============ -->
<section class="py-24 lg:py-32 bg-ink-2 border-y border-white/10">
  <div class="mx-auto max-w-7xl px-5 lg:px-8">
    <p class="label-mono text-clay mb-4 reveal">Clientes // O que dizem</p>
    <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight mb-14 reveal">DEPOIMENTOS</h2>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($testimonials as $t): ?>
      <figure class="border border-white/10 p-8 flex flex-col reveal">
        <div class="text-clay tracking-widest mb-5" aria-label="<?= (int) ($t['rating'] ?? 5) ?> de 5 estrelas"><?= str_repeat('★', (int) ($t['rating'] ?? 5)) ?><span class="text-white/15"><?= str_repeat('★', 5 - (int) ($t['rating'] ?? 5)) ?></span></div>
        <blockquote class="text-cream/80 leading-relaxed flex-1">“<?= e($t['text']) ?>”</blockquote>
        <figcaption class="mt-6 pt-5 border-t border-white/10">
          <span class="font-semibold"><?= e($t['name']) ?></span>
          <?php if (!empty($t['place'])): ?><span class="block label-mono text-stone mt-1"><?= e($t['place']) ?></span><?php endif; ?>
        </figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ============ ORÇAMENTO + CONTATO ============ -->
<section id="contato" class="py-24 lg:py-32 bg-cream text-ink">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 grid lg:grid-cols-12 gap-12">
    <div class="lg:col-span-5 reveal">
      <p class="label-mono text-clay-dark mb-4">Orçamento // Sem compromisso</p>
      <h2 class="font-display font-bold text-4xl sm:text-5xl tracking-tight leading-[1.02] mb-6">VAMOS DEIXAR SEU AMBIENTE DO SEU JEITO?</h2>
      <p class="text-ink/70 text-lg leading-relaxed mb-10">Preencha e envie: a mensagem abre pronta no WhatsApp da <?= e($company) ?>.</p>

      <dl class="divide-y divide-ink/10 border-y border-ink/10">
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="label-mono text-stone pt-1">WhatsApp</dt><dd class="col-span-2"><a class="font-semibold hover:text-clay-dark" href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener"><?= e(setting('phone')) ?></a></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="label-mono text-stone pt-1">Endereço</dt><dd class="col-span-2"><?= e(setting('address')) ?><br><?= e(setting('city')) ?></dd></div>
        <div class="py-4 grid grid-cols-3 gap-4"><dt class="label-mono text-stone pt-1">Horário</dt><dd class="col-span-2"><?= e(setting('hours')) ?></dd></div>
        <?php if (setting('email')): ?><div class="py-4 grid grid-cols-3 gap-4"><dt class="label-mono text-stone pt-1">E-mail</dt><dd class="col-span-2"><a class="hover:text-clay-dark" href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></dd></div><?php endif; ?>
      </dl>
      <div class="flex flex-wrap gap-3 mt-8">
        <a href="https://www.google.com/maps/dir/?api=1&destination=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener" class="border border-ink/30 px-5 py-3 label-mono hover:bg-ink hover:text-cream transition">Como chegar</a>
        <a href="tel:+<?= e(wa_number()) ?>" class="border border-ink/30 px-5 py-3 label-mono hover:bg-ink hover:text-cream transition">Ligar</a>
        <?php if (setting('instagram')): ?><a href="<?= e(setting('instagram')) ?>" target="_blank" rel="noopener" class="border border-ink/30 px-5 py-3 label-mono hover:bg-ink hover:text-cream transition">Instagram</a><?php endif; ?>
        <?php if (setting('facebook')): ?><a href="<?= e(setting('facebook')) ?>" target="_blank" rel="noopener" class="border border-ink/30 px-5 py-3 label-mono hover:bg-ink hover:text-cream transition">Facebook</a><?php endif; ?>
      </div>
    </div>

    <div class="lg:col-span-7 space-y-6 reveal">
      <form id="quoteForm" class="bg-ink text-cream p-7 sm:p-10 grid sm:grid-cols-2 gap-5">
        <label class="block sm:col-span-1">
          <span class="label-mono text-stone">Seu nome</span>
          <input name="nome" required autocomplete="name" class="mt-2 w-full bg-transparent border-b border-white/25 py-3 outline-none focus:border-clay transition" placeholder="Como podemos te chamar?">
        </label>
        <label class="block sm:col-span-1">
          <span class="label-mono text-stone">Bairro / cidade</span>
          <input name="local" autocomplete="address-level2" class="mt-2 w-full bg-transparent border-b border-white/25 py-3 outline-none focus:border-clay transition" placeholder="Ex.: Centro, Itanhaém">
        </label>
        <fieldset class="sm:col-span-2">
          <legend class="label-mono text-stone mb-3">O que você precisa?</legend>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($services as $sv): ?>
            <label class="cursor-pointer">
              <input type="checkbox" name="servico" value="<?= e($sv['title']) ?>" class="peer sr-only">
              <span class="inline-block border border-white/20 px-4 py-2 text-sm peer-checked:bg-clay peer-checked:border-clay peer-checked:text-ink peer-focus-visible:ring-2 ring-clay transition"><?= e($sv['title']) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <label class="block sm:col-span-2">
          <span class="label-mono text-stone">Detalhes (opcional)</span>
          <textarea name="msg" rows="3" class="mt-2 w-full bg-transparent border-b border-white/25 py-3 outline-none focus:border-clay transition resize-none" placeholder="Quantas janelas, medidas aproximadas, cor desejada..."></textarea>
        </label>
        <button class="sm:col-span-2 mt-2 inline-flex items-center justify-center gap-3 bg-wa text-ink px-7 py-4 label-mono font-semibold hover:brightness-110 transition">
          Enviar pelo WhatsApp →
        </button>
      </form>
      <iframe title="Mapa da <?= e($company) ?>" class="w-full h-72 grayscale contrast-125 border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://www.google.com/maps?q=<?= e(rawurlencode($mapQuery)) ?>&output=embed"></iframe>
    </div>
  </div>
</section>
</main>

<!-- ============ RODAPÉ ============ -->
<footer class="border-t border-white/10">
  <div class="mx-auto max-w-7xl px-5 lg:px-8 py-16 grid md:grid-cols-12 gap-10">
    <div class="md:col-span-5">
      <?= logo_full($company, 'lg') ?>
      <p class="label-mono text-stone mt-6">Toldos // Cortinas // Persianas // Manutenção</p>
      <p class="text-cream/60 mt-4 max-w-sm"><?= e(setting('tagline')) ?> em <?= e(setting('city')) ?>.</p>
    </div>
    <div class="md:col-span-3 label-mono text-cream/60 space-y-3">
      <p class="text-cream">Navegação</p>
      <a class="block hover:text-cream" href="#servicos">Serviços</a>
      <a class="block hover:text-cream" href="#trabalhos">Trabalhos</a>
      <a class="block hover:text-cream" href="#empresa">Empresa</a>
      <a class="block hover:text-cream" href="#contato">Contato</a>
    </div>
    <div class="md:col-span-4 text-cream/60 space-y-2 text-sm">
      <p class="label-mono text-cream mb-3">Contato</p>
      <p><?= e(setting('address')) ?> — <?= e(setting('city')) ?></p>
      <p><?= e(setting('phone')) ?></p>
      <p><?= e(setting('hours')) ?></p>
    </div>
  </div>
  <div class="border-t border-white/10">
    <div class="mx-auto max-w-7xl px-5 lg:px-8 py-6 flex flex-wrap justify-between gap-3 label-mono text-cream/40">
      <span>© <?= date('Y') ?> <?= e($company) ?></span>
      <a href="admin/" class="hover:text-cream/70">Área administrativa</a>
    </div>
  </div>
</footer>

<!-- WhatsApp flutuante -->
<a href="<?= e(wa_link($waDefault)) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"
   class="fixed bottom-5 right-5 z-40 flex items-center gap-3 bg-ink/90 backdrop-blur border border-white/15 pl-2 pr-5 py-2 shadow-2xl hover:border-wa transition group">
  <span class="relative grid place-items-center size-11 rounded-full bg-wa text-ink">
    <span class="absolute inset-0 rounded-full bg-wa animate-ping opacity-30"></span>
    <svg class="size-6 relative" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1s-.5-.1-.7.1-.8 1-.9 1.2-.3.2-.6.1a8 8 0 0 1-4-3.5c-.3-.5.3-.5.9-1.6.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.5 6.5 0 0 0 1.4 3.4 14.6 14.6 0 0 0 5.7 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c-.1-.1-.3-.2-.6-.3zM12 21.8a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1 1 12 21.8zm8.4-18.2A11.8 11.8 0 0 0 1.8 17.8L.1 24l6.3-1.7A11.8 11.8 0 0 0 24 12a11.7 11.7 0 0 0-3.6-8.4z"/></svg>
  </span>
  <span class="hidden sm:block leading-tight">
    <span class="block label-mono text-[10px] font-semibold">Fale com a gente</span>
    <span class="block text-[11px] text-cream/50">Orçamento grátis</span>
  </span>
</a>

<!-- Lightbox -->
<div id="lightbox" class="fixed inset-0 z-50 hidden bg-ink/97 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="lbTitle">
  <div class="h-full flex flex-col lg:flex-row">
    <div class="relative flex-1 min-h-0 flex items-center justify-center p-4 lg:p-10">
      <img id="lbImg" src="" alt="" class="max-h-full max-w-full object-contain">
      <button id="lbPrev" class="absolute left-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Foto anterior">←</button>
      <button id="lbNext" class="absolute right-3 top-1/2 -translate-y-1/2 size-12 grid place-items-center bg-ink/70 border border-white/20 hover:bg-cream hover:text-ink transition" aria-label="Próxima foto">→</button>
      <span id="lbCount" class="absolute bottom-4 left-1/2 -translate-x-1/2 label-mono text-cream/60"></span>
    </div>
    <aside class="lg:w-[400px] shrink-0 border-t lg:border-t-0 lg:border-l border-white/10 p-6 lg:p-10 flex flex-col max-h-[45vh] lg:max-h-none overflow-y-auto">
      <button id="lbClose" class="self-end label-mono text-cream/60 hover:text-cream mb-6">Fechar ✕</button>
      <p id="lbCat" class="label-mono text-clay mb-2"></p>
      <h3 id="lbTitle" class="font-display font-bold text-3xl leading-tight mb-2"></h3>
      <p id="lbLoc" class="label-mono text-stone mb-6"></p>
      <p id="lbDesc" class="text-cream/70 leading-relaxed"></p>
      <div id="lbThumbs" class="grid grid-cols-4 gap-2 mt-8"></div>
      <a id="lbWa" href="#" target="_blank" rel="noopener" class="mt-auto pt-8">
        <span class="flex items-center justify-center gap-2 bg-wa text-ink px-5 py-4 label-mono font-semibold hover:brightness-110 transition">Quero um orçamento parecido</span>
      </a>
    </aside>
  </div>
</div>

<style>
  .filter-btn.is-active { background: var(--color-cream); color: var(--color-ink); border-color: var(--color-cream); }
  .filter-btn:not(.is-active):hover { border-color: var(--color-cream); }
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
