<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_SUFFIX = '.yuma.yume.tech';

    private const NEW_SUFFIX = '.yumayume.id';

    public function up(): void
    {
        $this->replaceSuffix(self::OLD_SUFFIX, self::NEW_SUFFIX);
    }

    public function down(): void
    {
        $this->replaceSuffix(self::NEW_SUFFIX, self::OLD_SUFFIX);
    }

    private function replaceSuffix(string $from, string $to): void
    {
        if (! Schema::hasTable('domains')) {
            return;
        }

        DB::transaction(function () use ($from, $to): void {
            $domains = DB::table('domains')
                ->where('domain', 'like', '%'.$from)
                ->lockForUpdate()
                ->get(['domain', 'tenant_id']);

            foreach ($domains as $domain) {
                $currentDomain = (string) $domain->domain;
                $newDomain = substr($currentDomain, 0, -strlen($from)).$to;
                $existingDomain = DB::table('domains')
                    ->where('domain', $newDomain)
                    ->first(['tenant_id']);

                if ($existingDomain !== null) {
                    if ((string) $existingDomain->tenant_id !== (string) $domain->tenant_id) {
                        throw new \RuntimeException("Domain {$newDomain} sudah digunakan tenant lain.");
                    }

                    DB::table('domains')->where('domain', $currentDomain)->delete();

                    continue;
                }

                DB::table('domains')
                    ->where('domain', $currentDomain)
                    ->update(['domain' => $newDomain]);
            }
        });
    }
};
