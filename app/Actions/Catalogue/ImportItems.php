<?php

namespace App\Actions\Catalogue;

use App\Http\Requests\SaveItemRequest;
use App\Models\Category;
use App\Models\Unit;
use App\Models\User;
use App\Support\Tenancy\CurrentBusiness;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Creates items from a CSV file, all or nothing. Every row goes through the
 * same rules and SaveItem as the item form, inside one transaction that is
 * rolled back if any row fails.
 */
final class ImportItems
{
    public const MAX_ROWS = 5000;

    public const COLUMNS = ['name', 'sku', 'barcode', 'category', 'unit', 'hsn_code', 'gst_rate', 'mrp',
        'sale_price', 'trade_price', 'cost_price', 'opening_stock', 'reorder_level'];

    public const REQUIRED = ['name', 'unit', 'gst_rate'];

    public function __construct(private SaveItem $saveItem, private CurrentBusiness $current) {}

    public function handle(string $path, User $by): ImportResult
    {
        [$header, $rows, $errors] = $this->read($path);

        if ($fileError = $this->checkHeader($header) ?? (count($rows) > self::MAX_ROWS
            ? __('the file has more than :max rows', ['max' => number_format(self::MAX_ROWS)])
            : null)) {
            return new ImportResult(0, [0 => $fileError]);
        }

        $errors += $this->duplicatesInFile(array_diff_key($rows, $errors));
        $created = 0;

        try {
            DB::transaction(function () use ($rows, $by, &$errors, &$created) {
                $business = $this->current->require();
                $units = Unit::pluck('id', 'code');

                foreach ($rows as $rowNumber => $row) {
                    if (isset($errors[$rowNumber])) {
                        continue;
                    }
                    try {
                        $data = $this->toItemData($row, $units);
                        $validated = Validator::make($data, SaveItemRequest::rulesFor($business))->validate();
                        $this->saveItem->handle($validated, $by);
                        $created++;
                    } catch (ValidationException $e) {
                        $errors[$rowNumber] = $this->friendly($e, $row);
                    }
                }

                if ($errors !== []) {
                    throw new RuntimeException('rollback');
                }
            });
        } catch (RuntimeException $e) {
            if ($e->getMessage() !== 'rollback') {
                throw $e;
            }

            ksort($errors);

            return new ImportResult(0, $errors);
        }

        return new ImportResult($created, []);
    }

    /**
     * @return array{0: list<string>, 1: array<int, array<string, string>>, 2: array<int, string>}
     *         header (blank headings removed), rows keyed by spreadsheet row number, and row errors
     */
    private function read(string $path): array
    {
        $content = (string) file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            // Excel on Windows saves "CSV" in Windows-1252 unless told otherwise.
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $content = str_replace(["\r\n", "\r"], "\n", $content);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rawHeader = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($stream, escape: '') ?: []);
        $named = array_filter($rawHeader, fn ($h) => $h !== '');   // Excel often adds empty columns at the end
        $rows = [];
        $errors = [];
        $line = 1;

        while (($cells = fgetcsv($stream, escape: '')) !== false) {
            $line++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $extra = array_filter(array_diff_key($cells, $named), fn ($c) => trim((string) $c) !== '');
            if ($extra !== []) {
                $errors[$line] = count($cells) > count($rawHeader)
                    ? __('this row has more values than the header row. Put quotes around values with commas, like "1,250.50".')
                    : __('this row has a value in a column with no heading');
                $rows[$line] = [];

                continue;
            }

            $row = [];
            foreach ($named as $index => $column) {
                $row[$column] = trim((string) ($cells[$index] ?? ''));
            }
            $rows[$line] = $row;
        }

        fclose($stream);

        return [array_values($named), $rows, $errors];
    }

    private function checkHeader(array $header): ?string
    {
        $repeated = array_unique(array_diff_assoc($header, array_unique($header)));
        if ($repeated !== []) {
            return __('the header row repeats :columns', ['columns' => implode(', ', $repeated)]);
        }

        $missing = array_diff(self::REQUIRED, $header);
        if ($missing !== []) {
            return __('the header row must include :columns', ['columns' => implode(', ', $missing)]);
        }

        $unknown = array_diff($header, self::COLUMNS);
        if ($unknown !== []) {
            return __('the header row has columns this import does not know: :columns', ['columns' => implode(', ', $unknown)]);
        }

        return null;
    }

    /** @return array<int, string> */
    private function duplicatesInFile(array $rows): array
    {
        $errors = [];
        foreach (['sku' => 'SKU ":sku" appears more than once', 'barcode' => 'Barcode ":barcode" appears more than once'] as $column => $message) {
            $seen = [];
            foreach ($rows as $rowNumber => $row) {
                $value = strtolower($row[$column] ?? '');
                if ($value === '') {
                    continue;
                }
                if (isset($seen[$value])) {
                    $errors[$rowNumber] ??= __($message, [$column => $row[$column]]);
                }
                $seen[$value] = true;
            }
        }

        return $errors;
    }

    private function toItemData(array $row, $units): array
    {
        $unitCode = strtolower($row['unit'] ?? '');
        if (! isset($units[$unitCode])) {
            throw ValidationException::withMessages(['unit' => __('unit ":code" is not set up in this shop', ['code' => $row['unit'] ?? ''])]);
        }

        $categoryId = null;
        if (filled($row['category'] ?? null)) {
            if (Category::onlyTrashed()->where('name', $row['category'])->exists()) {
                throw ValidationException::withMessages(['category' => __('category ":name" was deleted. Restore it on the Categories page first.', ['name' => $row['category']])]);
            }
            $categoryId = Category::firstOrCreate(['name' => $row['category']])->id;
        }

        return [
            'name' => $row['name'] ?? '',
            'sku' => $row['sku'] ?? null,
            'barcode' => $row['barcode'] ?? null,
            'category_id' => $categoryId,
            'unit_id' => $units[$unitCode],
            'hsn_code' => $row['hsn_code'] ?? null,
            'gst_rate_bp' => $this->gstBasisPoints($row['gst_rate'] ?? ''),
            'mrp' => $row['mrp'] ?? null,
            'sale_price' => $row['sale_price'] ?? null,
            'trade_price' => $row['trade_price'] ?? null,
            'cost_price' => $row['cost_price'] ?? null,
            'opening_stock' => $row['opening_stock'] ?? null,
            'reorder_level' => $row['reorder_level'] ?? null,
        ];
    }

    /** "18" or "18%" → 1800; "0.25" → 25. Anything else is left for validation to reject. */
    private function gstBasisPoints(string $value): int|string
    {
        if (! preg_match('/^(\d{1,3})(?:\.(\d{1,2}))?%?$/', trim($value), $m)) {
            return $value;
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    private function friendly(ValidationException $e, array $row): string
    {
        $errors = $e->validator->errors();

        if ($errors->has('sku') && str_contains(strtolower($errors->first('sku')), 'taken')) {
            return __('SKU ":sku" already exists', ['sku' => $row['sku'] ?? '']);
        }
        if ($errors->has('barcode') && str_contains(strtolower($errors->first('barcode')), 'taken')) {
            return __('Barcode ":barcode" already exists', ['barcode' => $row['barcode'] ?? '']);
        }

        $field = array_key_first($errors->messages());
        if (in_array($field, ['unit', 'category'], true)) {
            return $errors->first($field);   // already names the unit or category
        }
        $column = ['gst_rate_bp' => 'gst_rate', 'unit_id' => 'unit', 'category_id' => 'category'][$field] ?? $field;

        return $column.': '.$errors->first($field);
    }
}
