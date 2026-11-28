@extends(\App\Support\Ui\Layout::forRequest())

@section('title', __('Import items'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <a data-page-only href="{{ route('items.index') }}" class="inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:hover:text-white"><x-heroicon-m-arrow-left class="size-4" />{{ __('Items') }}</a>
        <h2 data-page-only class="mt-3 text-xl font-semibold tracking-tight">{{ __('Import items') }}</h2>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('Add many items at once from a spreadsheet. In Excel or Google Sheets, use File → Save as / Download → CSV.') }}</p>

        <x-card class="mt-6 p-6 [#app-modal_&]:mt-0 [#app-modal_&]:p-0 [#app-modal_&]:shadow-none [#app-modal_&]:ring-0">
            @if ($errors->has('file'))
                <div class="mb-5 rounded-xl bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-600/10 dark:bg-red-500/10 dark:text-red-200">
                    <p class="font-medium">{{ __('Nothing was imported. Fix these and upload again:') }}</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($errors->get('file') as $message)<li>{{ $message }}</li>@endforeach
                    </ul>
                    @if (session('import_error_count', 0) > count($errors->get('file')))
                        <p class="mt-2">{{ __('…and :count more.', ['count' => session('import_error_count') - count($errors->get('file'))]) }}</p>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('items.import.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf @businessField
                <div>
                    <label for="file" class="block text-sm font-medium">{{ __('CSV file') }}</label>
                    <input id="file" name="file" type="file" accept=".csv,text/csv" required
                           class="mt-1.5 block w-full text-sm file:mr-3 file:rounded-xl file:border-0 file:bg-accent/10 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-accent hover:file:bg-accent/15">
                    <p class="mt-1.5 text-xs text-zinc-500">{{ __('Up to 5,000 rows and 2 MB.') }}</p>
                </div>
                <div class="flex flex-wrap justify-between gap-3">
                    <x-button :href="route('items.import.template')" variant="secondary"><x-heroicon-m-arrow-down-tray class="size-4" />{{ __('Download template') }}</x-button>
                    <x-button><x-heroicon-m-arrow-up-tray class="size-4" />{{ __('Import') }}</x-button>
                </div>
            </form>
        </x-card>

        <x-card class="mt-6 overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-zinc-100 text-xs font-medium uppercase tracking-wide text-zinc-500 dark:border-white/5"><tr><th class="px-5 py-3">{{ __('Column') }}</th><th class="px-5 py-3">{{ __('What to put in it') }}</th></tr></thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-white/5">
                    @foreach ([
                        'name' => __('Item name. Required.'),
                        'unit' => __('Short unit code set up in this shop, like pcs or m. Required.'),
                        'gst_rate' => __('GST percent, like 18 or 5. Required.'),
                        'sku' => __('Your item code. Left blank, one is made for you.'),
                        'barcode' => __('Optional.'),
                        'category' => __('Created if it does not exist yet.'),
                        'hsn_code' => __('4, 6 or 8 digits.'),
                        'mrp, sale_price, trade_price, cost_price' => __('Rupees, like 1250 or 1,250.50.'),
                        'opening_stock, reorder_level' => __('In the item\'s unit.'),
                    ] as $column => $help)
                        <tr><td class="whitespace-nowrap px-5 py-2.5 font-mono text-xs">{{ $column }}</td><td class="px-5 py-2.5 text-zinc-600 dark:text-zinc-400">{{ $help }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    </div>
@endsection
