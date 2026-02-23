/**
 * Zyro Pix Checkout - Payment Processing
 * 
 * Este script gerencia o fluxo de pagamento usando o novo sistema de provedores.
 * Substitui a antiga lógica de gateway centralizado.
 */

class ZyroCheckout {
    constructor(checkoutId) {
        this.checkoutId = checkoutId;
        this.processing = false;
        this.pollInterval = null;
    }

    /**
     * Processar pagamento
     * @param {Object} customerData = Dados do cliente
     * @returns {Promise}
     */
    async processPayment(customerData) {
        if (this.processing) {
            throw new Error('Pagamento já está sendo processado');
        }

        this.processing = true;
        this.showLoading(true);

        try {
            const response = await fetch('../process_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    checkout_id: this.checkoutId,
                    customer_name: customerData.name,
                    customer_email: customerData.email,
                    customer_document: customerData.document,
                    customer_phone: customerData.phone || ''
                })
            });

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.error || 'Erro ao processar pagamento');
            }

            // Exibir QR Code
            this.displayPaymentCode(data);

            // Iniciar verificação de status (polling)
            this.startStatusPolling(data.externalReference);

            return data;

        } catch (error) {
            this.showError(error.message);
            throw error;
        } finally {
            this.processing = false;
            this.showLoading(false);
        }
    }

    /**
     * Exibir QR Code e código Pix
     * @param {Object} paymentData - Dados do pagamento
     */
    displayPaymentCode(paymentData) {
        // Elementos do DOM (ajustar IDs conforme sua página)
        const qrcodeImage = document.getElementById('qrcode-image');
        const pixCodeInput = document.getElementById('pix-code');
        const copyButton = document.getElementById('copy-pix-code');
        const paymentSection = document.getElementById('payment-section');
        const formSection = document.getElementById('form-section');

        if (qrcodeImage && paymentData.qrcodeImage) {
            qrcodeImage.src = paymentData.qrcodeImage;
        }

        if (pixCodeInput && paymentData.paymentCode) {
            pixCodeInput.value = paymentData.paymentCode;
        }

        // Configurar botão de copiar
        if (copyButton && pixCodeInput) {
            copyButton.addEventListener('click', () => {
                pixCodeInput.select();
                document.execCommand('copy');
                this.showSuccess('Código Pix copiado!');
            });
        }

        // Mostrar seção de pagamento, ocultar formulário
        if (paymentSection) paymentSection.style.display = 'block';
        if (formSection) formSection.style.display = 'none';
    }

    /**
     * Verificar status do pagamento (polling)
     * @param {string} externalReference
     */
    startStatusPolling(externalReference) {
        // Limpar polling anterior
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
        }

        // Verificar a cada 5 segundos
        this.pollInterval = setInterval(async () => {
            try {
                const status = await this.checkPaymentStatus(externalReference);

                if (status === 'paid') {
                    this.handlePaymentSuccess();
                } else if (status === 'cancelled' || status === 'expired') {
                    this.handlePaymentFailure(status);
                }
            } catch (error) {
                console.error('Erro ao verificar status:', error);
            }
        }, 5000);

        // Parar após 30 minutos
        setTimeout(() => {
            if (this.pollInterval) {
                clearInterval(this.pollInterval);
                this.showWarning('O tempo para pagamento expirou. Gere um novo código.');
            }
        }, 30 * 60 * 1000);
    }

    /**
     * Verificar status do pagamento via API
     * @param {string} externalReference
     * @returns {Promise<string>}
     */
    async checkPaymentStatus(externalReference) {
        const response = await fetch(`../checkout/check_status.php?ref=${externalReference}`);
        const data = await response.json();
        return data.status;
    }

    /**
     * Lidar com pagamento aprovado
     */
    handlePaymentSuccess() {
        clearInterval(this.pollInterval);

        this.showSuccess('Pagamento aprovado! Redirecionando...');

        // Redirecionar para página de obrigado (se configurado)
        const thankYouPage = document.getElementById('thank-you-url');
        if (thankYouPage && thankYouPage.value) {
            setTimeout(() => {
                window.location.href = thankYouPage.value;
            }, 2000);
        } else {
            this.displaySuccessMessage();
        }
    }

    /**
     * Lidar com pagamento falho
     * @param {string} status
     */
    handlePaymentFailure(status) {
        clearInterval(this.pollInterval);
        this.showError(`Pagamento ${status}. Por favor, tente novamente.`);
    }

    /**
     * Exibir mensagem de sucesso
     */
    displaySuccessMessage() {
        const paymentSection = document.getElementById('payment-section');
        if (paymentSection) {
            paymentSection.innerHTML = `
                <div style="text-align: center; padding: 3rem;">
                    <div style="font-size: 4rem; color: #22c55e; margin-bottom: 1rem;">✓</div>
                    <h2 style="color: #22c55e; margin-bottom: 1rem;">Pagamento Aprovado!</h2>
                    <p>Obrigado pela sua compra.</p>
                </div>
            `;
        }
    }

    /**
     * Mostrar/ocultar loading
     * @param {boolean} show
     */
    showLoading(show) {
        const loader = document.getElementById('loader');
        if (loader) {
            loader.style.display = show ? 'flex' : 'none';
        }
    }

    /**
     * Mostrar mensagem de sucesso
     * @param {string} message
     */
    showSuccess(message) {
        this.showToast(message, 'success');
    }

    /**
     * Mostrar mensagem de erro
     * @param {string} message
     */
    showError(message) {
        this.showToast(message, 'error');
    }

    /**
     * Mostrar mensagem de aviso
     * @param {string} message
     */
    showWarning(message) {
        this.showToast(message, 'warning');
    }

    /**
     * Exibir toast notification
     * @param {string} message
     * @param {string} type - success, error, warning
     */
    showToast(message, type = 'info') {
        // Você pode usar sua biblioteca de toast preferida ou criar uma custom
        // Exemplo simples:
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            background: ${type === 'success' ? '#22c55e' : type === 'error' ? '#ef4444' : '#ffba08'};
            color: white;
            border-radius: 8px;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        `;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
}

// Uso em seu HTML:
/*
const checkout = new ZyroCheckout(checkoutId);

// No submit do formulário:
document.getElementById('payment-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const customerData = {
        name: document.getElementById('customer-name').value,
        email: document.getElementById('customer-email').value,
        document: document.getElementById('customer-document').value,
        phone: document.getElementById('customer-phone').value
    };
    
    try {
        await checkout.processPayment(customerData);
    } catch (error) {
        console.error('Erro:', error);
    }
});
*/
