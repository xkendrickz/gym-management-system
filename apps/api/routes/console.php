<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:create-admin {username?}', function (?string $username = null) {
    $username ??= $this->ask('Username');
    $nama = $this->ask('Nama', 'Administrator');
    $password = $this->secret('Password (min ' . config('gym.auth.password_min') . ' karakter)');

    $validator = \Illuminate\Support\Facades\Validator::make(
        ['username' => $username, 'password' => $password],
        [
            'username' => ['required', 'string', 'max:255', new \App\Rules\UsernameAvailable()],
            'password' => 'required|string|min:' . config('gym.auth.password_min'),
        ]
    );
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }
        return 1;
    }

    \App\Models\Pegawai::create([
        'id_role'      => 1,
        'nama_pegawai' => $nama,
        'username'     => $username,
        'password'     => \Illuminate\Support\Facades\Hash::make($password),
    ]);
    $this->info("Admin {$username} dibuat.");
    return 0;
})->purpose('Create an admin account with a password typed at the prompt');

Artisan::command('members:expire', function (\App\Services\MembershipService $membership) {
    $count = $membership->expire();
    $this->info("{$count} member dinonaktifkan.");
})->purpose('Deactivate members whose masa_aktif ended before today');

// Railway runs `php artisan schedule:run` every minute (see README)
\Illuminate\Support\Facades\Schedule::command('members:expire')->dailyAt('00:05');

Artisan::command('jadwal:generate', function (\App\Services\ScheduleService $schedule) {
    $created = $schedule->generateWeek();
    $this->info("{$created} jadwal harian dibuat.");
})->purpose('Create the sessions of the coming week from the weekly schedule');

// Sunday 00:10 WIB: the sessions for Monday to Sunday of the coming week
\Illuminate\Support\Facades\Schedule::command('jadwal:generate')->weeklyOn(0, '00:10');
