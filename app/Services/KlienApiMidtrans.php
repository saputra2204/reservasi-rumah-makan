<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien HTTP ke API Midtrans: cancel, refund, dan cek status transaksi.
 */
class KlienApiMidtrans
{
    public function cancel(string $transactionReference): array
    {
        return $this->request(
            'POST',
            $transactionReference . '/cancel'
        );
    }

    public function refund(
        string $transactionReference,
        array $payload
    ): array {
        return $this->request(
            'POST',
            $transactionReference . '/refund',
            $payload
        );
    }

    public function status(string $transactionReference): array
    {
        return $this->request(
            'GET',
            $transactionReference . '/status'
        );
    }

    private function request(
        string $method,
        string $path,
        array $payload = []
    ): array {
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException(
                'MIDTRANS_SERVER_KEY belum diisi.'
            );
        }

        $baseUrl = (bool) config('midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        [$reference, $action] = array_pad(
            explode('/', $path, 2),
            2,
            ''
        );

        $url = $baseUrl
            . '/v2/'
            . rawurlencode($reference)
            . '/'
            . $action;

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->send($method, $url, [
                'json' => $payload,
            ]);

        $data = $response->json();
        $data = is_array($data) ? $data : [];
        $data['_http_status'] = $response->status();

        return $data;
    }
}
