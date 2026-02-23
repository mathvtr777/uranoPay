<?php
class PushinPayProvider extends BaseProvider
{
    protected $providerName = 'PushinPay';
    private $baseUrl = 'https://api.pushinpay.com.br/api';

    public function createPixPayment($amount, $customer, $externalReference)
    {
        $token = $this->credentials['api_token'] ?? $this->credentials['api_key'] ?? '';
        if (empty($token)) return ['success' => false, 'error' => 'Token PushinPay nao configurado'];

        $amountInCents = intval(round($amount * 100));

        $payload = [
            'value'       => $amountInCents,
            'webhook_url' => '',
            'split_rules' => [],
        ];

        $response = $this->makeRequest(
            $this->baseUrl . '/pix/cashIn',
            'POST',
            $payload,
            ['Authorization: Bearer ' . $token]
        );

        if (!$response['success']) {
            $this->logError('Erro ao criar cobranca', $response);
            $errorMsg = $response['data']['message'] ?? $response['error'] ?? 'Erro desconhecido';
            return ['success' => false, 'error' => 'Erro PushinPay: ' . $errorMsg];
        }

        $data = $response['data'];
        $qrCodeImg = $data['qr_code_base64'] ?? '';
        if (!empty($qrCodeImg) && strpos($qrCodeImg, 'data:') === false) {
            $qrCodeImg = 'data:image/png;base64,' . $qrCodeImg;
        }

        return [
            'success'           => true,
            'paymentCode'       => $data['qr_code']        ?? '',
            'qrcodeImage'       => $qrCodeImg,
            'transactionId'     => $data['id']             ?? '',
            'externalReference' => $externalReference,
        ];
    }

    public function checkPaymentStatus($transactionId)
    {
        $token = $this->credentials['api_token'] ?? $this->credentials['api_key'] ?? '';
        $response = $this->makeRequest(
            $this->baseUrl . '/pix/cashIn/' . $transactionId,
            'GET',
            [],
            ['Authorization: Bearer ' . $token]
        );
        if (!$response['success']) return ['status' => 'unknown', 'paid' => false];
        $data   = $response['data'];
        $status = $data['status'] ?? 'pending';
        return ['status' => $status, 'paid' => in_array($status, ['paid', 'completed'])];
    }

    public function validateWebhook($payload)
    {
        if (empty($payload)) return ['valid' => false, 'externalReference' => '', 'status' => ''];
        return [
            'valid'             => true,
            'externalReference' => $payload['external_reference'] ?? $payload['id'] ?? '',
            'status'            => $payload['status'] ?? '',
        ];
    }
}