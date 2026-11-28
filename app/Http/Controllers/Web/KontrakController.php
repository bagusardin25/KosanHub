<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenant;
use App\Services\ContractService;
use App\Support\Tampilan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

class KontrakController extends Controller
{
    public function __construct(private readonly ContractService $contracts) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'aktif');
        $propertiId = $request->integer('properti') ?: null;

        $contracts = Contract::query()
            ->with(['room.property:id,nama', 'tenant:id,nama,telepon'])
            ->when($status === 'aktif', fn ($q) => $q->where('status', Contract::STATUS_AKTIF))
            ->when($status === 'selesai', fn ($q) => $q->where('status', Contract::STATUS_SELESAI))
            ->when($propertiId, fn ($q) => $q->whereHas('room', fn ($rq) => $rq->where('property_id', $propertiId)))
            ->latest('tanggal_mulai')
            ->latest('id')
            ->get();

        return view('web.kontrak.index', [
            'contracts' => $contracts,
            'status' => $status,
            'propertiId' => $propertiId,
            'daftarProperti' => Property::orderBy('nama')->get(['id', 'nama']),
            'jumlah' => [
                'aktif' => Contract::where('status', Contract::STATUS_AKTIF)->count(),
                'selesai' => Contract::where('status', Contract::STATUS_SELESAI)->count(),
            ],
        ]);
    }

    /** Form "Sewakan kamar". */
    public function create(Request $request): View
    {
        return view('web.kontrak.create', [
            'kamarKosong' => Room::query()
                ->whereDoesntHave('activeContract')
                ->with('property:id,nama')
                ->orderBy('property_id')
                ->orderBy('nomor')
                ->get()
                ->groupBy(fn (Room $room) => $room->property->nama),
            'tenants' => Tenant::query()
                ->with([
                    'contracts' => fn ($q) => $q
                        ->where('status', Contract::STATUS_AKTIF)
                        ->with(['room:id,property_id,nomor', 'room.property:id,nama']),
                ])
                ->orderBy('nama')
                ->get(),
            'roomId' => $request->integer('room_id') ?: null,
            'tenantId' => $request->integer('tenant_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'tenant_id' => ['required', 'integer', 'exists:tenants,id'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'harga_bulanan' => ['nullable', 'integer', 'min:1'],
        ], [
            'room_id.required' => 'Pilih kamar yang akan disewakan.',
            'tenant_id.required' => 'Pilih penyewa.',
        ]);

        // Aturan "1 kamar = 1 kontrak aktif" dicek di ContractService (sama dengan API).
        $contract = $this->contracts->create($data)->load(['room.property', 'tenant']);

        return redirect()->route('kontrak.index')->with('sukses', sprintf(
            'Sewa %s · Kamar %s untuk %s dimulai %s. Tagihan bulan pertama dihitung sesuai tanggal masuk saat tagihan diterbitkan.',
            $contract->room->property->nama,
            $contract->room->nomor,
            $contract->tenant->nama,
            Tampilan::tanggal($contract->tanggal_mulai),
        ));
    }

    public function end(Request $request, Contract $contract): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_selesai' => ['required', 'date_format:Y-m-d'],
        ]);

        $this->contracts->end($contract, Date::createFromFormat('!Y-m-d', $data['tanggal_selesai']));
        $contract->load(['room.property', 'tenant']);

        return redirect()->route('kontrak.index')->with('sukses', sprintf(
            'Sewa %s di %s · Kamar %s sudah diakhiri. Kamar kini tersedia untuk disewakan lagi.',
            $contract->tenant->nama,
            $contract->room->property->nama,
            $contract->room->nomor,
        ));
    }
}
