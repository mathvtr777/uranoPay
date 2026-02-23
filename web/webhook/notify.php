<?php
/**
 * Webhook Receiver
 * 
 * Endpoint global para receber notificações dos provedores
 * Identifica o provedor, valida e atualiza status da transação
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0); // Não exibir erros para o provedor

require_once '../conectarbanco.php';
require_once '../checkout/providers/ProviderFactory.php';

// Log de webhook para debug
function logWebhook($message, $data = [])
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . '/webhook_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message} " . json_encode($data) . "\n";
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

try {
    // Obter dados do webhook
    $rawPayload = file_get_contents('php://input');
    $payload = json_decode($rawPayload, true);

    if (!$payload) {
        $payload = $_POST; // Fallback para form-data
    }

    logWebhook('Webhook received', ['payload' => $payload, 'headers' => getallheaders()]);

    // Tentar identificar o provedor pelo payload ou header
    $providerName = null;

    // Pushin Pay envia header 'X-Provider' ou campo 'provider' no payload
    $headers = getallheaders();
    if (isset($headers['X-Provider'])) {
        $providerName = $headers['X-Provider'];
    }
    elseif (isset($payload['provider'])) {
        $providerName = $payload['provider'];
    }
    // Mercado Pago envia type: "payment"
    elseif (isset($payload['type']) && $payload['type'] === 'payment') {
        $providerName = 'Mercado Pago';
    }
    // Tentar identificar pela estrutura do payload
    elseif (isset($payload['qrcode']) || isset($payload['transaction_id'])) {
        $providerName = 'Pushin Pay';
    }

    if (!$providerName) {
        throw new Exception("Não foi possível identificar o provedor");
    }

    logWebhook('Provider identified', ['provider' => $providerName]);

    // Conectar ao banco
    $conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);

    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }

    // Buscar credenciais do provedor para validar webhook
    // Por enquanto, vamos processar sem validação de credenciais
    // Em produção, você deve buscar as credenciais e validar a assinatura

    $credentials = []; // Placeholder - em produção buscar do banco
    $provider = ProviderFactory::create($providerName, $credentials);

    if (!$provider) {
        throw new Exception("Provider not supported: {$providerName}");
    }

    // Validar webhook e extrair dados
    $webhookData = $provider->validateWebhook($payload);

    if (!$webhookData['valid']) {
        throw new Exception("Invalid webhook data");
    }

    $externalReference = $webhookData['externalReference'];
    $newStatus = $webhookData['status'];

    logWebhook('Webhook validated', [
        'externalReference' => $externalReference,
        'status' => $newStatus
    ]);

    // Buscar transação no banco
    $sql_select = "SELECT id, status, user_id FROM solicitacoes WHERE externalreference = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("s", $externalReference);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Transaction not found: {$externalReference}");
    }

    $transaction = $result->fetch_assoc();
    $stmt_select->close();

    $oldStatus = $transaction['status'];

    // Atualizar status apenas se mudou
    if ($oldStatus !== $newStatus) {
        $sql_update = "UPDATE solicitacoes SET status = ? WHERE externalreference = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("ss", $newStatus, $externalReference);
        $stmt_update->execute();
        $stmt_update->close();

        logWebhook('Status updated', [
            'externalReference' => $externalReference,
            'oldStatus' => $oldStatus,
            'newStatus' => $newStatus
        ]);

        // Se status mudou para 'paid', incrementar contador de transações aprovadas
        if ($newStatus === 'paid') {
            $sql_user_update = "UPDATE users 
                SET transacoes_aproved = transacoes_aproved + 1,
                    total_transacoes = total_transacoes + 1
                WHERE user_id = ?";
            $stmt_user = $conn->prepare($sql_user_update);
            $stmt_user->bind_param("s", $transaction['user_id']);
            $stmt_user->execute();
            $stmt_user->close();
        }
    }

    $conn->close();

    // Responder com sucesso
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Webhook processed successfully'
    ]);

}
catch (Exception $e) {
    logWebhook('Webhook error', ['error' => $e->getMessage()]);

    http_response_code(200); // Sempre retornar 200 para não ficar recebendo retry
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);

    if (isset($conn) && $conn->ping()) {
        $conn->close();
    }
}
