<header class="h-20 flex items-center justify-between px-8 bg-white dark:bg-background-dark border-b border-slate-200 dark:border-border-dark sticky top-0 z-40">
    <button class="p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark rounded-lg md:hidden">
        <span class="material-icons-round">menu</span>
    </button>
    <div class="flex items-center gap-6 ml-auto">
        <button class="p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark rounded-lg">
            <span class="material-icons-round">wb_sunny</span>
        </button>
        <button class="p-2 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-surface-dark rounded-lg">
            <span class="material-icons-round">fullscreen</span>
        </button>
        <div class="flex items-center gap-3 pl-6 border-l border-slate-200 dark:border-border-dark">
            <div class="text-right hidden md:block">
                <p class="text-sm font-semibold text-slate-900 dark:text-white leading-tight"><?php echo htmlspecialchars($nome); ?></p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400"><?php echo($permission > 2) ? 'Administrador' : 'Usuário'; ?></p>
            </div>
            <div class="w-10 h-10 rounded-full bg-primary/20 flex items-center justify-center overflow-hidden border-2 border-primary/30">
                <img alt="User Avatar" class="w-full h-full object-cover" src="../img/user.png" onerror="this.src='../img/logo-favicon.png'">
            </div>
        </div>
    </div>
</header>
