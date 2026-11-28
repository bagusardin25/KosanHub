{{-- Badge status proses penerbitan tagihan (invoice_runs) --}}
@switch($run->status)
    @case(\App\Models\InvoiceRun::STATUS_DONE)
        <span class="badge badge-success">Selesai</span>
        @break
    @case(\App\Models\InvoiceRun::STATUS_PROCESSING)
        <span class="badge badge-primary">Diproses</span>
        @break
    @case(\App\Models\InvoiceRun::STATUS_FAILED)
        <span class="badge badge-danger">Gagal</span>
        @break
    @default
        <span class="badge badge-neutral">Dalam antrean</span>
@endswitch
