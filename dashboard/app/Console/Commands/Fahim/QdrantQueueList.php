<?php

namespace App\Console\Commands\Fahim;

use App\Models\QdrantMemoryQueue;
use Illuminate\Console\Command;

class QdrantQueueList extends Command
{
    protected $signature = 'fahim:qdrant-queue:list
        {--processed : Show processed entries instead of pending}
        {--limit=20 : Max rows to show}
        {--id= : Show full content for a single entry}
        {--mark-processed= : Mark a specific id as processed}';

    protected $description = 'List pending Qdrant memory ingestion queue entries (for AI agents to consume via MCP)';

    public function handle(): int
    {
        if ($id = $this->option('id')) {
            return $this->showOne((int) $id);
        }

        if ($markId = $this->option('mark-processed')) {
            return $this->markProcessed((int) $markId);
        }

        $query = QdrantMemoryQueue::query()->orderByDesc('created_at');

        if ($this->option('processed')) {
            $query->whereNotNull('processed_at');
        } else {
            $query->whereNull('processed_at');
        }

        $rows = $query->limit((int) $this->option('limit'))->get();

        if ($rows->isEmpty()) {
            $this->info('No entries.');
            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Created', 'Type', 'Importance', 'Preview'],
            $rows->map(fn ($r) => [
                $r->id,
                $r->created_at?->format('Y-m-d H:i'),
                $r->metadata['type'] ?? '-',
                $r->metadata['importance'] ?? '-',
                \Illuminate\Support\Str::limit($r->content, 60),
            ])->toArray()
        );

        $this->newLine();
        $this->line("Use --id=<n> to view full content + metadata for ingestion.");
        $this->line("Use --mark-processed=<n> after successful qdrant-store.");

        return self::SUCCESS;
    }

    protected function showOne(int $id): int
    {
        $row = QdrantMemoryQueue::find($id);
        if (! $row) {
            $this->error("Not found: {$id}");
            return self::FAILURE;
        }

        $this->line('=== ID ' . $row->id . ' ===');
        $this->line('Created:    ' . $row->created_at);
        $this->line('Processed:  ' . ($row->processed_at ?? 'no'));
        $this->newLine();
        $this->line('--- METADATA ---');
        $this->line(json_encode($row->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->newLine();
        $this->line('--- CONTENT ---');
        $this->line($row->content);

        return self::SUCCESS;
    }

    protected function markProcessed(int $id): int
    {
        $row = QdrantMemoryQueue::find($id);
        if (! $row) {
            $this->error("Not found: {$id}");
            return self::FAILURE;
        }

        $row->update(['processed_at' => now()]);
        $this->info("Marked id={$id} as processed.");
        return self::SUCCESS;
    }
}
