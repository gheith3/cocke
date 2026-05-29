<?php

namespace Database\Seeders;

use App\Models\InfrastructureComponent;
use App\Models\Stack;
use Illuminate\Database\Seeder;

class StackSeeder extends Seeder
{
    public function run(): void
    {
        $stacks = [
            [
                'slug'                 => 'laravel-dashboard-website',
                'name'                 => 'Laravel Dashboard + Website',
                'category'             => 'api_with_dashboard',
                'description'          => 'Filament 5 admin dashboard + Livewire 3 public website. Clone the template, then remove the API layer per use-instructions.md.',
                'language'             => 'PHP',
                'framework'            => 'Laravel 13 + Filament 5 + Livewire 3',
                'package_manager'      => 'composer',
                'instructions_file'    => 'use-instructions.md',
                'template_repo_url'    => 'https://github.com/gheith3/LaravelWithDashboard',
                'template_repo_branch' => 'main',
                'template_repo_subpath' => null,
                'icon'                 => 'heroicon-o-server-stack',
                'color'                => 'indigo',
            ],
            [
                'slug'                 => 'laravel-dashboard-api',
                'name'                 => 'Laravel Dashboard + API',
                'category'             => 'api_with_dashboard',
                'description'          => 'Filament 5 admin dashboard + JWT-authenticated REST API. Clone the template, then remove the Website layer per use-instructions.md.',
                'language'             => 'PHP',
                'framework'            => 'Laravel 13 + Filament 5 + JWT API',
                'package_manager'      => 'composer',
                'instructions_file'    => 'use-instructions.md',
                'template_repo_url'    => 'https://github.com/gheith3/LaravelWithDashboard',
                'template_repo_branch' => 'main',
                'template_repo_subpath' => null,
                'icon'                 => 'heroicon-o-server-stack',
                'color'                => 'indigo',
            ],
            [
                'slug'                 => 'laravel-dashboard-website-api',
                'name'                 => 'Laravel Dashboard + Website + API',
                'category'             => 'fullstack',
                'description'          => 'All three layers: Filament 5 admin dashboard, Livewire 3 public website, and JWT-authenticated REST API. Use the template as-is.',
                'language'             => 'PHP',
                'framework'            => 'Laravel 13 + Filament 5 + Livewire 3 + JWT API',
                'package_manager'      => 'composer',
                'instructions_file'    => 'use-instructions.md',
                'template_repo_url'    => 'https://github.com/gheith3/LaravelWithDashboard',
                'template_repo_branch' => 'main',
                'template_repo_subpath' => null,
                'icon'                 => 'heroicon-o-server-stack',
                'color'                => 'indigo',
            ],
            [
                'slug'                 => 'flutter-app',
                'name'                 => 'Flutter Cross-Platform App',
                'category'             => 'mobile_app',
                'description'          => 'Flutter 3.x app with clean architecture, Riverpod state management, GoRouter navigation, Dio HTTP client, and Freezed models. Targets iOS + Android + Web from one codebase.',
                'language'             => 'Dart',
                'framework'            => 'Flutter 3.x + Riverpod + GoRouter + Dio',
                'package_manager'      => 'pub',
                'instructions_file'    => 'use-instructions.md',
                'template_repo_url'    => 'https://github.com/gheith3/FlutterStarter',
                'template_repo_branch' => 'main',
                'template_repo_subpath' => null,
                'icon'                 => 'heroicon-o-device-phone-mobile',
                'color'                => 'sky',
            ],
        ];

        foreach ($stacks as $stack) {
            Stack::firstOrCreate(['slug' => $stack['slug']], $stack);
        }

        // ============================================================
        // INFRASTRUCTURE COMPONENTS
        // ============================================================

        $infra = [
            [
                'slug'              => 'postgres-16',
                'name'              => 'PostgreSQL 16',
                'category'          => 'database',
                'version'           => '16',
                'description'       => 'Advanced open-source relational database with JSON support, full-text search, and excellent performance.',
                'docker_image'      => 'postgres:16-alpine',
                'default_ports'     => [
                    ['name' => 'db', 'port' => 5432],
                ],
                'default_env_vars'  => [
                    ['name' => 'POSTGRES_DB', 'default' => 'app', 'required' => false, 'description' => 'Default database name'],
                    ['name' => 'POSTGRES_USER', 'default' => 'postgres', 'required' => false, 'description' => 'Superuser name'],
                    ['name' => 'POSTGRES_PASSWORD', 'default' => 'secret', 'required' => true, 'description' => 'Superuser password'],
                ],
                'default_volumes'   => ['pgdata:/var/lib/postgresql/data'],
                'compose_template'  => [
                    'service_name' => 'postgres',
                    'image' => 'postgres:16-alpine',
                    'ports' => ['5432:5432'],
                    'volumes' => ['pgdata:/var/lib/postgresql/data'],
                    'healthcheck' => [
                        'test' => ['CMD-SHELL', 'pg_isready -U postgres'],
                        'interval' => '5s',
                        'timeout' => '5s',
                        'retries' => 5,
                    ],
                ],
                'instructions_file' => 'Templates/Postgres16.md',
                'icon'              => 'heroicon-o-circle-stack',
                'color'             => 'info',
            ],
            [
                'slug'              => 'redis-7',
                'name'              => 'Redis 7',
                'category'          => 'cache',
                'version'           => '7',
                'description'       => 'In-memory data store for caching, session storage, pub/sub, and real-time features.',
                'docker_image'      => 'redis:7-alpine',
                'default_ports'     => [
                    ['name' => 'cache', 'port' => 6379],
                ],
                'default_env_vars'  => [
                    ['name' => 'REDIS_PASSWORD', 'default' => '', 'required' => false, 'description' => 'Optional password'],
                ],
                'default_volumes'   => ['redisdata:/data'],
                'compose_template'  => [
                    'service_name' => 'redis',
                    'image' => 'redis:7-alpine',
                    'ports' => ['6379:6379'],
                    'volumes' => ['redisdata:/data'],
                    'command' => 'redis-server --appendonly yes',
                ],
                'instructions_file' => 'Templates/Redis7.md',
                'icon'              => 'heroicon-o-bolt',
                'color'             => 'rose',
            ],
            [
                'slug'              => 'minio',
                'name'              => 'MinIO',
                'category'          => 'storage',
                'version'           => 'latest',
                'description'       => 'High-performance S3-compatible object storage. Used for file uploads, assets, and backups.',
                'docker_image'      => 'minio/minio:latest',
                'default_ports'     => [
                    ['name' => 'api', 'port' => 9000],
                    ['name' => 'console', 'port' => 9001],
                ],
                'default_env_vars'  => [
                    ['name' => 'MINIO_ROOT_USER', 'default' => 'minioadmin', 'required' => true, 'description' => 'Admin user'],
                    ['name' => 'MINIO_ROOT_PASSWORD', 'default' => 'minioadmin', 'required' => true, 'description' => 'Admin password'],
                ],
                'default_volumes'   => ['miniodata:/data'],
                'compose_template'  => [
                    'service_name' => 'minio',
                    'image' => 'minio/minio:latest',
                    'ports' => ['9000:9000', '9001:9001'],
                    'volumes' => ['miniodata:/data'],
                    'command' => 'server /data --console-address ":9001"',
                ],
                'instructions_file' => 'Templates/MinIO.md',
                'icon'              => 'heroicon-o-archive-box',
                'color'             => 'amber',
            ],
            [
                'slug'              => 'mailpit',
                'name'              => 'Mailpit',
                'category'          => 'mail',
                'version'           => 'latest',
                'description'       => 'Email testing tool with web UI. Catches all outgoing emails in development.',
                'docker_image'      => 'axllent/mailpit:latest',
                'default_ports'     => [
                    ['name' => 'smtp', 'port' => 1025],
                    ['name' => 'web', 'port' => 8025],
                ],
                'default_env_vars'  => [],
                'default_volumes'   => [],
                'compose_template'  => [
                    'service_name' => 'mailpit',
                    'image' => 'axllent/mailpit:latest',
                    'ports' => ['1025:1025', '8025:8025'],
                ],
                'instructions_file' => 'Templates/Mailpit.md',
                'icon'              => 'heroicon-o-envelope',
                'color'             => 'gray',
            ],
            [
                'slug'              => 'meilisearch',
                'name'              => 'Meilisearch',
                'category'          => 'search',
                'version'           => 'latest',
                'description'       => 'Lightning-fast search engine with typo tolerance, faceting, and instant results.',
                'docker_image'      => 'getmeili/meilisearch:latest',
                'default_ports'     => [
                    ['name' => 'search', 'port' => 7700],
                ],
                'default_env_vars'  => [
                    ['name' => 'MEILI_MASTER_KEY', 'default' => 'masterKey', 'required' => true, 'description' => 'Master API key'],
                ],
                'default_volumes'   => ['meilisearchdata:/meili_data'],
                'compose_template'  => [
                    'service_name' => 'meilisearch',
                    'image' => 'getmeili/meilisearch:latest',
                    'ports' => ['7700:7700'],
                    'volumes' => ['meilisearchdata:/meili_data'],
                    'environment' => ['MEILI_MASTER_KEY=${MEILI_MASTER_KEY:-masterKey}'],
                ],
                'instructions_file' => 'Templates/Meilisearch.md',
                'icon'              => 'heroicon-o-magnifying-glass',
                'color'             => 'cyan',
            ],
            [
                'slug'              => 'rabbitmq',
                'name'              => 'RabbitMQ',
                'category'          => 'queue',
                'version'           => '3.13',
                'description'       => 'Robust message broker for async job processing and event-driven architectures.',
                'docker_image'      => 'rabbitmq:3.13-management-alpine',
                'default_ports'     => [
                    ['name' => 'amqp', 'port' => 5672],
                    ['name' => 'management', 'port' => 15672],
                ],
                'default_env_vars'  => [
                    ['name' => 'RABBITMQ_DEFAULT_USER', 'default' => 'guest', 'required' => true, 'description' => 'Default user'],
                    ['name' => 'RABBITMQ_DEFAULT_PASS', 'default' => 'guest', 'required' => true, 'description' => 'Default password'],
                ],
                'default_volumes'   => ['rabbitmqdata:/var/lib/rabbitmq'],
                'compose_template'  => [
                    'service_name' => 'rabbitmq',
                    'image' => 'rabbitmq:3.13-management-alpine',
                    'ports' => ['5672:5672', '15672:15672'],
                    'volumes' => ['rabbitmqdata:/var/lib/rabbitmq'],
                ],
                'instructions_file' => 'Templates/RabbitMQ.md',
                'icon'              => 'heroicon-o-queue-list',
                'color'             => 'purple',
            ],
            [
                'slug'              => 'qdrant',
                'name'              => 'Qdrant',
                'category'          => 'vector_db',
                'version'           => 'latest',
                'description'       => 'Vector database for semantic search, RAG, and AI embeddings storage.',
                'docker_image'      => 'qdrant/qdrant:latest',
                'default_ports'     => [
                    ['name' => 'api', 'port' => 6333],
                    ['name' => 'grpc', 'port' => 6334],
                ],
                'default_env_vars'  => [],
                'default_volumes'   => ['qdrantdata:/qdrant/storage'],
                'compose_template'  => [
                    'service_name' => 'qdrant',
                    'image' => 'qdrant/qdrant:latest',
                    'ports' => ['6333:6333', '6334:6334'],
                    'volumes' => ['qdrantdata:/qdrant/storage'],
                ],
                'instructions_file' => 'Templates/Qdrant.md',
                'icon'              => 'heroicon-o-sparkles',
                'color'             => 'fuchsia',
            ],
        ];

        foreach ($infra as $component) {
            InfrastructureComponent::firstOrCreate(['slug' => $component['slug']], $component);
        }
    }
}
