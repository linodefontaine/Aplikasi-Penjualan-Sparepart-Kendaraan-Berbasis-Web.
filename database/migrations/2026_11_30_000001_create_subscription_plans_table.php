<?php

use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 80)->unique();
            $table->unsignedBigInteger('monthly_price');
            $table->unsignedInteger('cashier_limit')->nullable();
            $table->unsignedInteger('mechanic_limit')->nullable();
            $table->json('benefits');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_recommended')->default(false);
            $table->timestamps();
        });

        app(SubscriptionPlanSeeder::class)->run();
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
