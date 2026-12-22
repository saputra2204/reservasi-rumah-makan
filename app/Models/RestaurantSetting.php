<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestaurantSetting extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi melalui mass assignment.
     *
     * @var list<string>
     */
    protected $fillable = [
        'restaurant_name',
        'tagline',
        'phone',
        'whatsapp_number',
        'address',
        'google_maps_embed_url',
        'dp_percentage',
        'minimum_dp_amount',
        'payment_timeout_minutes',
        'cancellation_cutoff_hours',
        'opening_time',
        'closing_time',
        'closed_date',
        'closed_until_date',
        'weekly_closed_day',
    ];

    /**
     * Casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dp_percentage' => 'integer',
            'minimum_dp_amount' => 'decimal:2',
            'payment_timeout_minutes' => 'integer',
            'cancellation_cutoff_hours' => 'integer',
            'closed_date' => 'date',
            'closed_until_date' => 'date',
            'weekly_closed_day' => 'integer',
        ];
    }

    public static function main(): ?self
    {
        return self::query()->first();
    }

    public static function openingTime(): string
    {
        return substr((string) (self::main()?->opening_time ?? '10:00'), 0, 5);
    }

    public static function closingTime(): string
    {
        return substr((string) (self::main()?->closing_time ?? '22:00'), 0, 5);
    }

    public static function operatingHoursLabel(): string
    {
        return self::openingTime() . ' - ' . self::closingTime();
    }

    public static function isClosedOn(?string $date): bool
    {
        $setting = self::main();

        if ($setting === null || blank($date)) {
            return false;
        }

        $target = \Illuminate\Support\Carbon::parse($date);

        // Libur mingguan: 0 = Minggu, 1 = Senin, ... 6 = Sabtu.
        if (
            $setting->weekly_closed_day !== null
            && $target->dayOfWeek === (int) $setting->weekly_closed_day
        ) {
            return true;
        }

        // Tutup pada satu tanggal, atau rentang tanggal.
        if ($setting->closed_date !== null) {
            $start = $setting->closed_date->toDateString();
            $end = ($setting->closed_until_date ?? $setting->closed_date)->toDateString();
            $day = $target->toDateString();

            return $day >= $start && $day <= $end;
        }

        return false;
    }

    public static function isOpenAt(string $date, string $time): bool
    {
        if (self::isClosedOn($date)) {
            return false;
        }

        $time = substr($time, 0, 5);

        return $time >= self::openingTime()
            && $time <= self::closingTime();
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        if (blank($this->whatsapp_number)) {
            return null;
        }

        $url = 'https://wa.me/' . $this->whatsapp_number;

        if (filled($message)) {
            $url .= '?text=' . rawurlencode($message);
        }

        return $url;
    }

    /**
     * Alamat gambar daftar menu ("makanan" atau "minuman") di folder public,
     * atau null jika belum ada. Ditambah ?v=waktu-ubah agar tidak memakai cache lama.
     */
    public static function menuListImage(string $kind): ?string
    {
        $files = glob(public_path('assets/images/daftar-menu/' . $kind . '.*')) ?: [];

        if (empty($files)) {
            return null;
        }

        return asset('assets/images/daftar-menu/' . basename($files[0]))
            . '?v=' . filemtime($files[0]);
    }
}