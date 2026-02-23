<?php
$file = 'c:\xampp\htdocs\uranoPAY\web\checkout-build\index.php';
$content = file_get_contents($file);

// 1. Extract the Add Product Modal content (between <!-- Add Product Modal (5 Tabs) --> and <!-- Edit Product Modal -->)
$startStr = '<!-- Add Product Modal (5 Tabs) -->';
$endStr = '<!-- Edit Product Modal -->';

$startPos = strpos($content, $startStr);
$endPos = strpos($content, $endStr);

if ($startPos === false || $endPos === false) {
    die("Could not find Add Modal boundaries");
}

$addModalContent = substr($content, $startPos, $endPos - $startPos);

// Transform addModal to editModal
$editModalContent = str_replace('id="addModal"', 'id="editModal"', $addModalContent);
$editModalContent = str_replace("toggleModal('addModal')", "toggleModal('editModal')", $editModalContent);
$editModalContent = str_replace('id="checkoutForm"', 'id="editForm"', $editModalContent);
$editModalContent = str_replace('action="insert_checkout.php"', 'action="update_checkout.php"', $editModalContent);
// Some tabs mapping
$editModalContent = str_replace("openTab('tab-produto')", "openTab('tab-produto-edit')", $editModalContent);
$editModalContent = str_replace("openTab('tab-pagamento')", "openTab('tab-pagamento-edit')", $editModalContent);
$editModalContent = str_replace("openTab('tab-visual')", "openTab('tab-visual-edit')", $editModalContent);
$editModalContent = str_replace("openTab('tab-eventos')", "openTab('tab-eventos-edit')", $editModalContent);
$editModalContent = str_replace("openTab('tab-seguranca')", "openTab('tab-seguranca-edit')", $editModalContent);

$editModalContent = str_replace('id="tab-produto"', 'id="tab-produto-edit"', $editModalContent);
$editModalContent = str_replace('id="tab-pagamento"', 'id="tab-pagamento-edit"', $editModalContent);
$editModalContent = str_replace('id="tab-visual"', 'id="tab-visual-edit"', $editModalContent);
$editModalContent = str_replace('id="tab-eventos"', 'id="tab-eventos-edit"', $editModalContent);
$editModalContent = str_replace('id="tab-seguranca"', 'id="tab-seguranca-edit"', $editModalContent);

// Add a hidden ID field to the top of the edit form
$editModalContent = str_replace(
    '<form id="editForm"',
    '<form id="editForm" method="POST" action="update_checkout.php" enctype="multipart/form-data"',
    $editModalContent
);
// Make sure we only replace once for the form tag if there's no enctype. In addModal there might be enctype already.
// Let's just forcefully inject the hidden ID just inside the form tag.
$formInnerStart = strpos($editModalContent, 'class="flex flex-col flex-1 overflow-hidden"');
if ($formInnerStart !== false) {
    $insertPos = strpos($editModalContent, '>', $formInnerStart) + 1;
    $editModalContent = substr_replace($editModalContent, "\n" . '                <input type="hidden" id="edit_modal_id" name="id">' . "\n", $insertPos, 0);
}

// Change title and button text
$editModalContent = str_replace('Novo Checkout', 'Editar Checkout', $editModalContent);
$editModalContent = str_replace('Criar Checkout Profissional', 'Salvar Alterações', $editModalContent);

// 2. Find and replace the OLD Edit Modal
$oldEditStart = strpos($content, '<!-- Edit Product Modal -->');
$oldEditEnd = strpos($content, '<div class="bg-white dark:bg-surface-dark rounded-xl border border-slate-200 dark:border-border-dark overflow-hidden flex flex-col h-full min-h-[500px]">');

if ($oldEditStart === false || $oldEditEnd === false) {
    die("Could not find Old Edit Modal boundaries");
}

$newContent = substr($content, 0, $oldEditStart) . "<!-- Edit Product Modal -->\n" . $editModalContent . "\n" . substr($content, $oldEditEnd);

