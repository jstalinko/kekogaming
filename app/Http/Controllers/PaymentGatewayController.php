<?php

namespace App\Http\Controllers;

use App\Models\PaymentGateway;
use Ibnuhalimm\LaravelTripay\Facades\Tripay;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentGatewayController extends Controller
{
    public function index(Request $request)
    {
        $selectedMode = (string) $request->query('mode', '');
        if (!in_array($selectedMode, [PaymentGateway::MODE_AUTOMATIC, PaymentGateway::MODE_MANUAL, PaymentGateway::MODE_BALANCE], true)) {
            $selectedMode = '';
        }

        $query = PaymentGateway::orderBy('sort_order', 'asc')
            ->orderBy('mode', 'asc')
            ->orderBy('id', 'asc');

        if ($selectedMode !== '') {
            $query->where('mode', $selectedMode);
        }

        $gateways = $query->get();

        $balanceGateway = PaymentGateway::where('code', PaymentGateway::BALANCE_CODE)->first();
        $stats = [
            'total' => PaymentGateway::count(),
            'active' => PaymentGateway::where('is_active', true)->count(),
            'automatic' => PaymentGateway::where('mode', PaymentGateway::MODE_AUTOMATIC)->count(),
            'automatic_active' => PaymentGateway::where('mode', PaymentGateway::MODE_AUTOMATIC)->where('is_active', true)->count(),
            'manual' => PaymentGateway::where('mode', PaymentGateway::MODE_MANUAL)->count(),
            'manual_active' => PaymentGateway::where('mode', PaymentGateway::MODE_MANUAL)->where('is_active', true)->count(),
            'balance_active' => (bool) ($balanceGateway?->is_active ?? false),
        ];

        return view('admin.payments', compact('gateways', 'stats', 'selectedMode'));
    }

    public function create()
    {
        return view('admin._form_payment', [
            'isEdit' => false,
            'gateway' => null,
        ]);
    }

    public function store(Request $request)
    {
        $rawCode = strtoupper(trim((string) $request->input('code', '')));
        $rawCode = preg_replace('/[^A-Z0-9_-]/', '_', $rawCode);
        $request->merge(['code' => $rawCode]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::notIn([strtoupper(PaymentGateway::BALANCE_CODE)]),
                Rule::unique('payment_gateways', 'code'),
            ],
            'name' => 'required|string|max:120',
            'group_name' => 'nullable|string|max:60',
            'fee_flat' => 'nullable|integer|min:0',
            'fee_percent' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|integer|min:0',
            'max_amount' => 'nullable|integer|min:0',
            'account_number' => 'nullable|string|max:150',
            'account_name' => 'nullable|string|max:150',
            'qr_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'icon_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
            'icon_url' => 'nullable|string|max:500',
            'instructions' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer',
        ]);

        $minAmount = (int) ($validated['min_amount'] ?? 0);
        $maxAmount = isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (int) $validated['max_amount'] : null;
        if ($maxAmount !== null && $maxAmount > 0 && $maxAmount < $minAmount) {
            return redirect()->back()->withInput()->with('error', 'Maksimal transaksi tidak boleh lebih kecil dari minimal transaksi.');
        }

        $accountNumber = trim((string) ($validated['account_number'] ?? ''));
        if ($accountNumber === '' && !$request->hasFile('qr_image')) {
            return redirect()->back()->withInput()->with('error', 'Untuk Manual Transfer, isi Nomor Rekening / E-Wallet atau upload gambar QRIS.');
        }

        $iconUrl = $this->sanitizeIconUrl((string) ($validated['icon_url'] ?? ''));
        if ($request->hasFile('icon_file')) {
            $iconUrl = $this->storePaymentImage($request->file('icon_file'), 'icon');
        }

        $qrImage = null;
        if ($request->hasFile('qr_image')) {
            $qrImage = $this->storePaymentImage($request->file('qr_image'), 'qris');
        }

        PaymentGateway::create([
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'mode' => PaymentGateway::MODE_MANUAL,
            'group_name' => trim((string) ($validated['group_name'] ?? '')) ?: 'Transfer Manual',
            'provider' => PaymentGateway::PROVIDER_MANUAL,
            'icon_url' => $iconUrl,
            'fee_flat' => (int) ($validated['fee_flat'] ?? 0),
            'fee_percent' => round((float) ($validated['fee_percent'] ?? 0), 2),
            'min_amount' => $minAmount,
            'max_amount' => $maxAmount > 0 ? $maxAmount : null,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
            'account_name' => trim((string) ($validated['account_name'] ?? '')) ?: null,
            'qr_image' => $qrImage,
            'instructions' => trim((string) ($validated['instructions'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($validated['sort_order'] ?? 10),
        ]);

        return redirect()->route('adminpanel.payments')->with('success', 'Metode pembayaran manual berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        return view('admin._form_payment', [
            'isEdit' => true,
            'gateway' => $gateway,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        $rules = [
            'name' => 'required|string|max:120',
            'group_name' => 'nullable|string|max:60',
            'fee_flat' => 'nullable|integer|min:0',
            'fee_percent' => 'nullable|numeric|min:0|max:100',
            'min_amount' => 'nullable|integer|min:0',
            'max_amount' => 'nullable|integer|min:0',
            'account_number' => 'nullable|string|max:150',
            'account_name' => 'nullable|string|max:150',
            'qr_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'icon_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:1024',
            'icon_url' => 'nullable|string|max:500',
            'instructions' => 'nullable|string|max:3000',
            'sort_order' => 'nullable|integer',
        ];

        if ($gateway->isManual()) {
            $rawCode = strtoupper(trim((string) $request->input('code', $gateway->code)));
            $rawCode = preg_replace('/[^A-Z0-9_-]/', '_', $rawCode);
            $request->merge(['code' => $rawCode]);

            $rules['code'] = [
                'required',
                'string',
                'max:60',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::notIn([strtoupper(PaymentGateway::BALANCE_CODE)]),
                Rule::unique('payment_gateways', 'code')->ignore($gateway->id),
            ];
        }

        $validated = $request->validate($rules);

        $minAmount = (int) ($validated['min_amount'] ?? 0);
        $maxAmount = isset($validated['max_amount']) && $validated['max_amount'] !== '' ? (int) $validated['max_amount'] : null;
        if ($maxAmount !== null && $maxAmount > 0 && $maxAmount < $minAmount) {
            return redirect()->back()->withInput()->with('error', 'Maksimal transaksi tidak boleh lebih kecil dari minimal transaksi.');
        }

        if ($gateway->isManual()) {
            $gateway->code = $validated['code'];
        }

        $gateway->name = trim($validated['name']);
        $gateway->group_name = trim((string) ($validated['group_name'] ?? '')) ?: $gateway->group_name;
        $gateway->min_amount = $minAmount;
        $gateway->max_amount = $maxAmount > 0 ? $maxAmount : null;
        $gateway->sort_order = (int) ($validated['sort_order'] ?? $gateway->sort_order);
        $gateway->is_active = $request->boolean('is_active');

        // Keep fee_flat / fee_percent configurable for manual & automatic, always 0 for balance
        if ($gateway->isBalance()) {
            $gateway->fee_flat = 0;
            $gateway->fee_percent = 0;
        } else {
            $gateway->fee_flat = (int) ($validated['fee_flat'] ?? 0);
            $gateway->fee_percent = round((float) ($validated['fee_percent'] ?? 0), 2);
        }

        if ($request->hasFile('icon_file')) {
            $this->deleteLocalPaymentImage($gateway->icon_url);
            $gateway->icon_url = $this->storePaymentImage($request->file('icon_file'), 'icon');
        } elseif ($request->filled('icon_url')) {
            $sanitized = $this->sanitizeIconUrl((string) $validated['icon_url']);
            if ($sanitized !== null) {
                $gateway->icon_url = $sanitized;
            }
        }

        if ($gateway->isManual()) {
            $gateway->account_number = trim((string) ($validated['account_number'] ?? '')) ?: null;
            $gateway->account_name = trim((string) ($validated['account_name'] ?? '')) ?: null;
            $gateway->instructions = trim((string) ($validated['instructions'] ?? '')) ?: null;

            if ($request->boolean('remove_qr_image')) {
                $this->deleteLocalPaymentImage($gateway->qr_image);
                $gateway->qr_image = null;
            }
            if ($request->hasFile('qr_image')) {
                $this->deleteLocalPaymentImage($gateway->qr_image);
                $gateway->qr_image = $this->storePaymentImage($request->file('qr_image'), 'qris');
            }

            if (empty($gateway->account_number) && empty($gateway->qr_image)) {
                return redirect()->back()->withInput()->with('error', 'Untuk Manual Transfer, isi Nomor Rekening / E-Wallet atau upload gambar QRIS.');
            }
        } else {
            $gateway->instructions = trim((string) ($validated['instructions'] ?? '')) ?: $gateway->instructions;
        }

        $gateway->save();

        return redirect()->route('adminpanel.payments')->with('success', 'Metode pembayaran ' . $gateway->name . ' berhasil diperbarui.');
    }

    public function toggleActive(int $id)
    {
        $gateway = PaymentGateway::findOrFail($id);
        $gateway->is_active = !$gateway->is_active;
        $gateway->save();

        $label = $gateway->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('adminpanel.payments')
            ->with('success', 'Metode pembayaran ' . $gateway->name . ' berhasil ' . $label . '.');
    }

    public function destroy(int $id)
    {
        $gateway = PaymentGateway::findOrFail($id);

        if ($gateway->isBalance()) {
            return redirect()->route('adminpanel.payments')
                ->with('error', 'Metode Saldo Akun tidak dapat dihapus. Gunakan tombol status untuk menonaktifkannya.');
        }

        $this->deleteLocalPaymentImage($gateway->qr_image);
        $this->deleteLocalPaymentImage($gateway->icon_url);
        $name = $gateway->name;
        $gateway->delete();

        return redirect()->route('adminpanel.payments')
            ->with('success', 'Metode pembayaran ' . $name . ' berhasil dihapus.');
    }

    /**
     * Fetch payment channels from TriPay API and auto-add/update them in database.
     */
    public function syncTripay()
    {
        try {
            $rawResponse = Tripay::paymentChannels();
            $decoded = json_decode(json_encode($rawResponse), true);
        } catch (\Throwable $e) {
            return redirect()->route('adminpanel.payments')
                ->with('error', 'Gagal terhubung ke API TriPay: ' . $e->getMessage());
        }

        if (!is_array($decoded) || empty($decoded['success']) || !isset($decoded['data']) || !is_array($decoded['data'])) {
            $msg = is_array($decoded) && !empty($decoded['message'])
                ? (string) $decoded['message']
                : 'Response API TriPay tidak valid atau kredensial TriPay belum dikonfigurasi.';

            return redirect()->route('adminpanel.payments')->with('error', 'Gagal sync TriPay: ' . $msg);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($decoded, &$created, &$updated, &$skipped) {
            $orderIndex = 100;
            foreach ($decoded['data'] as $channel) {
                if (!is_array($channel) || empty($channel['code']) || empty($channel['name'])) {
                    continue;
                }

                $code = strtoupper(trim((string) $channel['code']));
                if ($code === strtoupper(PaymentGateway::BALANCE_CODE)) {
                    $skipped++;
                    continue;
                }

                $group = trim((string) ($channel['group'] ?? 'Otomatis'));
                $feeFlat = (int) round((float) ($channel['total_fee']['flat'] ?? $channel['fee_merchant']['flat'] ?? 0));
                $feePercent = round((float) ($channel['total_fee']['percent'] ?? $channel['fee_merchant']['percent'] ?? 0), 2);
                $minAmount = isset($channel['minimum_amount'])
                    ? (int) $channel['minimum_amount']
                    : (strtolower($group) === 'e-wallet' ? 1000 : 10000);
                $maxAmount = isset($channel['maximum_amount']) && (int) $channel['maximum_amount'] > 0
                    ? (int) $channel['maximum_amount']
                    : null;
                $iconUrl = $this->sanitizeIconUrl((string) ($channel['icon_url'] ?? ''));
                $isActive = array_key_exists('active', $channel) ? (bool) $channel['active'] : true;

                $existing = PaymentGateway::where('code', $code)->first();

                if ($existing) {
                    // Never overwrite a manually configured or balance gateway
                    if (!$existing->isAutomatic()) {
                        $skipped++;
                        continue;
                    }

                    $existing->name = trim((string) $channel['name']);
                    $existing->group_name = $group;
                    $existing->provider = PaymentGateway::PROVIDER_TRIPAY;
                    $existing->icon_url = $iconUrl ?: $existing->icon_url;
                    $existing->fee_flat = max(0, $feeFlat);
                    $existing->fee_percent = max(0.0, $feePercent);
                    $existing->min_amount = max(0, $minAmount);
                    $existing->max_amount = $maxAmount;
                    $existing->is_active = $isActive;
                    $existing->save();
                    $updated++;
                } else {
                    PaymentGateway::create([
                        'code' => $code,
                        'name' => trim((string) $channel['name']),
                        'mode' => PaymentGateway::MODE_AUTOMATIC,
                        'group_name' => $group,
                        'provider' => PaymentGateway::PROVIDER_TRIPAY,
                        'icon_url' => $iconUrl,
                        'fee_flat' => max(0, $feeFlat),
                        'fee_percent' => max(0.0, $feePercent),
                        'min_amount' => max(0, $minAmount),
                        'max_amount' => $maxAmount,
                        'is_active' => $isActive,
                        'sort_order' => $orderIndex++,
                    ]);
                    $created++;
                }
            }
        });

        $summary = 'Sync TriPay berhasil: ' . $created . ' metode ditambahkan, ' . $updated . ' diperbarui';
        if ($skipped > 0) {
            $summary .= ', ' . $skipped . ' dilewati';
        }

        return redirect()->route('adminpanel.payments')->with('success', $summary . '.');
    }

    private function storePaymentImage(UploadedFile $file, string $prefix): string
    {
        $dest = public_path('images/payments');
        File::ensureDirectoryExists($dest);

        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'png');
        $filename = $prefix . '_' . time() . '_' . Str::random(8) . '.' . $ext;
        $file->move($dest, $filename);

        return 'images/payments/' . $filename;
    }

    private function deleteLocalPaymentImage(?string $path): void
    {
        if (empty($path) || !str_starts_with($path, 'images/payments/')) {
            return;
        }

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function sanitizeIconUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $url)) {
            return $url;
        }

        if (str_starts_with($url, 'images/') || str_starts_with($url, 'assets/')) {
            return $url;
        }

        return null;
    }
}
