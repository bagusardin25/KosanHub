<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KamarController extends Controller
{
    /** Daftar properti beserta kamar-kamarnya ("denah" kamar). */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'semua');
        $propertiId = $request->integer('properti') ?: null;

        $semuaProperti = Property::query()
            ->with([
                'rooms' => fn ($q) => $q->orderBy('nomor'),
                'rooms.activeContract:id,room_id,tenant_id,tanggal_mulai,harga_bulanan,status',
                'rooms.activeContract.tenant:id,nama,telepon',
            ])
            ->orderBy('nama')
            ->get();

        $totalKamar = $semuaProperti->sum(fn (Property $p) => $p->rooms->count());
        $totalTerisi = $semuaProperti->sum(fn (Property $p) => $p->rooms->whereNotNull('activeContract')->count());

        $properties = $semuaProperti
            ->when($propertiId, fn ($col) => $col->where('id', $propertiId))
            ->values();

        return view('web.kamar.index', [
            'properties' => $properties,
            'daftarProperti' => $semuaProperti,
            'propertiId' => $propertiId,
            'status' => in_array($status, ['semua', 'terisi', 'kosong'], true) ? $status : 'semua',
            'ringkasan' => [
                'properti' => $semuaProperti->count(),
                'kamar' => $totalKamar,
                'terisi' => $totalTerisi,
                'kosong' => max(0, $totalKamar - $totalTerisi),
            ],
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $properties = Property::orderBy('nama')->get(['id', 'nama']);

        if ($properties->isEmpty()) {
            return redirect()->route('properti.create')
                ->with('gagal', 'Tambahkan properti kos terlebih dahulu sebelum menambah kamar.');
        }

        return view('web.kamar.form', [
            'room' => new Room(['property_id' => $request->integer('property_id') ?: null]),
            'properties' => $properties,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'nomor' => [
                'required', 'string', 'max:20',
                Rule::unique('rooms')->where('property_id', $request->input('property_id')),
            ],
            'harga_bulanan' => ['required', 'integer', 'min:1'],
        ], [
            'nomor.unique' => 'Nomor kamar ini sudah dipakai di properti yang sama.',
        ]);

        $room = Room::create($data);

        return redirect()->route('kamar.index')
            ->with('sukses', "Kamar {$room->nomor} berhasil ditambahkan.");
    }

    public function edit(Room $room): View
    {
        return view('web.kamar.form', [
            'room' => $room->load('property'),
            'properties' => Property::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $room->update($request->validate([
            'nomor' => [
                'required', 'string', 'max:20',
                Rule::unique('rooms')->where('property_id', $room->property_id)->ignore($room),
            ],
            'harga_bulanan' => ['required', 'integer', 'min:1'],
        ], [
            'nomor.unique' => 'Nomor kamar ini sudah dipakai di properti yang sama.',
        ]));

        return redirect()->route('kamar.index')
            ->with('sukses', "Data kamar {$room->nomor} berhasil diperbarui.");
    }

    public function destroy(Room $room): RedirectResponse
    {
        if ($room->contracts()->exists()) {
            return back()->with('gagal', "Kamar {$room->nomor} tidak bisa dihapus karena punya riwayat kontrak sewa.");
        }

        $room->delete();

        return redirect()->route('kamar.index')
            ->with('sukses', "Kamar {$room->nomor} sudah dihapus.");
    }
}
