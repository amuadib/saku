<?php

namespace App\Services;

class OtpService
{
    private static function getSigningKey(): string
    {
        $appKey = (string) config('app.key');

        return hash('sha256', 'struk-otp:' . $appKey, true);
    }

    public static function generateOTP(): string
    {
        $key = self::getSigningKey();
        $time_step = 60;
        $length = 6;

        $counter = (int) floor(time() / $time_step);
        $data = pack('NN', 0, $counter);
        $hash = hash_hmac('sha1', $data, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $value = unpack('N', substr($hash, $offset, 4));
        $otp = ($value[1] & 0x7FFFFFFF) % pow(10, $length);

        return str_pad(strval($otp), $length, '0', STR_PAD_LEFT);
    }

    public static function signPayload(array $data): string
    {
        $payload = $data;
        unset($payload['otp'], $payload['sig']);
        ksort($payload);

        return hash_hmac('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), self::getSigningKey());
    }

    public static function verifyPayload(array $data): bool
    {
        if (!isset($data['sig']) || !is_string($data['sig'])) {
            return false;
        }

        return hash_equals(self::signPayload($data), $data['sig']);
    }
}
