<?php

namespace App\Http\Middleware;

use App\Models\Business;
use App\Models\User;
use App\Support\Tenancy\CurrentBusiness;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the shop for this request from the session, falling back to
 * another shop the user may use. A user with no usable shop is logged out.
 */
final class SetCurrentBusiness
{
    public function __construct(private CurrentBusiness $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $business = $this->resolve($request, $user);

        if ($business === null) {
            if ($user->is_super_admin) {
                return redirect()->route('platform.businesses.index');
            }

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', __('Your access to this shop has been turned off.'));
        }

        if ($this->isForAnotherShop($request, $business)) {
            $message = $request->isMethodSafe()
                ? __('You switched shops in another tab. Reload this page to see the current shop.')
                : __('You switched shops in another tab. This page was for a different shop, so nothing was saved. Please reload and try again.');

            return $request->expectsJson() || $request->isMethodSafe()
                ? response()->json(['message' => $message], 409)
                : redirect()->back()->with('error', $message);
        }

        $request->session()->put('business_id', $business->id);
        $this->current->set($business);

        return $next($request);
    }

    /**
     * Pages carry the shop they were rendered for (a `_business` form field or
     * an `X-Business-Id` header). A write that names a different shop came
     * from a stale tab and must not run against the session's shop.
     */
    private function isForAnotherShop(Request $request, Business $business): bool
    {
        // Loads (tables, pop-ups) carry the header; saves carry the header or the form field.
        $claimed = $request->isMethodSafe()
            ? $request->header('X-Business-Id')
            : ($request->header('X-Business-Id') ?? $request->input('_business'));

        return $claimed !== null && (string) $claimed !== (string) $business->id;
    }

    private function resolve(Request $request, User $user): ?Business
    {
        $id = $request->session()->get('business_id');
        $business = $id ? Business::find($id) : null;

        if ($business && $user->canAccessBusiness($business)) {
            return $business;
        }

        return $user->activeBusinesses()->orderBy('businesses.id')->first();
    }
}
