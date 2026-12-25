<?php

namespace App\Database;

use Illuminate\Database\Connectors\PostgresConnector;

/**
 * Postgres connector with Neon endpoint routing for older libpq clients.
 *
 * Neon's pooler requires the endpoint ID in the libpq `options` startup
 * parameter when the client library lacks SNI support (the PHP runtime on
 * Vercel ships an older libpq). Add the endpoint id to DB_URL as the query
 * parameter `neon_endpoint=ep-...`; this connector appends the libpq
 * `options='endpoint=ep-...'` DSN fragment that Neon expects.
 */
class NeonPostgresConnector extends PostgresConnector
{
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);

        $endpoint = $config['neon_endpoint'] ?? null;
        if (is_string($endpoint) && preg_match('/^ep-[a-zA-Z0-9-]+$/', $endpoint)) {
            $dsn .= ";options='endpoint=".$endpoint."'";
        }

        return $dsn;
    }
}
