<?php

namespace App\Modules\Platform\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TenantProfileSynchronizer
{
    public function sync(Tenant $tenant, User $owner): void
    {
        tenancy()->initialize($tenant);

        try {
            $settings = DB::connection('tenant')->table('workshop_settings');
            $values = [
                'workshop_name' => (string) $tenant->getAttribute('tenant_name'),
                'owner_name' => (string) $owner->getAttribute('name'),
                'owner_email' => (string) $owner->getAttribute('email'),
                'phone' => (string) $tenant->getAttribute('phone'),
                'address' => (string) $tenant->getAttribute('address'),
                'city' => (string) $tenant->getAttribute('city'),
                'package' => (string) $tenant->getAttribute('package'),
                'updated_at' => now(),
            ];

            if ($settings->where('id', 1)->exists()) {
                $settings->where('id', 1)->update($values);
            } else {
                $settings->insert(['id' => 1, ...$values, 'created_at' => now()]);
            }
        } finally {
            tenancy()->end();
        }
    }
}
