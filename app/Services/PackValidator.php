<?php

namespace App\Services;

class PackValidator
{
    /**
     * @return list<string>
     */
    public function templateErrors(string $template): array
    {
        $errors = [];

        if (str_contains($template, "\0")) {
            $errors[] = 'Template must not contain NUL bytes.';
        }

        if (! $this->hasDirective($template, 'client')) {
            $errors[] = 'Template must contain a client directive.';
        }

        if (! $this->hasDirective($template, 'dev')) {
            $errors[] = 'Template must contain a dev directive.';
        }

        if (! preg_match('/^\s*proto\s+(tcp|udp|tcp-client|tcp4|tcp6|udp4|udp6)\s*$/mi', $template)) {
            $errors[] = 'Template must contain a proto directive (tcp/udp/tcp-client/tcp4/tcp6/udp4/udp6).';
        }

        $remotePort = $this->remotePort($template);
        if ($remotePort === null) {
            // Determine if remote line exists at all
            if (! preg_match('/^\s*remote\s+\S+/mi', $template)) {
                $errors[] = 'Template must contain a remote directive with a host.';
            } else {
                // remote exists but no port parsed; that's ok if port directive exists
            }
        }

        $portDirective = $this->portDirective($template);

        $hasRemote = (bool) preg_match('/^\s*remote\s+\S+/mi', $template);
        $remoteHasPort = $remotePort !== null;

        if (! $hasRemote) {
            // already reported
        } elseif (! $remoteHasPort && $portDirective === null) {
            $errors[] = 'Template must contain a port (1-65535) on the remote line or a port directive.';
        } else {
            if ($remoteHasPort && ! $this->validPort($remotePort)) {
                $errors[] = 'Template remote port must be between 1 and 65535.';
            }
            if ($portDirective !== null && ! $this->validPort($portDirective)) {
                $errors[] = 'Template port directive must be between 1 and 65535.';
            }
            if ($remoteHasPort && $portDirective !== null && $this->validPort($remotePort) && $this->validPort($portDirective) && $remotePort !== $portDirective) {
                $errors[] = 'Template remote port and port directive must agree.';
            }
        }

        // auth-user-pass block
        $authOpen = preg_match('/<auth-user-pass>/i', $template);
        $authClose = preg_match('/<\/auth-user-pass>/i', $template);
        if ($authOpen && ! $authClose) {
            $errors[] = 'Template has an unclosed <auth-user-pass> block.';
        } elseif (! $authOpen || ! $authClose) {
            $errors[] = 'Template must contain an inline <auth-user-pass>...</auth-user-pass> block.';
        } else {
            $authContent = $this->blockContent($template, 'auth-user-pass');
            if ($authContent === null) {
                $errors[] = 'Template has an unclosed <auth-user-pass> block.';
            } elseif (! str_contains($authContent, '__NONOY_TOKEN__')) {
                $errors[] = 'Template <auth-user-pass> block must contain the __NONOY_TOKEN__ placeholder.';
            }
        }

        // ca block
        $caOpen = preg_match('/<ca>/i', $template);
        $caClose = preg_match('/<\/ca>/i', $template);
        if ($caOpen && ! $caClose) {
            $errors[] = 'Template has an unclosed <ca> block.';
        } elseif (! $caOpen || ! $caClose) {
            $errors[] = 'Template must contain a non-empty <ca>...</ca> block.';
        } else {
            $caContent = $this->blockContent($template, 'ca');
            if ($caContent === null) {
                $errors[] = 'Template has an unclosed <ca> block.';
            } elseif (trim($caContent) === '') {
                $errors[] = 'Template <ca> block must not be empty.';
            } else {
                $parsed = $this->parseCertificate($caContent);
                if ($parsed === false) {
                    $errors[] = 'Template <ca> block must contain a parseable PEM certificate.';
                }
            }
        }

        if (! preg_match('/^\s*http-proxy\s+127\.0\.0\.1\s+8990\s*$/m', $template)) {
            $errors[] = 'Template must contain an http-proxy directive pointing at 127.0.0.1 8990.';
        }

        return array_values(array_unique($errors));
    }

