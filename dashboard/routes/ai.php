<?php

use App\Mcp\Servers\FahimServer;
use Laravel\Mcp\Facades\Mcp;

// HTTP MCP server — shared across all opencode windows.
// Endpoint: POST https://ai-sh.test/mcp/fahim
// Served by Herd/Valet — no separate process needed.
Mcp::web('/mcp/fahim', FahimServer::class);

// Local stdio fallback (kept for ad-hoc testing via php artisan mcp:start fahim):
// Mcp::local('fahim', FahimServer::class);
