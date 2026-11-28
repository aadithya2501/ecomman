<?php

namespace App\Http\Controllers\Catalogue;

use App\Actions\Catalogue\ImportItems;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ItemImportController extends Controller
{
    private const SHOWN_ERRORS = 50;

    public function create(): View
    {
        return view('catalogue.items.import');
    }

    public function store(Request $request, ImportItems $import): JsonResponse|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        // A full 5,000-row file runs every row through the item rules (about 13 s
        // on a laptop); give it room beyond PHP's usual 30 s limit.
        set_time_limit(120);

        $result = $import->handle($request->file('file')->getRealPath(), $request->user());

        if ($result->failed()) {
            $messages = collect($result->errors)
                ->map(fn (string $message, int $row) => $row === 0 ? $message : __('Row :row: :message', ['row' => $row, 'message' => $message]))
                ->values();

            if ($request->expectsJson()) {
                throw ValidationException::withMessages(['file' => $messages->take(self::SHOWN_ERRORS)->all()]);
            }

            return back()
                ->withErrors(['file' => $messages->take(self::SHOWN_ERRORS)->all()])
                ->with('import_error_count', $messages->count());
        }

        return FormResponse::done($request, __(':count items imported.', ['count' => $result->created]), route('items.index'));
    }

    public function template(): Response
    {
        $csv = implode(',', ImportItems::COLUMNS)."\n"
            ."PVC Elbow 1 inch,,,Fittings,pcs,3917,18,60,45,40,30,100,20\n"
            ."Gel pen blue,,8901234567890,Pens,pcs,9608,18,10,10,,6,500,50\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="kada-items-template.csv"',
        ]);
    }
}
