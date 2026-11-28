<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\ArrearsController;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class TunggakanController extends Controller
{
    public function __invoke(): View
    {
        $tunggakan = ArrearsController::daftarTunggakan()
            ->sortByDesc('hari_telat')
            ->values();

        return view('web.tunggakan', [
            'tunggakan' => $tunggakan,
            'total' => (int) $tunggakan->sum('total_hari_ini'),
        ]);
    }
}
