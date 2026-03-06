<?php

namespace App\Services\Monitor;

use App\Services\Monitor\Checkers\ElasticsearchChecker;
use App\Services\Monitor\Checkers\HttpChecker;
use App\Services\Monitor\Checkers\MemcacheChecker;
use App\Services\Monitor\Checkers\MeilisearchChecker;
use App\Services\Monitor\Checkers\MinioChecker;
use App\Services\Monitor\Checkers\MysqlChecker;
use App\Services\Monitor\Checkers\PostgresChecker;
use App\Services\Monitor\Checkers\RabbitMqChecker;
use App\Services\Monitor\Checkers\RedisChecker;
use App\Services\Monitor\Checkers\RempHealthChecker;
use App\Services\Monitor\Checkers\SmtpChecker;
use App\Services\Monitor\Checkers\SphinxChecker;
use App\Services\Monitor\Checkers\TcpChecker;
use InvalidArgumentException;

class CheckerFactory
{
    public static function make(string $type): object
    {
        return match ($type) {
            'http', 'https'  => new HttpChecker,
            'tcp'            => new TcpChecker,
            'mysql'          => new MysqlChecker,
            'redis'          => new RedisChecker,
            'elasticsearch'  => new ElasticsearchChecker,
            'memcache'       => new MemcacheChecker,
            'minio'          => new MinioChecker,
            'meilisearch'    => new MeilisearchChecker,
            'sphinx'         => new SphinxChecker,
            'rabbitmq'       => new RabbitMqChecker,
            'postgres'       => new PostgresChecker,
            'smtp'           => new SmtpChecker,
            'remp'           => new RempHealthChecker,
            default          => throw new InvalidArgumentException("Unknown checker type: {$type}"),
        };
    }

    public static function types(): array
    {
        return [
            'http'          => 'HTTP / HTTPS',
            'tcp'           => 'TCP Port',
            'mysql'         => 'MySQL / MariaDB',
            'redis'         => 'Redis',
            'elasticsearch' => 'Elasticsearch',
            'memcache'      => 'Memcache',
            'minio'         => 'MinIO',
            'meilisearch'   => 'Meilisearch',
            'sphinx'        => 'Sphinx',
            'rabbitmq'      => 'RabbitMQ',
            'postgres'      => 'PostgreSQL',
            'smtp'          => 'SMTP (STARTTLS)',
            'remp'          => 'REMP Health JSON',
        ];
    }
}
