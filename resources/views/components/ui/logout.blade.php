<form method="post" action="{{ route('logout') }}" {{ $attributes }}>
    @csrf
    <button type="submit" class="flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-2.5 text-sm font-medium text-rail-muted hover:bg-rail-active hover:text-white active:bg-white/15 lg:px-3.5" aria-label="Esci dal tuo account">
        <x-ui.icon name="logout" class="size-[1.125rem]" />
        <span class="hidden sm:inline">Esci</span>
    </button>
</form>
