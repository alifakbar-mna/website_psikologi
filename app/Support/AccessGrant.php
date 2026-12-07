<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class AccessGrant
{
    public static function expiresOn(
        string $date,
        string $field = 'expired_date'
    ): CarbonImmutable {
        $expires = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $date,
            config('app.timezone')
        )->setTime(23, 59, 59);

        if ($expires->isPast()) {
            throw ValidationException::withMessages([
                $field => 'Tanggal berakhir tidak boleh sebelum hari ini.',
            ]);
        }

        return $expires;
    }

    public static function assertRecipient(
        User $user,
        bool $read,
        bool $upload
    ): void {
        $blocked = [];

        if ($user->trashed()) {
            $blocked[] = 'akun diarsipkan';
        }

        if ($read && ! $user->permits('read')) {
            $blocked[] = 'fitur Baca laporan dinonaktifkan';
        }

        if ($upload && ! $user->permits('upload')) {
            $blocked[] = 'fitur Upload laporan dinonaktifkan';
        }

        if ($blocked) {
            throw ValidationException::withMessages([
                'access' => 'Akses belum diberikan kepada '
                    .$user->name.': '.implode('; ', $blocked)
                    .'. Periksa Hak Akses terlebih dahulu. '
                    .'Izin sementara tidak mengubah pengaturan fitur.',
            ]);
        }
    }
}