<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, string>
     */
    private const COUNTERS = [
        'slide_hero' => 'slide_hero',
        'langkah_alur_tes' => 'langkah_alur_tes',
        'faq' => 'faq',
        'keunggulan_platform' => 'keunggulan_platform',
    ];

    public function up(): void
    {
        Schema::create('cms_urutan', function (Blueprint $table): void {
            $table->string('kunci', 50)->primary();
            $table->unsignedInteger('nilai_terakhir')->default(0);
        });

        foreach (self::COUNTERS as $kunci => $tableName) {
            DB::table('cms_urutan')->insert([
                'kunci' => $kunci,
                'nilai_terakhir' => (int) (DB::table($tableName)->max('urutan') ?? 0),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_urutan');
    }
};
