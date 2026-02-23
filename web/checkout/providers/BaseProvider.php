<?php
/**
 * Base Provider Class
 * 
 * Classe abstrata base para todos os provedores de pagamento Pix.
 * Cada provedor deve estender esta classe e implementar seus métodos.
 */

abstract class BaseProvider
{
    protected $credentials;
    protected $providerName;

    /**
     * Constructor
     * 
     * @param array $credentials Credenciais do provedor (api_key, api_token, etc.)
     */
    public function __construct($credentials)
    {
        $this->credentials = $credentials;
    }

    /**
     * Criar um pagamento Pix
     * 
     * @param float $amount Valor do pagamento
     * @param array $customer Dados do cliente (name, document, email, phone)
     * @param string $externalReference Referência única da transação
     * @return array ['success' => bool, 'paymentCode' => string, 'qrcodeImage' => string, 'transactionId' => string, 'error' => string]
     */
    abstract public function createPixPayment($amount, $customer, $externalReference);

    /**
     * Verificar status de um pagamento
     * 
     * @param string $transactionId ID da transação no provedor
     * @return array ['status' => string, 'paid' => bool]
     */
    abstract public function checkPaymentStatus($transactionId);

    /**
     * Validar webhook/callback do provedor
     * 
     * @param array $payload Dados recebidos no webhook
     * @return array ['valid' => bool, 'externalReference' => string, 'status' => string]
     */
    abstract public function validateWebhook($payload);

    /**
     * Get provider name
     * 
     * @return string
     */
    public function getProviderName()
    {
        return $this->providerName;
    }

    /**
     * Log de erro
     * 
     * @param string $message Mensagem de erro
     * @param array $context Contexto adicional
     */
    protected function logError($message, $context = [])
    {
        error_log("[{$this->providerName}] $message " . json_encode($context));
    }

    /**
     * Fazer requisição HTTP
     * 
     * @param string $url URL da requisição
     * @param string $method Método HTTP (GET, POST, etc.)
     * @param array $data Dados a enviar
     * @param array $headers Headers personalizados
     * @return array ['success' => bool, 'data' => mixed, 'error' => string]
     */
    protected function makeRequest($url, $method = 'POST', $data = [], $headers = [])
    {
        $ch = curl_init();

        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        $allHeaders = array_merge($defaultHeaders, $headers);

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $allHeaders);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        elseif ($method === 'PUT') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
        elseif ($method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'success' => false,
                'error' => $error,
                'data' => null
            ];
        }

        $decodedResponse = json_decode($response, true);

        return [
            'success' => ($httpCode >= 200 && $httpCode < 300),
            'data' => $decodedResponse ?? $response,
            'httpCode' => $httpCode,
            'error' => ($httpCode >= 400) ? "HTTP $httpCode" : null
        ];
    }
}
