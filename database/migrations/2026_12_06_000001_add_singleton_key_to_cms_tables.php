<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['tentang_kami', 'visi_misi', 'kontak'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->string('singleton_key', 20)
                    ->default('default')
                    ->after('id');
            });

            $ids = DB::table($tableName)
                ->orderBy('created_at')
                ->orderBy('id')
                ->pluck('id');

            if ($ids->count() > 1) {
                DB::table($tableName)
                    ->whereIn('id', $ids->slice(1)->all())
                    ->delete();
            }

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unique('singleton_key');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropUnique(['singleton_key']);
                $table->dropColumn('singleton_key');
            });
        }
    }
};
