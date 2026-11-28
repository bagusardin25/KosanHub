<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Services\PaymentService;
use App\Support\Tampilan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TagihanController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): View
    {
        $periode = $request->query('periode');
        $status = $request->query('status', 'semua');
        $propertiId = $request->integer('properti') ?: null;
        $contractId = $request->integer('contract_id') ?: null;
        $hariIni = now()->toDateString();

        $baseQuery = Invoice::query()
            ->when($periode, fn ($q) => $q->where('periode', $periode))
            ->when($contractId, fn ($q) => $q->where('contract_id', $contractId))
            ->when($propertiId, fn ($q) => $q->whereHas('contract.room', fn ($rq) => $rq->where('property_id', $propertiId)));

        $jumlahStatus = [
            'semua' => (clone $baseQuery)->count(),
            'belum' => (clone $baseQuery)->where('status', Invoice::STATUS_BELUM_LUNAS)->count(),
            'terlambat' => (clone $baseQuery)->where('status', Invoice::STATUS_BELUM_LUNAS)->whereDate('jatuh_tempo', '<', $hariIni)->count(),
            'lunas' => (clone $baseQuery)->where('status', Invoice::STATUS_LUNAS)->count(),
        ];

        $invoices = (clone $baseQuery)
            ->with(['contract.tenant:id,nama', 'contract.room.property:id,nama'])
            ->when($status === 'belum', fn ($q) => $q->where('status', Invoice::STATUS_BELUM_LUNAS))
            ->when($status === 'terlambat', fn ($q) => $q->where('status', Invoice::STATUS_BELUM_LUNAS)
                ->whereDate('jatuh_tempo', '<', $hariIni))
            ->when($status === 'lunas', fn ($q) => $q->where('status', Invoice::STATUS_LUNAS))
            ->orderByDesc('periode')
            ->orderBy('status')
            ->orderBy('jatuh_tempo')
            ->simplePaginate(15)
            ->withQueryString();

        $kontrakFilter = $contractId
            ? Contract::with(['tenant:id,nama', 'room.property:id,nama'])->find($contractId)
            : null;

        return view('web.tagihan.index', [
            'invoices' => $invoices,
            'periode' => $periode,
            'status' => $status,
            'propertiId' => $propertiId,
            'kontrakFilter' => $kontrakFilter,
            'jumlahStatus' => $jumlahStatus,
            'daftarProperti' => Property::orderBy('nama')->get(['id', 'nama']),
            'daftarPeriode' => Invoice::query()->distinct()->orderByDesc('periode')->pluck('periode'),
            'periodeIni' => now()->format('Y-m'),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['contract.tenant', 'contract.room.property', 'payment']);

        return view('web.tagihan.show', [
            'invoice' => $invoice,
            'rincianHariIni' => $invoice->status === Invoice::STATUS_BELUM_LUNAS
                ? $invoice->rincianPembayaran(now()->startOfDay())
                : null,
            'metode' => Payment::METODE,
        ]);
    }

    /** Mencatat pelunasan. Denda dihitung oleh PaymentService di server. */
    public function bayar(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_bayar' => ['required', 'date_format:Y-m-d'],
            'metode' => ['required', Rule::in(Payment::METODE)],
        ], [
            'metode.required' => 'Pilih metode pembayaran.',
        ]);

        $payment = $this->payments->pay(
            $invoice,
            Date::createFromFormat('!Y-m-d', $data['tanggal_bayar']),
            $data['metode'],
        );

        $pesan = $payment->denda > 0
            ? sprintf('Pembayaran %s tercatat, termasuk denda keterlambatan %d%% (%s).', Tampilan::rupiah($payment->total), $payment->persen_denda, Tampilan::rupiah($payment->denda))
            : sprintf('Pembayaran %s tercatat. Terima kasih, tagihan sudah lunas.', Tampilan::rupiah($payment->total));

        return redirect()->route('tagihan.show', $invoice)->with('sukses', $pesan);
    }
}
