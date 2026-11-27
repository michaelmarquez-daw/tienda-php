<?php
// Portada de un disco para el catálogo y la ficha.
// Los discos son inventados y casi todos tienen la portada genérica (sin-portada.svg).
// En ese caso se dibuja aquí el mismo vinilo en SVG, dentro del HTML, con el título
// del disco impreso debajo. Así cada portada es distinta sin inventar ninguna imagen.
// Si un disco tiene su propio archivo de portada, se enseña ese archivo.
//
// El texto alternativo va vacío en los dos casos: el título ya está escrito al lado
// (en la ficha o en el h1), y un lector de pantalla lo leería dos veces.

function portada(array $disco): string
{
    if ($disco['portada'] !== 'sin-portada.svg') {
        return '<img class="portada" src="' . e(url('img/portadas/' . $disco['portada'])) . '" alt="" width="300" height="300">';
    }

    // Los títulos muy largos se cortan para que quepan en el ancho de la funda
    $titulo = e(mb_strimwidth($disco['titulo'], 0, 24, '…'));

    return <<<SVG
<svg class="portada" viewBox="0 0 300 300" width="300" height="300" aria-hidden="true" focusable="false">
    <rect width="300" height="300" fill="#e6dfd2"/>
    <circle cx="150" cy="128" r="100" fill="#211d18"/>
    <circle cx="150" cy="128" r="72" fill="none" stroke="#3a342c" stroke-width="2"/>
    <circle cx="150" cy="128" r="34" fill="#b8432f"/>
    <circle cx="150" cy="128" r="4.5" fill="#e6dfd2"/>
    <text x="150" y="273" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="22" fill="#211d18">$titulo</text>
</svg>
SVG;
}
