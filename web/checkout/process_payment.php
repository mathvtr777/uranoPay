<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metodo nao permitido']);
    exit;
}

try {
    $rawBody = file_get_contents('php://input');
    $input   = json_decode($rawBody, true);

    if (!$input) throw new Exception('Dados invalidos enviados');

    $checkoutId       = intval($input['checkout_id']        ?? 0);
    $customerName     = trim($input['customer_name']        ?? '');
    $customerEmail    = trim($input['customer_email']       ?? '');
    $customerDocument = preg_replace('/\D/', '', $input['customer_document'] ?? '');
    $customerPhone    = preg_replace('/\D/', '', $input['customer_phone']    ?? '');

    if (!$checkoutId)                     throw new Exception('Checkout invalido');
    if (empty($customerName))             throw new Exception('Nome e obrigatorio');
    if (empty($customerEmail))            throw new Exception('E-mail e obrigatorio');
    if (strlen($customerDocument) !== 11) throw new Exception('CPF invalido');

    require_once '../../conectarbanco.php';
    $conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
    if ($conn->connect_error) throw new Exception('Erro de conexao com o banco de dados');

    $sql = "
        SELECT cb.id, cb.name_produto, cb.valor, cb.obrigado_page, cb.user_provider_id,
               up.provider_name, up.api_key, up.api_token, up.client_id, up.client_secret
        FROM checkout_build cb
        LEFT JOIN user_providers up ON up.id = cb.user_provider_id
        WHERE cb.id = ? AND cb.ativo = 1 LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $checkoutId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) throw new Exception('Checkout nao encontrado ou desativado');
    $checkout = $result->fetch_assoc();
    $stmt->close();

    if (empty($checkout['user_provider_id'])) throw new Exception('Nenhum provedor de pagamento configurado neste checkout');
    if (empty($checkout['provider_name']))    throw new Exception('Provedor de pagamento nao encontrado');

    $providersDir = __DIR__ . '/providers/';
    require_once $providersDir . 'BaseProvider.php';
    require_once $providersDir . 'PushinPayProvider.php';
    require_once $providersDir . 'MercadoPagoProvider.php';
    require_once $providersDir . 'ProviderFactory.php';

    $credentials = [
        'api_key'       => $checkout['api_key']       ?? '',
        'api_token'     => $checkout['api_token']     ?? '',
        'client_id'     => $checkout['client_id']     ?? '',
        'client_secret' => $checkout['client_secret'] ?? '',
    ];

    $provider = ProviderFactory::create($checkout['provider_name'], $credentials);
    if (!$provider) throw new Exception('Provedor "' . htmlspecialchars($checkout['provider_name']) . '" nao suportado');

    $externalReference = 'zyro_' . $checkoutId . '_' . time() . '_' . rand(1000, 9999);
    $customer = ['name' => $customerName, 'email' => $customerEmail, 'document' => $customerDocument, 'phone' => $customerPhone];
    $amount   = (float) $checkout['valor'];

    $paymentResult = $provider->createPixPayment($amount, $customer, $externalReference);
    if (!$paymentResult['success']) throw new Exception($paymentResult['error'] ?? 'Erro ao gerar cobranca PIX');

    $transactionId = $paymentResult['transactionId'] ?? '';
    $paymentCode   = $paymentResult['paymentCode']   ?? '';
    $qrcodeImage   = $paymentResult['qrcodeImage']   ?? '';
    $status        = 'pending';
    $today         = date('Y-m-d');

    $insertSql = "INSERT INTO solicitacoes
        (externalreference, amount, client_name, client_document, client_email,
         client_telefone, status, qrcode_pix, paymentcode, paymentCodeBase64,
         idtransaction, provider_ref, real_data)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmtInsert = $conn->prepare($insertSql);
    if ($stmtInsert) {
        $stmtInsert->bind_param('sdssssssssss' . 's',
            $externalReference, $amount, $customerName, $customerDocument, $customerEmail,
            $customerPhone, $status, $paymentCode, $paymentCode, $qrcodeImage,
            $transactionId, $transactionId, $today
        );
        if (!$stmtInsert->execute()) error_log('process_payment: INSERT erro - ' . $stmtInsert->error);
        $stmtInsert->close();
    } else {
        error_log('process_payment: Prepare falhou - ' . $conn->error);
    }

    $conn->close();

    echo json_encode([
        'success'           => true,
        'paymentCode'       => $paymentCode,
        'qrcodeImage'       => $qrcodeImage,
        'transactionId'     => $transactionId,
        'externalReference' => $externalReference,
    ]);

} catch (Exception $e) {
    if (isset($conn) && $conn instanceof mysqli) $conn->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}