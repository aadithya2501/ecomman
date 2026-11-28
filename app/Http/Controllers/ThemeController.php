<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class ThemeController extends Controller
{
    public function update(Request $request): Response
    {
        $data = $request->validate([
            'theme' => ['required', Rule::in(['light', 'dark', 'system'])],
        ]);

        $request->user()->update(['theme' => $data['theme']]);

        return response()->noContent();
    }
}
