<?php /** Cabeçalho HTML compartilhado (site e painel). Espera $pageTitle definido. */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#121212">
<link rel="icon" type="image/png" href="data:image/png;base64,<?= base64_encode((string) file_get_contents(dirname(__DIR__) . '/assets/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<style type="text/tailwindcss">
  @theme {
    --color-ink: #121212;
    --color-ink-2: #1a1918;
    --color-ink-3: #24221f;
    --color-cream: #f0eee7;
    --color-sand: #e5e1d6;
    --color-stone: #8a867c;
    --color-clay: #b8794f;
    --color-clay-dark: #9a6140;
    --color-wa: #25d366;
    --font-display: "Syne", "Plus Jakarta Sans", sans-serif;
    --font-sans: "Plus Jakarta Sans", system-ui, sans-serif;
    --font-mono: "JetBrains Mono", ui-monospace, monospace;
  }
  @layer base {
    html { scroll-behavior: smooth; }
    body { @apply font-sans antialiased; }
  }
  @utility label-mono {
    @apply font-mono text-[11px] uppercase tracking-[0.22em];
  }
</style>
