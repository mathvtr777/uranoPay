<aside class="w-64 border-r border-slate-200 dark:border-border-dark flex flex-col fixed h-full bg-white dark:bg-background-dark z-50">
    <div class="p-8">
        <div class="flex items-center gap-2">
            <span class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                <span class="text-primary">zy</span>ro
            </span>
        </div>
    </div>
    <nav class="flex-1 px-4 space-y-6">
        <div>
            <p class="px-4 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-4">Principal</p>
            <ul class="space-y-1">
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl bg-primary/10 text-primary font-medium transition-all" href="../home/">
                        <span class="material-icons-round text-[20px]">dashboard</span>
                        Dashboard
                    </a>
                </li>
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="#">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">assessment</span>
                        Relatórios
                        <span class="material-icons-round ml-auto text-sm opacity-50">expand_more</span>
                    </a>
                </li>
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="../financeiro/">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">account_balance_wallet</span>
                        Financeiro
                    </a>
                </li>
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="../checkout-build">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">inventory_2</span>
                        Produtos
                    </a>
                </li>
            </ul>
        </div>
        <div>
            <p class="px-4 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500 mb-4">Desenvolvedor</p>
            <ul class="space-y-1">
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="../documentacao/">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">description</span>
                        Documentação
                    </a>
                </li>
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="../gateway/">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">vpn_key</span>
                        Chaves API
                        <span class="bg-primary/20 text-primary text-[10px] px-2 py-0.5 rounded-full ml-auto">1</span>
                    </a>
                </li>
                <li>
                    <a class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark hover:text-primary dark:hover:text-primary transition-all group" href="../provedores/">
                        <span class="material-icons-round text-[20px] group-hover:text-primary">hub</span>
                        Provedores
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    <div class="p-4 border-t border-slate-200 dark:border-border-dark">
        <button onclick="window.location.href='../logout.php'" class="flex items-center gap-3 w-full px-4 py-3 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-red-500/10 hover:text-red-500 transition-all">
            <span class="material-icons-round text-[20px]">logout</span>
            Sair
        </button>
    </div>
</aside>
