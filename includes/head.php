<?php /** Cabeçalho HTML compartilhado (site e painel). Espera $pageTitle definido. */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#121212">
<link rel="icon" type="image/png" href="data:image/png;base64,<?= base64_encode((string) file_get_contents(dirname(__DIR__) . '/assets/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..700;1,9..144,300..700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style type="text/tailwindcss">
  @theme {
    --color-ink: #121212;
    --color-ink-2: #1a1918;
    --color-ink-3: #24221f;
    --color-linen: #f8f5ef;
    --color-cream: #f0eee7;
    --color-sand: #e5e1d6;
    --color-stone: #8a867c;
    --color-clay: #b8794f;
    --color-clay-light: #e0a87f;
    --color-clay-dark: #9a6140;
    --color-wa: #25d366;
    --font-display: "Fraunces", Georgia, "Times New Roman", serif;
    --font-sans: "Plus Jakarta Sans", system-ui, sans-serif;
    --font-mono: "Plus Jakarta Sans", system-ui, sans-serif;
  }
  @layer base {
    html { scroll-behavior: smooth; }
    body { @apply font-sans antialiased; }
    .font-display { font-optical-sizing: auto; letter-spacing: -0.015em; }
  }
  /* Etiqueta pequena em caixa alta (antes era fonte de código; agora sans, mais acolhedora). */
  @utility eyebrow {
    @apply font-sans text-[11px] font-semibold uppercase tracking-[0.2em];
  }
  @utility label-mono {
    @apply font-sans text-[11px] font-medium uppercase tracking-[0.16em];
  }
</style>
