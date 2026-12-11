<?php

namespace App\Support;

/**
 * Grup notifikasi yang bisa dibisukan (push saja) dari app.
 * Notifikasi tetap tersimpan di tabel `notifications`, jadi tetap muncul di daftar Notifikasi.
 */
final class NotificationGroups
{
    public const GROUPS = [
        'requests' => 'Pengajuan & persetujuan',
        'hr_info' => 'Pengumuman & info HR',
        'reminders' => 'Pengingat absen',
        'prayer' => 'Pengingat sholat',
    ];

    /** Grup sebuah kategori; null = tidak bisa dibisukan. */
    public static function of(string $category): ?string
    {
        $c = strtolower(trim($category));

        return match (true) {
            $c === 'announcement', $c === 'employee_mutation', $c === 'employee_contract' => 'hr_info',
            $c === 'reminder_prayer' => 'prayer',
            str_starts_with($c, 'reminder_') => 'reminders',
            (bool) preg_match('/^(leave|sick|ipc|outside_zone|wfh|team|face)_/', $c) => 'requests',
            default => null,
        };
    }

    /** @return array<int, string> */
    public static function mutedFor(object $user): array
    {
        $raw = $user->push_muted_groups ?? null;
        $list = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return array_values(array_intersect(array_keys(self::GROUPS), $list));
    }

    public static function isMuted(object $user, string $category): bool
    {
        $group = self::of($category);

        return $group !== null && in_array($group, self::mutedFor($user), true);
    }
}
