<?php
session_start();

// 1. Authentication & Connection
if (!isset($_SESSION['email'])) {
    header("Location: ../");
    exit;
}

include '../conectarbanco.php';
$conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$email = $_SESSION['email'];

// 2. Fetch User Data
$sql_user = "SELECT user_id, nome, status, permission, total_transacoes, transacoes_aproved FROM users WHERE email = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("s", $email);
$stmt_user->execute();
$stmt_user->bind_result($user_id, $nome, $status, $permission, $total_transacoes, $transacoes_aproved);
$stmt_user->fetch();
$stmt_user->close();

if (empty($user_id)) {
    die("Usuário não encontrado.");
}
$_SESSION['user_id'] = $user_id;

// 3. Fetch Sales Statistics
// Total de vendas (paid)
$stmt = $conn->prepare("SELECT SUM(amount) FROM solicitacoes WHERE user_id = ? AND status = 'paid'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($totalSalesAmount);
$stmt->fetch();
$stmt->close();

// Total de vendas pendentes
$stmt = $conn->prepare("SELECT SUM(amount) FROM solicitacoes WHERE user_id = ? AND status = 'pending'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($pendingSalesAmount);
$stmt->fetch();
$stmt->close();

// Contagem de vendas por status
$stmt = $conn->prepare("SELECT COUNT(*) FROM solicitacoes WHERE user_id = ? AND status = 'paid'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($paidCount);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) FROM solicitacoes WHERE user_id = ? AND status = 'pending'");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($pendingCount);
$stmt->fetch();
$stmt->close();

// 4. Pagination & History
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Total records
$stmt = $conn->prepare("SELECT COUNT(*) FROM solicitacoes WHERE user_id = ?");
$stmt->bind_param("s", $user_id);
$stmt->execute();
$stmt->bind_result($totalRecords);
$stmt->fetch();
$stmt->close();
$totalPages = ceil($totalRecords / $limit);

// Fetch Sales History
$sql_history = "SELECT id, externalreference, amount, client_name, client_email, status, real_data, provider_ref 
                FROM solicitacoes 
                WHERE user_id = ? 
                ORDER BY real_data DESC 
                LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql_history);
$stmt->bind_param("sii", $user_id, $limit, $offset);
$stmt->execute();
$result_history = $stmt->get_result();

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/../';

ob_start();
?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <!-- Total Sales Card -->
    <div class="bg-white dark:bg-card-dark p-6 rounded-2xl border border-slate-200 dark:border-zinc-800 relative overflow-hidden group">
        <div class="flex justify-between items-start">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Vendas Aprovadas</p>
                <h2 class="text-3xl font-bold">R$ <?php echo number_format($totalSalesAmount ?? 0, 2, ',', '.'); ?></h2>
                <p class="text-xs text-slate-400 dark:text-zinc-500 pt-2"><?php echo $paidCount; ?> TRANSAÇÕES</p>
            </div>
            <div class="bg-emerald-500/10 p-3 rounded-xl text-emerald-500">
                <span class="material-icons-round text-2xl">check_circle</span>
            </div>
        </div>
        <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-emerald-500/5 rounded-full blur-2xl group-hover:bg-emerald-500/10 transition-colors"></div>
    </div>

    <!-- Pending Sales Card -->
    <div class="bg-white dark:bg-card-dark p-6 rounded-2xl border border-slate-200 dark:border-zinc-800 relative overflow-hidden group">
        <div class="flex justify-between items-start">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Vendas Pendentes</p>
                <h2 class="text-3xl font-bold">R$ <?php echo number_format($pendingSalesAmount ?? 0, 2, ',', '.'); ?></h2>
                <p class="text-xs text-slate-400 dark:text-zinc-500 pt-2"><?php echo $pendingCount; ?> AGUARDANDO</p>
            </div>
            <div class="bg-amber-500/10 p-3 rounded-xl text-amber-500">
                <span class="material-icons-round text-2xl">pending</span>
            </div>
        </div>
        <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-amber-500/5 rounded-full blur-2xl group-hover:bg-amber-500/10 transition-colors"></div>
    </div>

    <!-- Total Transactions Card -->
    <div class="bg-white dark:bg-card-dark p-6 rounded-2xl border border-slate-200 dark:border-zinc-800 relative overflow-hidden group">
        <div class="flex justify-between items-start">
            <div class="space-y-1">
                <p class="text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Total de Vendas</p>
                <h2 class="text-3xl font-bold"><?php echo $total_transacoes; ?></h2>
                <p class="text-xs text-slate-400 dark:text-zinc-500 pt-2">TODAS AS TRANSAÇÕES</p>
            </div>
            <div class="bg-primary/10 p-3 rounded-xl text-primary purple-glow">
                <span class="material-icons-round text-2xl">shopping_cart</span>
            </div>
        </div>
        <div class="absolute -bottom-6 -right-6 w-24 h-24 bg-primary/5 rounded-full blur-2xl group-hover:bg-primary/10 transition-colors"></div>
    </div>
</div>

<div class="bg-blue-50/50 dark:bg-indigo-950/20 border border-blue-100 dark:border-indigo-900/50 rounded-xl p-5 mb-8">
    <div class="flex items-start gap-3">
        <span class="material-icons-round text-primary text-2xl">info</span>
        <div class="space-y-2">
            <h4 class="font-semibold text-slate-800 dark:text-zinc-200">Sistema de Checkout Direto</h4>
            <p class="text-sm text-slate-600 dark:text-zinc-300">
                Este sistema processa pagamentos diretamente através do seu provedor configurado (Pushin Pay, Mercado Pago, etc.). 
                O dinheiro das vendas vai <span class="font-semibold text-primary">direto para sua conta</span> no provedor escolhido.
            </p>
            <ul class="space-y-2 mt-3">
                <li class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary shadow-[0_0_8px_rgba(124,58,237,0.6)]"></span>
                    <span>Sem sistema de carteira - fundos não ficam retidos</span>
                </li>
                <li class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary shadow-[0_0_8px_rgba(124,58,237,0.6)]"></span>
                    <span>Receba em tempo real na sua conta do provedor</span>
                </li>
                <li class="flex items-center gap-2 text-sm text-slate-600 dark:text-zinc-300">
                    <span class="w-1.5 h-1.5 rounded-full bg-primary shadow-[0_0_8px_rgba(124,58,237,0.6)]"></span>
                    <span>Configure seus provedores em <a href="../provedores/" class="text-primary font-semibold hover:underline">Provedores</a></span>
                </li>
            </ul>
        </div>
    </div>
</div>

<!-- Sales History Table -->
<div class="bg-white dark:bg-card-dark rounded-2xl border border-slate-200 dark:border-zinc-800 overflow-hidden shadow-sm">
    <div class="p-5 border-b border-slate-200 dark:border-zinc-800 flex justify-between items-center">
        <h3 class="font-bold text-lg uppercase tracking-wider text-slate-800 dark:text-zinc-200">Minhas Vendas</h3>
        <div class="flex gap-2">
            <button onclick="window.location.reload()" class="p-2 text-slate-400 hover:text-primary transition-colors">
                <span class="material-icons-round text-sm">refresh</span>
            </button>
            <button class="p-2 text-slate-400 hover:text-primary transition-colors">
                <span class="material-icons-round text-sm">filter_list</span>
            </button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-slate-50 dark:bg-zinc-900/50 text-xs uppercase tracking-wider font-semibold text-slate-500 dark:text-zinc-500">
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Referência</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Cliente</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Valor</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Provedor</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Status</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-zinc-800">Data</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                <?php if ($result_history->num_rows > 0): ?>
                    <?php while ($row = $result_history->fetch_assoc()): ?>
                        <?php
        $statusClass = 'bg-amber-500/10 text-amber-500';
        $statusLabel = 'Pendente';
        $statusIcon = 'pending';

        if ($row['status'] === 'paid') {
            $statusClass = 'bg-emerald-500/10 text-emerald-500';
            $statusLabel = 'Pago';
            $statusIcon = 'check_circle';
        }
        elseif ($row['status'] === 'cancelled') {
            $statusClass = 'bg-red-500/10 text-red-500';
            $statusLabel = 'Cancelado';
            $statusIcon = 'cancel';
        }
?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-zinc-900/30 transition-colors">
                            <td class="px-6 py-4 text-sm font-mono text-slate-500 dark:text-zinc-400">
                                <?php echo substr($row['externalreference'], 0, 12) . '...'; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col">
                                    <span class="text-sm font-medium"><?php echo htmlspecialchars($row['client_name']); ?></span>
                                    <span class="text-xs text-slate-500 dark:text-zinc-400"><?php echo htmlspecialchars($row['client_email']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold">R$ <?php echo number_format($row['amount'], 2, ',', '.'); ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300">
                                    <?php echo htmlspecialchars($row['provider_ref'] ?? 'N/A'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold rounded-full <?php echo $statusClass; ?>">
                                    <span class="material-icons-round text-xs"><?php echo $statusIcon; ?></span>
                                    <?php echo $statusLabel; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-500 dark:text-zinc-400">
                                <?php echo date('d/m/Y H:i', strtotime($row['real_data'])); ?>
                            </td>
                        </tr>
                    <?php
    endwhile; ?>
                <?php
else: ?>
                    <tr>
                        <td class="px-6 py-12 text-center text-slate-400 dark:text-zinc-600 italic font-medium" colspan="6">
                            <div class="flex flex-col items-center gap-2">
                                <span class="material-icons-round text-4xl opacity-20">receipt_long</span>
                                <span>Nenhuma venda registrada</span>
                                <p class="text-xs mt-2">Crie um produto em <a href="../checkout-build/" class="text-primary hover:underline">Produtos</a> para começar a vender</p>
                            </div>
                        </td>
                    </tr>
                <?php
endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="p-4 bg-slate-50/50 dark:bg-zinc-900/30 flex justify-end">
        <div class="flex gap-1">
            <a href="?page=<?php echo max(1, $page - 1); ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 dark:border-zinc-800 text-slate-400 hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors <?php echo($page <= 1) ? 'opacity-50 pointer-events-none' : ''; ?>">
                <span class="material-icons-round text-sm">chevron_left</span>
            </a>
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border <?php echo($i == $page) ? 'bg-primary text-white border-primary' : 'border-slate-200 dark:border-zinc-800 text-slate-400 hover:bg-slate-100 dark:hover:bg-zinc-800'; ?> transition-colors">
                    <?php echo $i; ?>
                </a>
            <?php
    endfor; ?>
            <a href="?page=<?php echo min($totalPages, $page + 1); ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 dark:border-zinc-800 text-slate-400 hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors <?php echo($page >= $totalPages) ? 'opacity-50 pointer-events-none' : ''; ?>">
                <span class="material-icons-round text-sm">chevron_right</span>
            </a>
        </div>
    </div>
    <?php
endif; ?>
</div>

<?php
$content = ob_get_clean();
include '../layouts/base_new.php';
$conn->close();
?>
