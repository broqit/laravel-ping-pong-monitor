<?php

namespace Database\Seeders;

use App\Models\Environment;
use App\Models\NotificationChannel;
use App\Models\Service;
use App\Models\ServiceCheck;
use App\Models\ServiceGroup;
use Illuminate\Database\Seeder;

class MonitorSeeder extends Seeder
{
    public function run(): void
    {
        // Environments
        $dev = Environment::firstOrCreate(
            ['slug' => 'dev'],
            ['name' => 'Development', 'color' => '#6366f1', 'sort_order' => 10]
        );
        $stage = Environment::firstOrCreate(
            ['slug' => 'stage'],
            ['name' => 'Staging', 'color' => '#f59e0b', 'sort_order' => 20]
        );
        $prod = Environment::firstOrCreate(
            ['slug' => 'prod'],
            ['name' => 'Production', 'color' => '#10b981', 'sort_order' => 30]
        );

        // --- Microservices ---
        $microservices = ServiceGroup::firstOrCreate(
            ['slug' => 'microservices'],
            ['name' => 'Microservices', 'description' => 'External & internal API services', 'icon' => 'cpu-chip', 'sort_order' => 10]
        );

        $elevenlabs = Service::firstOrCreate(
            ['service_group_id' => $microservices->id, 'name' => 'ElevenLabs TTS'],
            ['description' => 'Text-to-speech API', 'sort_order' => 10, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $elevenlabs->id, 'environment_id' => $env->id, 'name' => 'API Health'],
                [
                    'type' => 'http',
                    'host' => 'api.elevenlabs.io',
                    'port' => 443,
                    'config' => ['url' => 'https://api.elevenlabs.io/v1/models', 'expected_status' => 200, 'timeout' => 10],
                    'is_enabled' => true,
                ]
            );
        }

