<?php
function getHouseAttributeString($code): string
{
    $house_attribute_string = [
        '01' => 'Gebäude mit einer Wohnung',
        '02' => 'Gebäude mit zwei oder mehr Wohnungen',
        '03' => 'Wohngebäude für Gemeinschaften',
        '04' => 'Hotels und ähnliche Gebäude',
        '05' => 'Bürogebäude',
        '06' => 'Groß- und Einzelhandelsgebäude',
        '07' => 'Gebäude des Verkehrs- und Nachrichtenwesens',
        '08' => 'Industrie- und Lagergebäude',
        '09' => 'Gebäude für Kultur- und Freizeitzwecke sowie das Bildungs- und Gesundheitswesen'
    ];

    if (array_key_exists($code, $house_attribute_string)) {
        return $house_attribute_string[$code];
    }
    return '';
}

function getHouseFunctionString($code): string
{
    $house_function_string = [
        '00' => 'nicht bearbeitet',
        '01' => 'Apotheke',
        '02' => 'Einsatzzentrale/Rettungsdienst',
        '03' => 'Polizei',
        '04' => 'Feuerwehr',
        '05' => 'Gemeindeamt',
        '06' => 'Krankenanstalt',
        '07' => 'Tankstelle',
        '08' => 'Schule',
        '99' => 'zur Zeit keine Funktion zugeordnet'
    ];
    if (array_key_exists($code, $house_function_string)) {
        return $house_function_string[$code];
    }
    return '';
}
