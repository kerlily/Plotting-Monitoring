<?php

namespace App\Http\Controllers;

use App\Models\Lampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class LampiranController extends Controller
{
    private const INLINE = ['application/pdf', 'image/jpeg', 'image/png'];

    public function __invoke(Request $request, Lampiran $lampiran)
    {
        abort_unless($request->user()?->is_active, 403);
        Gate::authorize('view', $lampiran->permohonan);   // aturan yang sama dengan halaman permohonan

        $disk = Storage::disk($lampiran->disk);
        abort_unless($disk->exists($lampiran->path), 404);

        $headers = [
            'Content-Type' => $lampiran->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ];

        return in_array($lampiran->mime, self::INLINE, true)
            ? $disk->response($lampiran->path, $lampiran->nama_asli, $headers, 'inline')
            : $disk->download($lampiran->path, $lampiran->nama_asli, $headers);
    }
}
