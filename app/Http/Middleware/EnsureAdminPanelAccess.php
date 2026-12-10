<?php

namespace App\Http\Middleware;

use App\Enums\AdminRole;
use App\Filament\Resources\Content\BlogPostResource;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('web');

        if (! Auth::user()?->canAccessPanel(Filament::getPanel('admin'))) {
            abort_if($request->expectsJson(), 403);

            return redirect()->route('filament.admin.auth.login');
        }

        if ($request->routeIs('filament.admin.pages.dashboard') && Auth::user()->adminPanelRole() === AdminRole::Writer) {
            abort_if($request->expectsJson(), 403);

            return redirect(BlogPostResource::getUrl());
        }

        return $next($request);
    }
}
