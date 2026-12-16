<?php

namespace Database\Seeders;

use App\Enums\JenisPeserta;
use App\Enums\ModeUjian;
use App\Enums\StatusPendaftaranUjian;
use App\Models\Fakultas;
use App\Models\PendaftaranUjian;
use App\Models\Pengguna;
use App\Models\PeriodePendaftaranUjian;
use App\Models\PeriodeUjian;
use App\Models\ProfilPeserta;
use App\Models\ProgramStudi;
use App\Models\ProgramTes;
use App\Models\SlotUjian;
use App\Models\Ujian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class PendaftaranUjianTestingSeeder extends Seeder
{
    private const BUKTI_PATH = 'payments/pendaftaran-testing.png';

    private const FOTO_PATH = 'photos/pendaftaran-testing.png';

    private const KTM_PATH = 'ktm/pendaftaran-testing.png';

    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(DataIndukSeeder::class);

        $admin = $this->buatAdmin();
        $programTes = ProgramTes::where('nama', 'EPT')->firstOrFail();
        $ujian = $this->buatUjian($programTes);
        $periode = $this->buatPeriode($ujian);
        $slot = $this->buatSlot($periode);
        $slotKedaluwarsa = $this->buatSlotKedaluwarsa($periode, $slot);
        $buktiPath = $this->buatBuktiPembayaran();
        $this->buatDokumenPeserta();

        $distribusi = [
            ['status' => StatusPendaftaranUjian::PENDING, 'jumlah' => 16, 'dengan_bukti' => true, 'kedaluwarsa' => false],
            ['status' => StatusPendaftaranUjian::PENDING, 'jumlah' => 2, 'dengan_bukti' => false, 'kedaluwarsa' => false],
            ['status' => StatusPendaftaranUjian::APPROVED, 'jumlah' => 4, 'dengan_bukti' => true, 'kedaluwarsa' => false],
            ['status' => StatusPendaftaranUjian::REJECTED, 'jumlah' => 2, 'dengan_bukti' => true, 'kedaluwarsa' => false],
            ['status' => StatusPendaftaranUjian::CANCELLED, 'jumlah' => 2, 'dengan_bukti' => true, 'kedaluwarsa' => false],
            ['status' => StatusPendaftaranUjian::EXPIRED, 'jumlah' => 1, 'dengan_bukti' => true, 'kedaluwarsa' => true],
        ];

        $index = 1;

        foreach ($distribusi as $spec) {
            for ($urutan = 0; $urutan < $spec['jumlah']; $urutan++) {
                $peserta = $this->buatPeserta($index);
                $this->buatPendaftaran(
                    $spec['kedaluwarsa'] ? $slotKedaluwarsa : $slot,
                    $peserta,
                    $spec,
                    $buktiPath,
                    $admin,
                );
                $index++;
            }
        }

        $this->tampilkanRingkasan($ujian, $slot, $slotKedaluwarsa);
    }

    private function buatAdmin(): Pengguna
    {
        $admin = Pengguna::firstOrCreate(
            ['email' => 'admin@ept.test'],
            [
                'name' => 'Admin Testing Pendaftaran',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );
        $admin->assignRole('admin');

        return $admin;
    }

    private function buatUjian(ProgramTes $programTes): Ujian
    {
        return Ujian::updateOrCreate(
            [
                'program_tes_id' => $programTes->id,
                'judul' => 'Ujian Bulk Approval Testing',
            ],
            [
                'deskripsi' => 'Ujian resmi untuk pengujian bulk approval, tab status, dan modal detail peserta.',
                'mode' => ModeUjian::OFFICIAL->value,
                'durasi_menit' => 60,
                'aktif' => true,
            ],
        );
    }

    private function buatPeriode(Ujian $ujian): PeriodeUjian
    {
        $periode = PeriodeUjian::updateOrCreate(
            [
                'ujian_id' => $ujian->id,
                'judul' => 'Gelombang Testing Bulk Approval',
            ],
            [
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_selesai' => now()->addDays(7)->toDateString(),
                'aktif' => true,
            ],
        );

        PeriodePendaftaranUjian::updateOrCreate(
            [
                'periode_ujian_id' => $periode->id,
                'nama' => 'Pendaftaran Testing Bulk Approval',
            ],
            [
                'tanggal_dibuka' => now()->subDay()->toDateString(),
                'jam_dibuka' => now()->subDay()->format('H:i:s'),
                'tanggal_ditutup' => now()->addDays(7)->endOfDay()->toDateString(),
                'jam_ditutup' => now()->addDays(7)->endOfDay()->format('H:i:s'),
                'aktif' => true,
                'catatan' => 'Data testing untuk fitur bulk approval pendaftaran ujian.',
            ],
        );

        return $periode;
    }

    private function buatSlot(PeriodeUjian $periode): SlotUjian
    {
        $slot = SlotUjian::query()
            ->where('periode_ujian_id', $periode->id)
            ->whereHas(
                'pendaftaranUjian',
                fn ($query) => $query->where('status', '!=', StatusPendaftaranUjian::EXPIRED),
            )
            ->first()
            ?? SlotUjian::query()
                ->where('periode_ujian_id', $periode->id)
                ->whereDoesntHave('pendaftaranUjian')
                ->first()
            ?? new SlotUjian(['periode_ujian_id' => $periode->id]);

        $slot->fill([
            'tanggal' => now()->addDays(2)->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '10:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 100,
            'aktif' => true,
        ])->save();

        return $slot;
    }

    private function buatSlotKedaluwarsa(PeriodeUjian $periode, SlotUjian $slotAktif): SlotUjian
    {
        $slot = SlotUjian::query()
            ->where('periode_ujian_id', $periode->id)
            ->whereHas(
                'pendaftaranUjian',
                fn ($query) => $query->where('status', StatusPendaftaranUjian::EXPIRED),
            )
            ->first()
            ?? SlotUjian::query()
                ->where('periode_ujian_id', $periode->id)
                ->where('id', '!=', $slotAktif->id)
                ->whereDoesntHave('pendaftaranUjian')
                ->first()
            ?? new SlotUjian(['periode_ujian_id' => $periode->id]);

        $slot->fill([
            'tanggal' => now()->subDays(2)->toDateString(),
            'waktu_mulai' => '13:00:00',
            'waktu_selesai' => '15:00:00',
            'toleransi_keterlambatan_menit' => 15,
            'kapasitas_peserta' => 100,
            'aktif' => true,
        ])->save();

        return $slot;
    }

    private function buatBuktiPembayaran(): string
    {
        $binary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        Storage::disk('local')->put(self::BUKTI_PATH, $binary);
        Storage::disk('public')->delete('payments/pendaftaran-testing.gif');

        return self::BUKTI_PATH;
    }

    private function buatDokumenPeserta(): void
    {
        $binary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='
        );

        Storage::disk('public')->put(self::FOTO_PATH, $binary);
        Storage::disk('local')->put(self::KTM_PATH, $binary);
    }

    private function buatPeserta(int $index): Pengguna
    {
        $nomor = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
        $peserta = Pengguna::firstOrCreate(
            ['email' => "testing.peserta{$nomor}@ept.test"],
            [
                'name' => "Peserta Testing {$nomor}",
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'aktif' => true,
            ],
        );
        $peserta->assignRole('peserta');
        $peserta->update(['foto' => self::FOTO_PATH]);

        $jenis = match ($index % 3) {
            1 => JenisPeserta::MAHASISWA,
            2 => JenisPeserta::DOSEN,
            default => JenisPeserta::MAHASISWA,
        };

        $fkip = Fakultas::where('kode', 'FKIP')->first();
        $pbi = ProgramStudi::where('kode', 'PBI')->first();

        ProfilPeserta::updateOrCreate(
            ['pengguna_id' => $peserta->id],
            [
                'jenis_peserta' => $jenis,
                'nomor_identitas' => $this->nomorIdentitas($jenis, $index),
                'lokasi_ktm' => $jenis === JenisPeserta::MAHASISWA ? self::KTM_PATH : null,
                'fakultas_id' => $fkip?->id,
                'program_studi_id' => $pbi?->id,
                'tahun_mulai' => match ($jenis) {
                    JenisPeserta::MAHASISWA => 2022,
                    JenisPeserta::DOSEN => null,
                },
            ],
        );

        if ($pbi !== null) {
            $peserta->programStudis()->sync([$pbi->id]);
        }

        return $peserta;
    }

    private function nomorIdentitas(JenisPeserta $jenis, int $index): string
    {
        return match ($jenis) {
            JenisPeserta::MAHASISWA => '220009'.str_pad((string) $index, 4, '0', STR_PAD_LEFT),
            JenisPeserta::DOSEN => '99'.str_pad((string) $index, 6, '0', STR_PAD_LEFT),
        };
    }

    /**
     * @param  array{status: StatusPendaftaranUjian, jumlah: int, dengan_bukti: bool, kedaluwarsa: bool}  $spec
     */
    private function buatPendaftaran(
        SlotUjian $slot,
        Pengguna $peserta,
        array $spec,
        string $buktiPath,
        Pengguna $admin,
    ): void {
        $status = $spec['status'];
        $denganBukti = $spec['dengan_bukti'];

        $data = [
            'status' => $status,
            'lokasi_bukti_pembayaran' => $denganBukti ? $buktiPath : null,
            'nama_asli_bukti_pembayaran' => $denganBukti ? 'bukti-pembayaran-testing.png' : null,
            'tipe_mime_bukti_pembayaran' => $denganBukti ? 'image/png' : null,
            'ukuran_bukti_pembayaran' => $denganBukti ? Storage::disk('local')->size($buktiPath) : null,
            'catatan_admin' => null,
            'diproses_oleh_id' => null,
            'diproses_pada' => null,
        ];

        if ($status !== StatusPendaftaranUjian::PENDING) {
            $data['diproses_pada'] = now();
            $data['catatan_admin'] = match ($status) {
                StatusPendaftaranUjian::APPROVED => 'Data testing: pendaftaran disetujui.',
                StatusPendaftaranUjian::REJECTED => 'Data testing: pendaftaran ditolak.',
                StatusPendaftaranUjian::CANCELLED => 'Data testing: pendaftaran dibatalkan oleh admin.',
                StatusPendaftaranUjian::EXPIRED => 'Data testing: peserta tidak hadir pada slot ujian.',
                default => null,
            };
        }

        if ($status !== StatusPendaftaranUjian::EXPIRED) {
            $data['diproses_oleh_id'] = $status === StatusPendaftaranUjian::PENDING ? null : $admin->id;
        }

        PendaftaranUjian::updateOrCreate(
            [
                'slot_ujian_id' => $slot->id,
                'pengguna_id' => $peserta->id,
            ],
            $data,
        );

        $profil = $peserta->profilPeserta;
        $terkunci = in_array($status, [StatusPendaftaranUjian::APPROVED, StatusPendaftaranUjian::EXPIRED], true);

        $profil?->update([
            'identitas_terkunci_pada' => $terkunci ? ($profil->identitas_terkunci_pada ?? now()) : null,
        ]);
    }

    private function tampilkanRingkasan(Ujian $ujian, SlotUjian $slot, SlotUjian $slotKedaluwarsa): void
    {
        $jumlahPerStatus = PendaftaranUjian::query()
            ->whereIn('slot_ujian_id', [$slot->id, $slotKedaluwarsa->id])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingTanpaBukti = PendaftaranUjian::query()
            ->where('slot_ujian_id', $slot->id)
            ->where('status', StatusPendaftaranUjian::PENDING)
            ->whereNull('lokasi_bukti_pembayaran')
            ->count();

        $this->command->info('Seeder testing pendaftaran ujian selesai.');
        $this->command->info("Ujian: {$ujian->judul}");
        $this->command->info('Pending: '.($jumlahPerStatus[StatusPendaftaranUjian::PENDING->value] ?? 0)
            ." (tanpa bukti: {$pendingTanpaBukti})");
        $this->command->info('Disetujui: '.($jumlahPerStatus[StatusPendaftaranUjian::APPROVED->value] ?? 0));
        $this->command->info('Ditolak: '.($jumlahPerStatus[StatusPendaftaranUjian::REJECTED->value] ?? 0));
        $this->command->info('Dibatalkan: '.($jumlahPerStatus[StatusPendaftaranUjian::CANCELLED->value] ?? 0));
        $this->command->info('Hangus: '.($jumlahPerStatus[StatusPendaftaranUjian::EXPIRED->value] ?? 0));
        $this->command->info('URL ringkasan: /admin/pendaftaran-ujian/peserta');
        $this->command->info("URL detail: /admin/pendaftaran-ujian/peserta?ujian_id={$ujian->id}");
        $this->command->info('Login admin: admin@ept.test / password');
    }
}
