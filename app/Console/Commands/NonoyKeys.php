<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class NonoyKeys extends Command
{
    protected $signature = 'nonoy:keys {--force : Overwrite an existing keypair (invalidates embedded public keys)}';

    protected $description = 'Generate the ECDSA P-256 manifest keypair and print NONOY_PRIVATE_KEY_B64';

    public function handle(): int
    {
        $dir = storage_path('app/keys');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $privPath = $dir.'/manifest_private.pem';
        $pubPath = $dir.'/manifest_public.pem';

        if ((is_file($privPath) || is_file($pubPath)) && ! $this->option('force')) {
            $this->warn('Keypair already exists. Use --force to regenerate (this invalidates keys embedded in the app).');
        } else {
            $res = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ]);
            if ($res === false) {
                $this->error('openssl_pkey_new failed: '.(openssl_error_string() ?: 'unknown error'));

                return self::FAILURE;
            }

            $privatePem = '';
            if (! openssl_pkey_export($res, $privatePem)) {
                $this->error('openssl_pkey_export failed');

                return self::FAILURE;
            }

            $details = openssl_pkey_get_details($res);
            file_put_contents($privPath, $privatePem);
            @chmod($privPath, 0600);
            file_put_contents($pubPath, $details['key']);
        }

        $private = (string) file_get_contents($privPath);
        $public = (string) file_get_contents($pubPath);

        $this->line('NONOY_PRIVATE_KEY_B64='.base64_encode($private));
        $this->line('PUBLIC_KEY_PEM:');
        $this->line(trim($public));
        $this->line('PUBLIC_KEY_SHA256='.hash('sha256', $public));

        return self::SUCCESS;
    }
}
