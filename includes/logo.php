<?php
/**
 * Logo oficial da Linares ("Linares — Toldos, persianas e cortinas em geral").
 * assets/logo-linares-branca.png: para fundos escuros (padrão do site).
 * assets/logo-linares-escura.png: para fundos claros.
 * $base: caminho até a raiz do site ('' no site, '../' dentro de /admin).
 */
function logo_full(string $company, string $size = 'sm', string $base = ''): string
{
    $cls = match ($size) {
        'lg' => 'h-20 sm:h-24 w-auto',
        default => 'h-11 w-auto',
    };
    $src = e($base . 'assets/logo-linares-branca.png');
    return '<img src="' . $src . '" alt="' . e($company) . ' — Toldos, persianas e cortinas em geral" class="' . $cls . '" width="1246" height="416">';
}
