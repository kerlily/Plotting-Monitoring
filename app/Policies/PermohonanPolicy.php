<?php

namespace App\Policies;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Models\User;

class PermohonanPolicy
{
    public function viewAny(User $u): bool
    {
        return in_array($u->role, ['ADMIN', 'KASI', 'KOORDINATOR', 'PETUGAS'], true);
    }

    public function view(User $u, Permohonan $p): bool
    {
        return match (true) {
            $u->isAdmin() => true,
            $u->isKasi(), $u->isKoordinator() => $this->wilayahSama($u, $p),
            $u->isPetugas() => $p->petugas_id === $u->id,
            default => false,
        };
    }

    // Permohonan hanya dibuat lewat form publik; tidak ada edit/hapus langsung
    public function create(User $u): bool { return false; }
    public function update(User $u, Permohonan $p): bool { return false; }
    public function delete(User $u, Permohonan $p): bool { return false; }
    public function deleteAny(User $u): bool { return false; }

    /** Koordinator wilayah permohonan boleh menugaskan / mengganti petugas (petugas dari wilayah mana pun). */
    public function tugaskan(User $u, Permohonan $p): bool
    {
        return $u->isKoordinator() && $this->wilayahSama($u, $p) && $p->status !== S::Selesai;
    }

    public function mulai(User $u, Permohonan $p): bool
    {
        return $u->isPetugas() && $p->petugas_id === $u->id
            && in_array($p->status, [S::Ditugaskan, S::Revisi], true);
    }

    public function serahkan(User $u, Permohonan $p): bool
    {
        return $u->isPetugas() && $p->petugas_id === $u->id && $p->status === S::Dikerjakan;
    }

    /** Petugas menolak berkas langsung (Tidak Dapat Diproses), tanpa menunggu koordinator. */
    public function tolak(User $u, Permohonan $p): bool
    {
        return $u->isPetugas() && $p->petugas_id === $u->id && $p->status === S::Dikerjakan;
    }

    /** Minta revisi atau ACC. */
    public function periksa(User $u, Permohonan $p): bool
    {
        return $u->isKoordinator() && $this->wilayahSama($u, $p) && $p->status === S::Diperiksa;
    }

    public function kabari(User $u, Permohonan $p): bool
    {
        return $u->isLoket() && $p->status === S::Selesai;
    }

    private function wilayahSama(User $u, Permohonan $p): bool
    {
        return $u->wilayah_id !== null && $u->wilayah_id === $p->wilayah_id;
    }

}
