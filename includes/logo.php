<?php
/**
 * Logo Linares Decor.
 * Símbolo: uma janela com toldo (franja ondulada), cortina (drapeado) e persiana (lâminas),
 * os três serviços principais da loja em um só desenho.
 * A cor da janela segue "currentColor"; o toldo usa a cor de destaque (argila).
 */

function logo_mark(string $class = 'size-10', string $accent = '#b8794f'): string
{
    return <<<SVG
<svg class="$class" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <path d="M5 6.5h38v8a4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0 4.75 4.75 0 0 1-9.5 0z" fill="$accent"/>
  <path d="M8.5 22.5h31v20h-31z" stroke="currentColor" stroke-width="2.2"/>
  <path d="M8.5 22.5h12.5c-.6 6.4-3.3 10.4-7.6 12.2 1.6 2.3 2.4 4.9 2.4 7.8H8.5z" fill="currentColor"/>
  <path d="M25.5 27.5h11M25.5 31.5h11M25.5 35.5h11M25.5 39.5h11" stroke="currentColor" stroke-width="2" stroke-linecap="square"/>
</svg>
SVG;
}

/** Símbolo + nome. $size: 'sm' (cabeçalho) ou 'lg' (rodapé). */
function logo_full(string $company, string $size = 'sm'): string
{
    $big = $size === 'lg';
    $mark = logo_mark($big ? 'size-14 shrink-0' : 'size-10 shrink-0');
    $name = e(mb_strtoupper($company));
    $parts = explode(' ', $name, 2);
    $first = $parts[0];
    $rest = $parts[1] ?? '';
    $nameCls = $big ? 'text-3xl xl:text-4xl' : 'text-[17px]';
    $subCls = $big ? 'text-[12px] tracking-[0.5em] mt-2' : 'text-[9px] tracking-[0.42em] mt-1';
    return <<<HTML
<span class="inline-flex items-center gap-3">
  $mark
  <span class="leading-none">
    <span class="block font-display font-extrabold tracking-[0.06em] $nameCls">$first</span>
    <span class="block font-mono uppercase text-clay $subCls">$rest</span>
  </span>
</span>
HTML;
}