        $deepl = Service::firstOrCreate(
            ['service_group_id' => $microservices->id, 'name' => 'DeepL Translator'],
            ['description' => 'Translation API', 'sort_order' => 20, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $deepl->id, 'environment_id' => $env->id, 'name' => 'API Health'],
                [
                    'type' => 'http',
                    'host' => 'api-free.deepl.com',
                    'port' => 443,
                    'config' => ['url' => 'https://api-free.deepl.com/v2/usage', 'expected_status' => 403, 'timeout' => 10],
                    'is_enabled' => true,
                ]
            );
        }

        // --- My website ---
        $newCms = ServiceGroup::firstOrCreate(
            ['slug' => 'new-cms'],
            ['name' => 'My website', 'description' => 'Modern CMS stack', 'icon' => 'sparkles', 'sort_order' => 30]
        );

        $newCmsApp = Service::firstOrCreate(
            ['service_group_id' => $newCms->id, 'name' => 'API'],
            ['description' => 'REST API service', 'sort_order' => 10, 'is_active' => true]
        );
        foreach ([$prod, $stage, $dev] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $newCmsApp->id, 'environment_id' => $env->id, 'name' => 'HTTP Health'],
                [
                    'type' => 'http',
                    'host' => "cms-api-{$env->slug}.internal",
                    'port' => 443,
                    'config' => ['url' => "https://cms-api-{$env->slug}.internal/health", 'expected_status' => 200, 'timeout' => 10, 'verify_ssl' => false],
                    'is_enabled' => true,
                ]
            );
        }

        $newCmsDb = Service::firstOrCreate(
            ['service_group_id' => $newCms->id, 'name' => 'MySQL'],
            ['sort_order' => 20, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $newCmsDb->id, 'environment_id' => $env->id, 'name' => 'MySQL Primary'],
                [
                    'type' => 'mysql',
                    'host' => "mysql-{$env->slug}.new-cms.internal",
                    'port' => 3306,
                    'config' => ['database' => 'information_schema', 'username' => 'monitor', 'password' => '', 'timeout' => 5],
                    'is_enabled' => true,
                ]
            );
        }

        $newCmsRedis = Service::firstOrCreate(
            ['service_group_id' => $newCms->id, 'name' => 'Redis'],
            ['sort_order' => 30, 'is_active' => true]
        );
        foreach ([$prod, $stage, $dev] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $newCmsRedis->id, 'environment_id' => $env->id, 'name' => 'Redis'],
                [
                    'type' => 'redis',
                    'host' => "redis-{$env->slug}.new-cms.internal",
                    'port' => 6379,
                    'config' => ['timeout' => 3],
                    'is_enabled' => true,
                ]
            );
        }

        // --- REMP2020 ---
        $remp2020 = ServiceGroup::firstOrCreate(
            ['slug' => 'remp2020'],
            ['name' => 'REMP2020', 'description' => 'CRM, Beam, mailer, campaign', 'icon' => 'megaphone', 'sort_order' => 35]
        );

        // Helper: create REMP /health checks for a service
        // Components checked per module:
        //   SSO/CRM/Mailer: overall, database, redis, log, storage
        //   Beam/Campaign:  same + separate Elasticsearch check
        $rempChecks = function (
            $service,
            string $slug,
            array $envs,
            array $components = ['overall', 'database', 'redis', 'log', 'storage']
        ) {
            foreach ($envs as $env) {
                $baseUrl = "http://{$slug}-{$env->slug}.remp2020.internal:8080/health";

                foreach ($components as $component) {
                    $label = $component === 'overall'
                        ? 'Health (overall)'
                        : ucfirst($component);

                    ServiceCheck::firstOrCreate(
                        ['service_id' => $service->id, 'environment_id' => $env->id, 'name' => $label],
                        [
                            'type'       => 'remp',
                            'host'       => "{$slug}-{$env->slug}.remp2020.internal",
                            'port'       => 8080,
                            'config'     => [
                                'url'       => $baseUrl,
                                'component' => $component,
                                'ok_value'  => 'OK',
                                'timeout'   => 8,
                            ],
                            'is_enabled' => true,
                        ]
                    );
                }
            }
        };

        $rempSso = Service::firstOrCreate(
            ['service_group_id' => $remp2020->id, 'name' => 'SSO'],
            ['description' => 'Single sign-on for Beam, Campaign, Mailer', 'sort_order' => 5, 'is_active' => true]
        );
        $rempChecks($rempSso, 'sso', [$prod, $stage, $dev]);

        $rempCrm = Service::firstOrCreate(
            ['service_group_id' => $remp2020->id, 'name' => 'CRM'],
            ['description' => 'Main Laravel backend + microservices', 'sort_order' => 10, 'is_active' => true]
        );
        $rempChecks($rempCrm, 'crm', [$prod, $stage, $dev]);

        $rempBeam = Service::firstOrCreate(
            ['service_group_id' => $remp2020->id, 'name' => 'Beam'],
            ['description' => 'Analytics backend + Elasticsearch', 'sort_order' => 20, 'is_active' => true]
        );
        $rempChecks($rempBeam, 'beam', [$prod, $stage, $dev]);
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $rempBeam->id, 'environment_id' => $env->id, 'name' => 'Elasticsearch'],
                [
                    'type'       => 'elasticsearch',
                    'host'       => "beam-es-{$env->slug}.remp2020.internal",
                    'port'       => 9200,
                    'config'     => ['timeout' => 8],
                    'is_enabled' => true,
                ]
            );
        }

        $rempMailer = Service::firstOrCreate(
            ['service_group_id' => $remp2020->id, 'name' => 'Mailer'],
            ['description' => 'Mailing backend + SMTP relay', 'sort_order' => 30, 'is_active' => true]
        );
        $rempChecks($rempMailer, 'mailer', [$prod, $stage, $dev]);

        $rempCampaign = Service::firstOrCreate(
            ['service_group_id' => $remp2020->id, 'name' => 'Campaign'],
            ['description' => 'Campaign backend + Elasticsearch', 'sort_order' => 40, 'is_active' => true]
        );
        $rempChecks($rempCampaign, 'campaign', [$prod, $stage, $dev]);
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $rempCampaign->id, 'environment_id' => $env->id, 'name' => 'Elasticsearch'],
                [
                    'type'       => 'elasticsearch',
                    'host'       => "campaign-es-{$env->slug}.remp2020.internal",
                    'port'       => 9200,
                    'config'     => ['timeout' => 8],
                    'is_enabled' => true,
                ]
            );
        }

        // --- Infrastructure (MinIO, Meilisearch, Sphinx) ---
        $infra = ServiceGroup::firstOrCreate(
            ['slug' => 'infrastructure'],
            ['name' => 'Infrastructure', 'description' => 'Storage, search, full-text', 'icon' => 'cog-6-tooth', 'sort_order' => 40]
        );

        // MinIO
        $minio = Service::firstOrCreate(
            ['service_group_id' => $infra->id, 'name' => 'MinIO'],
            ['description' => 'S3-compatible object storage', 'sort_order' => 10, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $minio->id, 'environment_id' => $env->id, 'name' => 'Liveness Probe'],
                [
                    'type'       => 'minio',
                    'host'       => "minio-{$env->slug}.internal",
                    'port'       => 9000,
                    'config'     => ['timeout' => 5, 'scheme' => 'http', 'check_ready' => true],
                    'is_enabled' => true,
                ]
            );
            ServiceCheck::firstOrCreate(
                ['service_id' => $minio->id, 'environment_id' => $env->id, 'name' => 'Console'],
                [
                    'type'       => 'tcp',
                    'host'       => "minio-{$env->slug}.internal",
                    'port'       => 9001,
                    'config'     => ['timeout' => 3],
                    'is_enabled' => true,
                ]
            );
        }

        // Meilisearch
        $meili = Service::firstOrCreate(
            ['service_group_id' => $infra->id, 'name' => 'Meilisearch'],
            ['description' => 'Fast full-text search engine', 'sort_order' => 20, 'is_active' => true]
        );
        foreach ([$prod, $stage, $dev] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $meili->id, 'environment_id' => $env->id, 'name' => 'Health'],
                [
                    'type'       => 'meilisearch',
                    'host'       => "meili-{$env->slug}.internal",
                    'port'       => 7700,
                    'config'     => ['timeout' => 5],
                    'is_enabled' => true,
                ]
            );
        }

        // Sphinx
        $sphinx = Service::firstOrCreate(
            ['service_group_id' => $infra->id, 'name' => 'Sphinx Search'],
            ['description' => 'Full-text search (legacy)', 'sort_order' => 30, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            // SphinxQL port — MySQL protocol
            ServiceCheck::firstOrCreate(
                ['service_id' => $sphinx->id, 'environment_id' => $env->id, 'name' => 'SphinxQL'],
                [
                    'type'       => 'sphinx',
                    'host'       => "sphinx-{$env->slug}.internal",
                    'port'       => 9306,
                    'config'     => ['timeout' => 5],
                    'is_enabled' => true,
                ]
            );
            // Binary protocol port — TCP
            ServiceCheck::firstOrCreate(
                ['service_id' => $sphinx->id, 'environment_id' => $env->id, 'name' => 'Binary Protocol'],
                [
                    'type'       => 'sphinx',
                    'host'       => "sphinx-{$env->slug}.internal",
                    'port'       => 9312,
                    'config'     => ['timeout' => 5],
                    'is_enabled' => true,
                ]
            );
        }

        // PostgreSQL
        $postgres = Service::firstOrCreate(
            ['service_group_id' => $infra->id, 'name' => 'PostgreSQL'],
            ['description' => 'Relational database', 'sort_order' => 35, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            ServiceCheck::firstOrCreate(
                ['service_id' => $postgres->id, 'environment_id' => $env->id, 'name' => 'Primary'],
                [
                    'type'       => 'postgres',
                    'host'       => "pg-{$env->slug}.internal",
                    'port'       => 5432,
                    'config'     => ['database' => 'postgres', 'username' => 'monitor', 'password' => '', 'sslmode' => 'prefer', 'timeout' => 5],
                    'is_enabled' => true,
                ]
            );
        }

        // RabbitMQ
        $rabbit = Service::firstOrCreate(
            ['service_group_id' => $infra->id, 'name' => 'RabbitMQ'],
            ['description' => 'Message broker', 'sort_order' => 40, 'is_active' => true]
        );
        foreach ([$prod, $stage] as $env) {
            // Management API — aliveness check
            ServiceCheck::firstOrCreate(
                ['service_id' => $rabbit->id, 'environment_id' => $env->id, 'name' => 'Management API'],
                [
                    'type'       => 'rabbitmq',
                    'host'       => "rabbit-{$env->slug}.internal",
                    'port'       => 15672,
                    'config'     => ['username' => 'monitor', 'password' => '', 'vhost' => '/', 'timeout' => 5, 'check_overview' => true],
                    'is_enabled' => true,
                ]
            );
            // AMQP port — TCP check
            ServiceCheck::firstOrCreate(
                ['service_id' => $rabbit->id, 'environment_id' => $env->id, 'name' => 'AMQP Port'],
                [
                    'type'       => 'rabbitmq',
                    'host'       => "rabbit-{$env->slug}.internal",
                    'port'       => 5672,
                    'config'     => ['timeout' => 3],
                    'is_enabled' => true,
                ]
            );
        }

        // --- Notification channels ---
        NotificationChannel::firstOrCreate(
            ['name' => 'Admin Email'],
            [
                'type'               => 'email',
                'config'             => ['to' => 'admin@example.com'],
                'is_enabled'         => true,
                'notify_on_down'     => true,
                'notify_on_recovery' => true,
            ]
        );

        NotificationChannel::firstOrCreate(
            ['name' => 'Team Slack'],
            [
                'type'               => 'slack',
                'config'             => ['webhook_url' => 'https://hooks.slack.com/services/REPLACE/ME'],
                'is_enabled'         => false,
                'notify_on_down'     => true,
                'notify_on_recovery' => true,
            ]
        );

        NotificationChannel::firstOrCreate(
            ['name' => 'Ops Telegram'],
            [
                'type'               => 'telegram',
                'config'             => ['bot_token' => 'REPLACE_BOT_TOKEN', 'chat_id' => '-100REPLACE'],
                'is_enabled'         => false,
                'notify_on_down'     => true,
                'notify_on_recovery' => true,
            ]
        );

        NotificationChannel::firstOrCreate(
            ['name' => 'Teams Alerts'],
            [
                'type'               => 'teams',
                'config'             => ['webhook_url' => 'https://xxx.webhook.office.com/webhookb2/REPLACE'],
                'is_enabled'         => false,
                'notify_on_down'     => true,
                'notify_on_recovery' => false,
            ]
        );

        $this->command->info('Monitor seeded: ' . ServiceCheck::count() . ' checks across ' . Service::count() . ' services in ' . ServiceGroup::count() . ' groups.');
    }
}
