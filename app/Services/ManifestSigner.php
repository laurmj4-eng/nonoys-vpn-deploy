<?php

namespace App\Services;

use RuntimeException;

class ManifestSigner
{
    /** Canonical manifest bytes signed/verified as ECDSA P-256 (SHA-256). */
    public function canonical(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public function sign(array $data): string
    {
        $private = (string) config('nonoy.manifest_private_key');
        if ($private === '') {
            throw new RuntimeException('Manifest private key is not configured.');
        }

        $pkey = openssl_pkey_get_private($private);
        if ($pkey === false) {
            throw new RuntimeException('Manifest private key is invalid.');
        }

        $signature = '';
        if (! openssl_sign($this->canonical($data), $signature, $pkey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Manifest signing failed.');
        }

        return base64_encode($signature);
    }

    public function verify(array $data, string $signatureB64): bool
    {
        $public = (string) config('nonoy.manifest_public_key');
        if ($public === '') {
            return false;
        }

        $signature = base64_decode($signatureB64, true);
        if ($signature === false) {
            return false;
        }

        return openssl_verify($this->canonical($data), $signature, $public, OPENSSL_ALGO_SHA256) === 1;
    }
}
