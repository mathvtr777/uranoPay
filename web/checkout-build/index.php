<?php
session_start();

// 1. Authentication & Integrity Checks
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

$sql = "SELECT user_id, nome, status, permission, transacoes_aproved, cliente_id FROM users WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->bind_result($user_id, $nome, $status, $permission, $transacoes_aproved, $cliente_id);
$stmt->fetch();
$stmt->close();

if ($status == 0 || $status == 5) {
    header("Location: ../home");
    exit;
}
$_SESSION['user_id'] = $user_id;
$_SESSION['cliente_id'] = $cliente_id;

// 2. Fetch User's Checkout Products
$sql_products = "SELECT id, name_produto, valor, referencia, logo_produto, obrigado_page, user_provider_id, ativo, url_checkout FROM checkout_build WHERE email = ?";
$stmt = $conn->prepare($sql_products);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$products_data = [];
while ($row = $result->fetch_assoc()) {
    $products_data[] = $row;
}
$stmt->close();
$conn->close();

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/../';

ob_start();
?>

<!-- Add Product Modal -->
<div id="addModal" class="fixed inset-0 z-[100] hidden">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="toggleModal('addModal')"></div>
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white dark:bg-surface-dark rounded-2xl w-full max-w-2xl border border-slate-200 dark:border-border-dark shadow-2xl relative z-10 transform transition-all scale-100">
            <div class="p-6 border-b border-slate-200 dark:border-border-dark flex justify-between items-center">
                <h3 class="text-xl font-bold dark:text-white">Novo Checkout</h3>
                <button onclick="toggleModal('addModal')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                    <span class="material-icons-round">close</span>
                </button>
            </div>
            <form id="checkoutForm" method="POST" action="insert_checkout.php" enctype="multipart/form-data">
                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto custom-scrollbar">
                    
                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Nome do Produto</label>
                        <input type="text" name="produto_name" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white placeholder-slate-400" required>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Valor</label>
                            <input type="text" name="valor_checkout" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white placeholder-slate-400" required oninput="this.value = this.value.replace(',', '.').replace(/(\d)(?=(\d{3})+\.)/g, '$1.')">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Status</label>
                            <select name="status" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white">
                                <option value="1">Ativo</option>
                                <option value="0">Inativo</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Página de Obrigado</label>
                        <input type="text" name="obrigado_page" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white placeholder-slate-400" required placeholder="https://...">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Foto do Produto</label>
                        <input type="file" name="formFile" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white" required>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Banner do Produto</label>
                        <input type="file" name="bannerFile" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white" required>
                        <p class="text-xs text-slate-500 mt-1">Recomendado: 1200x400 pixels.</p>
                    </div>

                    <input type="hidden" name="cliente_id" value="<?php echo $_SESSION['cliente_id']; ?>">
                </div>
                <div class="p-6 pt-0 flex gap-3">
                    <button type="button" onclick="toggleModal('addModal')" class="flex-1 py-3.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-semibold hover:bg-slate-50 dark:hover:bg-white/5 transition-colors text-slate-600 dark:text-zinc-300">
                        Cancelar
                    </button>
                    <button type="submit" class="flex-1 bg-primary hover:bg-primary/90 text-white font-bold py-3.5 rounded-xl transition-all purple-glow-hover">
                        Criar Checkout
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div id="editModal" class="fixed inset-0 z-[100] hidden">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity" onclick="toggleModal('editModal')"></div>
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white dark:bg-surface-dark rounded-2xl w-full max-w-lg border border-slate-200 dark:border-border-dark shadow-2xl relative z-10 transform transition-all scale-100">
            <div class="p-6 border-b border-slate-200 dark:border-border-dark flex justify-between items-center">
                <h3 class="text-xl font-bold dark:text-white">Editar Checkout</h3>
                <button onclick="toggleModal('editModal')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors">
                    <span class="material-icons-round">close</span>
                </button>
            </div>
            <form id="editForm" method="POST" action="update_checkout.php">
                <input type="hidden" id="edit_id" name="id">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Valor</label>
                        <input type="text" id="edit_valor_checkout" name="valor_checkout" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white placeholder-slate-400">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">Página de Obrigado</label>
                        <input type="text" id="edit_obrigado_page" name="obrigado_page" class="w-full bg-slate-50 dark:bg-black/20 border border-slate-200 dark:border-border-dark rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-primary/50 transition-all text-slate-900 dark:text-white placeholder-slate-400">
                    </div>
                </div>
                <div class="p-6 pt-0 flex gap-3">
                    <button type="button" onclick="toggleModal('editModal')" class="flex-1 py-3.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-semibold hover:bg-slate-50 dark:hover:bg-white/5 transition-colors text-slate-600 dark:text-zinc-300">
                        Cancelar
                    </button>
                    <button type="submit" class="flex-1 bg-primary hover:bg-primary/90 text-white font-bold py-3.5 rounded-xl transition-all purple-glow-hover">
                        Salvar Alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="bg-white dark:bg-surface-dark rounded-xl border border-slate-200 dark:border-border-dark overflow-hidden flex flex-col h-full min-h-[500px]">
    <div class="px-6 py-5 border-b border-slate-200 dark:border-border-dark flex items-center justify-between flex-wrap gap-4">
        <h2 class="text-sm font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">Produtos</h2>
        <div class="flex items-center gap-2">
            <button onclick="toggleModal('addModal')" class="flex items-center gap-2 bg-primary hover:bg-primary/90 text-white text-sm font-semibold py-2 px-4 rounded-lg transition-all purple-glow hover:scale-105 active:scale-95">
                <span class="material-icons-round text-lg">add_circle_outline</span>
                Novo Checkout
            </button>
            <div class="relative hidden sm:block">
                <span class="material-icons-round absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                <input class="bg-slate-50 dark:bg-background-dark border-slate-200 dark:border-border-dark rounded-lg pl-9 pr-4 py-1.5 text-sm focus:ring-primary focus:border-primary transition-all w-48" placeholder="Buscar..." type="text">
            </div>
            <button class="p-2 border border-slate-200 dark:border-border-dark rounded-lg hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors">
                <span class="material-icons-round text-slate-500 dark:text-slate-400 text-sm">filter_list</span>
            </button>
        </div>
    </div>
    
    <div class="flex-1 overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-slate-50/50 dark:bg-black/20 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 tracking-wider">
                <tr>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-border-dark">Produto</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-border-dark">Status</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-border-dark">Valor</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-border-dark">Link Checkout</th>
                    <th class="px-6 py-4 border-b border-slate-200 dark:border-border-dark text-right">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-gray-800/50">
                <?php if (count($products_data) > 0): ?>
                    <?php foreach ($products_data as $row): ?>
                        <?php
        $statusBadge = $row['ativo'] ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' : 'bg-slate-100 text-slate-500 border border-slate-200 dark:bg-white/5 dark:text-slate-400 dark:border-white/10';
        $statusText = $row['ativo'] ? 'Ativo' : 'Inativo';
        $url_checkout = $row['url_checkout'];
        $url_checkout_v2 = str_replace('v1', 'v2', $url_checkout);
