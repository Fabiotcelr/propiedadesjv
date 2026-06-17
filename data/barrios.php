<?php

/** Barrios sugeridos por ciudad (autocompletado admin). */
function barriosPorCiudad(): array
{
    return [
        'Medellín' => [
            'El Poblado', 'Laureles', 'Envigado', 'Belén', 'Sabaneta', 'Itagüí', 'Bello',
            'Robledo', 'Castilla', 'Aranjuez', 'Manila', 'Provenza', 'Alejandría',
            'Los Balsos', 'Santa Fé', 'La Candelaria', 'Estadio', 'Guayabal',
        ],
        'Bogotá' => [
            'Chapinero', 'Usaquén', 'Suba', 'Kennedy', 'Teusaquillo',
            'La Candelaria', 'Fontibón', 'Engativá', 'Bosa', 'Ciudad Bolívar',
        ],
        'Cali' => ['Granada', 'San Antonio', 'El Peñón', 'Ciudad Jardín', 'Pance'],
        'Barranquilla' => ['El Prado', 'Riomar', 'Alto Prado', 'Villa Santos'],
        'Cartagena' => ['Bocagrande', 'Manga', 'Castillogrande', 'Getsemaní'],
        'Bucaramanga' => ['Cabecera', 'Provenza', 'García Rovira', 'Sotomayor'],
        'Pereira' => ['Pinares', 'Ciudad Jardín', 'Centro', 'Circunvalar'],
        'Manizales' => ['Palogrande', 'La Enea', 'Versalles', 'Centro'],
        'Santa Marta' => ['Rodadero', 'El Rodadero', 'Centro', 'Gaira'],
        'Rionegro' => ['Centro', 'San Antonio de Pereira', 'Llanogrande'],
        'Envigado' => ['Centro', 'Loma del Escobero', 'Las Vegas', 'Jardines'],
        'Sabaneta' => ['Centro', 'Aves María', 'Entreverdes', 'La Doctora'],
        'Bello' => ['Centro', 'Niquía', 'Madera', 'Cabeceras'],
        'Itagüí' => ['Centro', 'San Pío', 'Ditaires', 'Santa María'],
    ];
}

/** @return list<string> */
function barriosSugeridosCiudad(string $ciudad): array
{
    $ciudad = trim($ciudad);
    if ($ciudad === '') {
        return [];
    }

    $listas = barriosPorCiudad();
    foreach ($listas as $nombre => $barrios) {
        if (mb_strtolower($nombre) === mb_strtolower($ciudad)) {
            return $barrios;
        }
    }

    return [];
}

function barriosJsonParaAdmin(): string
{
    return json_encode(barriosPorCiudad(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
}
