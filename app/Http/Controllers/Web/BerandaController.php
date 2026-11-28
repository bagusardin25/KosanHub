<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\ArrearsController;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\InvoiceRun;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        $periodeIni = now()->format('Y-m');
        $tunggakan = ArrearsController::daftarTunggakan();
        $kontrakAktif = Contract::where('status', Contract::STATUS_AKTIF)->count();
        $propertiRingkas = Property::query()
            ->with([
                'rooms' => fn ($q) => $q->orderBy('nomor'),
                'rooms.activeContract:id,room_id,tenant_id,tanggal_mulai,harga_bulanan,status',
                'rooms.activeContract.tenant:id,nama',
            ])
            ->orderBy('nama')
            ->get();

        return view('web.beranda', [
            'periodeIni' => $periodeIni,
            'stat' => [
                'properti' => $propertiRingkas->count(),
                'kamar' => Room::count(),
                'kamar_terisi' => $kontrakAktif,
                'belum_lunas' => Invoice::where('status', Invoice::STATUS_BELUM_LUNAS)->count(),
                'belum_lunas_total' => (int) Invoice::where('status', Invoice::STATUS_BELUM_LUNAS)->sum('jumlah'),
                'tunggakan' => $tunggakan->count(),
                'tunggakan_total' => (int) $tunggakan->sum('total_hari_ini'),
                'pemasukan_bulan_ini' => (int) Payment::query()
                    ->whereBetween('tanggal_bayar', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                    ->sum('total'),
            ],
            // Pengingat bila tagihan bulan ini belum diterbitkan padahal ada kontrak aktif.
            'tagihanBulanIniBelumTerbit' => $kontrakAktif > 0
                && ! Invoice::where('periode', $periodeIni)->exists(),
            'propertiRingkas' => $propertiRingkas,
            'tunggakan' => $tunggakan->take(5),
            'kamarKosong' => Room::query()
                ->whereDoesntHave('activeContract')
                ->with('property:id,nama')
                ->orderBy('property_id')
                ->orderBy('nomor')
                ->limit(6)
                ->get(),
            'runTerakhir' => InvoiceRun::latest('id')->limit(5)->get(),
        ]);
    }
}
