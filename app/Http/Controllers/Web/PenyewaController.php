<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenyewaController extends Controller
{
    private const ATURAN = [
        'nama' => ['required', 'string', 'max:255'],
        'telepon' => ['required', 'string', 'max:20'],
        'email' => ['nullable', 'email', 'max:255'],
    ];

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari'));
        $propertiFilter = (string) $request->query('properti', '');

        $tenants = Tenant::query()
            ->with([
                'contracts' => fn ($q) => $q
                    ->where('status', Contract::STATUS_AKTIF)
                    ->with(['room:id,property_id,nomor,harga_bulanan', 'room.property:id,nama']),
            ])
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('nama', 'like', "%{$cari}%")
                ->orWhere('telepon', 'like', "%{$cari}%")
                ->orWhere('email', 'like', "%{$cari}%")
                ->orWhereHas('contracts', fn ($cq) => $cq
                    ->where('status', Contract::STATUS_AKTIF)
                    ->whereHas('room', fn ($rq) => $rq
                        ->where('nomor', 'like', "%{$cari}%")
                        ->orWhereHas('property', fn ($pq) => $pq->where('nama', 'like', "%{$cari}%"))))))
            ->when($propertiFilter === 'belum', fn ($q) => $q->whereDoesntHave('contracts', fn ($cq) => $cq->where('status', Contract::STATUS_AKTIF)))
            ->when(ctype_digit($propertiFilter), fn ($q) => $q->whereHas('contracts', fn ($cq) => $cq
                ->where('status', Contract::STATUS_AKTIF)
                ->whereHas('room', fn ($rq) => $rq->where('property_id', (int) $propertiFilter))))
            ->orderBy('nama')
            ->get();

        $totalPenyewa = Tenant::count();
        $sedangMenyewa = Tenant::whereHas('contracts', fn ($q) => $q->where('status', Contract::STATUS_AKTIF))->count();

        return view('web.penyewa.index', [
            'tenants' => $tenants,
            'cari' => $cari,
            'propertiFilter' => $propertiFilter,
            'daftarProperti' => Property::orderBy('nama')->get(['id', 'nama']),
            'ringkasan' => [
                'total' => $totalPenyewa,
                'menyewa' => $sedangMenyewa,
                'belum' => max(0, $totalPenyewa - $sedangMenyewa),
            ],
        ]);
    }

    public function create(): View
    {
        return view('web.penyewa.form', ['tenant' => new Tenant]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = Tenant::create($request->validate(self::ATURAN));

        return redirect()->route('penyewa.index')
            ->with('sukses', "{$tenant->nama} berhasil ditambahkan sebagai penyewa.");
    }

    public function edit(Tenant $tenant): View
    {
        return view('web.penyewa.form', ['tenant' => $tenant]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update($request->validate(self::ATURAN));

        return redirect()->route('penyewa.index')
            ->with('sukses', "Data {$tenant->nama} berhasil diperbarui.");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        if ($tenant->contracts()->exists()) {
            return back()->with('gagal', "{$tenant->nama} tidak bisa dihapus karena punya riwayat kontrak sewa.");
        }

        $tenant->delete();

        return redirect()->route('penyewa.index')
            ->with('sukses', "{$tenant->nama} sudah dihapus dari daftar penyewa.");
    }
}
