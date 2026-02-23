<?php
require_once 'BaseProvider.php';
require_once 'PushinPayProvider.php';
require_once 'MercadoPagoProvider.php';

/**
 * Provider Factory
 * 
 * Factory para instanciar o provedor correto baseado no nome
 */
class ProviderFactory
{

    /**
     * Criar instância do provedor
     * 
     * @param string $providerName Nome do provedor
     * @param array $credentials Credenciais do provedor
     * @return BaseProvider|null
     */
    public static function create($providerName, $credentials)
    {
        $providerName = strtolower(trim($providerName));

        switch ($providerName) {
            case 'pushin pay':
            case 'pushinpay':
                return new PushinPayProvider($credentials);

            case 'mercado pago':
            case 'mercadopago':
                return new MercadoPagoProvider($credentials);

            case 'stripe':
                // TODO: Implementar StripeProvider
                error_log("Stripe provider not yet implemented");
                return null;

            case 'paypal':
                // TODO: Implementar PayPalProvider
                error_log("PayPal provider not yet implemented");
                return null;

            case 'nexuspay':
                // TODO: Implementar NexusPayProvider
                error_log("NexusPay provider not yet implemented");
                return null;

            default:
                error_log("Unknown provider: {$providerName}");
                return null;
        }
    }

    /**
     * Listar provedores suportados
     * 
     * @return array
     */
    public static function getSupportedProviders()
    {
        return [
            'Pushin Pay' => 'pushinpay',
            'Mercado Pago' => 'mercadopago',
            'Stripe' => 'stripe',
            'PayPal' => 'paypal',
            'NexusPay' => 'nexuspay'
        ];
    }

    /**
     * Verificar se provedor é suportado
     * 
     * @param string $providerName
     * @return bool
     */
    public static function isSupported($providerName)
    {
        $providerName = strtolower(trim($providerName));
        $supported = array_map('strtolower', self::getSupportedProviders());

        return in_array($providerName, $supported) ||
            in_array(str_replace(' ', '', $providerName), $supported);
    }
}
