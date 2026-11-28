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
            'theme' => ['required_without:palette', Rule::in(['light', 'dark', 'system'])],
            'palette' => ['required_without:theme', Rule::in(array_keys(config('palettes')))],
        ]);

        $request->user()->update($data);

        return response()->noContent();
    }
}
