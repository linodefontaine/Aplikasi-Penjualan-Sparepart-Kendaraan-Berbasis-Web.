<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tenants', 'banner_path')) {
            Schema::table('tenants', function (Blueprint $table): void {
                $table->string('banner_path')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tenants', 'banner_path')) {
            Schema::table('tenants', function (Blueprint $table): void {
                $table->dropColumn('banner_path');
            });
        }
    }
};
