<?php
// routes/channels.php

use Illuminate\Support\Facades\Broadcast;

// Canal por ruta — vecinos y admin del monitor individual
Broadcast::channel('gps.route.{routeId}', fn() => true);

// Canal de flota global — dashboard admin
Broadcast::channel('gps.fleet', fn() => true);
