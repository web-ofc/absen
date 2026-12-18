<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkSchedule extends Model
{
    use HasFactory;

    public const DAY_NAMES = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $guarded = ['id'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Hari kerja (ISO 1 = Senin ... 7 = Minggu). Kosong → shift Senin–Minggu, lainnya Senin–Jumat.
     *
     * @return list<int>
     */
    public function workDayList(): array
    {
        return self::parseWorkDays($this->work_days ?? null, (bool) $this->is_shift);
    }

    /**
     * @return list<int>
     */
    public static function parseWorkDays(?string $value, bool $isShift = false): array
    {
        $days = collect(explode(',', (string) $value))
            ->map(fn ($d) => (int) trim($d))
            ->filter(fn ($d) => $d >= 1 && $d <= 7)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($days) {
            return $days;
        }

        return $isShift ? [1, 2, 3, 4, 5, 6, 7] : [1, 2, 3, 4, 5];
    }

    /**
     * Normalisasi input checkbox (array angka) menjadi string "1,2,3".
     */
    public static function serializeWorkDays($input): ?string
    {
        $days = collect((array) $input)
            ->map(fn ($d) => (int) $d)
            ->filter(fn ($d) => $d >= 1 && $d <= 7)
            ->unique()
            ->sort()
            ->values();

        return $days->isEmpty() ? null : $days->implode(',');
    }

    /**
     * Label ringkas, mis. "Senin–Jumat" atau "Senin, Rabu, Jumat".
     */
    public static function workDaysLabel(array $days): string
    {
        $days = array_values($days);
        if (count($days) === 7) {
            return 'Setiap hari';
        }
        $isRun = count($days) > 2 && $days === range($days[0], end($days));
        if ($isRun) {
            return self::DAY_NAMES[$days[0]] . '–' . self::DAY_NAMES[end($days)];
        }

        return implode(', ', array_map(fn ($d) => self::DAY_NAMES[$d], $days));
    }
}
