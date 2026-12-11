<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() || $actor->isKasi();
    }

    public function view(User $actor, User $target): bool
    {
        return $this->bolehKelola($actor, $target);
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin() || ($actor->isKasi() && $actor->wilayah_id !== null);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->bolehKelola($actor, $target);
    }

    // Kasi cukup menonaktifkan; hapus permanen hanya oleh admin
    public function delete(User $actor, User $target): bool
    {
        return $actor->isAdmin() && ! $actor->is($target);
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    private function bolehKelola(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->isKasi()
            && $actor->wilayah_id !== null
            && $target->wilayah_id === $actor->wilayah_id
            && in_array($target->role, ['KOORDINATOR', 'PETUGAS'], true);
    }
}
