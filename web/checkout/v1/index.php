<?php
include '../../conectarbanco.php';

// Conectar ao banco de dados
$conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);

if ($conn->connect_error) {
  die("Erro na conexão com o banco de dados: " . $conn->connect_error);
}

// Verificar parâmetro ID
if (!isset($_GET['id'])) {
  die("Parâmetro 'id' não encontrado na URL.");
}

$id = filter_var($_GET['id'], FILTER_SANITIZE_STRING);
$id_like = "%?id=" . $id . "%";

// Buscar dados do checkout
$sql = "SELECT id, name_produto, valor, logo_produto, banner_produto, obrigado_page, ativo, email, user_provider_id
        FROM checkout_build
        WHERE url_checkout LIKE ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $id_like);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
  die("Checkout não encontrado.");
}

$checkout = $result->fetch_assoc();
$stmt->close();

// Verificar se checkout está ativo
if ($checkout['ativo'] != 1) {
  die("Este checkout está desativado.");
}

// Verificar se tem provedor configurado
if (empty($checkout['user_provider_id'])) {
  die("Este checkout não tem um provedor de pagamento configurado. Entre em contato com o vendedor.");
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($checkout['name_produto']); ?> - Checkout</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
    <style>
        :root {
            --primary: #7c3aed;
            --primary-dark: #6d28d9;
            --primary-light: #8b5cf6;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --border: #334155;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            min-height: 100vh;
            color: var(--text-primary);
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem 1rem;
        }

        .checkout-card {
            background: var(--bg-card);
            border-radius: 24px;
            padding: 2.5rem;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border);
        }

        .header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .logo {
            width: 120px;
            height: 120px;
            border-radius: 16px;
            margin: 0 auto 1.5rem;
            object-fit: cover;
            border: 2px solid var(--border);
        }

        .product-name {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .product-price {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--success);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1.25rem;
            background: var(--bg-dark);
            border: 2px solid var(--border);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.1);
        }

        .btn {
            width: 100%;
            padding: 1.25rem;
            border: none;
            border-radius: 12px;
            font-size: 1.125rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Inter', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            color: white;
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(124, 58, 237, 0.4);
        }

        .btn-primary:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: var(--bg-dark);
            color: var(--text-primary);
            border: 2px solid var(--border);
        }

        .btn-secondary:hover {
            border-color: var(--primary);
        }

        .payment-section {
            text-align: center;
        }

        .qrcode-container {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            margin: 2rem 0;
            display: inline-block;
        }

        .qrcode-image {
            max-width: 300px;
            width: 100%;
            height: auto;
            display: block;
        }

        .pix-code-container {
            background: var(--bg-dark);
            padding: 1rem;
            border-radius: 12px;
            margin: 1.5rem 0;
            border: 2px dashed var(--border);
        }

        .pix-code {
            width: 100%;
            background: transparent;
            border: none;
            color: var(--text-primary);
            text-align: center;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
            padding: 0.5rem;
            word-break: break-all;
        }

        .pix-code:focus {
            outline: none;
        }

        .info-box {
            background: rgba(124, 58, 237, 0.1);
            border: 1px solid rgba(124, 58, 237, 0.3);
            border-radius: 12px;
            padding: 1.25rem;
            margin-top: 1.5rem;
        }

        .info-box-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-box-text {
            font-size: 0.875rem;
            color: var(--text-secondary);
            line-height: 1.6;
        }

        .loader {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-top: 1rem;
        }

        .status-badge.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .hidden {
            display: none !important;
        }

        .toast {
            position: fixed;
            top: 2rem;
            right: 2rem;
            min-width: 300px;
            padding: 1.25rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .toast.success {
            background: var(--success);
            color: white;
        }

        .toast.error {
            background: var(--error);
            color: white;
        }

        .toast.warning {
            background: var(--warning);
            color: white;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }

        .success-animation {
            text-align: center;
            padding: 3rem 0;
        }

        .success-icon {
            font-size: 5rem;
            color: var(--success);
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .footer {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--border);
        }

        .footer-text {
            font-size: 0.875rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .secure-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        @media (max-width: 640px) {
            .checkout-card {
                padding: 1.5rem;
            }

            .product-name {
                font-size: 1.5rem;
            }

            .product-price {
                font-size: 2rem;
            }

            .qrcode-container {
                padding: 1rem;
            }

            .toast {
                right: 1rem;
                left: 1rem;
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="checkout-card">
            <!-- Header -->
            <div class="header">
                <?php if (!empty($checkout['logo_produto'])): ?>
                    <img src="<?php echo htmlspecialchars($checkout['logo_produto']); ?>" alt="Logo" class="logo">
                <?php
endif; ?>
                <h1 class="product-name"><?php echo htmlspecialchars($checkout['name_produto']); ?></h1>
                <div class="product-price">R$ <?php echo number_format($checkout['valor'], 2, ',', '.'); ?></div>
            </div>

            <!-- Form Section -->
            <div id="form-section">
                <form id="payment-form">
                    <div class="form-group">
                        <label class="form-label" for="customer-name">Nome Completo</label>
                        <input type="text" id="customer-name" class="form-input" placeholder="Digite seu nome completo" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="customer-email">E-mail</label>
                        <input type="email" id="customer-email" class="form-input" placeholder="seu@email.com" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="customer-document">CPF</label>
                        <input type="text" id="customer-document" class="form-input" placeholder="000.000.000-00" maxlength="14" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="customer-phone">Telefone (opcional)</label>
                        <input type="tel" id="customer-phone" class="form-input" placeholder="(00) 00000-0000" maxlength="15">
                    </div>

                    <button type="submit" class="btn btn-primary" id="submit-btn">
                        <span class="material-icons-round">qr_code_2</span>
                        Gerar Código Pix
                    </button>
                </form>

                <div class="info-box">
                    <div class="info-box-title">
                        <span class="material-icons-round">info</span>
                        Pagamento via Pix
                    </div>
                    <div class="info-box-text">
                        Após preencher seus dados, você receberá um QR Code para pagamento. O pagamento é processado instantaneamente.
                    </div>
                </div>
            </div>

            <!-- Payment Section (Initially Hidden) -->
            <div id="payment-section" class="payment-section hidden">
                <h2 style="margin-bottom: 1rem; font-size: 1.5rem;">Escaneie o QR Code</h2>
                <p style="color: var(--text-secondary); margin-bottom: 1.5rem;">Use o app do seu banco para escanear</p>

                <div class="qrcode-container">
                    <img id="qrcode-image" class="qrcode-image" alt="QR Code Pix">
                </div>

                <p style="color: var(--text-secondary); margin-bottom: 1rem;">Ou copie o código Pix:</p>
                <div class="pix-code-container">
                    <input type="text" id="pix-code" class="pix-code" readonly>
                </div>

                <button id="copy-pix-code" class="btn btn-secondary">
                    <span class="material-icons-round">content_copy</span>
                    Copiar Código Pix
                </button>

                <div class="status-badge success">
                    <span class="material-icons-round">schedule</span>
                    Aguardando pagamento...
                </div>

                <div class="info-box">
                    <div class="info-box-title">
                        <span class="material-icons-round">timer</span>
                        Verificação Automática
                    </div>
                    <div class="info-box-text">
                        Assim que você efetuar o pagamento, a confirmação será automática. Não feche esta página.
                    </div>
                </div>
            </div>

            <!-- Loading Section (Initially Hidden) -->
            <div id="loader" class="loader hidden">
                <div class="spinner"></div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <div class="footer-text">
                    <span class="secure-badge">
                        <span class="material-icons-round" style="color: var(--success);">lock</span>
                        Compra Segura
                    </span>
                    <span class="secure-badge">
                        <span class="material-icons-round" style="color: var(--primary);">verified_user</span>
                        Dados Protegidos
                    </span>
                </div>
                <p style="margin-top: 1rem; font-size: 0.75rem; color: var(--text-secondary);">
                    © <?php echo date('Y'); ?> - Todos os direitos reservados
                </p>
            </div>
        </div>
    </div>

    <!-- Hidden Inputs -->
    <input type="hidden" id="thank-you-url" value="<?php echo htmlspecialchars($checkout['obrigado_page'] ?? ''); ?>">
    <input type="hidden" id="checkout-id" value="<?php echo htmlspecialchars($checkout['id']); ?>">

    <!-- Scripts -->
    <script src="zyro-checkout.js"></script>
    <script>
        // Formatação de CPF
        document.getElementById('customer-document').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            
            value = value
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            
            e.target.value = value;
        });

        // Formatação de Telefone
        document.getElementById('customer-phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            
            value = value
                .replace(/(\d{2})(\d)/, '($1) $2')
                .replace(/(\d{5})(\d)/, '$1-$2');
            
            e.target.value = value;
        });

        // Inicializar Checkout
        const checkoutId = document.getElementById('checkout-id').value;
        const checkout = new ZyroCheckout(checkoutId);

        // Event Listener do Formulário
        document.getElementById('payment-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const submitBtn = document.getElementById('submit-btn');
            
            // Coletar dados
            const customerData = {
                name: document.getElementById('customer-name').value.trim(),
                email: document.getElementById('customer-email').value.trim(),
                document: document.getElementById('customer-document').value.replace(/\D/g, ''),
                phone: document.getElementById('customer-phone').value.replace(/\D/g, '')
            };

            // Validação básica
            if (!customerData.name || !customerData.email || !customerData.document) {
                checkout.showError('Preencha todos os campos obrigatórios');
                return;
            }

            if (customerData.document.length !== 11) {
                checkout.showError('CPF inválido');
                return;
            }

            // Desabilitar botão
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="material-icons-round">hourglass_empty</span> Processando...';

            try {
                await checkout.processPayment(customerData);
            } catch (error) {
                console.error('Erro:', error);
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span class="material-icons-round">qr_code_2</span> Gerar Código Pix';
            }
        });
    </script>
</body>
</html>