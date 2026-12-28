<?php

namespace App\Http\Controllers;

use App\Models\CatatanTugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileCatatanTugasController extends Controller
{
    public function __invoke(Request $request, CatatanTugas $catatan)
    {
        abort_unless($catatan->surat->terlibat($request->user()), 403);
        abort_unless($catatan->file_path && Storage::disk('local')->exists($catatan->file_path), 404);

        // selalu diunduh, tidak pernah dibuka sebagai halaman
        return Storage::disk('local')->download($catatan->file_path, $catatan->file_nama, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
