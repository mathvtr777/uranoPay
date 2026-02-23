<?php
/**
 * Check Payment Status
 * 
 * Endpoint para verificar status de um pagamento via polling
 */

header('Content-Type: application/json');

require_once '../../conectarbanco.php';

try {
    $externalReference = $_GET['ref'] ?? '';

    if (empty($externalReference)) {
        throw new Exception("Referência não informada");
    }

    // Conectar ao banco
    $conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);

    if ($conn->connect_error) {
        throw new Exception("Erro de conexão");
    }

    // Buscar status do pagamento
    $sql = "SELECT status FROM solicitacoes WHERE externalreference = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $externalReference);
    $stmt->execute();
    $stmt->bind_result($status);

    if (!$stmt->fetch()) {
        throw new Exception("Pagamento não encontrado");
    }

    $stmt->close();
    $conn->close();

    echo json_encode([
        'success' => true,
        'status' => $status
    ]);

}
catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
