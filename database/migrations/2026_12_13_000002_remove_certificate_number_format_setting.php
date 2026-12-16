<?php

use App\Models\Pengaturan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    private string $kunci = 'certificate_number_format';

    public function up(): void
    {
        Pengaturan::query()
            ->where('kunci', $this->kunci)
            ->delete();
    }

    public function down(): void
    {
        Pengaturan::query()->updateOrCreate(
            ['kunci' => $this->kunci],
            [
                'nilai' => '{nomor}/{program}-S1/PB.UPY/{bulan_romawi}/{tahun}',
                'kelompok' => 'certificate',
            ],
        );
    }
};
