<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Statistik pengguna yang dipakai bersama oleh Ringkasan Sistem
 * dan Kelola Pengguna. Selalu query langsung, tanpa cache.
 */
class UserStatsService
{
    /** @return array<string,int> contoh: ['admin' => 1, 'petugas' => 2, ...] */
    public function roleCounts(): array
    {
        $raw = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $counts = [];
        foreach (User::ROLES as $role) {
            $counts[$role] = (int) ($raw[$role] ?? 0);
        }

        return $counts;
    }

    public function totalUsers(): int
    {
        return User::count();
    }

    public function inactiveCount(): int
    {
        return User::where('is_active', false)->count();
    }

    public function recentUsers(int $limit = 5): Collection
    {
        return User::query()->latest()->latest('id')->limit($limit)->get();
    }
}