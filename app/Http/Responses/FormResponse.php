<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * One answer for both kinds of form submit: a pop-up saving over AJAX gets
 * JSON, a normal page post (no JavaScript) gets a redirect with a flash.
 */
final class FormResponse
{
    public static function done(Request $request, string $message, string $redirectTo): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : redirect()->to($redirectTo)->with('status', $message);
    }

    /** The action was refused for a reason that isn't a field error. */
    public static function refused(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->with('error', $message);
    }
}