// 3. Inject data-json into the Table edit button
$tableBtnStart = strpos($newContent, '<button class="p-2 text-slate-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors btn-edit"');
$tableBtnEnd = strpos($newContent, '>', $tableBtnStart);
$btnInner = substr($newContent, $tableBtnStart, $tableBtnEnd - $tableBtnStart + 1);

$newBtn = '<button class="p-2 text-slate-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors btn-edit" 
                                            data-json=\'<?php echo htmlspecialchars(json_encode($row), ENT_QUOTES, "UTF-8"); ?>\'>';


// We replace the entire button args
$oldBtnArgsStart = strpos($newContent, '<button class="p-2 text-slate-400 hover:text-primary hover:bg-primary/10 rounded-lg transition-colors btn-edit"');
$oldBtnArgsEnd = strpos($newContent, '<span class="material-icons-round text-sm">edit</span>', $oldBtnArgsStart);
$newContent = substr($newContent, 0, $oldBtnArgsStart) . $newBtn . "\n                                        " . substr($newContent, $oldBtnArgsEnd);

// 4. Update the Javascript logic
$jsStart = strpos($newContent, '// Edit Modal Logic');
$jsEnd = strpos($newContent, '    });', $jsStart) + 7;

if ($jsStart === false || $jsEnd === false) {
    die("Could not find JS Logic boundaries");
}

$newJs = <<<EOD
// Edit Modal Logic
    document.addEventListener('DOMContentLoaded', function() {
        const editButtons = document.querySelectorAll('.btn-edit');
        const editForm = document.getElementById('editForm');
        
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const data = JSON.parse(this.getAttribute('data-json'));
                
                // Set the hidden ID
                document.getElementById('edit_modal_id').value = data.id || '';
                
                // Map of form input names to database column names
                const dbFieldMap = {
                    'produto_name': 'name_produto',
                    'descricao': 'descricao',
                    'valor_checkout': 'valor',
                    'sku_interno': 'sku_interno',
                    'permitir_parcelamento': 'permitir_parcelamento',
                    'quantidade_max': 'quantidade_max',
                    'user_provider_id': 'user_provider_id',
                    'pix_expiracao': 'pix_expiracao',
                    'permitir_cupom': 'permitir_cupom',
                    'taxa_extra': 'taxa_extra',
                    'cor_principal': 'cor_principal',
                    'cor_botao': 'cor_botao',
                    'texto_botao': 'texto_botao',
                    'mostrar_resumo': 'mostrar_resumo',
                    'obrigado_page': 'obrigado_page',
                    'webhook_url': 'webhook_url',
                    'pixel_meta': 'pixel_meta',
                    'pixel_google': 'pixel_google',
                    'status': 'ativo', 
                    'modo_teste': 'modo_teste'
                };
                
                Object.keys(dbFieldMap).forEach(inputName => {
                    const dbField = dbFieldMap[inputName];
                    const val = data[dbField];
                    
                    const elList = editForm.querySelectorAll(`[name="\${inputName}"]`);
                    if (elList.length === 0) return;
                    
                    const el = elList[0];
                    if (el.type === 'checkbox') {
                        el.checked = (val == 1);
                    } else if (el.type === 'radio') {
                        // Find the radio with the matching value
                        elList.forEach(radio => {
                            if (radio.value == val) {
                                radio.checked = true;
                            }
                        });
                    } else {
                        // For numbers, convert to comma format if it's the value field
                        if (inputName === 'valor_checkout' && val !== null) {
                            el.value = parseFloat(val).toFixed(2).replace('.', ',');
                        } else if (inputName === 'taxa_extra' && val !== null) {
                            el.value = parseFloat(val).toFixed(2).replace('.', ',');
                        } else {
                            el.value = val !== null ? val : '';
                        }
                    }
                });
                
                // Open first tab explicitly
                openTab('tab-produto-edit');
                toggleModal('editModal');
            });
        });
    });
EOD;

$newContent = substr($newContent, 0, $jsStart) . $newJs . substr($newContent, $jsEnd);

file_put_contents($file, $newContent);
echo "Refactor completed successfully!\n";
