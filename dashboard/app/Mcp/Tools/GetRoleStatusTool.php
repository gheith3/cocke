<?php

namespace App\Mcp\Tools;

use App\Services\ProjectGuard;
use App\Services\RedisStatusService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Read the current hot-state status of a Fahim role from Redis. Returns busy/idle/blocked plus the current task if known. Use this to check whether a role is available for new work before assigning tasks.')]
class GetRoleStatusTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $role = (string) $request->get('role');
        if (! ProjectGuard::isValidRole($role)) {
            return Response::error("Invalid role: {$role}. Allowed: " . implode(', ', ProjectGuard::ROLES));
        }

        $status = app(RedisStatusService::class)->getRoleStatuses();
        $found = collect($status)->firstWhere('role', $role);

        if (! $found) {
            return Response::structured([
                'role'   => $role,
                'status' => 'idle',
                'note'   => 'No Redis entry yet — role has not been active.',
            ]);
        }

        return Response::structured([
            'role'   => $found['role'],
            'status' => $found['status'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'role' => $schema->string()->description('Role name, e.g. Backend-Developer, UI-UX-Designer.')->required(),
        ];
    }
}
