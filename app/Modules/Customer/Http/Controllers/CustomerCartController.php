<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerCartController extends Controller
{
    public function show(Request $request, string $id): View
    {
        $tenant = $this->activeTenant($id);
        $cart = $request->session()->get($this->cartKey($id), []);
        $cart = is_array($cart) ? $cart : [];
        $selectedIds = $request->session()->get($this->selectedKey($id), array_keys($cart));
        $selectedIds = is_array($selectedIds) ? array_map('intval', $selectedIds) : [];
        $partIds = array_map('intval', array_keys($cart));

        $parts = $tenant->run(function () use ($partIds) {
            if ($partIds === []) {
                return collect();
            }

            $reservedParts = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('customers', 'customers.id', '=', 'sales.customer_id')
                ->where('sales.status', 'pending')
                ->whereNotNull('sales.fulfillment_method')
                ->whereNotNull('customers.central_user_id')
                ->select('sale_items.spare_part_id')
                ->selectRaw('SUM(sale_items.quantity) as reserved_quantity')
                ->groupBy('sale_items.spare_part_id');

            return DB::table('spare_parts')
                ->leftJoinSub($reservedParts, 'reserved_parts', function (JoinClause $join): void {
                    $join->on('reserved_parts.spare_part_id', '=', 'spare_parts.id');
                })
                ->whereIn('spare_parts.id', $partIds)
                ->select([
                    'spare_parts.id',
                    'spare_parts.sku',
                    'spare_parts.name',
                    'spare_parts.price',
                    'spare_parts.stock',
                    'spare_parts.is_active',
                ])
                ->selectRaw('CASE WHEN spare_parts.stock - COALESCE(reserved_parts.reserved_quantity, 0) > 0 THEN spare_parts.stock - COALESCE(reserved_parts.reserved_quantity, 0) ELSE 0 END as available_stock')
                ->get()
                ->keyBy('id');
        });

        $items = collect($cart)->map(function ($quantity, $partId) use ($parts, $selectedIds): object {
            $part = $parts->get((int) $partId) ?? (object) [
                'id' => (int) $partId,
                'sku' => null,
                'name' => 'Sparepart tidak lagi tersedia',
                'price' => 0,
                'stock' => 0,
                'is_active' => false,
                'available_stock' => 0,
            ];
            $part->quantity = max(1, (int) $quantity);
            $part->line_total = (float) $part->price * $part->quantity;
            $part->can_select = (bool) $part->is_active
                && (int) $part->available_stock >= $part->quantity;
            $part->selected = $part->can_select && in_array((int) $partId, $selectedIds, true);

            return $part;
        })->values();

        return view('bengkel.keranjang', [
            'tenant' => $tenant,
            'items' => $items,
            'cartItemCount' => array_sum(array_map('intval', $cart)),
        ]);
    }

    public function add(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'part_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:1,1000'],
            'buy_now' => ['sometimes', 'boolean'],
        ]);
        $tenant = $this->activeTenant($id);
        $partId = (int) $validated['part_id'];
        $availableStock = $this->availableStock($tenant, $partId);

        if ($availableStock === null) {
            throw ValidationException::withMessages([
                'part_id' => 'Sparepart tidak tersedia di bengkel ini.',
            ]);
        }

        $cart = $request->session()->get($this->cartKey($id), []);
        $cart = is_array($cart) ? $cart : [];
        if (! array_key_exists($partId, $cart) && count($cart) >= 40) {
            throw ValidationException::withMessages([
                'part_id' => 'Keranjang maksimal berisi 40 jenis sparepart untuk satu pesanan.',
            ]);
        }

        $newQuantity = (int) ($cart[$partId] ?? 0) + (int) $validated['quantity'];
        if ($newQuantity > $availableStock || $newQuantity > 1000) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah yang diminta melebihi stok tersedia atau batas pesanan.',
            ]);
        }

        $cart[$partId] = $newQuantity;
        $request->session()->put($this->cartKey($id), $cart);

        $selectedIds = $request->session()->get($this->selectedKey($id), array_keys($cart));
        $selectedIds = is_array($selectedIds) ? array_map('intval', $selectedIds) : [];
        $selectedIds = $request->boolean('buy_now')
            ? [$partId]
            : array_values(array_unique([...$selectedIds, $partId]));
        $request->session()->put($this->selectedKey($id), $selectedIds);

        return redirect()->route('user.bengkel.keranjang', ['id' => $tenant->getTenantKey()])
            ->with('success', $request->boolean('buy_now')
                ? 'Sparepart siap dibeli. Tinjau pesanan Anda.'
                : 'Sparepart berhasil ditambahkan ke keranjang.');
    }

    public function updateQuantity(Request $request, string $id, int $partId): RedirectResponse
    {
        $validated = $request->validate([
            'delta' => ['required', Rule::in(['-1', '1'])],
        ]);
        $tenant = $this->activeTenant($id);
        $cart = $request->session()->get($this->cartKey($id), []);
        abort_unless(is_array($cart) && array_key_exists($partId, $cart), 404);

        $delta = (int) $validated['delta'];
        $quantity = max(1, (int) $cart[$partId] + $delta);
        if ($delta > 0) {
            $availableStock = $this->availableStock($tenant, $partId);
            if ($availableStock === null || $quantity > $availableStock || $quantity > 1000) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok terbaru tidak mencukupi untuk jumlah tersebut.',
                ]);
            }
        }

        $cart[$partId] = $quantity;
        $request->session()->put($this->cartKey($id), $cart);

        return back()->with('success', 'Jumlah sparepart diperbarui.');
    }

    public function remove(Request $request, string $id, int $partId): RedirectResponse
    {
        $this->activeTenant($id);
        $cart = $request->session()->get($this->cartKey($id), []);
        abort_unless(is_array($cart) && array_key_exists($partId, $cart), 404);
        unset($cart[$partId]);

        if ($cart === []) {
            $request->session()->forget([$this->cartKey($id), $this->selectedKey($id)]);
        } else {
            $request->session()->put($this->cartKey($id), $cart);
            $selectedIds = $request->session()->get($this->selectedKey($id), []);
            $request->session()->put(
                $this->selectedKey($id),
                array_values(array_diff(is_array($selectedIds) ? $selectedIds : [], [$partId])),
            );
        }

        return back()->with('success', 'Sparepart dihapus dari keranjang.');
    }

    public function updateSelection(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'selected' => ['sometimes', 'array', 'max:40'],
            'selected.*' => ['integer', 'distinct'],
        ]);
        $this->activeTenant($id);
        $cart = $request->session()->get($this->cartKey($id), []);
        $cart = is_array($cart) ? $cart : [];
        $selectedIds = array_values(array_unique(array_map('intval', $validated['selected'] ?? [])));

        if (array_diff($selectedIds, array_map('intval', array_keys($cart))) !== []) {
            throw ValidationException::withMessages([
                'selected' => 'Pilihan keranjang tidak valid.',
            ]);
        }

        $request->session()->put($this->selectedKey($id), $selectedIds);

        return back()->with('success', 'Pilihan barang diperbarui.');
    }

    private function availableStock(Tenant $tenant, int $partId): ?int
    {
        return $tenant->run(function () use ($partId): ?int {
            return DB::transaction(function () use ($partId): ?int {
                $part = DB::table('spare_parts')
                    ->where('id', $partId)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first(['id', 'stock']);

                if ($part === null) {
                    return null;
                }

                $reservedQuantity = DB::table('sale_items')
                    ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('customers', 'customers.id', '=', 'sales.customer_id')
                    ->where('sale_items.spare_part_id', $partId)
                    ->where('sales.status', 'pending')
                    ->whereNotNull('sales.fulfillment_method')
                    ->whereNotNull('customers.central_user_id')
                    ->sum('sale_items.quantity');

                return max(0, (int) $part->stock - (int) $reservedQuantity);
            }, attempts: 3);
        });
    }

    private function activeTenant(string $id): Tenant
    {
        $tenant = Tenant::query()->findOrFail($id);
        abort_unless($tenant->isActive(), 404);

        return $tenant;
    }

    private function cartKey(string $tenantId): string
    {
        return 'cart.tenant.'.$tenantId;
    }

    private function selectedKey(string $tenantId): string
    {
        return 'cart.selected.'.$tenantId;
    }
}
