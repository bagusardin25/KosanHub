<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateMonthlyInvoices;
use App\Models\InvoiceRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menerbitkan tagihan bulanan dari halaman web. Job-nya diproses container worker,
 * persis seperti endpoint POST /api/invoice-runs yang dipakai Smoke Test Jenkins.
 */
class ProsesTagihanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [
            'periode.regex' => 'Pilih bulan tagihan yang valid.',
        ]);

        $run = InvoiceRun::create([
            'periode' => $data['periode'],
            'status' => InvoiceRun::STATUS_PENDING,
        ]);

        GenerateMonthlyInvoices::dispatch($run->id);

        return redirect()->route('tagihan.proses', $run);
    }

    public function show(InvoiceRun $invoiceRun): View
    {
        return view('web.tagihan.proses', ['run' => $invoiceRun]);
    }
}
