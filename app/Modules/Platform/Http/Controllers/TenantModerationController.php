<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TenantModerationController extends Controller
{
    public function updateStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'banned'])],
            'status_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $tenant->setAttribute('status', $validated['status']);
        $tenant->setAttribute('status_reason', $validated['status_reason'] ?? null);
        $tenant->save();

        return redirect()->route('superadmin.tenant')->with('success', 'Status tenant berhasil diperbarui.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->validate([
            'confirmation' => [
                'required',
                'string',
                Rule::in([(string) $tenant->getAttribute('tenant_name')]),
            ],
        ], [
            'confirmation.in' => 'Ketik nama bengkel dengan tepat untuk menghapus tenant.',
        ]);

        DB::transaction(function () use ($tenant): void {
            $tenantId = $tenant->getTenantKey();

            User::query()
                ->where('tenant_id', $tenantId)
                ->update([
                    'role' => 'Pelanggan',
                    'tenant_id' => null,
                ]);

            $tenant->domains()->delete();
            DB::table('subscription_invoices')->where('tenant_id', $tenantId)->delete();
        });

        try {
            $tenant->delete();
        } catch (QueryException $exception) {
            $database = $tenant->database();
            $sql = strtoupper(ltrim($exception->getSql()));

            if (! str_starts_with($sql, 'DROP DATABASE ')
                || $database->manager()->databaseExists($database->getName())) {
                throw $exception;
            }
        }

        return redirect()->route('superadmin.tenant')->with('success', 'Tenant dan database operasionalnya berhasil dihapus.');
    }
}
