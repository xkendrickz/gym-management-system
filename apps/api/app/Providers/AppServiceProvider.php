<?php

namespace App\Providers;

use App\Enums\TransactionType;
use App\Models\Aktivasi;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // pembatalan.jenis names the transaction's model
        Relation::morphMap([
            TransactionType::Aktivasi->value       => Aktivasi::class,
            TransactionType::DepositReguler->value => DepositReguler::class,
            TransactionType::DepositKelas->value   => DepositKelas::class,
        ]);
    }
}