?>
                        <tr class="hover:bg-slate-50 dark:hover:bg-white/5 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-black/40 p-1 border border-slate-200 dark:border-border-dark">
                                        <img src="<?php echo htmlspecialchars($row['logo_produto']); ?>" alt="Logo" class="w-full h-full object-contain rounded">
                                    </div>
                                    <span class="font-medium text-slate-700 dark:text-slate-200"><?php echo htmlspecialchars($row['name_produto']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold <?php echo $statusBadge; ?>">
                                    <?php echo $statusText; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-slate-600 dark:text-slate-300">
                                R$ <?php echo number_format($row['valor'], 2, ',', '.'); ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <a href="<?php echo htmlspecialchars($url_checkout); ?>" target="_blank" class="px-3 py-1.5 bg-primary/10 hover:bg-primary/20 text-primary text-xs font-semibold rounded-lg transition-colors border border-primary/20 flex items-center gap-1">
                                        DIGITAL <span class="material-icons-round text-[10px]">open_in_new</span>
                                    </a>
                                    <a href="<?php echo htmlspecialchars($url_checkout_v2); ?>" target="_blank" class="px-3 py-1.5 bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-600 dark:text-slate-300 text-xs font-semibold rounded-lg transition-colors border border-slate-200 dark:border-white/10 flex items-center gap-1">
                                        FÍSICO <span class="material-icons-round text-[10px]">open_in_new</span>
                                    </a>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <button class="p-2 text-slate-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors btn-edit" 
                                            data-id="<?php echo $row['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($row['name_produto']); ?>"
                                            data-value="<?php echo htmlspecialchars($row['valor']); ?>"
                                            data-thank-you-page="<?php echo htmlspecialchars($row['obrigado_page']); ?>"
                                            data-status="<?php echo $row['ativo']; ?>">
                                        <span class="material-icons-round text-sm">edit</span>
                                    </button>
                                    <a href="deletar_produto.php?id=<?php echo $row['id']; ?>" class="p-2 text-slate-400 hover:text-red-500 hover:bg-red-500/10 rounded-lg transition-colors" onclick="return confirm('Tem certeza que deseja excluir este produto?')">
                                        <span class="material-icons-round text-sm">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php
    endforeach; ?>
                <?php
else: ?>
                    <tr class="h-64">
                        <td class="text-center px-6 py-20" colspan="5">
                            <div class="flex flex-col items-center gap-4">
                                <div class="w-16 h-16 bg-slate-100 dark:bg-background-dark rounded-full flex items-center justify-center">
                                    <span class="material-icons-round text-slate-300 dark:text-slate-600 text-4xl">inventory_2</span>
                                </div>
                                <div class="space-y-1">
                                    <p class="text-slate-900 dark:text-slate-100 font-medium">Nenhum produto encontrado</p>
                                    <p class="text-slate-500 dark:text-slate-400 text-sm">Comece criando seu primeiro checkout para ver os produtos aqui.</p>
                                </div>
                                <button onclick="toggleModal('addModal')" class="mt-2 text-primary text-sm font-semibold hover:underline flex items-center gap-1">
                                    Criar novo agora <span class="material-icons-round text-sm">arrow_forward</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php
endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal.classList.contains('hidden')) {
            modal.classList.remove('hidden');
        } else {
            modal.classList.add('hidden');
        }
    }

    // Edit Modal Logic
    document.addEventListener('DOMContentLoaded', function() {
        const editButtons = document.querySelectorAll('.btn-edit');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const value = this.getAttribute('data-value');
                const thankYouPage = this.getAttribute('data-thank-you-page');
                
                document.getElementById('edit_id').value = id;
                document.getElementById('edit_valor_checkout').value = value;
                document.getElementById('edit_obrigado_page').value = thankYouPage;
                
                toggleModal('editModal');
            });
        });
    });
</script>

<?php
$content = ob_get_clean();
include '../layouts/base_new.php';
?>
