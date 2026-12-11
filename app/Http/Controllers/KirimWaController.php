<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Support\PesanWa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class KirimWaController extends Controller
{
    public function __invoke(Request $request, Permohonan $permohonan)
    {
        $user = $request->user();
        abort_unless($user?->is_active, 403);
        Gate::authorize('kirimWa', $permohonan);

        $nomor = preg_replace('/\D/', '', (string) $permohonan->nomor_wa);
        abort_unless($nomor !== '', 404);

        $pesan = PesanWa::selesai($permohonan);

        DB::transaction(function () use ($permohonan, $user) {
            $p = Permohonan::whereKey($permohonan->id)->lockForUpdate()->firstOrFail();
            $ulang = $p->notif_wa_at !== null;

            $p->forceFill(['notif_wa_at' => now()])->save();
            $p->riwayat()->create([
                'user_id' => $user->id,
                'aktor' => $user->name,
                'status' => $p->status,
                'catatan' => $ulang ? 'Pemohon diberi tahu via WhatsApp (ulang)' : 'Pemohon diberi tahu via WhatsApp',
            ]);
        });

        return redirect()->away('https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
