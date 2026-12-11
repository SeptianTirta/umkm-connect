<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessApproved
{
    /**
     * Ensure the authenticated UMKM or creative partner owns an approved business.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role, ['umkm_owner', 'creative_partner'], true)) {
            abort(403, 'Akses khusus pemilik UMKM atau mitra kreatif.');
        }

        $business = $user->currentBusiness();

        if (! $business) {
            return redirect()
                ->route('dashboard.business.edit')
                ->with('warning', 'Silakan lengkapi profil usaha Anda terlebih dahulu sebelum mengakses fitur operasional.');
        }

        if ($business->verification_status !== 'approved') {
            return redirect()
                ->route('dashboard.business.edit')
                ->with('warning', 'Profil usaha Anda saat ini berstatus "' . $business->verification_status . '" dan belum disetujui Admin.');
        }

        return $next($request);
    }
}
