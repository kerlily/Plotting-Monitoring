<?php

namespace App\Http\Controllers;

use App\Enums\StatusPermohonan as S;
use App\Models\Permohonan;
use App\Support\BeritaAcara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PratinjauBeritaAcaraController extends Controller
{
    public function __invoke(Request $request, Permohonan $permohonan, BeritaAcara $ba)
    {
        $user = $request->user();
        abort_unless($user?->is_active, 403);
        Gate::authorize('view', $permohonan);
        abort_unless(
            $permohonan->status === S::Diperiksa
                && (config('plotting.hasil_validasi')[$permohonan->hasil_validasi] ?? false),
            404
        );

        $pdf = $ba->render($permohonan, $user->isKoordinator() ? $user : null, draf: true);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="draf-berita-acara.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
