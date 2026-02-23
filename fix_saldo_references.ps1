# Script para corrigir referências à coluna 'saldo' removida
# Execute este script no PowerShell

$files = @(
    "C:\Users\mathv\Downloads\uranoPAY\web\enviar-doc\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\relatorio\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\provedores\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\relatorio\pix-entrada.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\relatorio\pix-saida.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\home\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-config\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-financeiro\entradas.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm\deposito_details.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-config\editar_adquirente_pix.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-financeiro\carteiras.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm\financeiro.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-financeiro\saidas.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm\index.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm-financeiro\transacoes.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm\user_details.php",
    "C:\Users\mathv\Downloads\uranoPAY\web\adm\usuarios.php"
)

$countFixed = 0

foreach ($file in $files) {
    if (Test-Path $file) {
        $content = Get-Content $file -Raw -Encoding UTF8
        $originalContent = $content
        
        # Padrão 1: SELECT ... saldo, ... (com cliente_id)
        $content = $content -replace 'SELECT user_id, nome, status, permission, saldo, transacoes_aproved, cliente_id FROM users', 'SELECT user_id, nome, status, permission, transacoes_aproved, cliente_id FROM users'
        
        # Padrão 2: SELECT ... saldo, ... (sem cliente_id)
        $content = $content -replace 'SELECT user_id, nome, status, permission, saldo, transacoes_aproved FROM users', 'SELECT user_id, nome, status, permission, transacoes_aproved FROM users'
        
        # Padrão 3: bind_result com $saldo (com cliente_id)
        $content = $content -replace '\$stmt->bind_result\(\$user_id, \$nome, \$status, \$permission, \$saldo, \$transacoes_aproved, \$cliente_id\)', '$stmt->bind_result($user_id, $nome, $status, $permission, $transacoes_aproved, $cliente_id)'
        
        # Padrão 4: bind_result com $saldo (sem cliente_id)
        $content = $content -replace '\$stmt->bind_result\(\$user_id, \$nome, \$status, \$permission, \$saldo, \$transacoes_aproved\)', '$stmt->bind_result($user_id, $nome, $status, $permission, $transacoes_aproved)'
        
        # Padrão 5: SELECT com key_gateway
        $content = $content -replace 'SELECT (.+), key_gateway, (.+) FROM checkout_build', 'SELECT $1, user_provider_id, $2 FROM checkout_build'
        
        # Se houve mudanças, salvar o arquivo
        if ($content -ne $originalContent) {
            Set-Content -Path $file -Value $content -Encoding UTF8 -NoNewline
            Write-Host "✅ Corrigido: $file" -ForegroundColor Green
            $countFixed++
        } else {
            Write-Host "⏭️  Pulado: $file (sem alterações)" -ForegroundColor Yellow
        }
    } else {
        Write-Host "❌ Não encontrado: $file" -ForegroundColor Red
    }
}

Write-Host "`n🎉 Concluído! $countFixed arquivos corrigidos." -ForegroundColor Cyan
Write-Host "Agora você pode fazer login e acessar todas as páginas." -ForegroundColor Green
