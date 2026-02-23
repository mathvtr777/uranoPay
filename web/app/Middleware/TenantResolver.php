<?php
namespace App\Middleware;

use Exception;
use mysqli;

class TenantResolver
{
    private mysqli $db;
    private string $baseDomain;

    public function __construct(mysqli $db, string $baseDomain = 'amyxcheckout.com.br') // Ajuste o domínio base

    {
        $this->db = $db;
        $this->baseDomain = $baseDomain;
    }

    public function resolve(): array
    {
        // 1. Pega host garantindo segurança (evitando spoofing de portas)
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $host = explode(':', strtolower(trim($host)))[0];

        if (empty($host)) {
            $this->abort(400, 'Invalid Host Request');
        }

        // Se estiver num ambiente local de dev via IP/localhost, ignora as validações restritas
        // MUDAR NA PRODUÇÃO
        if ($host === 'localhost' || $host === '127.0.0.1' || strpos($host, '192.168.') === 0) {
            return [
                'type' => 'saas_admin',
                'domain_name' => $host,
                'user_id' => '1' // Fallback dev
            ];
        }

        // 2. Definir lógicas de roteamento

        // Acesso à pagina principal do SaaS (Painel de Vendas, Landing Page...)
        if ($host === $this->baseDomain || $host === "www." . $this->baseDomain) {
            return ['type' => 'saas_admin', 'domain_name' => $host];
        }

        $tenantData = null;

        // É um Subdomínio fornecido pela gente (usuario.sistema.com) ?
        if (str_ends_with($host, "." . $this->baseDomain)) {
            $subdomain = str_replace("." . $this->baseDomain, "", $host);
            $tenantData = $this->getDomainFromDb($subdomain, 'subdomain');
        }
        // É um domínio externo apontando para a gente (minhaloja.net) ?
        else {
            $tenantData = $this->getDomainFromDb($host, 'custom');
        }

        // 3. Validações de Segurança de Injeção
        if (!$tenantData) {
            // Significa que alguém apontou um domínio na hospedagem deles para nossa VPS
            // mas que NÃO foi cadastrado (ou autorizado) no banco.
            $this->abort(404, 'Domínio não configurado na plataforma.');
        }

        if ($tenantData['status'] !== 'active') {
            $this->abort(403, 'Acesso bloqueado: O domínio consta como pendente ou suspenso.');
        }

        // 4. Domínio verificado e seguro. Definir Tenant Global do User_ID.

        return [
            'type' => 'tenant',
            'user_id' => $tenantData['user_id'],
            'domain_name' => $host,
            'configs' => $tenantData
        ];
    }

    private function getDomainFromDb(string $domainStr, string $type)
    {
        $sql = "SELECT * FROM domains WHERE domain = ? AND type = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("ss", $domainStr, $type);
            $stmt->execute();
            $result = $stmt->get_result();
            $data = $result->fetch_assoc();
            $stmt->close();
            return $data;
        }
        return null;
    }

    private function abort(int $code, string $msg)
    {
        http_response_code($code);
        exit("<h1>Erro {$code}</h1><p>{$msg}</p>");
    }
}
