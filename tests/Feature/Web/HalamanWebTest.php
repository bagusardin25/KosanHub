<?php

namespace Tests\Feature\Web;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceRun;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\ContractService;
use App\Services\InvoiceGenerator;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Antarmuka web memakai service yang sama dengan API, jadi aturan bisnis tetap divalidasi di server.
 */
class HalamanWebTest extends TestCase
{
    use RefreshDatabase;

    private function kontrak(string $tanggalMulai = '2026-10-01', int $harga = 1_000_000): Contract
    {
        return app(ContractService::class)->create([
            'room_id' => Room::factory()->create(['harga_bulanan' => $harga])->id,
            'tenant_id' => Tenant::factory()->create(['telepon' => '081234567890'])->id,
            'tanggal_mulai' => $tanggalMulai,
        ]);
    }

    public function test_semua_halaman_utama_bisa_dibuka_walau_data_kosong(): void
    {
        foreach (['/', '/kamar', '/penyewa', '/kontrak', '/kontrak/baru', '/tagihan', '/tunggakan', '/properti/baru', '/penyewa/baru'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/kamar')->assertSee('Belum ada properti');
        $this->get('/tunggakan')->assertSee('Tidak ada tunggakan');
    }

    public function test_beranda_menampilkan_ringkasan_dan_pengingat_tagihan_bulan_ini(): void
    {
        $this->travelTo('2026-11-20 09:00:00');
        $this->kontrak('2026-10-01');

        $this->get('/')
            ->assertOk()
            ->assertSee('Selamat pagi')
            ->assertSee('Tagihan November 2026 belum diterbitkan')
            ->assertSee('Kamar terisi');
    }

    public function test_menambah_properti_dan_kamar_lewat_form(): void
    {
        $this->post('/properti', ['nama' => 'Kos Mawar', 'alamat' => 'Jl. Mawar 1', 'nama_pemilik' => 'Bu Rina'])
            ->assertRedirect('/kamar')
            ->assertSessionHas('sukses');

        $property = Property::where('nama', 'Kos Mawar')->firstOrFail();

        $this->post('/kamar', ['property_id' => $property->id, 'nomor' => 'M1', 'harga_bulanan' => 900_000])
            ->assertRedirect('/kamar');

        $this->get('/kamar')->assertSee('Kos Mawar')->assertSee('M1')->assertSee('Rp900.000')->assertSee('Sewakan');
    }

    public function test_nomor_kamar_kembar_ditolak_dengan_pesan_yang_jelas(): void
    {
        $room = Room::factory()->create(['nomor' => 'A1']);

        $this->from('/kamar/baru')
            ->post('/kamar', ['property_id' => $room->property_id, 'nomor' => 'A1', 'harga_bulanan' => 900_000])
            ->assertRedirect('/kamar/baru')
            ->assertSessionHasErrors(['nomor' => 'Nomor kamar ini sudah dipakai di properti yang sama.']);
    }

    public function test_form_sewakan_kamar_menolak_kamar_yang_masih_punya_kontrak_aktif(): void
    {
        $kontrak = $this->kontrak();
        $penyewaLain = Tenant::factory()->create();

        $this->from('/kontrak/baru')
            ->post('/kontrak', [
                'room_id' => $kontrak->room_id,
                'tenant_id' => $penyewaLain->id,
                'tanggal_mulai' => '2026-11-15',
            ])
            ->assertRedirect('/kontrak/baru')
            ->assertSessionHasErrors(['room_id' => 'Kamar ini masih memiliki kontrak aktif.']);

        $this->assertSame(1, Contract::where('room_id', $kontrak->room_id)->count());
    }

    public function test_sewakan_kamar_lalu_akhiri_sewa_lewat_form(): void
    {
        $room = Room::factory()->create(['nomor' => 'B2']);
        $tenant = Tenant::factory()->create(['nama' => 'Sinta Dewi']);

        $this->post('/kontrak', ['room_id' => $room->id, 'tenant_id' => $tenant->id, 'tanggal_mulai' => '2026-11-21'])
            ->assertRedirect('/kontrak')
            ->assertSessionHas('sukses');

        $kontrak = Contract::firstOrFail();
        $this->get('/kontrak')->assertSee('Sinta Dewi')->assertSee('Akhiri sewa');

        $this->post("/kontrak/{$kontrak->id}/akhiri", ['tanggal_selesai' => '2026-12-31'])
            ->assertRedirect('/kontrak');

        $this->assertSame(Contract::STATUS_SELESAI, $kontrak->fresh()->status);
        $this->get('/kamar')->assertSee('Kosong');
    }

    public function test_terbitkan_tagihan_dari_web_diproses_worker_dan_tidak_ganda(): void
    {
        // phpunit.xml memakai QUEUE_CONNECTION=sync, jadi job langsung diproses.
        $this->kontrak('2026-10-01');

        $pertama = $this->post('/tagihan/terbitkan', ['periode' => '2026-11']);
        $run = InvoiceRun::latest('id')->firstOrFail();
        $pertama->assertRedirect("/tagihan/proses/{$run->id}");

        $this->get("/tagihan/proses/{$run->id}")
            ->assertOk()
            ->assertSee('1 tagihan baru diterbitkan')
            ->assertDontSee('http-equiv="refresh"', false);

        $this->post('/tagihan/terbitkan', ['periode' => '2026-11']);
        $kedua = InvoiceRun::latest('id')->firstOrFail();

        $this->get("/tagihan/proses/{$kedua->id}")->assertSee('tidak ada tagihan baru')->assertSee('tidak ada tagihan ganda');
        $this->assertSame(1, Invoice::where('periode', '2026-11')->count());
    }

    public function test_halaman_proses_memperbarui_diri_selama_job_belum_selesai(): void
    {
        $run = InvoiceRun::create(['periode' => '2026-11', 'status' => InvoiceRun::STATUS_PENDING]);

        $this->get("/tagihan/proses/{$run->id}")
            ->assertOk()
            ->assertSee('http-equiv="refresh"', false)
            ->assertSee('masuk antrean');
    }

    public function test_bayar_terlambat_lewat_form_dikenai_denda_dari_server(): void
    {
        $kontrak = $this->kontrak('2026-10-01');
        app(InvoiceGenerator::class)->generateForPeriod('2026-11');
        $invoice = Invoice::where('contract_id', $kontrak->id)->firstOrFail();

        // Jatuh tempo 8 Nov, dibayar 18 Nov → telat 10 hari → 4%.
        $this->post("/tagihan/{$invoice->id}/bayar", ['tanggal_bayar' => '2026-11-18', 'metode' => 'QRIS'])
            ->assertRedirect("/tagihan/{$invoice->id}")
            ->assertSessionHas('sukses', fn (string $pesan) => str_contains($pesan, 'Rp1.040.000') && str_contains($pesan, '4%'));

        $this->get("/tagihan/{$invoice->id}")->assertSee('Tagihan sudah lunas')->assertSee('Rp1.040.000');

        $this->from("/tagihan/{$invoice->id}")
            ->post("/tagihan/{$invoice->id}/bayar", ['tanggal_bayar' => '2026-11-19', 'metode' => 'TUNAI'])
            ->assertSessionHasErrors('invoice');
    }

    public function test_halaman_tunggakan_menampilkan_denda_berjalan_dan_tombol_whatsapp(): void
    {
        $this->travelTo('2026-11-20 10:00:00');
        $kontrak = $this->kontrak('2026-10-01');
        app(InvoiceGenerator::class)->generateForPeriod('2026-11');

        $this->get('/tunggakan')
            ->assertOk()
            ->assertSee($kontrak->tenant->nama)
            ->assertSee('telat 12 hari, denda 4%')
            ->assertSee('Rp1.040.000')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_seeder_menghubungkan_setiap_penyewa_dengan_kos_dan_kamar_yang_sesuai(): void
    {
        $this->seed(DatabaseSeeder::class);

        $kontrakAktif = Contract::with(['tenant', 'room.property'])
            ->where('status', Contract::STATUS_AKTIF)
            ->get()
            ->keyBy(fn (Contract $c) => $c->tenant->nama);

        $this->assertSame('Kos Melati Putri', $kontrakAktif['Citra Lestari']->room->property->nama);
        $this->assertSame('A1', $kontrakAktif['Citra Lestari']->room->nomor);

        $this->assertSame('Kos Kenanga Putra', $kontrakAktif['Andi Pratama']->room->property->nama);
        $this->assertSame('B1', $kontrakAktif['Andi Pratama']->room->nomor);

        $this->assertSame('Kos Kenanga Putra', $kontrakAktif['Budi Santoso']->room->property->nama);
        $this->assertSame('B2', $kontrakAktif['Budi Santoso']->room->nomor);

        $this->assertArrayNotHasKey('Dewi Anggraini', $kontrakAktif->all());

        foreach (['/', '/kamar', '/penyewa', '/kontrak', '/tagihan', '/tunggakan'] as $url) {
            $this->get($url)->assertOk();
        }

        $melati = Property::where('nama', 'Kos Melati Putri')->firstOrFail();
        $kenanga = Property::where('nama', 'Kos Kenanga Putra')->firstOrFail();

        $this->get("/penyewa?properti={$melati->id}")
            ->assertOk()
            ->assertSee('Citra Lestari')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Budi Santoso');

        $this->get("/penyewa?properti={$kenanga->id}")
            ->assertOk()
            ->assertSee('Andi Pratama')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Citra Lestari');

        $this->get('/penyewa?properti=belum')
            ->assertOk()
            ->assertSee('Dewi Anggraini')
            ->assertDontSee('Andi Pratama')
            ->assertDontSee('Citra Lestari');

        $this->get("/kamar?properti={$melati->id}&status=terisi")
            ->assertOk()
            ->assertSee('Kos Melati Putri')
            ->assertSee('Citra Lestari')
            ->assertDontSee('Andi Pratama');
    }

    public function test_migrasi_perbaikan_membenahi_data_seeder_yang_tertukar(): void
    {
        $melati = Property::create(['nama' => 'Kos Melati Putri', 'alamat' => 'Jl. Melati No. 12', 'nama_pemilik' => 'Bu Sari']);
        $kenanga = Property::create(['nama' => 'Kos Kenanga Putra', 'alamat' => 'Jl. Kenanga No. 7', 'nama_pemilik' => 'Pak Hadi']);

        $a1 = Room::create(['property_id' => $melati->id, 'nomor' => 'A1', 'harga_bulanan' => 1_200_000]);
        $a2 = Room::create(['property_id' => $melati->id, 'nomor' => 'A2', 'harga_bulanan' => 1_200_000]);
        $b1 = Room::create(['property_id' => $kenanga->id, 'nomor' => 'B1', 'harga_bulanan' => 900_000]);
        $b2 = Room::create(['property_id' => $kenanga->id, 'nomor' => 'B2', 'harga_bulanan' => 900_000]);

        $andi = Tenant::create(['nama' => 'Andi Pratama', 'telepon' => '081200000001', 'email' => 'andi@example.com']);
        $budi = Tenant::create(['nama' => 'Budi Santoso', 'telepon' => '081200000002', 'email' => 'budi@example.com']);
        $citra = Tenant::create(['nama' => 'Citra Lestari', 'telepon' => '081200000003', 'email' => 'citra@example.com']);

        $contracts = app(ContractService::class);
        $kontrakAndi = $contracts->create(['room_id' => $a1->id, 'tenant_id' => $andi->id, 'tanggal_mulai' => '2026-09-01']);
        $kontrakBudi = $contracts->create(['room_id' => $a2->id, 'tenant_id' => $budi->id, 'tanggal_mulai' => '2026-10-15']);
        $kontrakCitra = $contracts->create(['room_id' => $b1->id, 'tenant_id' => $citra->id, 'tanggal_mulai' => '2026-10-21']);

        app(InvoiceGenerator::class)->generateForPeriod('2026-10');
        $tagihanAndi = Invoice::where('contract_id', $kontrakAndi->id)->firstOrFail();
        app(PaymentService::class)->pay($tagihanAndi, $tagihanAndi->jatuh_tempo->subDays(2), 'TRANSFER');

        $migration = require database_path('migrations/2026_11_28_000001_fix_swapped_seed_contracts.php');
        $migration->up();

        $kontrakAndi->refresh()->load('room.property');
        $kontrakBudi->refresh()->load('room.property');
        $kontrakCitra->refresh()->load('room.property');

        $this->assertSame($b1->id, $kontrakAndi->room_id);
        $this->assertSame('Kos Kenanga Putra', $kontrakAndi->room->property->nama);
        $this->assertSame(900_000, $kontrakAndi->harga_bulanan);
        $this->assertSame(900_000, $tagihanAndi->fresh()->jumlah);
        $this->assertSame(900_000, $tagihanAndi->fresh()->payment->total);

        $this->assertSame($b2->id, $kontrakBudi->room_id);
        $this->assertSame('Kos Kenanga Putra', $kontrakBudi->room->property->nama);
        $this->assertSame(900_000, $kontrakBudi->harga_bulanan);

        $this->assertSame($a1->id, $kontrakCitra->room_id);
        $this->assertSame('Kos Melati Putri', $kontrakCitra->room->property->nama);
        $this->assertSame(1_200_000, $kontrakCitra->harga_bulanan);
    }
}
