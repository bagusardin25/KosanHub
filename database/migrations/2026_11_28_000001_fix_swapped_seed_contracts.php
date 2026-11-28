<?php

use App\Services\BillingCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memperbaiki penempatan data contoh yang sebelumnya tertukar antara
     * Kos Melati Putri (kamar A1-A3) dan Kos Kenanga Putra (kamar B1-B3)
     * pada database yang sudah terlanjur di-seed sebelumnya.
     */
    public function up(): void
    {
        $melati = DB::table('properties')->where('nama', 'Kos Melati Putri')->first();
        $kenanga = DB::table('properties')->where('nama', 'Kos Kenanga Putra')->first();

        if (! $melati || ! $kenanga) {
            return;
        }

        $kamarA1 = DB::table('rooms')->where('property_id', $melati->id)->where('nomor', 'A1')->first();
        $kamarA2 = DB::table('rooms')->where('property_id', $melati->id)->where('nomor', 'A2')->first();
        $kamarB1 = DB::table('rooms')->where('property_id', $kenanga->id)->where('nomor', 'B1')->first();
        $kamarB2 = DB::table('rooms')->where('property_id', $kenanga->id)->where('nomor', 'B2')->first();

        $andi = DB::table('tenants')->where('email', 'andi@example.com')->first();
        $budi = DB::table('tenants')->where('email', 'budi@example.com')->first();
        $citra = DB::table('tenants')->where('email', 'citra@example.com')->first();

        if (! $kamarA1 || ! $kamarA2 || ! $kamarB1 || ! $kamarB2 || ! $andi || ! $budi || ! $citra) {
            return;
        }

        $kontrakAndi = DB::table('contracts')
            ->where('tenant_id', $andi->id)
            ->where('room_id', $kamarA1->id)
            ->where('status', 'AKTIF')
            ->first();

        $kontrakBudi = DB::table('contracts')
            ->where('tenant_id', $budi->id)
            ->where('room_id', $kamarA2->id)
            ->where('status', 'AKTIF')
            ->first();

        $kontrakCitra = DB::table('contracts')
            ->where('tenant_id', $citra->id)
            ->where('room_id', $kamarB1->id)
            ->where('status', 'AKTIF')
            ->first();

        $pemetaan = array_values(array_filter([
            $kontrakAndi ? ['contract' => $kontrakAndi, 'targetRoom' => $kamarB1] : null,
            $kontrakBudi ? ['contract' => $kontrakBudi, 'targetRoom' => $kamarB2] : null,
            $kontrakCitra ? ['contract' => $kontrakCitra, 'targetRoom' => $kamarA1] : null,
        ]));

        if ($pemetaan === []) {
            return;
        }

        $contractIds = array_map(fn (array $item) => $item['contract']->id, $pemetaan);
        $targetRoomIds = array_map(fn (array $item) => $item['targetRoom']->id, $pemetaan);

        // Pastikan kamar tujuan tidak sedang dipakai oleh kontrak aktif lain di luar pemetaan ini.
        $konflik = DB::table('contracts')
            ->whereIn('active_room_id', $targetRoomIds)
            ->whereNotIn('id', $contractIds)
            ->exists();

        if ($konflik) {
            return;
        }

        $calculator = new BillingCalculator;

        DB::transaction(function () use ($pemetaan, $contractIds, $calculator): void {
            // Lepas sementara active_room_id agar tidak bentrok dengan indeks unik saat pertukaran.
            DB::table('contracts')
                ->whereIn('id', $contractIds)
                ->update(['active_room_id' => null]);

            foreach ($pemetaan as ['contract' => $contract, 'targetRoom' => $room]) {
                $hargaBaru = (int) $room->harga_bulanan;

                DB::table('contracts')
                    ->where('id', $contract->id)
                    ->update([
                        'room_id' => $room->id,
                        'active_room_id' => $room->id,
                        'harga_bulanan' => $hargaBaru,
                        'updated_at' => now(),
                    ]);

                $tanggalMulai = CarbonImmutable::parse($contract->tanggal_mulai);
                $invoices = DB::table('invoices')->where('contract_id', $contract->id)->get();

                foreach ($invoices as $invoice) {
                    $jumlahBaru = $invoice->prorata
                        ? $calculator->prorate($hargaBaru, $tanggalMulai)
                        : $hargaBaru;

                    DB::table('invoices')
                        ->where('id', $invoice->id)
                        ->update([
                            'jumlah' => $jumlahBaru,
                            'updated_at' => now(),
                        ]);

                    $payment = DB::table('payments')->where('invoice_id', $invoice->id)->first();
                    if ($payment) {
                        $dendaBaru = $calculator->lateFee($jumlahBaru, (int) $payment->persen_denda);
                        DB::table('payments')
                            ->where('id', $payment->id)
                            ->update([
                                'jumlah_pokok' => $jumlahBaru,
                                'denda' => $dendaBaru,
                                'total' => $jumlahBaru + $dendaBaru,
                                'updated_at' => now(),
                            ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Data yang sudah diperbaiki tidak dikembalikan ke kondisi tertukar.
    }
};
