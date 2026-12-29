<?php

namespace App\Support;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class TimestampFormatter
{
    public const DEFAULT_DATE_FORMAT = 'Y-m-d';
    public const DEFAULT_TIME_FORMAT = 'H:i:s';
    public const DEFAULT_TIMEZONE = 'Asia/Jakarta';

    /** @var array<string, string> */
    public const DATE_FORMATS = [
        'Y-m-d' => 'YYYY-MM-DD (2026-12-29)',
        'd-m-Y' => 'DD-MM-YYYY (29-12-2026)',
        'd/m/Y' => 'DD/MM/YYYY (29/12/2026)',
        'd M Y' => 'DD MMM YYYY (29 Dec 2026)',
        'M d, Y' => 'MMM DD, YYYY (Dec 29, 2026)',
    ];

    /** @var array<string, string> */
    public const TIME_FORMATS = [
        'H:i:s' => '24-hour with seconds (14:30:45)',
        'H:i' => '24-hour (14:30)',
        'h:i A' => '12-hour (02:30 PM)',
        'h:i:s A' => '12-hour with seconds (02:30:45 PM)',
    ];

    /** @var array<string, string> */
    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB — Asia/Jakarta (UTC+7)',
        'Asia/Makassar' => 'WITA — Asia/Makassar (UTC+8)',
        'Asia/Jayapura' => 'WIT — Asia/Jayapura (UTC+9)',
        'UTC' => 'UTC (UTC+0)',
    ];

    public static function resolveUser(?User $user = null): ?User
    {
        if ($user) {
            return $user;
        }

        $authUser = Auth::user();

        return $authUser instanceof User ? $authUser : null;
    }

    public static function dateFormat(?User $user = null): string
    {
        $prefs = self::resolveUser($user)?->preferences ?? [];
        $format = $prefs['date_format'] ?? self::DEFAULT_DATE_FORMAT;

        return array_key_exists($format, self::DATE_FORMATS) ? $format : self::DEFAULT_DATE_FORMAT;
    }

    public static function timeFormat(?User $user = null): string
    {
        $prefs = self::resolveUser($user)?->preferences ?? [];
        $format = $prefs['time_format'] ?? self::DEFAULT_TIME_FORMAT;

        return array_key_exists($format, self::TIME_FORMATS) ? $format : self::DEFAULT_TIME_FORMAT;
    }

    public static function timezone(?User $user = null): string
    {
        $prefs = self::resolveUser($user)?->preferences ?? [];
        $tz = $prefs['timezone'] ?? config('app.timezone', self::DEFAULT_TIMEZONE);

        return array_key_exists($tz, self::TIMEZONES) ? $tz : self::DEFAULT_TIMEZONE;
    }

    public static function date(mixed $value, ?User $user = null, string $fallback = '—'): string
    {
        $carbon = self::toCarbon($value, $user);

        return $carbon ? $carbon->translatedFormat(self::dateFormat($user)) : $fallback;
    }

    public static function time(mixed $value, ?User $user = null, string $fallback = '—'): string
    {
        $carbon = self::toCarbon($value, $user);

        return $carbon ? $carbon->format(self::timeFormat($user)) : $fallback;
    }

    public static function datetime(mixed $value, ?User $user = null, string $fallback = '—'): string
    {
        $carbon = self::toCarbon($value, $user);
        if (! $carbon) {
            return $fallback;
        }

        $date = $carbon->translatedFormat(self::dateFormat($user));
        $time = $carbon->format(self::timeFormat($user));

        return "{$date} {$time}";
    }

    public static function preview(string $dateFormat, string $timeFormat, string $timezone, mixed $value = null): string
    {
        $dFmt = array_key_exists($dateFormat, self::DATE_FORMATS) ? $dateFormat : self::DEFAULT_DATE_FORMAT;
        $tFmt = array_key_exists($timeFormat, self::TIME_FORMATS) ? $timeFormat : self::DEFAULT_TIME_FORMAT;
        $tz = array_key_exists($timezone, self::TIMEZONES) ? $timezone : self::DEFAULT_TIMEZONE;

        $carbon = ($value instanceof CarbonInterface ? $value->copy() : ($value ? Carbon::parse($value) : now()))
            ->timezone($tz);

        return $carbon->translatedFormat($dFmt) . ' ' . $carbon->format($tFmt);
    }

    private static function toCarbon(mixed $value, ?User $user = null): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        $carbon = $value instanceof CarbonInterface
            ? Carbon::instance($value)
            : Carbon::parse($value);

        return $carbon->timezone(self::timezone($user));
    }
}
