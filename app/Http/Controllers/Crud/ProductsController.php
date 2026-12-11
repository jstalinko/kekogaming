<?php

namespace App\Http\Controllers\Crud;

use App\Http\Controllers\Controller;
use App\Models\Products;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductsController extends Controller
{
   

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $serviceId = (int) $request->service_id;
        $providerId = (int) $request->provider_id;
        $providerItem = trim((string) $request->provider_item);
        $price = $this->parsePriceInt((string) $request->price);
        $costPrice = $request->filled('cost_price') ? $this->parsePriceInt((string) $request->cost_price) : null;
        $resellerPrice = $request->filled('reseller_price') ? $this->parsePriceInt((string) $request->reseller_price) : null;

        $existing = Products::where('service_id', $serviceId)
            ->where('provider_id', $providerId)
            ->where('provider_item', $providerItem)
            ->first();

        if ($existing) {
            $priceUpdated = $this->syncExistingProductPrices($existing, $price, $costPrice, $resellerPrice);

            if ($priceUpdated) {
                return redirect('/adminpanel/products/add')->with('success', 'Product already exists. Price updated successfully.');
            }

            return redirect('/adminpanel/products/add')->with('success', 'Product already exists with the same price. No changes made.');
        }

        $product = new Products;
        $product->name = $request->name;
        $product->item = $request->item;
        $product->service_id = $serviceId;
        $product->provider_id = $providerId;
        $product->provider_item = $providerItem;
        $product->price = $price;
        $product->cost_price = $costPrice;
        $product->reseller_price = $resellerPrice;
        $product->save();

        return redirect('/adminpanel/products/add')->with('success','Product created successfully.');
    }

    public function storeBulk(Request $request)
    {
        $service_id = (int) $request->service_id;
        $provider_id = (int) $request->provider_id;
        $onlyAvailable = $request->boolean('only_available');
        $itemsToInsert = [];

        if ($request->hasFile('import_file')) {
            $file = $request->file('import_file');
            if (!$file || !$file->isValid()) {
                return redirect('/adminpanel/products/bulk')->with('error', 'File upload gagal diproses.');
            }

            if ((int) $file->getSize() > 5 * 1024 * 1024) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Ukuran file maksimal 5MB.');
            }

            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Format file harus .xlsx atau .csv.');
            }

            try {
                $rawRows = $this->readUploadedSpreadsheet($file->getRealPath(), $ext);
                $itemsToInsert = $this->mapBulkRows($rawRows, $onlyAvailable);
            } catch (\Throwable $e) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Gagal membaca file: ' . $e->getMessage());
            }

            if (count($itemsToInsert) === 0) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Tidak ada baris produk valid yang dapat diimport.');
            }
        } else {
            $bulkRaw = trim((string) $request->bulk);
            if ($bulkRaw === '') {
                return redirect('/adminpanel/products/bulk')->with('error', 'Upload file Excel/CSV atau isi data bulk terlebih dahulu.');
            }

            $bulk = explode("\n", str_replace("\r", "", $bulkRaw));
            $bulk = array_values(array_filter($bulk, 'trim'));

            if (count($bulk) > 60) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Max 60 products at once.');
            }

            $rawRows = array_map(static function ($line) {
                return str_getcsv($line);
            }, $bulk);

            $itemsToInsert = $this->mapBulkRows($rawRows, false);
            if (count($itemsToInsert) === 0) {
                return redirect('/adminpanel/products/bulk')->with('error', 'Format data bulk tidak valid.');
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($itemsToInsert, $service_id, $provider_id, &$created, &$updated, &$skipped) {
            $existingProducts = Products::where('service_id', $service_id)
                ->where('provider_id', $provider_id)
                ->get()
                ->keyBy(static function (Products $product) {
                    return trim((string) $product->provider_item);
                });

            foreach ($itemsToInsert as $row) {
                $providerItem = trim((string) $row['provider_item']);
                $existing = $existingProducts->get($providerItem);

                if ($existing) {
                    $priceUpdated = $this->syncExistingProductPrices(
                        $existing,
                        (int) $row['price'],
                        $row['cost_price'],
                        $row['reseller_price']
                    );

                    if ($priceUpdated) {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                $product = new Products;
                $product->service_id = $service_id;
                $product->provider_id = $provider_id;
                $product->provider_item = $providerItem;
                $product->name = $row['name'];
                $product->item = $row['item'];
                $product->price = $row['price'];
                $product->cost_price = $row['cost_price'];
                $product->reseller_price = $row['reseller_price'];
                $product->save();

                $existingProducts->put($providerItem, $product);
                $created++;
            }
        });

        if ($updated === 0 && $skipped === 0) {
            return redirect('/adminpanel/products')->with('success', $created . ' Product created successfully.');
        }

        $parts = [];
        if ($created > 0) {
            $parts[] = $created . ' created';
        }
        if ($updated > 0) {
            $parts[] = $updated . ' price updated';
        }
        if ($skipped > 0) {
            $parts[] = $skipped . ' skipped (already exists)';
        }

        return redirect('/adminpanel/products')->with('success', 'Bulk import completed: ' . implode(', ', $parts) . '.');
    }

    /**
     * Update only changed price fields on an existing product.
     */
    private function syncExistingProductPrices(Products $product, int $price, ?int $costPrice, ?int $resellerPrice): bool
    {
        $changed = false;

        if ((int) $product->price !== $price) {
            $product->price = $price;
            $changed = true;
        }

        if ($costPrice !== null && ($product->cost_price === null || (int) $product->cost_price !== $costPrice)) {
            $product->cost_price = $costPrice;
            $changed = true;
        }

        if ($resellerPrice !== null && ($product->reseller_price === null || (int) $product->reseller_price !== $resellerPrice)) {
            $product->reseller_price = $resellerPrice;
            $changed = true;
        }

        if ($changed) {
            $product->save();
        }

        return $changed;
    }

    /**
     * Read rows from an uploaded .xlsx or .csv/.txt file.
     *
     * @param  string  $path
     * @param  string  $ext
     * @return array<int, array<int, string>>
     */
    private function readUploadedSpreadsheet(string $path, string $ext): array
    {
        if ($ext === 'xlsx') {
            return $this->readXlsxRows($path);
        }

        $rows = [];
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuka file CSV.');
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            return [];
        }

        // Strip UTF-8 BOM and pick delimiter
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = (strpos($firstLine, ';') !== false && strpos($firstLine, ',') === false) ? ';' : ',';
        $rows[] = str_getcsv($firstLine, $delimiter);

        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $data;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Parse the first worksheet of an .xlsx file using ZipArchive + SimpleXML.
     *
     * @param  string  $path
     * @return array<int, array<int, string>>
     */
    private function readXlsxRows(string $path): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = @simplexml_load_string($sharedXmlStr);
            if ($sharedXml !== false) {
                foreach ($sharedXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) $run->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetPath = $this->resolveFirstWorksheetPath($zip);
        $sheetXmlStr = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXmlStr === false) {
            throw new \RuntimeException('Worksheet pada file Excel tidak ditemukan.');
        }

        $sheetXml = @simplexml_load_string($sheetXmlStr);
        if ($sheetXml === false || !isset($sheetXml->sheetData)) {
            throw new \RuntimeException('Format XML worksheet Excel tidak valid.');
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $rowCells = [];
            $maxCol = -1;
            $fallbackCol = 0;

            foreach ($rowNode->c as $cellNode) {
                $ref = (string) ($cellNode['r'] ?? '');
                if ($ref !== '' && preg_match('/^([A-Za-z]+)/', $ref, $m)) {
                    $colIdx = $this->columnLettersToIndex(strtoupper($m[1]));
                } else {
                    $colIdx = $fallbackCol;
                }
                $fallbackCol = $colIdx + 1;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) ($cellNode['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $idx = (int) ($cellNode->v ?? -1);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cellNode->is->t)) {
                        $value = (string) $cellNode->is->t;
                    } elseif (isset($cellNode->is->r)) {
                        foreach ($cellNode->is->r as $run) {
                            $value .= (string) $run->t;
                        }
                    }
                } elseif ($type === 'b') {
                    $value = ((string) ($cellNode->v ?? '0')) === '1' ? '1' : '0';
                } else {
                    $value = (string) ($cellNode->v ?? '');
                }

                $rowCells[$colIdx] = $value;
            }

            if ($maxCol >= 0) {
                $denseRow = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $denseRow[] = $rowCells[$i] ?? '';
                }
                $rows[] = $denseRow;
            }
        }

        return $rows;
    }

    /**
     * Resolve the first worksheet path inside an .xlsx archive.
     */
    private function resolveFirstWorksheetPath(\ZipArchive $zip): string
    {
        $workbookStr = $zip->getFromName('xl/workbook.xml');
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookStr !== false && $relsStr !== false) {
            $workbook = @simplexml_load_string($workbookStr);
            $rels = @simplexml_load_string($relsStr);

            if ($workbook !== false && $rels !== false && isset($workbook->sheets->sheet[0])) {
                $rAttrs = $workbook->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string) ($rAttrs['id'] ?? '');
                if ($rId !== '') {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) $rel['Id'] === $rId) {
                            $target = ltrim((string) $rel['Target'], '/');
                            if (strpos($target, 'xl/') !== 0) {
                                $target = 'xl/' . $target;
                            }
                            if ($zip->locateName($target) !== false) {
                                return $target;
                            }
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * Convert Excel column letters (e.g. A, B, AA) to zero-based column index.
     */
    private function columnLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    /**
     * Map raw spreadsheet/CSV rows into product insert payloads.
     *
     * @param  array<int, array<int, mixed>>  $rawRows
     * @param  bool  $onlyAvailable
     * @return array<int, array{provider_item: string, name: string, item: string, price: int}>
     */
    private function mapBulkRows(array $rawRows, bool $onlyAvailable): array
    {
        if (count($rawRows) === 0) {
            return [];
        }

        $firstRow = array_map(static function ($cell) {
            return strtolower(trim((string) $cell));
        }, $rawRows[0]);

        $hasHeader = in_array('product_code', $firstRow, true)
            || in_array('provider_item', $firstRow, true)
            || in_array('product_item', $firstRow, true)
            || in_array('price', $firstRow, true);

        $codeIdx = 0;
        $nameIdx = 1;
        $itemIdx = 2;
        $costPriceIdx = null;
        $priceIdx = 3;
        $resellerPriceIdx = null;
        $statusIdx = null;
        $startIndex = 0;

        if ($hasHeader) {
            $startIndex = 1;
            $codeIdx = $this->findHeaderIndex($firstRow, ['product_code', 'provider_item', 'code'], 0);
            $nameIdx = $this->findHeaderIndex($firstRow, ['product_name', 'name', 'brand', 'game'], 1);
            $itemIdx = $this->findHeaderIndex($firstRow, ['product_item', 'item'], 2);
            $costPriceIdx = $this->findHeaderIndex($firstRow, ['cost_price', 'cost'], null);
            $priceIdx = $this->findHeaderIndex($firstRow, ['price', 'sell_price'], 3);
            $resellerPriceIdx = $this->findHeaderIndex($firstRow, ['reseller_price', 'reseller'], null);
            $statusIdx = $this->findHeaderIndex($firstRow, ['status'], null);
        } elseif (count($firstRow) >= 7) {
            // 7-column export layout without header: code, name, item, cost_price, price, reseller_price, status
            $costPriceIdx = 3;
            $priceIdx = 4;
            $resellerPriceIdx = 5;
            $statusIdx = 6;
        } elseif (count($firstRow) === 6) {
            // 6-column layout without header: code, name, item, cost_price, price, reseller_price
            $costPriceIdx = 3;
            $priceIdx = 4;
            $resellerPriceIdx = 5;
        }

        $mapped = [];
        $total = count($rawRows);
        for ($i = $startIndex; $i < $total; $i++) {
            $row = $rawRows[$i];
            if (!is_array($row)) {
                continue;
            }

            $providerItem = trim((string) ($row[$codeIdx] ?? ''));
            $name = trim((string) ($row[$nameIdx] ?? ''));
            $item = trim((string) ($row[$itemIdx] ?? ''));
            $rawCostPrice = $costPriceIdx !== null ? trim((string) ($row[$costPriceIdx] ?? '')) : '';
            $rawPrice = trim((string) ($row[$priceIdx] ?? ''));
            $rawResellerPrice = $resellerPriceIdx !== null ? trim((string) ($row[$resellerPriceIdx] ?? '')) : '';
            $status = $statusIdx !== null ? strtolower(trim((string) ($row[$statusIdx] ?? ''))) : '';

            if ($providerItem === '' && $name === '' && $item === '') {
                continue;
            }

            if ($onlyAvailable && $status !== '' && $status !== 'available') {
                continue;
            }

            if ($providerItem === '' || $item === '' || $rawPrice === '') {
                continue;
            }

            $mapped[] = [
                'provider_item' => $providerItem,
                'name' => $name !== '' ? $name : $item,
                'item' => $item,
                'cost_price' => $rawCostPrice !== '' ? $this->parsePriceInt($rawCostPrice) : null,
                'price' => $this->parsePriceInt($rawPrice),
                'reseller_price' => $rawResellerPrice !== '' ? $this->parsePriceInt($rawResellerPrice) : null,
            ];
        }

        return $mapped;
    }

    /**
     * Parse an integer price value from numeric or formatted currency strings.
     */
    private function parsePriceInt(string $raw): int
    {
        if (is_numeric($raw)) {
            return (int) round((float) $raw);
        }

        return (int) preg_replace('/[^0-9]/', '', $raw);
    }

    /**
     * Find the first matching column index from a list of candidate header names.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $candidates
     * @param  int|null  $default
     * @return int|null
     */
    private function findHeaderIndex(array $headers, array $candidates, ?int $default): ?int
    {
        foreach ($candidates as $candidate) {
            $pos = array_search($candidate, $headers, true);
            if ($pos !== false) {
                return (int) $pos;
            }
        }
        return $default;
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $product = Products::find($id);
        $product->name = $request->name;
        $product->item = $request->item;
        $product->service_id = $request->service_id;
        $product->provider_id = $request->provider_id;
        $product->provider_item = $request->provider_item;
        $product->price = $this->parsePriceInt((string) $request->price);
        $product->cost_price = $request->filled('cost_price') ? $this->parsePriceInt((string) $request->cost_price) : null;
        $product->reseller_price = $request->filled('reseller_price') ? $this->parsePriceInt((string) $request->reseller_price) : null;
        $product->save();

        return redirect('/adminpanel/products')->with('success','Product updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        Products::find($id)->delete();
        return redirect('/adminpanel/products')->with('success','Product deleted successfully.');
    }

    public function destroyCat(Request $request)
    {
        $cat_id = $request->service_id;
        Products::where('service_id' , $cat_id)->delete();

        return redirect('/adminpanel/products')->with('success' , 'All products deleted successfully.');
    }

    public function destroyBulk(Request $request)
    {
        $validated = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'integer',
            'service_id' => 'nullable|integer',
        ], [
            'product_ids.required' => 'Pilih minimal satu produk terlebih dahulu.',
            'product_ids.min' => 'Pilih minimal satu produk terlebih dahulu.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['product_ids'])));
        $redirectUrl = '/adminpanel/products';
        if (!empty($validated['service_id'])) {
            $redirectUrl .= '?service_id=' . (int) $validated['service_id'];
        }

        $deletedCount = Products::whereIn('id', $ids)->delete();
        if ($deletedCount === 0) {
            return redirect($redirectUrl)->with('error', 'Produk yang dipilih tidak ditemukan.');
        }

        return redirect($redirectUrl)->with('success', $deletedCount . ' produk berhasil dihapus.');
    }

    /**
     * Export fetched VIPayment API products to CSV or Excel (.xlsx).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function exportApiProducts(Request $request)
    {
        $format = strtolower((string) $request->input('format', 'csv'));
        if ($format === 'excel') {
            $format = 'xlsx';
        }
        if (!in_array($format, ['csv', 'xlsx'], true)) {
            return response()->json(['message' => 'Format export tidak valid.'], 422);
        }

        $rawRows = $request->input('rows');
        if (is_string($rawRows)) {
            $rows = json_decode($rawRows, true);
        } elseif (is_array($rawRows)) {
            $rows = $rawRows;
        } else {
            $rows = [];
        }

        if (!is_array($rows) || count($rows) === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak ada data produk untuk diexport.'], 422);
            }
            return redirect()->back()->with('error', 'Tidak ada data produk untuk diexport.');
        }

        $normalizedRows = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $status = trim((string) ($row['status'] ?? ''));
            if (strtolower($status) !== 'available') {
                continue;
            }
            $normalizedRows[] = [
                'product_code' => (string) ($row['product_code'] ?? ''),
                'product_name' => (string) ($row['product_name'] ?? ''),
                'product_item' => (string) ($row['product_item'] ?? ''),
                'cost_price' => (int) round((float) ($row['cost_price'] ?? 0)),
                'price' => (int) round((float) ($row['price'] ?? 0)),
                'reseller_price' => (int) round((float) ($row['reseller_price'] ?? 0)),
                'status' => $status,
            ];
        }

        if (count($normalizedRows) === 0) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tidak ada data produk berstatus available untuk diexport.'], 422);
            }
            return redirect()->back()->with('error', 'Tidak ada data produk berstatus available untuk diexport.');
        }

        $categorySlug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', (string) $request->input('category', 'all'));
        $categorySlug = trim((string) $categorySlug, '-') ?: 'all';

        $filterSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtolower((string) $request->input('filter', '')));
        $filterSlug = trim((string) $filterSlug, '-');
        if (strlen($filterSlug) > 60) {
            $filterSlug = rtrim(substr($filterSlug, 0, 60), '-');
        }

        $baseFilename = 'vipayment-products-' . $categorySlug
            . ($filterSlug !== '' ? '-' . $filterSlug : '')
            . '-' . date('Ymd-His');

        if ($format === 'csv') {
            return $this->streamCsvExport($normalizedRows, $baseFilename . '.csv');
        }

        return $this->downloadXlsxExport($normalizedRows, $baseFilename . '.xlsx');
    }

    /**
     * Stream normalized product rows as a UTF-8 CSV download.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  string  $filename
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    private function streamCsvExport(array $rows, string $filename)
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['product_code', 'product_name', 'product_item', 'cost_price', 'price', 'reseller_price', 'status'];

        return response()->streamDownload(function () use ($rows, $columns) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel recognizes encoding automatically
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);
            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['product_code'],
                    $row['product_name'],
                    $row['product_item'],
                    $row['cost_price'],
                    $row['price'],
                    $row['reseller_price'],
                    $row['status'],
                ]);
            }
            fclose($handle);
        }, $filename, $headers);
    }

    /**
     * Build and download an Office Open XML (.xlsx) workbook from normalized product rows.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  string  $filename
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    private function downloadXlsxExport(array $rows, string $filename)
    {
        $columns = ['product_code', 'product_name', 'product_item', 'cost_price', 'price', 'reseller_price', 'status'];
        $tmpBase = tempnam(sys_get_temp_dir(), 'vip_xlsx_');
        $xlsxPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $zip = new \ZipArchive();
        if ($zip->open($xlsxPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuat file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Products" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="2">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '</styleSheet>');

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>'
            . '<col min="1" max="1" width="18" customWidth="1"/>'
            . '<col min="2" max="2" width="24" customWidth="1"/>'
            . '<col min="3" max="3" width="36" customWidth="1"/>'
            . '<col min="4" max="6" width="16" customWidth="1"/>'
            . '<col min="7" max="7" width="14" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>';

        $colLetters = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        $sheetXml .= '<row r="1">';
        foreach ($columns as $idx => $header) {
            $cellRef = $colLetters[$idx] . '1';
            $escaped = $this->escapeXml($header);
            $sheetXml .= '<c r="' . $cellRef . '" t="inlineStr" s="1"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        $sheetXml .= '</row>';

        $rowNum = 2;
        foreach ($rows as $row) {
            $sheetXml .= '<row r="' . $rowNum . '">';
            $values = [
                ['type' => 'str', 'val' => $row['product_code']],
                ['type' => 'str', 'val' => $row['product_name']],
                ['type' => 'str', 'val' => $row['product_item']],
                ['type' => 'num', 'val' => $row['cost_price']],
                ['type' => 'num', 'val' => $row['price']],
                ['type' => 'num', 'val' => $row['reseller_price']],
                ['type' => 'str', 'val' => $row['status']],
            ];
            foreach ($values as $idx => $cell) {
                $cellRef = $colLetters[$idx] . $rowNum;
                if ($cell['type'] === 'num') {
                    $sheetXml .= '<c r="' . $cellRef . '"><v>' . (int) $cell['val'] . '</v></c>';
                } else {
                    $escaped = $this->escapeXml((string) $cell['val']);
                    $sheetXml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
                }
            }
            $sheetXml .= '</row>';
            $rowNum++;
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Strip invalid XML 1.0 characters and escape entities.
     */
    private function escapeXml(string $value): string
    {
        $clean = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $value);
        return htmlspecialchars((string) $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
