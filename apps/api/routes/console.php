<?php

use App\Models\Pegawai;
use App\Rules\UsernameAvailable;
use App\Rules\UsernameFormat;
use App\Services\MembershipService;
use App\Services\ScheduleService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-admin {username?}', function (?string $username = null) {
    $username ??= $this->ask('Username');
    $nama = $this->ask('Nama', 'Administrator');
    $password = $this->secret('Password (min ' . config('gym.auth.password_min') . ' karakter)');

    $validator = Validator::make(
        ['username' => $username, 'password' => $password],
        [
            'username' => ['required', 'string', 'max:255', new UsernameFormat, new UsernameAvailable],
            'password' => 'required|string|min:' . config('gym.auth.password_min'),
        ]
    );
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    Pegawai::create([
        'id_role'      => 1,
        'nama_pegawai' => $nama,
        'username'     => $username,
        'password'     => Hash::make($password),
    ]);
    $this->info("Admin {$username} dibuat.");

    return 0;
})->purpose('Create an admin account with a password typed at the prompt');

Artisan::command('members:expire', function (MembershipService $membership) {
    $count = $membership->expire();
    $this->info("{$count} member dinonaktifkan.");
})->purpose('Deactivate members whose masa_aktif ended before today');

// Railway runs `php artisan schedule:run` every minute (see README)
Schedule::command('members:expire')->dailyAt('00:05');

Artisan::command('jadwal:generate', function (ScheduleService $schedule) {
    $created = $schedule->generateWeek();
    $this->info("{$created} jadwal harian dibuat.");
})->purpose('Create the sessions of the coming week from the weekly schedule');

// Every night at 00:10 WIB: tops the sessions up to a full seven days ahead,
// so members can always book as far as gym.booking.days_ahead allows
Schedule::command('jadwal:generate')->dailyAt('00:10');