    /**
     * @return list<string>
     */
    public function payloadErrors(string $payload): array
    {
        $errors = [];

        if ($payload === '') {
            $errors[] = 'Payload must not be empty.';
            return $errors;
        }

        if (strlen($payload) > 65536) {
            $errors[] = 'Payload must not exceed 65536 bytes.';
        }

        if (str_contains($payload, "\0")) {
            $errors[] = 'Payload must not contain NUL bytes.';
        }

        if (! preg_match('/^[A-Z]+ \S+ HTTP\/1\.[01]\r?$/m', $payload)) {
            $errors[] = 'Payload must contain an HTTP request line.';
        }

        if (! preg_match('/^Host:/mi', $payload)) {
            $errors[] = 'Payload must contain a Host header.';
        }

        if (! preg_match('/^Upgrade:\s*websocket\s*$/mi', $payload)) {
            $errors[] = 'Payload must contain an Upgrade: websocket header.';
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    public function xrayErrors(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }

        $errors = [];

        if (str_contains($json, "\0")) {
            $errors[] = 'Xray JSON must not contain NUL bytes.';
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            $errors[] = 'Xray config must be valid JSON object/array.';

            return $errors;
        }

        // inbounds: socks on 127.0.0.1
        $hasSocksInbound = false;
        $inbounds = $decoded['inbounds'] ?? null;
        if (! is_array($inbounds)) {
            $errors[] = 'Xray config must have an inbounds array.';
        } else {
            foreach ($inbounds as $inbound) {
                if (! is_array($inbound)) {
                    continue;
                }
                $protocol = $inbound['protocol'] ?? null;
                $listen = $inbound['listen'] ?? null;
                if ($protocol === 'socks' && $listen === '127.0.0.1') {
                    $hasSocksInbound = true;
                    break;
                }
            }
            if (! $hasSocksInbound) {
                $errors[] = 'Xray inbounds must include a socks inbound listening on 127.0.0.1.';
            }
        }

        // outbounds: vless
        $outbounds = $decoded['outbounds'] ?? null;
        if (! is_array($outbounds)) {
            $errors[] = 'Xray config must have an outbounds array.';

            return $errors;
        }

        $vless = null;
        foreach ($outbounds as $outbound) {
            if (is_array($outbound) && ($outbound['protocol'] ?? null) === 'vless') {
                $vless = $outbound;
                break;
            }
        }

        if ($vless === null) {
            $errors[] = 'Xray outbounds must include a vless outbound.';

            return $errors;
        }

        $vnext0 = $vless['settings']['vnext'][0] ?? null;
        if (! is_array($vnext0)) {
            $errors[] = 'Xray vless outbound must have settings.vnext[0].';
        } else {
            $address = $vnext0['address'] ?? null;
            if (! is_string($address) || trim($address) === '') {
                $errors[] = 'Xray vless vnext[0].address must be non-empty.';
            }

            $port = $vnext0['port'] ?? null;
            if (! $this->validPort($port)) {
                $errors[] = 'Xray vless vnext[0].port must be between 1 and 65535.';
            }

            $user0 = $vnext0['users'][0] ?? null;
            $id = is_array($user0) ? ($user0['id'] ?? null) : null;
            if (! is_string($id) || ! $this->validXrayId($id)) {
                $errors[] = 'Xray vless vnext[0].users[0].id must be a valid UUID or Xray short id (1-30 printable chars).';
            }
        }

        $stream = $vless['streamSettings'] ?? null;
        if (! is_array($stream)) {
            $errors[] = 'Xray vless outbound must have streamSettings.';
        } else {
            if (($stream['network'] ?? null) !== 'ws') {
                $errors[] = 'Xray vless streamSettings.network must be ws.';
            }
            if (($stream['security'] ?? null) !== 'tls') {
                $errors[] = 'Xray vless streamSettings.security must be tls.';
            }

            $serverName = $stream['tlsSettings']['serverName'] ?? null;
            if (! is_string($serverName) || trim($serverName) === '') {
                $errors[] = 'Xray vless tlsSettings.serverName must be non-empty.';
            }

            $path = $stream['wsSettings']['path'] ?? null;
            if (! is_string($path) || ! str_starts_with($path, '/')) {
                $errors[] = 'Xray vless wsSettings.path must start with /.';
            }
        }

        return $errors;
    }

    /**
     * @return array{template: list<string>, payload: list<string>, xray: list<string>}
     */
    public function errors(string $template, string $payload, ?string $xray): array
    {
        return [
            'template' => $this->templateErrors($template),
            'payload' => $this->payloadErrors($payload),
            'xray' => $this->xrayErrors($xray),
        ];
    }

    private function hasDirective(string $template, string $directive): bool
    {
        return (bool) preg_match('/^\s*'.preg_quote($directive, '/').'(?:\s|$)/mi', $template);
    }

    private function remotePort(string $template): ?int
    {
        if (preg_match('/^\s*remote\s+\S+\s+(\d+)\s*$/mi', $template, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    private function portDirective(string $template): ?int
    {
        if (preg_match('/^\s*port\s+(\d+)\s*$/mi', $template, $m)) {
            return (int) $m[1];
        }

        return null;
    }

    /**
     * Xray v25 UUID.ParseString accepts a canonical 36-char dashed UUID, a
     * 32-char hex UUID, or any 1-30 char string (hashed into a v5 UUID), which
     * is how the One Shield configs use "12345678-1234-1234-1234567B9o".
     */
    private function validXrayId(string $id): bool
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return true;
        }

        if (preg_match('/^[0-9a-f]{32}$/i', $id)) {
            return true;
        }

        $length = strlen($id);

        return $length >= 1 && $length <= 30 && preg_match('/^[\x21-\x7E]+$/', $id) === 1;
    }

    private function validPort(mixed $port): bool
    {
        if (is_int($port)) {
            return $port >= 1 && $port <= 65535;
        }
        if (is_string($port) && ctype_digit($port)) {
            $p = (int) $port;

            return $p >= 1 && $p <= 65535;
        }

        return false;
    }

    private function blockContent(string $template, string $tag): ?string
    {
        $pattern = '/<'.preg_quote($tag, '/').'>\s*(.*?)\s*<\/'.preg_quote($tag, '/').'>/si';
        if (preg_match($pattern, $template, $m)) {
            return $m[1];
        }

        return null;
    }

    private function parseCertificate(string $pem): mixed
    {
        $pem = trim($pem);
        if ($pem === '') {
            return false;
        }

        try {
            $parsed = openssl_x509_parse($pem);
        } catch (\Throwable) {
            return false;
        }

        return $parsed;
    }
}
