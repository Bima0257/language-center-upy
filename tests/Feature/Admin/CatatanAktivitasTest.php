<?php

namespace Tests\Feature\Admin;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CatatanAktivitasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function masukSebagai(string $peran): Pengguna
    {
        $pengguna = Pengguna::where('email', $peran.'@ept.test')->firstOrFail();

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ]);

        return $pengguna;
    }

    private function buatLog(string $event, array $properties = [], ?Pengguna $subject = null): void
    {
        $logger = activity()
            ->event($event)
            ->withProperties($properties);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        $logger->log('Log uji '.$event);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/catatan-aktivitas')->assertRedirect('/login');
    }

    public function test_peserta_tidak_dapat_mengakses_log_aktivitas(): void
    {
        $this->masukSebagai('peserta');

        $this->get('/admin/catatan-aktivitas')->assertForbidden();
    }

    public function test_admin_mendapat_daftar_pengguna_dengan_aktivitas(): void
    {
        $admin = $this->masukSebagai('admin');
        $this->buatLog('created', ['nama' => 'Contoh']);

        $page = $this->get('/admin/catatan-aktivitas')
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('Admin/CatatanAktivitas/index', $page['component']);
        $this->assertSame('pengguna', $page['props']['mode']);
        $this->assertArrayHasKey('data', $page['props']['pengguna']);
        $this->assertArrayHasKey('filters', $page['props']);

        $pengguna = collect($page['props']['pengguna']['data'])->firstWhere('id', $admin->id);

        $this->assertNotNull($pengguna);
        $this->assertGreaterThanOrEqual(1, (int) $pengguna['logs_count']);
        $this->assertNotNull($pengguna['last_activity_at']);
    }

    public function test_filter_event_dan_causer(): void
    {
        $admin = $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        activity()->causedBy($peserta)->event('created')->log('Log peserta dibuat');
        activity()->causedBy($admin)->event('deleted')->log('Log admin dihapus');

        $page = $this->get('/admin/catatan-aktivitas?event=created&causer_id='.$peserta->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('logs', $page['props']['mode']);
        $this->assertSame($peserta->id, $page['props']['penggunaTerpilih']['id']);
        $this->assertSame(1, $page['props']['logs']['total']);
        $this->assertSame('created', $page['props']['logs']['data'][0]['event']);
        $this->assertSame($peserta->id, $page['props']['logs']['data'][0]['causer_id']);
    }

    public function test_filter_subject_type_dan_rentang_tanggal(): void
    {
        $admin = $this->masukSebagai('admin');
        $subject = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        $this->travelTo(Carbon::parse('2030-01-10 10:00:00'));
        $this->buatLog('created', ['nama' => 'Log lama'], $subject);

        $this->travelTo(Carbon::parse('2030-02-10 10:00:00'));
        $this->buatLog('deleted', ['nama' => 'Log baru'], $subject);

        $this->travelBack();

        $page = $this->get(
            '/admin/catatan-aktivitas?causer_id='.$admin->id
            .'&subject_type='.urlencode($subject::class)
            .'&tanggal_mulai=2030-02-01&tanggal_selesai=2030-02-28',
        )->assertOk()->inertiaPage();

        $this->assertSame('logs', $page['props']['mode']);
        $this->assertSame(1, $page['props']['logs']['total']);
        $this->assertSame('deleted', $page['props']['logs']['data'][0]['event']);
    }

    public function test_pencarian_properties_dan_event(): void
    {
        $admin = $this->masukSebagai('admin');

        $this->buatLog('created', ['nama' => 'Kata Kunci Khusus']);

        $page = $this->get(
            '/admin/catatan-aktivitas?causer_id='.$admin->id
            .'&q='.urlencode('Kata Kunci Khusus'),
        )->assertOk()->inertiaPage();

        $this->assertSame('logs', $page['props']['mode']);
        $this->assertSame(1, $page['props']['logs']['total']);
    }

    public function test_daftar_pengguna_dapat_dicari_berdasarkan_nama_atau_email(): void
    {
        $this->masukSebagai('admin');
        $peserta = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();

        activity()->causedBy($peserta)->event('created')->log('Log peserta');

        $page = $this->get(
            '/admin/catatan-aktivitas?q='.urlencode($peserta->email)
            .'&per_page=10&sort=name&dir=asc',
        )->assertOk()->inertiaPage();

        $this->assertSame('pengguna', $page['props']['mode']);

        $ids = collect($page['props']['pengguna']['data'])->pluck('id');

        $this->assertTrue($ids->contains($peserta->id));
    }

    public function test_superadmin_tidak_muncul_dalam_daftar_pengguna_aktivitas(): void
    {
        $admin = $this->masukSebagai('admin');
        $superadmin = Pengguna::where('email', 'superadmin@ept.test')->firstOrFail();

        activity()->causedBy($superadmin)->event('superadmin_action')->log('Log superadmin');
        activity()->causedBy($admin)->event('admin_action')->log('Log admin');

        $page = $this->get('/admin/catatan-aktivitas')
            ->assertOk()
            ->inertiaPage();

        $ids = collect($page['props']['pengguna']['data'])->pluck('id');

        $this->assertTrue($ids->contains($admin->id));
        $this->assertFalse($ids->contains($superadmin->id));
    }

    public function test_log_superadmin_tidak_tampil_pada_detail_causer(): void
    {
        $this->masukSebagai('admin');
        $superadmin = Pengguna::where('email', 'superadmin@ept.test')->firstOrFail();

        activity()->causedBy($superadmin)->event('superadmin_action')->log('Log superadmin');

        $page = $this->get('/admin/catatan-aktivitas?causer_id='.$superadmin->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('logs', $page['props']['mode']);
        $this->assertSame(0, $page['props']['logs']['total']);
        $this->assertNull($page['props']['penggunaTerpilih']);
    }

    public function test_superadmin_tidak_melihat_log_dan_profil_superadmin(): void
    {
        $superadmin = $this->masukSebagai('superadmin');
        $admin = Pengguna::where('email', 'admin@ept.test')->firstOrFail();

        activity()->causedBy($superadmin)->event('superadmin_action')->log('Log superadmin');
        activity()->causedBy($admin)->event('admin_action')->log('Log admin');

        $halamanDaftar = $this->get('/admin/catatan-aktivitas?per_page=25')
            ->assertOk()
            ->inertiaPage();

        $ids = collect($halamanDaftar['props']['pengguna']['data'])->pluck('id');
        $this->assertTrue($ids->contains($admin->id));
        $this->assertFalse($ids->contains($superadmin->id));

        $halamanDetail = $this->get('/admin/catatan-aktivitas?causer_id='.$superadmin->id)
            ->assertOk()
            ->inertiaPage();

        $this->assertSame('logs', $halamanDetail['props']['mode']);
        $this->assertNull($halamanDetail['props']['penggunaTerpilih']);
        $this->assertSame(0, $halamanDetail['props']['logs']['total']);
    }

    public function test_filter_dengan_prefix_f_dan_payload_detail_log(): void
    {
        $admin = $this->masukSebagai('admin');
        $subjek = Pengguna::where('email', 'peserta@ept.test')->firstOrFail();
        $hariIni = now()->toDateString();

        activity()
            ->causedBy($admin)
            ->performedOn($subjek)
            ->event('updated')
            ->withProperties(['nama_field' => 'nilai_baru'])
            ->log('Log detail aktivitas');

        $url = '/admin/catatan-aktivitas?causer_id='.$admin->id
            .'&f_event=updated'
            .'&f_subject_type='.urlencode($subjek::class)
            .'&f_tanggal_mulai='.$hariIni
            .'&f_tanggal_selesai='.$hariIni;

        $page = $this->get($url)->assertOk()->inertiaPage();

        $this->assertSame('logs', $page['props']['mode']);
        $this->assertSame(1, $page['props']['logs']['total']);

        $log = $page['props']['logs']['data'][0];

        $this->assertSame($subjek::class, $log['subject_type']);
        $this->assertSame($subjek->id, $log['subject_id']);
        $this->assertSame('nilai_baru', $log['properties']['nama_field']);
    }
}
