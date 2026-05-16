<?php

namespace Database\Seeders;

use App\Models\InfrastructureComponent;
use App\Models\Stack;
use Illuminate\Database\Seeder;

class StackSeeder extends Seeder
{
    public function run(): void
    {
        // ============================================================
        // STACKS
        // ============================================================

        $stacks = [
            [
                'slug'                => 'laravel-filament',
                'name'                => 'Laravel + Filament',
                'category'            => 'api_with_dashboard',
                'description'         => 'PHP monolith with REST API and Filament admin panel. Best for SaaS backends, admin dashboards, and content management.',
                'language'            => 'PHP',
                'framework'           => 'Laravel 11 + Filament 3',
                'package_manager'     => 'composer',
                'instructions_file'   => 'Templates/LaravelWithFilament.md',
                'default_dependencies' => [
                    'laravel/framework:^11.0',
                    'filament/filament:^3.0',
                    'laravel/sanctum:^4.0',
                    'spatie/laravel-permission:^6.0',
                    'laravel/pulse',
                ],
                'default_env_vars'    => [
                    ['name' => 'APP_NAME', 'default' => 'Laravel', 'required' => true, 'description' => 'Application name'],
                    ['name' => 'APP_ENV', 'default' => 'local', 'required' => true, 'description' => 'Environment'],
                    ['name' => 'APP_KEY', 'default' => '', 'required' => true, 'description' => 'Encryption key (auto-generated)'],
                    ['name' => 'APP_URL', 'default' => 'http://localhost', 'required' => true, 'description' => 'App URL'],
                    ['name' => 'DB_CONNECTION', 'default' => 'pgsql', 'required' => true, 'description' => 'Database driver'],
                    ['name' => 'DB_HOST', 'default' => 'postgres', 'required' => true, 'description' => 'Database host'],
                    ['name' => 'DB_PORT', 'default' => '5432', 'required' => true, 'description' => 'Database port'],
                    ['name' => 'DB_DATABASE', 'default' => 'laravel', 'required' => true, 'description' => 'Database name'],
                    ['name' => 'DB_USERNAME', 'default' => 'postgres', 'required' => true, 'description' => 'Database user'],
                    ['name' => 'DB_PASSWORD', 'default' => 'secret', 'required' => true, 'description' => 'Database password'],
                    ['name' => 'REDIS_HOST', 'default' => 'redis', 'required' => true, 'description' => 'Redis host'],
                    ['name' => 'REDIS_PORT', 'default' => '6379', 'required' => true, 'description' => 'Redis port'],
                    ['name' => 'MINIO_ENDPOINT', 'default' => 'http://minio:9000', 'required' => false, 'description' => 'MinIO endpoint'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 8000],
                    ['name' => 'vite', 'port' => 5173],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.laravel'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.laravel.yml'],
                'icon'                => 'heroicon-o-server-stack',
                'color'               => 'indigo',
            ],
            [
                'slug'                => 'nextjs',
                'name'                => 'Next.js',
                'category'            => 'web_frontend',
                'description'         => 'React-based fullstack framework with SSR/SSG. Best for marketing sites, SaaS frontends, dashboards.',
                'language'            => 'TypeScript',
                'framework'           => 'Next.js 14',
                'package_manager'     => 'npm',
                'instructions_file'   => 'Templates/NextJs.md',
                'default_dependencies' => [
                    'next@14',
                    'react@18',
                    'typescript',
                    'tailwindcss',
                    '@shadcn/ui',
                    'next-auth',
                ],
                'default_env_vars'    => [
                    ['name' => 'NEXT_PUBLIC_APP_URL', 'default' => 'http://localhost:3000', 'required' => true, 'description' => 'App URL'],
                    ['name' => 'DATABASE_URL', 'default' => 'postgresql://postgres:secret@localhost:5432/nextjs', 'required' => true, 'description' => 'Database connection string'],
                    ['name' => 'NEXTAUTH_SECRET', 'default' => '', 'required' => true, 'description' => 'NextAuth secret'],
                    ['name' => 'NEXTAUTH_URL', 'default' => 'http://localhost:3000', 'required' => true, 'description' => 'NextAuth URL'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 3000],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.nextjs'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.nextjs.yml'],
                'icon'                => 'heroicon-o-globe-alt',
                'color'               => 'success',
            ],
            [
                'slug'                => 'flutter',
                'name'                => 'Flutter',
                'category'            => 'mobile_app',
                'description'         => 'Cross-platform mobile framework (iOS + Android + Web + Desktop) with single Dart codebase.',
                'language'            => 'Dart',
                'framework'           => 'Flutter 3.x',
                'package_manager'     => 'pub',
                'instructions_file'   => 'Templates/Flutter.md',
                'default_dependencies' => [
                    'flutter_bloc',
                    'dio',
                    'get_it',
                    'shared_preferences',
                    'flutter_secure_storage',
                ],
                'default_env_vars'    => [
                    ['name' => 'API_BASE_URL', 'default' => 'http://localhost:8000/api', 'required' => true, 'description' => 'Backend API base URL'],
                    ['name' => 'APP_NAME', 'default' => 'FlutterApp', 'required' => true, 'description' => 'App display name'],
                ],
                'default_ports'       => [],
                'dockerfile_template' => null,
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.flutter.yml'],
                'icon'                => 'heroicon-o-device-phone-mobile',
                'color'               => 'warning',
            ],
            [
                'slug'                => 'react-native-expo',
                'name'                => 'React Native (Expo)',
                'category'            => 'mobile_app',
                'description'         => 'React Native with Expo managed workflow. Best for rapid cross-platform mobile development with OTA updates.',
                'language'            => 'TypeScript',
                'framework'           => 'Expo SDK 50 + React Native 0.73',
                'package_manager'     => 'npm',
                'instructions_file'   => 'Templates/ReactNativeExpo.md',
                'default_dependencies' => [
                    'expo',
                    'react-native',
                    '@react-navigation/native',
                    'react-native-screens',
                    'react-native-safe-area-context',
                    'expo-secure-store',
                ],
                'default_env_vars'    => [
                    ['name' => 'EXPO_PUBLIC_API_URL', 'default' => 'http://localhost:8000/api', 'required' => true, 'description' => 'Backend API URL'],
                    ['name' => 'EXPO_PUBLIC_APP_NAME', 'default' => 'MyApp', 'required' => true, 'description' => 'App name'],
                ],
                'default_ports'       => [
                    ['name' => 'metro', 'port' => 8081],
                ],
                'dockerfile_template' => null,
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.react-native.yml'],
                'icon'                => 'heroicon-o-device-phone-mobile',
                'color'               => 'warning',
            ],
            [
                'slug'                => 'dotnet-core',
                'name'                => '.NET Core',
                'category'            => 'api_backend',
                'description'         => 'C# cross-platform framework for high-performance APIs, microservices, and enterprise backends.',
                'language'            => 'C#',
                'framework'           => '.NET 8',
                'package_manager'     => 'dotnet',
                'instructions_file'   => 'Templates/DotNetCore.md',
                'default_dependencies' => [
                    'Microsoft.AspNetCore.Authentication.JwtBearer',
                    'Microsoft.EntityFrameworkCore',
                    'Npgsql.EntityFrameworkCore.PostgreSQL',
                    'AutoMapper',
                    'FluentValidation',
                ],
                'default_env_vars'    => [
                    ['name' => 'ASPNETCORE_ENVIRONMENT', 'default' => 'Development', 'required' => true, 'description' => 'Environment'],
                    ['name' => 'ConnectionStrings__DefaultConnection', 'default' => 'Host=postgres;Port=5432;Database=dotnet;Username=postgres;Password=secret', 'required' => true, 'description' => 'Database connection string'],
                    ['name' => 'JWT__Secret', 'default' => '', 'required' => true, 'description' => 'JWT signing secret'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 5000],
                    ['name' => 'https', 'port' => 5001],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.dotnet'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.dotnet.yml'],
                'icon'                => 'heroicon-o-server-stack',
                'color'               => 'info',
            ],
            [
                'slug'                => 'fastapi',
                'name'                => 'FastAPI',
                'category'            => 'api_backend',
                'description'         => 'High-performance Python async API framework with automatic OpenAPI docs.',
                'language'            => 'Python',
                'framework'           => 'FastAPI + Uvicorn',
                'package_manager'     => 'pip / poetry',
                'instructions_file'   => 'Templates/FastAPI.md',
                'default_dependencies' => [
                    'fastapi',
                    'uvicorn[standard]',
                    'sqlalchemy',
                    'alembic',
                    'pydantic',
                    'python-jose[cryptography]',
                    'passlib[bcrypt]',
                ],
                'default_env_vars'    => [
                    ['name' => 'DATABASE_URL', 'default' => 'postgresql://postgres:secret@postgres:5432/fastapi', 'required' => true, 'description' => 'Database URL'],
                    ['name' => 'SECRET_KEY', 'default' => '', 'required' => true, 'description' => 'App secret key'],
                    ['name' => 'REDIS_URL', 'default' => 'redis://redis:6379/0', 'required' => false, 'description' => 'Redis URL'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 8000],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.fastapi'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.fastapi.yml'],
                'icon'                => 'heroicon-o-server-stack',
                'color'               => 'info',
            ],
            [
                'slug'                => 'nestjs',
                'name'                => 'NestJS',
                'category'            => 'api_backend',
                'description'         => 'Enterprise-grade Node.js framework with TypeScript, DI, and modular architecture.',
                'language'            => 'TypeScript',
                'framework'           => 'NestJS 10',
                'package_manager'     => 'npm',
                'instructions_file'   => 'Templates/NestJS.md',
                'default_dependencies' => [
                    '@nestjs/core',
                    '@nestjs/platform-express',
                    '@nestjs/typeorm',
                    'typeorm',
                    'pg',
                    '@nestjs/jwt',
                    '@nestjs/passport',
                    'passport-jwt',
                ],
                'default_env_vars'    => [
                    ['name' => 'DATABASE_URL', 'default' => 'postgresql://postgres:secret@postgres:5432/nestjs', 'required' => true, 'description' => 'Database URL'],
                    ['name' => 'JWT_SECRET', 'default' => '', 'required' => true, 'description' => 'JWT secret'],
                    ['name' => 'PORT', 'default' => '3000', 'required' => true, 'description' => 'Server port'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 3000],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.nestjs'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.nestjs.yml'],
                'icon'                => 'heroicon-o-server-stack',
                'color'               => 'info',
            ],
            [
                'slug'                => 'vue-nuxt',
                'name'                => 'Vue + Nuxt',
                'category'            => 'web_frontend',
                'description'         => 'Vue 3 with Nuxt 3 for SSR/SSG. Great for content sites and SPAs.',
                'language'            => 'TypeScript',
                'framework'           => 'Nuxt 3 + Vue 3',
                'package_manager'     => 'npm',
                'instructions_file'   => 'Templates/VueNuxt.md',
                'default_dependencies' => [
                    'nuxt',
                    'vue',
                    '@nuxtjs/tailwindcss',
                    'pinia',
                    '@vueuse/nuxt',
                ],
                'default_env_vars'    => [
                    ['name' => 'NUXT_PUBLIC_API_BASE', 'default' => 'http://localhost:8000/api', 'required' => true, 'description' => 'API base URL'],
                ],
                'default_ports'       => [
                    ['name' => 'web', 'port' => 3000],
                ],
                'dockerfile_template' => ['template' => 'Templates/Dockerfile.nuxt'],
                'ci_template'         => ['template' => 'Templates/github-workflows/ci.nuxt.yml'],
                'icon'                => 'heroicon-o-globe-alt',
                'color'               => 'success',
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
