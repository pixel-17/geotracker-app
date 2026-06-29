<?php

return [
    'ventana_busqueda_minutos' => env('GPS_VENTANA_BUSQUEDA_MINUTOS', 15),
    'radio_proximidad_km'      => env('GPS_RADIO_PROXIMIDAD_KM', 0.2),
    'dias_retencion'           => env('GPS_DIAS_RETENCION', 7),
    'intervalo_envio_segundos' => env('GPS_INTERVALO_ENVIO', 4),
];
