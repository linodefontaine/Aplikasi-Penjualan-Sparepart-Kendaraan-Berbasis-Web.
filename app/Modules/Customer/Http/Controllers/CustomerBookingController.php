<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerBookingController extends Controller
{
    public function show(Request $request, string $id): View
    {
        $tenant = Tenant::query()->with(['domains', 'owner'])->findOrFail($id);
        abort_unless($tenant->isActive(), 404);

        $data = $tenant->run(function (): array {
            $reservedParts = DB::table('sale_items')
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('customers', 'customers.id', '=', 'sales.customer_id')
                ->where('sales.status', 'pending')
                ->whereNotNull('sales.fulfillment_method')
                ->whereNotNull('customers.central_user_id')
                ->select('sale_items.spare_part_id')
                ->selectRaw('SUM(sale_items.quantity) as reserved_quantity')
                ->groupBy('sale_items.spare_part_id');

            return [
                'services' => DB::table('service_catalog')
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'description', 'price']),
                'parts' => DB::table('spare_parts')
                    ->leftJoinSub($reservedParts, 'reserved_parts', function (Builder $join): void {
                        $join->on('reserved_parts.spare_part_id', '=', 'spare_parts.id');
                    })
                    ->where('spare_parts.is_active', true)
                    ->whereRaw('spare_parts.stock > COALESCE(reserved_parts.reserved_quantity, 0)')
                    ->orderBy('spare_parts.name')
                    ->limit(6)
                    ->select([
                        'spare_parts.id',
                        'spare_parts.sku',
                        'spare_parts.name',
                        'spare_parts.price',
                    ])
                    ->selectRaw('(spare_parts.stock - COALESCE(reserved_parts.reserved_quantity, 0)) as available_stock')
                    ->get(),
            ];
        });

        $vehicles = $request->user() === null
            ? collect()
            : DB::table('customer_vehicles')
                ->where('user_id', $request->user()->id)
                ->orderBy('id')
                ->get();
        $cart = $request->session()->get('cart.tenant.'.$tenant->getTenantKey(), []);

        return view('bengkel.detail', [
            'tenant' => $tenant,
            'services' => $data['services'],
            'parts' => $data['parts'],
            'vehicles' => $vehicles,
            'cartItemCount' => is_array($cart) ? array_sum(array_map('intval', $cart)) : 0,
        ]);
    }

    public function store(Request $request, string $id): RedirectResponse
    {
        $tenant = Tenant::query()->findOrFail($id);
        abort_unless($tenant->isActive(), 404);

        $validated = $request->validate([
            'vehicle_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_vehicles', 'id')->where('user_id', $request->user()->id),
            ],
            'license_plate' => ['required', 'string', 'max:20'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 1)],
            'odometer' => ['nullable', 'integer', 'min:0'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'complaint' => ['nullable', 'string', 'max:2000'],
            'service_id' => ['nullable', 'integer'],
        ], [
            'vehicle_id.exists' => 'Kendaraan yang dipilih tidak ditemukan.',
            'scheduled_date.after_or_equal' => 'Tanggal booking tidak boleh sebelum hari ini.',
        ]);

        $vehicleDetails = $validated;
        if (! empty($validated['vehicle_id'])) {
            $savedVehicle = DB::table('customer_vehicles')
                ->where('id', $validated['vehicle_id'])
                ->where('user_id', $request->user()->id)
                ->first();

            $vehicleDetails = [
                ...$validated,
                'license_plate' => $savedVehicle->license_plate,
                'brand' => $savedVehicle->brand,
                'model' => $savedVehicle->model,
                'year' => $savedVehicle->year,
                'odometer' => $savedVehicle->odometer,
            ];
        }

        $tenant->run(function () use ($validated, $request, $vehicleDetails): void {
            DB::transaction(function () use ($validated, $request, $vehicleDetails): void {
                $service = null;
                if (! empty($validated['service_id'])) {
                    $service = DB::table('service_catalog')
                        ->where('id', $validated['service_id'])
                        ->where('is_active', true)
                        ->first();

                    if ($service === null) {
                        throw ValidationException::withMessages([
                            'service_id' => 'Layanan yang dipilih sudah tidak tersedia.',
                        ]);
                    }
                }

                $customer = DB::table('customers')
                    ->where('central_user_id', $request->user()->id)
                    ->first();

                $customerData = [
                    'name' => $request->user()->name,
                    'phone' => $request->user()->phone,
                    'email' => str_ends_with((string) $request->user()->email, '@accounts.amahay.invalid')
                        ? null
                        : $request->user()->email,
                    'updated_at' => now(),
                ];

                if ($customer === null) {
                    $customerId = DB::table('customers')->insertGetId([
                        ...$customerData,
                        'central_user_id' => $request->user()->id,
                        'created_at' => now(),
                    ]);
                } else {
                    $customerId = $customer->id;
                    DB::table('customers')->where('id', $customerId)->update($customerData);
                }

                $licensePlate = Str::upper($vehicleDetails['license_plate']);
                $vehicle = DB::table('vehicles')->where('license_plate', $licensePlate)->first();
                if ($vehicle !== null && $vehicle->customer_id !== $customerId) {
                    throw ValidationException::withMessages([
                        'license_plate' => 'Nomor plat kendaraan sudah terdaftar pada akun lain di bengkel ini.',
                    ]);
                }

                $tenantVehicle = [
                    'license_plate' => $licensePlate,
                    'brand' => $vehicleDetails['brand'],
                    'model' => $vehicleDetails['model'],
                    'year' => $vehicleDetails['year'] ?? null,
                    'odometer' => $vehicleDetails['odometer'] ?? 0,
                    'updated_at' => now(),
                ];

                if ($vehicle === null) {
                    $vehicleId = DB::table('vehicles')->insertGetId([
                        ...$tenantVehicle,
                        'customer_id' => $customerId,
                        'created_at' => now(),
                    ]);
                } else {
                    $vehicleId = $vehicle->id;
                    DB::table('vehicles')->where('id', $vehicleId)->update($tenantVehicle);
                }

                $workOrderId = DB::table('work_orders')->insertGetId([
                    'work_order_number' => 'WO-'.Str::upper((string) Str::ulid()),
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'status' => 'waiting',
                    'complaint' => $validated['complaint'] ?? null,
                    'odometer' => $vehicleDetails['odometer'] ?? 0,
                    'scheduled_at' => $validated['scheduled_date'].' '.$validated['scheduled_time'].':00',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($service !== null) {
                    DB::table('work_order_services')->insert([
                        'work_order_id' => $workOrderId,
                        'service_id' => $service->id,
                        'service_name' => $service->name,
                        'quantity' => 1,
                        'unit_price' => $service->price,
                        'subtotal' => $service->price,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

            });
        });

        $licensePlate = Str::upper($vehicleDetails['license_plate']);
        DB::table('customer_vehicles')->updateOrInsert(
            [
                'user_id' => $request->user()->id,
                'license_plate' => $licensePlate,
            ],
            [
                'brand' => $vehicleDetails['brand'],
                'model' => $vehicleDetails['model'],
                'year' => $vehicleDetails['year'] ?? null,
                'odometer' => $vehicleDetails['odometer'] ?? 0,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        return redirect()->route('user.riwayat')->with('success', 'Booking berhasil dibuat. Silakan lihat antrean pada riwayat servis.');
    }
}
