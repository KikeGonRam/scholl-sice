<?php

use App\Mcp\Servers\SiceServer;
use Laravel\Mcp\Facades\Mcp;

// Sin sesión no se responde: cualquier herramienta que se agregue leería datos escolares.
Mcp::web('sice', SiceServer::class)->middleware(['auth:sanctum', 'throttle:60,1']);
