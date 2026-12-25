<?php

namespace App\Http\Controllers;

use App\Models\DataStruk;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CetakStrukController extends Controller
{
    public const CACHE_PREFIX = 'struk:';

    private const ALLOWED_VIEWS = [
        'invoice',
        'struk',
        'struk-pembayaran-tagihan',
        'struk-penarikan-tabungan',
        'struk-setoran-tabungan',
        'struk-transaksi',
        'tagihan',
    ];

    public function cetak(Request $request, string $view, string $id, string $mode = 'cache')
    {
        $user = auth()->user();
        if (!$user || !$user->isPetugas()) {
            abort(403);
        }

        if (!in_array($view, self::ALLOWED_VIEWS, true)) {
            abort(404);
        }

        $data = [];
        if ($mode === 'cache') {
            $cached = Cache::get(self::CACHE_PREFIX . $id, []);
            $data = is_array($cached) ? $cached : [];
        } elseif ($mode === 'db') {
            $struk = DataStruk::where('kode', $id)->first();
            $data = ($struk && is_array($struk->data)) ? $struk->data : [];
        } elseif ($mode === 'raw') {
            $raw = base64_decode((string) $request->get('data', ''), true);
            $decoded = $raw !== false ? json_decode($raw, true) : null;

            if (
                is_array($decoded)
                && isset($decoded['otp'], $decoded['sig'])
                && is_string($decoded['otp'])
                && hash_equals(OtpService::generateOTP(), $decoded['otp'])
                && OtpService::verifyPayload($decoded)
            ) {
                $data = $decoded;
            }
        }

        if (count($data) && !$user->isAdmin()) {
            $userLembagaId = $user->authable?->lembaga_id;
            if (!isset($data['lembaga_id']) || (int) $data['lembaga_id'] !== (int) $userLembagaId) {
                abort(403);
            }
        }

        return view('cetak.template', [
            'view' => $view,
            'data' => $data,
        ]);
    }
}
