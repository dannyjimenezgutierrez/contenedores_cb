<?php
declare(strict_types=1);

/**
 * Cifrado de claves del inventario (AES-256-GCM).
 *
 * La llave de 32 bytes (en base64) se lee de:
 *   1. la variable de entorno COMPASS_VAULT_KEY, o
 *   2. el archivo config/vault.key (ignorado por git).
 *
 * Generar una llave:  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;" > config/vault.key
 * IMPORTANTE: si se pierde la llave, las claves guardadas no se pueden recuperar.
 */

function vaultKey(): string
{
    $encoded = getenv('COMPASS_VAULT_KEY') ?: '';

    if ($encoded === '') {
        $file = __DIR__ . '/vault.key';
        if (is_file($file)) {
            $encoded = trim((string) file_get_contents($file));
        }
    }

    $key = $encoded !== '' ? base64_decode($encoded, true) : false;

    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('Llave de cifrado (COMPASS_VAULT_KEY / config/vault.key) no configurada o inválida.');
    }

    return $key;
}

function vaultEncrypt(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', vaultKey(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);

    if ($cipher === false) {
        throw new RuntimeException('No se pudo cifrar la clave.');
    }

    return base64_encode($iv . $tag . $cipher);
}

function vaultDecrypt(string $blob): string
{
    $raw = base64_decode($blob, true);

    if ($raw === false || strlen($raw) < 29) {
        throw new RuntimeException('Dato cifrado inválido.');
    }

    $plain = openssl_decrypt(
        substr($raw, 28),
        'aes-256-gcm',
        vaultKey(),
        OPENSSL_RAW_DATA,
        substr($raw, 0, 12),
        substr($raw, 12, 16)
    );

    if ($plain === false) {
        throw new RuntimeException('No se pudo descifrar la clave (llave incorrecta o dato alterado).');
    }

    return $plain;
}
