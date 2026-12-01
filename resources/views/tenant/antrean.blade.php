<x-tenant-layout
    title="Antrean Servis - AMAHAY"
    headerTitle="Manajemen Antrean Servis"
    headerSubtitle="Pantau status pengerjaan motor, alokasi mekanik, dan penyelesaian servis."
>
    <x-slot:headerActions>
        <input id="antrean-search" type="search" placeholder="Cari Plat, Pemilik, atau Motor..." aria-label="Cari antrean servis" class="w-full sm:w-64 bg-white border border-slate-200 rounded-xl px-4 py-1.5 text-xs text-slate-900 placeholder-slate-500 focus:outline-none focus:border-blue-500">
    </x-slot:headerActions>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white border border-slate-200 p-4 rounded-2xl shadow-sm text-xs">
        <div class="flex items-center justify-between px-2">
            <span class="text-slate-500 font-medium">Menunggu Diproses</span>
            <span class="bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['waiting'] ?? 0 }}</span>
        </div>
        <div class="flex items-center justify-between px-2 md:border-x md:border-slate-200">
            <span class="text-slate-500 font-medium">Sedang Dikerjakan</span>
            <span class="bg-blue-50 text-blue-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['in_progress'] ?? 0 }}</span>
        </div>
        <div class="flex items-center justify-between px-2">
            <span class="text-slate-500 font-medium">Selesai (Menunggu Bayar)</span>
            <span class="bg-emerald-50 text-emerald-700 px-2.5 py-0.5 rounded-full font-bold">{{ $statusCounts['completed'] ?? 0 }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 flex-1">
        <!-- KOLOM 1 -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h2 class="text-xs font-bold text-amber-700 uppercase tracking-wider">1. Menunggu Diproses</h2>
                <span class="text-xs bg-amber-50 text-amber-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['waiting'] ?? 0 }}</span>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($ordersByStatus['waiting'] as $order)
                    <div data-order-card data-search-text="{{ strtolower($order->work_order_number.' '.$order->license_plate.' '.$order->customer_name.' '.$order->vehicle_brand.' '.$order->vehicle_model) }}" class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow-sm">
                        <div class="flex justify-between items-center text-[10px]">
                            <span class="font-mono font-bold text-blue-700">#{{ $order->work_order_number }}</span>
                            <span class="text-slate-500">{{ $order->created_at }}</span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                            <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }}</p>
                        </div>
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 block text-[9px]">Keluhan:</span>
                            <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                        </div>
                        @if (in_array(auth()->user()->role, ['Owner', 'Mekanik'], true))
                            <form method="POST" action="{{ route('owner.antrean.status', $order->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="in_progress">
                                <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-2 text-[10px] font-semibold text-white hover:bg-blue-700 transition">Mulai pengerjaan</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada antrean servis.</p>
                @endforelse
            </div>
        </div>

        <!-- KOLOM 2 -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h2 class="text-xs font-bold text-blue-700 uppercase tracking-wider">2. Sedang Dikerjakan</h2>
                <span class="text-xs bg-blue-50 text-blue-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['in_progress'] ?? 0 }}</span>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($ordersByStatus['in_progress'] as $order)
                    <div data-order-card data-search-text="{{ strtolower($order->work_order_number.' '.$order->license_plate.' '.$order->customer_name.' '.$order->vehicle_brand.' '.$order->vehicle_model) }}" class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow-sm">
                        <div class="flex justify-between items-center text-[10px]">
                            <span class="font-mono font-bold text-blue-700">#{{ $order->work_order_number }}</span>
                            <span class="text-slate-500">Mulai: {{ $order->created_at }}</span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                            <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }} · {{ $order->mechanic_name ?: 'Mekanik belum ditentukan' }}</p>
                        </div>
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 block text-[9px]">Pekerjaan:</span>
                            <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                        </div>
                        @if (in_array(auth()->user()->role, ['Owner', 'Mekanik'], true))
                            <form method="POST" action="{{ route('owner.antrean.status', $order->id) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit" class="w-full rounded-lg bg-emerald-600 px-3 py-2 text-[10px] font-semibold text-white hover:bg-emerald-700 transition">Tandai selesai</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada servis yang sedang dikerjakan.</p>
                @endforelse
            </div>
        </div>

        <!-- KOLOM 3 -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-4 shadow-sm flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                <h2 class="text-xs font-bold text-emerald-700 uppercase tracking-wider">3. Selesai (Menunggu Bayar)</h2>
                <span class="text-xs bg-emerald-50 text-emerald-700 w-5 h-5 rounded-full flex items-center justify-center font-bold">{{ $statusCounts['completed'] ?? 0 }}</span>
            </div>

            <div class="space-y-3 flex-1">
                @forelse ($ordersByStatus['completed'] as $order)
                    <div data-order-card data-search-text="{{ strtolower($order->work_order_number.' '.$order->license_plate.' '.$order->customer_name.' '.$order->vehicle_brand.' '.$order->vehicle_model) }}" class="bg-white border border-slate-200 rounded-xl p-3.5 space-y-2.5 shadow-sm">
                        <div class="flex justify-between items-center text-[10px]">
                            <span class="font-mono font-bold text-blue-700">#{{ $order->work_order_number }}</span>
                            <span class="text-emerald-700 font-bold">✅ Selesai</span>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-900">{{ $order->license_plate }} • {{ $order->customer_name }}</p>
                            <p class="text-[10px] text-slate-500">{{ $order->vehicle_brand }} {{ $order->vehicle_model }}</p>
                        </div>
                        <div class="bg-slate-50 p-2 rounded-lg border border-slate-200 text-[11px]">
                            <span class="text-slate-500 block text-[9px]">Keluhan:</span>
                            <p class="text-slate-900 font-medium">{{ $order->complaint ?: 'Keluhan belum dicatat.' }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">Belum ada servis yang selesai.</p>
                @endforelse
            </div>
        </div>
    </div>

    <x-slot:scripts>
        <script>
            (() => {
                const searchInput = document.getElementById('antrean-search');
                if (!searchInput) {
                    return;
                }

                const cards = Array.from(document.querySelectorAll('[data-order-card]'));
                searchInput.addEventListener('input', () => {
                    const query = searchInput.value.trim().toLowerCase();
                    cards.forEach((card) => {
                        const text = card.dataset.searchText || '';
                        card.hidden = query !== '' && !text.includes(query);
                    });
                });
            })();
        </script>
    </x-slot:scripts>
</x-tenant-layout>
