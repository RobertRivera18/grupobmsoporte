<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm h-full animate-pulse"
    style="min-height: {{ (int) ($minHeight ?? 320) }}px" aria-busy="true" aria-label="Cargando">
    <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
        <div class="space-y-2">
            <div class="h-4 w-48 rounded bg-gray-200"></div>
            <div class="h-3 w-64 rounded bg-gray-100"></div>
        </div>
        <div class="w-9 h-9 rounded-xl bg-gray-100"></div>
    </div>
    <div class="h-48 rounded-xl bg-gray-50"></div>
</div>