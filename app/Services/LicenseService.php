<?php
declare(strict_types=1);

namespace App\Services;

class LicenseService
{
    private string $publicKeyPath;

    public function __construct()
    {
        // Ruta segura a la carpeta Config desde Services
        $this->publicKeyPath = dirname(__DIR__) . '/Config/license_public.pem';
    }

    /**
     * Verifica un archivo .lic completo
     * @param string $licPath Ruta absoluta al archivo .lic
     * @return array Devuelve el payload si es válido, o lanza excepción si no.
     */
    public function verifyLicenseFile(string $licPath): array
    {
        if (!is_file($licPath)) {
            throw new \RuntimeException("El archivo de licencia no existe.");
        }

        $content = file_get_contents($licPath);
        $data = json_decode($content, true);

        if (!$data || !isset($data['payload']) || !isset($data['signature'])) {
            throw new \RuntimeException("El archivo de licencia tiene un formato inválido.");
        }

        $payload = $data['payload'];
        $signature = base64_decode($data['signature']);
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // 1. Verificar firma criptográfica
        if (!is_file($this->publicKeyPath)) {
            throw new \RuntimeException("No se encontró la clave pública (license_public.pem) en app/Config/.");
        }

        $pubKey = openssl_pkey_get_public(file_get_contents($this->publicKeyPath));
        if ($pubKey === false) {
            throw new \RuntimeException("La clave pública es inválida.");
        }

        $verify = openssl_verify($jsonPayload, $signature, $pubKey, OPENSSL_ALGO_SHA256);
        if ($verify !== 1) {
            throw new \RuntimeException("La firma de la licencia es inválida. El archivo fue alterado o no es oficial.");
        }

        // 2. Validar fechas
        $hoy = date('Y-m-d');
        if ($payload['fecha_vencimiento'] < $hoy) {
            throw new \RuntimeException("La licencia ha expirado el " . $payload['fecha_vencimiento']);
        }

        return $payload;
    }
}