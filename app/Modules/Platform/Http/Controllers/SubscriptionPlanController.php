<?php

namespace App\Modules\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubscriptionPlanController extends Controller
{
    public function create(): View
    {
        return view('superadmin.paket-form', [
            'plan' => null,
            'inUse' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        SubscriptionPlan::query()->create($this->validatedPlan($request));

        return redirect()->route('superadmin.paket')->with('success', 'Paket langganan berhasil ditambahkan.');
    }

    public function edit(string $slug): View
    {
        $plan = SubscriptionPlan::query()->where('slug', $slug)->firstOrFail();

        return view('superadmin.paket-form', [
            'plan' => $plan,
            'inUse' => $this->isInUse($plan),
        ]);
    }

    public function update(Request $request, string $slug): RedirectResponse
    {
        $plan = SubscriptionPlan::query()->where('slug', $slug)->firstOrFail();
        $validated = $this->validatedPlan($request, $plan);

        if ($plan->slug !== $validated['slug'] && $this->isInUse($plan)) {
            throw ValidationException::withMessages([
                'slug' => 'Kode paket tidak dapat diubah selama masih digunakan tenant.',
            ]);
        }

        $plan->update($validated);

        return redirect()->route('superadmin.paket')->with('success', 'Paket langganan berhasil diperbarui.');
    }

    public function destroy(string $slug): RedirectResponse
    {
        $plan = SubscriptionPlan::query()->where('slug', $slug)->firstOrFail();

        if ($this->isInUse($plan)) {
            return back()->withErrors([
                'plan' => 'Paket tidak dapat dihapus selama masih digunakan tenant. Nonaktifkan paket jika tidak ingin menerima tenant baru.',
            ]);
        }

        $plan->delete();

        return redirect()->route('superadmin.paket')->with('success', 'Paket langganan berhasil dihapus.');
    }

    private function validatedPlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $slugRule = Rule::unique('subscription_plans', 'slug');
        if ($plan !== null) {
            $slugRule->ignore($plan->getKey());
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:80', 'alpha_dash:ascii', $slugRule],
            'monthly_price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'cashier_limit' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'mechanic_limit' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'benefits' => ['required', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_recommended' => ['sometimes', 'boolean'],
        ]);

        $benefits = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $validated['benefits']) ?: []),
            fn (string $benefit): bool => $benefit !== '',
        ));

        if ($benefits === []) {
            throw ValidationException::withMessages([
                'benefits' => 'Tambahkan minimal satu benefit paket.',
            ]);
        }

        return [
            'name' => $validated['name'],
            'slug' => strtolower($validated['slug']),
            'monthly_price' => $validated['monthly_price'],
            'cashier_limit' => $validated['cashier_limit'] ?? null,
            'mechanic_limit' => $validated['mechanic_limit'] ?? null,
            'benefits' => $benefits,
            'is_active' => $request->boolean('is_active'),
            'is_recommended' => $request->boolean('is_recommended'),
        ];
    }

    private function isInUse(SubscriptionPlan $plan): bool
    {
        return Tenant::query()
            ->where('data->package', $plan->slug)
            ->exists();
    }
}
