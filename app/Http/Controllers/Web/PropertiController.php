<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertiController extends Controller
{
    private const ATURAN = [
        'nama' => ['required', 'string', 'max:255'],
        'alamat' => ['required', 'string', 'max:255'],
        'nama_pemilik' => ['required', 'string', 'max:255'],
    ];

    public function create(): View
    {
        return view('web.properti.form', ['property' => new Property]);
    }

    public function store(Request $request): RedirectResponse
    {
        $property = Property::create($request->validate(self::ATURAN));

        return redirect()->route('kamar.index')
            ->with('sukses', "{$property->nama} berhasil ditambahkan. Sekarang tambahkan kamar-kamarnya.");
    }

    public function edit(Property $property): View
    {
        return view('web.properti.form', ['property' => $property]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $property->update($request->validate(self::ATURAN));

        return redirect()->route('kamar.index')
            ->with('sukses', "Data {$property->nama} berhasil diperbarui.");
    }

    public function destroy(Property $property): RedirectResponse
    {
        $punyaKontrak = Contract::query()
            ->whereIn('room_id', $property->rooms()->select('id'))
            ->exists();

        if ($punyaKontrak) {
            return back()->with('gagal', "{$property->nama} tidak bisa dihapus karena kamarnya punya riwayat kontrak sewa.");
        }

        $property->delete();

        return redirect()->route('kamar.index')
            ->with('sukses', "{$property->nama} sudah dihapus.");
    }
}
