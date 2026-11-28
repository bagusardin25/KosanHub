<?php

namespace App\Providers;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Semua tanggal (now(), cast 'date') memakai CarbonImmutable supaya perhitungan
        // tagihan tidak mengubah objek tanggal aslinya secara tidak sengaja.
        Date::use(CarbonImmutable::class);

        // Directive tampilan: @rupiah($x), @tanggal($x), @periode($x)
        Blade::directive('rupiah', fn (string $e) => "<?php echo e(\\App\\Support\\Tampilan::rupiah({$e})); ?>");
        Blade::directive('tanggal', fn (string $e) => "<?php echo e(\\App\\Support\\Tampilan::tanggal({$e})); ?>");
        Blade::directive('periode', fn (string $e) => "<?php echo e(\\App\\Support\\Tampilan::periode({$e})); ?>");

        // Jumlah tunggakan untuk badge di menu.
        View::composer('layouts.app', function ($view) {
            $view->with('jumlahTunggakan', Invoice::query()
                ->where('status', Invoice::STATUS_BELUM_LUNAS)
                ->whereDate('jatuh_tempo', '<', now()->toDateString())
                ->count());
        });
    }
}
