<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->foreignId('vehicle_id')->nullable()->after('customer_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('odometer')->nullable()->after('vehicle_id');
        });

        Schema::table('service_reminders', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->foreignId('service_id')->nullable()->constrained('service_catalog')->nullOnDelete();
            $table->string('service_type')->nullable()->index();
            $table->date('last_service_date')->nullable();
            $table->unsignedInteger('last_odometer')->nullable();
            $table->date('next_service_date')->nullable()->index();
            $table->unsignedInteger('next_odometer_target')->nullable();
            $table->text('notes')->nullable();
        });

        DB::table('service_reminders')
            ->whereNull('next_service_date')
            ->update(['next_service_date' => DB::raw('due_date')]);
        DB::table('service_reminders')
            ->whereNull('service_type')
            ->update(['service_type' => 'Servis Berkala']);
        DB::table('service_reminders')
            ->whereNotIn('status', ['upcoming', 'due_soon', 'overdue', 'completed'])
            ->update(['status' => 'upcoming']);

        Schema::table('service_reminders', function (Blueprint $table): void {
            $table->string('status')->default('upcoming')->change();
        });
    }

    public function down(): void
    {
        Schema::table('service_reminders', function (Blueprint $table): void {
            $table->dropForeign(['service_id']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['service_type']);
            $table->dropIndex(['next_service_date']);
            $table->dropColumn([
                'user_id',
                'service_id',
                'service_type',
                'last_service_date',
                'last_odometer',
                'next_service_date',
                'next_odometer_target',
                'notes',
            ]);
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropForeign(['vehicle_id']);
            $table->dropColumn(['vehicle_id', 'odometer']);
        });
    }
};
