<div class="p-3.5 border-t border-primary/[0.06]">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button
            type="submit"
            :aria-label="sidebarCollapsed ? 'Keluar' : null"
            :title="sidebarCollapsed ? 'Keluar' : null"
            class="w-full flex items-center gap-3 px-3.5 min-h-[44px] py-2.5 rounded-[12px] text-sm font-semibold text-danger hover:bg-danger/10 transition-colors cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-danger"
        >
            <i data-lucide="log-out" class="w-[18px] h-[18px] shrink-0"></i>
            <span x-show="!sidebarCollapsed" class="truncate">Keluar</span>
        </button>
    </form>
</div>
