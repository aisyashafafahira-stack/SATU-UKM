<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePengurus
{
    /**
     * Pengurus = mahasiswa dengan keanggotaan aktif dan jabatan pengurus di minimal satu UKM.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isPengurus()) {
            abort(403, 'Halaman ini khusus pengurus UKM.');
        }

        return $next($request);
    }
}
