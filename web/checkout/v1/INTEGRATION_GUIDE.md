# Guia de Integração - Frontend do Checkout

Este guia explica como integrar o novo sistema de pagamento baseado em provedores na sua página de checkout.

## Visão Geral

O novo sistema processa pagamentos diretamente através dos provedores configurados pelo usuário (Pushin Pay, Mercado Pago, etc.), ao invés de usar um gateway centralizado.

## Arquivos Criados

- `zyro-checkout.js` - Classe JavaScript para processamento de pagamentos
- `check_status.php` - Endpoint para verificar status do pagamento (polling)

## Integração Passo a Passo

### 1. Incluir o Script no HTML

Adicione o script na sua página de checkout (`web/checkout/v1/index.php`):

```html
<script src="zyro-checkout.js"></script>
```

### 2. Estrutura HTML Requerida

Seu checkout precisa ter os seguintes elementos:

```html
<!-- Formulário de Dados do Cliente -->
<div id="form-section">
    <form id="payment-form">
        <input type="text" id="customer-name" placeholder="Nome Completo" required>
        <input type="email" id="customer-email" placeholder="E-mail" required>
        <input type="text" id="customer-document" placeholder="CPF" required>
        <input type="tel" id="customer-phone" placeholder="Telefone (opcional)">
        <button type="submit">Pagar com Pix</button>
    </form>
</div>

<!-- Seção de Pagamento (Inicialmente Oculta) -->
<div id="payment-section" style="display: none;">
    <img id="qrcode-image" alt="QR Code" />
    <input type="text" id="pix-code" readonly />
    <button id="copy-pix-code">Copiar Código Pix</button>
</div>

<!-- Loading -->
<div id="loader" style="display: none;">Processando...</div>

<!-- URL de Obrigado (Hidden Input - vem do PHP) -->
<input type="hidden" id="thank-you-url" value="<?php echo $row['obrigado_page'] ?? ''; ?>">
```

### 3. Inicializar o Checkout

No final do HTML, adicione:

```html
<script>
// Obter ID do checkout do PHP
const checkoutId = <?php echo $row['id'] ?? 0; ?>;

// Criar instância do checkout
const checkout = new ZyroCheckout(checkoutId);

// Configurar event listener do formulário
document.getElementById('payment-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    // Coletar dados do formulário
    const customerData = {
        name: document.getElementById('customer-name').value.trim(),
        email: document.getElementById('customer-email').value.trim(),
        document: document.getElementById('customer-document').value.replace(/\D/g, ''),
        phone: document.getElementById('customer-phone').value.replace(/\D/g, '')
    };
    
    // Validação básica
    if (!customerData.name || !customerData.email || !customerData.document) {
        alert('Preencha todos os campos obrigatórios');
        return;
    }
    
    try {
        await checkout.processPayment(customerData);
    } catch (error) {
        console.error('Erro ao processar pagamento:', error);
    }
});
</script>
```

## Fluxo de Pagamento

### 1. Submit do Formulário
- Usuário preenche dados e clica em "Pagar com Pix"
- Dados são enviados para `process_payment.php`

### 2. Processamento
- Backend busca checkout e provedor configurado
- Chama API do provedor para gerar Pix
- Retorna QR Code e código Pix

### 3. Exibição do Pix
- Formulário é ocultado
- QR Code é exibido
- Código Pix é exibido com botão "Copiar"

### 4. Verificação de Status (Polling)
- A cada 5 segundos, verifica status em `check_status.php`
- Se status = "paid", redireciona para página de obrigado
- Polling para automaticamente após 30 minutos

## Customização

### Alterar Intervalo de Polling

No arquivo `zyro-checkout.js`, linha ~100:

```javascript
// Verificar a cada 10 segundos ao invés de 5
this.pollInterval = setInterval(async () => {
    // ...
}, 10000); // 10000ms = 10 segundos
```

### Alterar Timeout

Linha ~110:

```javascript
// Expirar após 1 hora ao invés de 30 minutos
setTimeout(() => {
    // ...
}, 60 * 60 * 1000); // 60 minutos
```

### Customizar Mensagens de Toast

Modifique o método `showToast()` na classe para usar sua biblioteca preferida:

```javascript
showToast(message, type) {
    // Exemplo com SweetAlert2
    Swal.fire({
        icon: type,
        title: message,
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000
    });
}
```

## Exemplo Completo Mínimo

```html
<?php
// ... código PHP para buscar checkout ...
?>
<!DOCTYPE html>
<html>
<head>
    <title>Checkout</title>
</head>
<body>
    <div id="form-section">
        <h1>Pagar com Pix</h1>
        <form id="payment-form">
            <input type="text" id="customer-name" placeholder="Nome" required>
            <input type="email" id="customer-email" placeholder="E-mail" required>
            <input type="text" id="customer-document" placeholder="CPF" required>
            <button type="submit">Gerar Pix</button>
        </form>
    </div>

    <div id="payment-section" style="display:none;">
        <h2>Escaneie o QR Code</h2>
        <img id="qrcode-image" style="max-width:300px;">
        <p>Ou copie o código:</p>
        <input type="text" id="pix-code" readonly style="width:100%;">
        <button id="copy-pix-code">Copiar</button>
    </div>

    <div id="loader" style="display:none;">Processando...</div>
    <input type="hidden" id="thank-you-url" value="<?php echo $row['obrigado_page'] ?? ''; ?>">

    <script src="zyro-checkout.js"></script>
    <script>
        const checkout = new ZyroCheckout(<?php echo $row['id']; ?>);
        
        document.getElementById('payment-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await checkout.processPayment({
                name: document.getElementById('customer-name').value,
                email: document.getElementById('customer-email').value,
                document: document.getElementById('customer-document').value
            });
        });
    </script>
</body>
</html>
```

## Troubleshooting

### QR Code não aparece
- Verifique console do navegador para erros
- Confirme que checkout tem `user_provider_id` configurado
- Verifique se provedor está ativo no banco

### Polling não funciona
- Confirme que `check_status.php` está acessível
- Verifique permissões do arquivo
- Confira logs de erro do PHP

### Pagamento não atualiza
- Verifique se webhook está configurado no provedor
- Confira logs em `web/logs/webhook_*.log`
- Teste webhook manualmente com Postman

## Próximos Passos

1. Integre este código na sua página de checkout existente
2. Teste com um provedor real (Pushin Pay recomendado para testes)
3. Configure webhook no provedor apontando para `web/webhook/notify.php`
4. Monitore logs para debug de problemas
