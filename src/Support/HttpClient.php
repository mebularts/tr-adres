<?php

declare(strict_types=1);

namespace Mebularts\TrAdres\Support;

use Mebularts\TrAdres\Exception\TrAdresException;

class HttpClient
{
    private bool $verifySsl;

    public function __construct(
        private int $timeout = 10,
        private ?string $userAgent = null,
        ?bool $verifySsl = null
    ) {
        $envTimeout = getenv('TR_ADRES_HTTP_TIMEOUT');
        if (is_string($envTimeout) && ctype_digit($envTimeout)) {
            $this->timeout = max(1, (int) $envTimeout);
        }
        $envAgent = getenv('TR_ADRES_HTTP_USER_AGENT') ?: '';
        $this->userAgent = $this->userAgent
            ?? ($envAgent !== '' ? $envAgent : 'mebularts/tr-adres (+https://github.com/mebularts/tr-adres)');
        $envVerify = getenv('TR_ADRES_DISABLE_SSL_VERIFY');
        $this->verifySsl = $verifySsl ?? !in_array(strtolower((string) $envVerify), ['1', 'true', 'yes'], true);
    }

    public function get(string $url): string
    {
        if (function_exists('curl_init')) {
            return $this->curl($url);
        }

        return $this->stream($url);
    }

    private function curl(string $url): string
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new TrAdresException('cURL baslatilamadi: ' . $url);
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_SSL_VERIFYPEER => $this->verifySsl,
            CURLOPT_SSL_VERIFYHOST => $this->verifySsl ? 2 : 0,
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new TrAdresException('HTTP hatasi: ' . $error);
        }

        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code >= 400) {
            throw new TrAdresException('HTTP ' . $code . ' alindi: ' . $url);
        }

        return (string) $response;
    }

    private function stream(string $url): string
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $this->timeout,
                'header' => "User-Agent: {$this->userAgent}\r\n",
            ],
            'ssl' => [
                'verify_peer' => $this->verifySsl,
                'verify_peer_name' => $this->verifySsl,
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new TrAdresException('HTTP istegi basarisiz: ' . $url);
        }

        return (string) $response;
    }
}
