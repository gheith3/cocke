<?php

namespace App\Console\Commands\Fahim;

use App\Models\QdrantMemoryQueue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

class QdrantFlush extends Command
{
    protected $signature = 'fahim:qdrant:flush
        {--limit=50 : Max memories to flush in one run}
        {--dry-run : Show what would be flushed without writing}';

    protected $description = 'Drain unprocessed qdrant_memory_queue rows into the Qdrant vector store. Never deletes; only adds points and marks rows processed.';

    public function handle(): int
    {
        $qdrantUrl  = env('QDRANT_URL', 'http://127.0.0.1:5812');
        $collection = env('QDRANT_COLLECTION', 'software-house-memory');
        $vectorName = env('QDRANT_VECTOR', 'fast-all-minilm-l6-v2');
        $embedder   = base_path('../scripts/embed.py');

        $rows = QdrantMemoryQueue::unprocessed()
            ->orderBy('created_at')
            ->limit((int) $this->option('limit'))
            ->get();

        if ($rows->isEmpty()) {
            $this->info('Nothing to flush. Queue is empty.');
            return self::SUCCESS;
        }

        $this->info("Flushing {$rows->count()} memories → {$collection} @ {$qdrantUrl}");

        if ($this->option('dry-run')) {
            $this->table(
                ['ID', 'Type', 'Importance', 'Preview'],
                $rows->map(fn ($r) => [
                    $r->id,
                    $r->metadata['type'] ?? '-',
                    $r->metadata['importance'] ?? '-',
                    \Illuminate\Support\Str::limit($r->content, 70),
                ])->toArray()
            );
            $this->warn('--dry-run: nothing written.');
            return self::SUCCESS;
        }

        // 1. Compute embeddings via Python sidecar
        $payload = $rows->map(fn ($r) => ['id' => $r->id, 'text' => $r->content])->values()->toArray();

        $this->line('  computing embeddings via fastembed (uvx)...');
        $proc = Process::timeout(300)
            ->input(json_encode($payload))
            ->run([
                'uvx', '--from', 'fastembed',
                'python', $embedder,
            ]);

        if (! $proc->successful()) {
            $this->error('Embedder failed:');
            $this->line($proc->errorOutput() ?: $proc->output());
            return self::FAILURE;
        }

        $vectors = json_decode($proc->output(), true);
        if (! is_array($vectors) || count($vectors) !== $rows->count()) {
            $this->error('Embedder returned malformed output.');
            return self::FAILURE;
        }

        $vectorsById = collect($vectors)->keyBy('id');

        // 2. Upsert into Qdrant. Use offset-based IDs to never collide with seeded memories.
        $points = $rows->map(function ($r) use ($vectorsById, $vectorName) {
            return [
                'id' => 100000 + (int) $r->id,
                'vector' => [
                    $vectorName => $vectorsById[$r->id]['vector'],
                ],
                'payload' => array_merge(
                    $r->metadata ?? [],
                    [
                        'document' => $r->content,
                        'queue_id' => $r->id,
                        'queued_at' => $r->created_at?->toIso8601String(),
                    ]
                ),
            ];
        })->values()->toArray();

        $this->line('  upserting ' . count($points) . ' points to Qdrant...');

        $resp = Http::timeout(60)
            ->put("{$qdrantUrl}/collections/{$collection}/points?wait=true", [
                'points' => $points,
            ]);

        if (! $resp->successful()) {
            $this->error("Qdrant upsert failed: HTTP {$resp->status()}");
            $this->line($resp->body());
            return self::FAILURE;
        }

        // 3. Mark queue rows as processed (idempotent)
        $now = now();
        foreach ($rows as $row) {
            $row->update(['processed_at' => $now, 'error' => null]);
        }

        $this->info("Flushed {$rows->count()} memories. Queue rows marked processed (data retained).");

        // Show new total in Qdrant
        $info = Http::timeout(5)->get("{$qdrantUrl}/collections/{$collection}");
        if ($info->successful()) {
            $count = data_get($info->json(), 'result.points_count');
            $this->line("  Qdrant collection now has {$count} total points.");
        }

        return self::SUCCESS;
    }
}
