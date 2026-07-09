<?php
declare(strict_types=1);

namespace WebServis;

use RuntimeException;

class CasposClient
{
    private string $baseUrl;

    public function __construct(
        private string $ipAddress,
        private string $username,
        private string $password,
        private int $port = 5544
    ) {
        $this->baseUrl = "http://{$this->ipAddress}:{$this->port}";
    }

    public function sendSale(CasposSaleRequest $saleRequest): array
    {
        return $this->request('sale', $saleRequest->toArray());
    }

    // Gələcəkdə session itməsinin (Xəta 401) qarşısını almaq üçün lazım gəldikdə çağırıla bilər
    public function login(): array
    {
        return $this->request('toLogin');
    }

    private function request(string $operation, array $data = []): array
    {
        $payload = [
            'operation' => $operation,
            'username'  => $this->username,
            'password'  => $this->password,
        ];

        if (!empty($data) || $operation === 'sale') {
            $payload['data'] = $data;
        }

        // JSON_PRESERVE_ZERO_FRACTION: Float tipli sıfırların (məs. 10.0) JSON-da qorunmasını təmin edir
        $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);

        $ch = curl_init($this->baseUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20); // Taymautu 20 saniyəyə qaldırdıq ki, printer gecikməsinə dözümlü olsun
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json; charset=utf-8',
            'Content-Length: ' . strlen($jsonPayload),
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $errorMsg = curl_error($ch);
            curl_close($ch);
            // KRİTİK XƏBƏRDARLIQ: Burada WebPOS mütləq şəkildə bu UUID-ni "Açıq/Cavabsız" statusda saxlamalıdır!
            throw new RuntimeException("Kassa terminalı ilə əlaqə kəsildi (Timeout/Network): {$errorMsg}");
        }

        curl_close($ch);

        if ($httpCode !== 200) {
            throw new RuntimeException("Kassa terminalı sistem xətası verdi (HTTP {$httpCode}): {$response}");
        }

        $decodedResponse = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException("Kassadan gələn cavab etibarlı JSON deyil: " . json_last_error_msg());
        }

        // Caspos API-nin qaytardığı rəsmi xəta kodunun yoxlanılması
        if (isset($decodedResponse['code']) && (string)$decodedResponse['code'] !== '0') {
            throw new RuntimeException(
                "Caspos API Xətası [Kod {$decodedResponse['code']}]: " . ($decodedResponse['message'] ?? 'Bilinməyən xəta')
            );
        }

        return $decodedResponse;
    }
}