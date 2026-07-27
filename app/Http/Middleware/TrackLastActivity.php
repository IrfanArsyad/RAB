<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class TrackLastActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        // Model user bisa saja ter-hydrate sebagian (mis. dibuat factory lalu
        // dipakai actingAs, atau di-select sebagian kolom). Model::shouldBeStrict()
        // melempar MissingAttributeException untuk atribut yang tidak ada di
        // attribute bag, jadi periksa dulu ketimbang membaca membabi buta.
        if (! array_key_exists('last_login_at', $user->getAttributes())) {
            return $next($request);
        }

        if ($user->last_login_at === null) {
            $user->forceFill(['last_login_at' => Carbon::now()])->saveQuietly();
        }

        return $next($request);
    }
}
