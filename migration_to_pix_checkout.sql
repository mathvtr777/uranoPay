-- ============================================
-- Migração: Payment Gateway -> Pix Checkout
-- Data: 2026-02-15
-- ============================================

-- IMPORTANTE: Fazer backup completo do banco antes de executar!
-- Este script remove tabelas e colunas do sistema antigo de Gateway.

-- ============================================
-- 1. REMOVER TABELAS DO SISTEMA DE GATEWAY
-- ============================================

-- Remover tabelas de adquirentes (gateways do sistema)
DROP TABLE IF EXISTS `ad_appmax`;
DROP TABLE IF EXISTS `ad_bspay`;
DROP TABLE IF EXISTS `ad_pagpix`;
DROP TABLE IF EXISTS `ad_primepag`;
DROP TABLE IF EXISTS `ad_suitpay`;
DROP TABLE IF EXISTS `adquirentes`;

-- Remover tabelas do sistema de carteira/saque
DROP TABLE IF EXISTS `retiradas`;
DROP TABLE IF EXISTS `solicitacoes_cash_out`;
DROP TABLE IF EXISTS `logs_ip_cash_out`;

-- Remover tabelas de depósito PIX (sistema de carteira)
DROP TABLE IF EXISTS `pix_deposito`;
DROP TABLE IF EXISTS `pix_solicitacoes`;

-- ============================================
-- 2. MODIFICAR TABELA `users`
-- ============================================

-- Remover colunas relacionadas ao sistema de carteira
ALTER TABLE `users`
  DROP COLUMN IF EXISTS `saldo`,
  DROP COLUMN IF EXISTS `valor_sacado`,
  DROP COLUMN IF EXISTS `valor_saque_pendente`,
  DROP COLUMN IF EXISTS `taxa_cash_in`,
  DROP COLUMN IF EXISTS `taxa_cash_out`,
  DROP COLUMN IF EXISTS `taxa_percentual`,
  DROP COLUMN IF EXISTS `volume_transacionado`,
  DROP COLUMN IF EXISTS `valor_pago_taxa`;

-- Mantemos: total_transacoes, transacoes_aproved (para estatísticas)

-- ============================================
-- 3. MODIFICAR TABELA `checkout_build`
-- ============================================

-- Remover colunas de gateway antigo
ALTER TABLE `checkout_build`
  DROP COLUMN IF EXISTS `key_gateway`,
  DROP COLUMN IF EXISTS `primepag_client_id`,
  DROP COLUMN IF EXISTS `primepag_client_secret`,
  DROP COLUMN IF EXISTS `primepag_secret_key`;

-- Adicionar coluna para referência ao provedor do usuário
ALTER TABLE `checkout_build`
  ADD COLUMN IF NOT EXISTS `user_provider_id` INT NULL AFTER `email`,
  ADD CONSTRAINT `fk_checkout_provider` 
    FOREIGN KEY (`user_provider_id`) 
    REFERENCES `user_providers`(`id`) 
    ON DELETE SET NULL;

-- ============================================
-- 4. MODIFICAR TABELA `solicitacoes` (Pedidos)
-- ============================================

-- Remover colunas de taxas e depósitos (não seguramos mais fundos)
ALTER TABLE `solicitacoes`
  DROP COLUMN IF EXISTS `taxa_cash_in`,
  DROP COLUMN IF EXISTS `deposito_liquido`,
  DROP COLUMN IF EXISTS `taxa_pix_cash_in_adquirente`,
  DROP COLUMN IF EXISTS `taxa_pix_cash_in_valor_fixo`;

-- Renomear adquirente_ref para provider_ref (mais apropriado)
ALTER TABLE `solicitacoes`
  CHANGE COLUMN `adquirente_ref` `provider_ref` VARCHAR(255) NULL;

-- Adicionar coluna para postback URL (webhook personalizado do usuário)
ALTER TABLE `solicitacoes`
  ADD COLUMN IF NOT EXISTS `postback` VARCHAR(500) NULL COMMENT 'URL de webhook do usuário para notificações';

-- ============================================
-- 5. VERIFICAR/CRIAR TABELA `user_providers`
-- ============================================

-- Esta tabela já deve existir, mas garantimos que está criada
CREATE TABLE IF NOT EXISTS `user_providers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` VARCHAR(255) NOT NULL,
  `provider_name` VARCHAR(255) NOT NULL,
  `api_key` TEXT,
  `api_token` TEXT,
  `client_id` TEXT,
  `client_secret` TEXT,
  `status` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_user_id` (`user_id`),
  INDEX `idx_provider_name` (`provider_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. LIMPEZA FINAL
-- ============================================

-- Remover configurações antigas de taxa da tabela `app`
ALTER TABLE `app`
  DROP COLUMN IF EXISTS `taxa_cash_in_padrao`,
  DROP COLUMN IF EXISTS `taxa_cash_out_padrao`,
  DROP COLUMN IF EXISTS `taxa_fixa_padrao`,
  DROP COLUMN IF EXISTS `taxa_pix_valor_real_cash_in_padrao`;

-- ============================================
-- MIGRAÇÃO CONCLUÍDA
-- ============================================

-- Verificações recomendadas:
-- SELECT COUNT(*) FROM user_providers;
-- DESCRIBE users;
-- DESCRIBE checkout_build;
-- DESCRIBE solicitacoes;
-- SHOW TABLES LIKE '%adquirente%';  -- Deve retornar vazio
-- SHOW TABLES LIKE 'retiradas';     -- Deve retornar vazio
