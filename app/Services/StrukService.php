<?php

namespace App\Services;

use App\Models\DataStruk;
use Carbon\Carbon;

class StrukService
{
    public static function simpanStruk(array $data, $encoded = true): string|array
    {
        $tmp = array_merge($data, [
            'tanggal' => Carbon::now()->format('d-m-Y'),
            'waktu' => Carbon::now()->format('H:i:s'),
            'petugas' => auth()->user()->authable->nama,
        ]);
        DataStruk::insertOrIgnore([
            'kode' => $tmp['transaksi_id'],
            'data' => json_encode($tmp)
        ]);
        $tmp = array_merge($tmp, [
            'otp' => \App\Services\OtpService::generateOTP(),
            'sig' => \App\Services\OtpService::signPayload($tmp),
        ]);
        if ($encoded) {
            return base64_encode(json_encode($tmp));
        } else {
            return $tmp;
        }
    }
}
