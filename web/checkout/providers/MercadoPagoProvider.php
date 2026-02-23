<?php
class MercadoPagoProvider extends BaseProvider
{
    protected $providerName = 'MercadoPago';
    private $baseUrl = 'https://api.mercadopago.com';

    public function createPixPayment($amount, $customer, $externalReference)
    {
        $accessToken = $this->credentials['api_token'] ?? $this->credentials['api_key'] ?? '';
        if (empty($accessToken)) return ['success' => false, 'error' => 'Access Token do Mercado Pago nao configurado'];

        $nameParts = explode(' ', trim($customer['name']), 2);

        $payload = [
            'transaction_amount' => (float) $amount,
            'description'        => 'Pagamento via Pix',
            'payment_method_id'  => 'pix',
            'external_reference' => $externalReference,
            'payer'              => [
                'first_name'     => $nameParts[0] ?? '',
                'last_name'      => $nameParts[1] ?? '',
                'email'          => $customer['email'] ?? 'noreply@example.com',
                'identification' => [
                    'type'   => 'CPF',
                    'number' => preg_replace('/\D/', '', $customer['document'] ?? ''),
                ],
            ],
        ];

        $response = $this->makeRequest(
            $this->baseUrl . '/v1/payments',
            'POST',
            $payload,
            [
                'Authorization: Bearer ' . $accessToken,
                'X-Idempotency-Key: ' . $externalReference,
            ]
        );

        if (!$response['success']) {
            $this->logError('Erro ao criar cobranca MP', $response);
            $errorMsg = $response['data']['message'] ?? $response['error'] ?? 'Erro desconhecido';
            return ['success' => false, 'error' => 'Erro Mercado Pago: ' . $errorMsg];
        }

        $data         = $response['data'];
        $pixData      = $data['point_of_interaction']['transaction_data'] ?? [];
        $qrCode       = $pixData['qr_code']         ?? '';
        $qrCodeBase64 = $pixData['qr_code_base64']  ?? '';

        if (!empty($qrCodeBase64) && strpos($qrCodeBase64, 'data:') === false) {
            $qrCodeBase64 = 'data:image/png;base64,' . $qrCodeBase64;
        }

        return [
            'success'           => true,
            'paymentCode'       => $qrCode,
            'qrcodeImage'       => $qrCodeBase64,
            'transactionId'     => (string) ($data['id'] ?? ''),
            'externalReference' => $externalReference,
        ];
    }

    public function checkPaymentStatus($transactionId)
    {
        $accessToken = $this->credentials['api_token'] ?? $this->credentials['api_key'] ?? '';
        $response = $this->makeRequest(
            $this->baseUrl . '/v1/payments/' . $transactionId,
            'GET',
            [],
            ['Authorization: Bearer ' . $accessToken]
        );
        if (!$response['success']) return ['status' => 'unknown', 'paid' => false];
        $data   = $response['data'];
        $status = $data['status'] ?? 'pending';
        return ['status' => $status, 'paid' => ($status === 'approved')];
    }

    public function validateWebhook($payload)
    {
        if (empty($payload)) return ['valid' => false, 'externalReference' => '', 'status' => ''];
        $paymentId = $payload['data']['id'] ?? '';
        if (empty($paymentId)) return ['valid' => false, 'externalReference' => '', 'status' => ''];
        $statusData = $this->checkPaymentStatus($paymentId);
        return [
            'valid'             => true,
            'externalReference' => $payload['external_reference'] ?? $paymentId,
            'status'            => $statusData['status'] ?? 'unknown',
        ];
    }
}