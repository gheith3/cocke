<?php

use App\Mcp\Servers\FahimServer;
use Laravel\Mcp\Facades\Mcp;

// Local stdio server consumed by opencode and other MCP clients.
// Start with: php artisan mcp:start fahim
Mcp::local('fahim', FahimServer::class);
