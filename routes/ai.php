<?php

use App\Mcp\Servers\SiceServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('sice', SiceServer::class);
