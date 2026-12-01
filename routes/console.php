<?php

use App\SsoTicket;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sso:tiket {nik}', function (string $nik) {
    $this->line(SsoTicket::make($nik));
})->purpose('Buat tiket SSO sementara untuk uji login lokal');
