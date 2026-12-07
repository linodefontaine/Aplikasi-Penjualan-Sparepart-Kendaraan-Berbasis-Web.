<?php

namespace App\Modules\Workshop\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkOrderInvoiceService
{
    public function createPendingInvoice(int $workOrderId): void
    {
        $workOrder = DB::table('work_orders')
            ->where('id', $workOrderId)
            ->lockForUpdate()
            ->first();
        abort_if($workOrder === null, 404);

        $sale = DB::table('sales')
            ->where('work_order_id', $workOrderId)
            ->where('status', '!=', 'cancelled')
            ->lockForUpdate()
            ->first();

        if ($sale !== null) {
            if ($sale->status === 'pending'
                && ! DB::table('payments')->where('sale_id', $sale->id)->exists()) {
                $this->createPendingPayment((int) $sale->id, (float) $sale->total);
            }

            return;
        }

        $services = DB::table('work_order_services')
            ->where('work_order_id', $workOrderId)
            ->get();
        $parts = DB::table('work_order_parts')
            ->where('work_order_id', $workOrderId)
            ->get();
        $subtotal = round((float) $services->sum('subtotal') + (float) $parts->sum('subtotal'), 2);
        $now = now();
        $saleId = DB::table('sales')->insertGetId([
            'invoice_number' => 'INV-'.Str::upper((string) Str::ulid()),
            'work_order_id' => $workOrderId,
            'customer_id' => $workOrder->customer_id,
            'status' => 'pending',
            'subtotal' => $subtotal,
            'discount' => 0,
            'tax' => 0,
            'total' => $subtotal,
            'amount_paid' => 0,
            'change_due' => 0,
            'sold_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ($services as $service) {
            DB::table('sale_items')->insert([
                'sale_id' => $saleId,
                'service_id' => $service->service_id,
                'item_name' => $service->service_name,
                'quantity' => $service->quantity,
                'unit_price' => $service->unit_price,
                'discount' => 0,
                'subtotal' => $service->subtotal,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($parts as $part) {
            DB::table('sale_items')->insert([
                'sale_id' => $saleId,
                'spare_part_id' => $part->spare_part_id,
                'item_name' => $part->part_name,
                'sku' => $part->sku,
                'quantity' => $part->quantity,
                'unit_price' => $part->unit_price,
                'discount' => 0,
                'subtotal' => $part->subtotal,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->createPendingPayment($saleId, $subtotal);
    }

    private function createPendingPayment(int $saleId, float $amount): void
    {
        $now = now();
        DB::table('payments')->insert([
            'sale_id' => $saleId,
            'payment_method' => 'qris',
            'amount' => $amount,
            'status' => 'pending',
            'paid_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
