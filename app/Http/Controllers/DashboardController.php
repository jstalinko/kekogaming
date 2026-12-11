<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Orders;
use App\Models\Settings;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    private const BANNER_COMPRESS_THRESHOLD_BYTES = 2 * 1024 * 1024;
    private const BANNER_COMPRESS_QUALITY = 50;
    public function search(Request $request)
    {
        $search = $request->q;
        $data = \App\Models\Services::active()
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', '%' . $search . '%')
                    ->orWhere('category', 'like', '%' . $search . '%');
            })
            ->get();

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    public function cekPesanan(Request $request)
    {
        $data = \App\Models\Orders::where('invoice' , $request->invoice)->first();
        if($data)
        {
            $data['success'] = true;
            $data['invoice'] = $data->invoice;
            $data['html'] = '<tr>
                                <td>'.$data->created_at.'</td>
                                <td>'.$data->invoice.'</td>
                                <td>'.$data->phone.'</td>
                                <td>'.rupiah($data->total).'</td>
                                <td>'.badgeStatusBayar($data->status).' - '.badgeStatusOrder($data->order_status).'</td>
                            </tr>';
        }else{
            $data['success'] = false;
            $data['invoice'] = $request->invoice;
            $data['html'] = '<tr>
                                <td colspan="5" class="text-center">Data tidak ditemukan</td>
                            </tr>';
        }

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    public function cekPromo(Request $request)
    {
        $rawCode = trim((string) $request->input('code', ''));
        if ($rawCode === '') {
            return response()->json([
                'success' => false,
                'message' => 'Masukkan kode voucher terlebih dahulu.',
            ], 200, [], JSON_PRETTY_PRINT);
        }

        $promo = \App\Models\Promo::findByCode($rawCode);
        if (!$promo) {
            return response()->json([
                'success' => false,
                'code' => strtoupper($rawCode),
                'message' => 'Kode voucher tidak ditemukan.',
            ], 200, [], JSON_PRETTY_PRINT);
        }

        $unavailableReason = $promo->unavailableReason();
        if ($unavailableReason !== null) {
            return response()->json([
                'success' => false,
                'code' => $promo->code,
                'message' => $unavailableReason,
            ], 200, [], JSON_PRETTY_PRINT);
        }

        if ($request->filled('pid')) {
            $product = \App\Models\Products::with('service')->find($request->input('pid'));
            if (!$product || !$product->service || !$product->service->active) {
                return response()->json([
                    'success' => false,
                    'code' => $promo->code,
                    'message' => 'Item produk tidak ditemukan atau tidak aktif.',
                ], 200, [], JSON_PRETTY_PRINT);
            }

            $originalPrice = isReseller() ? $product->effectiveResellerPrice() : (int) $product->price;
            $eval = $promo->evaluateForAmount($originalPrice);
            if (!$eval['valid']) {
                return response()->json([
                    'success' => false,
                    'code' => $promo->code,
                    'message' => $eval['message'],
                ], 200, [], JSON_PRETTY_PRINT);
            }

            return response()->json(array_merge(['success' => true], $eval), 200, [], JSON_PRETTY_PRINT);
        }

        return response()->json([
            'success' => true,
            'promo_id' => (int) $promo->id,
            'code' => $promo->code,
            'type' => $promo->type,
            'value' => (int) $promo->value,
            'description' => (string) $promo->description,
            'remaining_quota' => $promo->remainingQuota(),
        ], 200, [], JSON_PRETTY_PRINT);
    }
    public function orders()
    {
        $data = Orders::orderBy('id', 'desc')->get();
        if($data)
        {
            $data['success'] = true;
            $data['phone'] = $data->phone;
            $data['product'] = $data->product->item;
        }else{
            $data['success'] = false;
            $data['phone'] = '';
            $data['product'] = 'Data tidak ditemukan'; 
        }

        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }
    public function userLevelChange(Request $request)
    {
        $action = strtolower(trim((string) $request->s));
        $id = $request->id;
        $allowedLevels = ['user', 'reseller', 'admin', 'banned'];

        if (!in_array($action, array_merge($allowedLevels, ['delete']), true)) {
            return redirect('/adminpanel/users')->with('error', 'Aksi atau level user tidak valid.');
        }

        $mod = User::find($id);
        if (!$mod) {
            return redirect('/adminpanel/users')->with('error', 'User tidak ditemukan.');
        }

        if ((int) $mod->id === (int) auth()->id()) {
            if ($action === 'delete') {
                return redirect('/adminpanel/users')->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
            }
            if ($action !== 'admin') {
                return redirect('/adminpanel/users')->with('error', 'Tidak dapat mengubah level akun Anda sendiri.');
            }
        }

        if ($action === 'delete') {
            $mod->delete();
            return redirect('/adminpanel/users')->with('success', 'User berhasil dihapus');
        }

        $mod->level = $action;
        $mod->save();

        return redirect('/adminpanel/users')->with('success', 'Level user berhasil diubah');
    }

    public function userBulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|string|in:user,reseller,admin,banned,delete',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'integer',
        ], [
            'user_ids.required' => 'Pilih minimal satu user terlebih dahulu.',
            'user_ids.min' => 'Pilih minimal satu user terlebih dahulu.',
            'action.required' => 'Pilih aksi yang akan dijalankan.',
            'action.in' => 'Aksi atau level tujuan tidak valid.',
        ]);

        $action = $validated['action'];
        $rawIds = array_values(array_unique(array_map('intval', $validated['user_ids'])));
        $currentAdminId = (int) auth()->id();

        $skippedSelf = false;
        if (in_array($currentAdminId, $rawIds, true) && ($action === 'delete' || $action !== 'admin')) {
            $rawIds = array_values(array_filter($rawIds, fn (int $id) => $id !== $currentAdminId));
            $skippedSelf = true;
        }

        if (empty($rawIds)) {
            $message = $skippedSelf
                ? ($action === 'delete'
                    ? 'Tidak dapat menghapus akun Anda sendiri.'
                    : 'Tidak dapat mengubah level akun Anda sendiri.')
                : 'Tidak ada user valid yang dipilih.';

            return redirect('/adminpanel/users')->with('error', $message);
        }

        $existingIds = User::whereIn('id', $rawIds)->pluck('id')->all();
        if (empty($existingIds)) {
            return redirect('/adminpanel/users')->with('error', 'User yang dipilih tidak ditemukan.');
        }

        if ($action === 'delete') {
            $deletedCount = User::whereIn('id', $existingIds)->delete();
            $message = $deletedCount . ' user berhasil dihapus.';
            if ($skippedSelf) {
                $message .= ' (Akun Anda sendiri dilewati)';
            }

            return redirect('/adminpanel/users')->with('success', $message);
        }

        $updatedCount = User::whereIn('id', $existingIds)->update([
            'level' => $action,
            'updated_at' => now(),
        ]);

        $levelLabels = [
            'user' => 'USER',
            'reseller' => 'RESELLER',
            'admin' => 'ADMIN',
            'banned' => 'BANNED',
        ];
        $label = $levelLabels[$action] ?? strtoupper($action);

        $message = $updatedCount . ' user berhasil dipindahkan ke level ' . $label . '.';
        if ($skippedSelf) {
            $message .= ' (Akun Anda sendiri dilewati)';
        }

        return redirect('/adminpanel/users')->with('success', $message);
    }


    /** POST */
    public function addPost(Request $request)
    {
        $mod = new \App\Models\Posts;
        $mod->title = $request->title;
        $mod->content = $request->content;
        $mod->slug = Str::slug($request->title);
        $mod->type = $request->type;
        $mod->save();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil ditambahkan');
    }

    public function editPost(Request $request)
    {
        $id = $request->id;
        $mod = \App\Models\Posts::find($id);
        $mod->title = $request->title;
        $mod->content = $request->content;
        $mod->slug = Str::slug($request->title);
        $mod->type = $request->type;
        $mod->save();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil diubah');
    }

    public function deletePost(Request $request)
    {
        $id = $request->id;
        $mod = \App\Models\Posts::find($id);
        $mod->delete();

        return redirect('/adminpanel/posts')->with('success' , 'Post berhasil dihapus');
    }


    public function webSetting(Request $request)
    {
        if($request->hasFile('web_icon'))
        {
            $image = $request->file('web_icon');
            $img = $request->web_icon;
            $image_name = 'icon.'.$img->extension();
            $destinationPath = public_path('/assets');
            $image->move($destinationPath, $image_name);
            $web_icon = $image_name;
        }else{
            $web_icon = Settings::first()->web_icon;
        }
        if($request->hasFile('web_logo'))
        {
            $image = $request->file('web_logo');
            $img = $request->web_logo;
            $image_name = 'logo.'.$img->extension();
            $destinationPath = public_path('/assets');
            $image->move($destinationPath, $image_name);
            $web_logo = $image_name;
        }else{
            $web_logo = Settings::first()->web_logo;
        }
        $data = [
            'web_title' => $request->web_title,
            'web_name' => $request->web_name,
            'web_icon' => $web_icon,
            'web_logo' => $web_logo,
            'web_phone' => $request->web_phone,
            'web_email' => $request->web_email,
            'web_about' => $request->web_about,
            'sosmed_facebook' => $request->sosmed_facebook,
            'sosmed_twitter' => $request->sosmed_twitter,
            'sosmed_instagram' => $request->sosmed_instagram,
            'meta_title' => $request->meta_title,
            'meta_keyword' => $request->meta_keyword,
            'meta_description' => $request->meta_description,
        ];

        // Process Slider Banners
        if (
            $request->boolean('banners_submitted')
            || $request->has('existing_banners')
            || $request->hasFile('new_banners')
            || $request->hasFile('replace_banners')
        ) {
            $bannerResult = $this->processBannerUpdates($request);
            if ($bannerResult['error'] !== null) {
                return redirect('/adminpanel/websetting')->with('error', $bannerResult['error']);
            }
            if (Schema::hasColumn('settings', 'banners')) {
                $data['banners'] = json_encode(array_values($bannerResult['banners']));
            }
        }

        // Process Maintenance Mode Settings
        $maintenanceData = [
            'enabled' => $request->has('maintenance_enabled') && $request->input('maintenance_enabled') == '1',
            'whitelist_ips' => trim((string) $request->input('maintenance_whitelist_ips', '')),
            'message' => trim((string) $request->input('maintenance_message', 'Kami sedang melakukan pemeliharaan dan peningkatan sistem untuk kenyamanan transaksi Anda. Silakan kembali beberapa saat lagi.')),
        ];
        file_put_contents(
            storage_path('app/maintenance.json'),
            json_encode($maintenanceData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        $db = DB::table('settings');
        $db->update($data);

        return redirect('/adminpanel/websetting')->with('success' , 'Successfully updated data');
    }

    /**
     * Save banner updates (upload, replace, metadata) directly from websetting.
     */
    public function saveBanners(Request $request)
    {
        $result = $this->processBannerUpdates($request);
        if ($result['error'] !== null) {
            return redirect('/adminpanel/websetting')->with('error', $result['error']);
        }

        if (Schema::hasColumn('settings', 'banners')) {
            DB::table('settings')->update([
                'banners' => json_encode(array_values($result['banners'])),
            ]);
        }

        return redirect('/adminpanel/websetting')->with('success', 'Banner berhasil disimpan');
    }

    /**
     * Delete a single banner slide by index immediately.
     */
    public function deleteBanner(Request $request)
    {
        $index = $request->input('index');
        if ($index === null || $index === '' || !is_numeric($index)) {
            return redirect('/adminpanel/websetting')->with('error', 'Slide banner tidak valid');
        }

        $idx = (int) $index;
        $banners = getWebBanners();
        if (!array_key_exists($idx, $banners)) {
            return redirect('/adminpanel/websetting')->with('error', 'Slide banner tidak ditemukan');
        }

        $removedImage = $banners[$idx]['image'] ?? '';
        unset($banners[$idx]);
        $remaining = array_values($banners);

        $this->persistBanners($remaining);
        $this->removeUnusedUploadedBanner($removedImage, $remaining);

        if (Schema::hasColumn('settings', 'banners')) {
            DB::table('settings')->update([
                'banners' => json_encode($remaining),
            ]);
        }

        return redirect('/adminpanel/websetting')->with('success', 'Banner berhasil dihapus');
    }

    private function processBannerUpdates(Request $request): array
    {
        $existingBanners = $request->input('existing_banners', []);
        $bannerTitles = $request->input('banner_titles', []);
        $bannerUrls = $request->input('banner_urls', []);
        $deleteBanners = array_map('strval', (array) $request->input('delete_banners', []));
        $replaceFiles = $request->file('replace_banners', []);
        $updatedBanners = [];
        $replacedImages = [];

        foreach ($existingBanners as $idx => $imgPath) {
            if (in_array((string) $idx, $deleteBanners, true)) {
                $replacedImages[] = $imgPath;
                continue;
            }

            $currentImg = $imgPath;
            if (isset($replaceFiles[$idx]) && $replaceFiles[$idx] instanceof UploadedFile) {
                $uploaded = $this->storeUploadedBanner($replaceFiles[$idx], 'banner_' . $idx);
                if ($uploaded['error'] !== null) {
                    return ['banners' => [], 'error' => $uploaded['error']];
                }
                $replacedImages[] = $imgPath;
                $currentImg = $uploaded['path'];
            }

            $updatedBanners[] = [
                'image' => $currentImg,
                'title' => trim((string) ($bannerTitles[$idx] ?? '')) ?: ('Banner ' . (count($updatedBanners) + 1)),
                'url' => trim((string) ($bannerUrls[$idx] ?? '')),
            ];
        }

        if ($request->hasFile('new_banners')) {
            $newFiles = $request->file('new_banners');
            if (!is_array($newFiles)) {
                $newFiles = [$newFiles];
            }

            foreach ($newFiles as $nIdx => $newFile) {
                if (!$newFile instanceof UploadedFile) {
                    continue;
                }
                $uploaded = $this->storeUploadedBanner($newFile, 'banner_new_' . $nIdx);
                if ($uploaded['error'] !== null) {
                    return ['banners' => [], 'error' => $uploaded['error']];
                }
                $updatedBanners[] = [
                    'image' => $uploaded['path'],
                    'title' => trim((string) $request->input('new_banner_title', '')) ?: ('Banner ' . (count($updatedBanners) + 1)),
                    'url' => trim((string) $request->input('new_banner_url', '')),
                ];
            }
        }

        $updatedBanners = array_values($updatedBanners);
        $this->persistBanners($updatedBanners);

        foreach ($replacedImages as $oldImg) {
            $this->removeUnusedUploadedBanner($oldImg, $updatedBanners);
        }

        return ['banners' => $updatedBanners, 'error' => null];
    }

    private function storeUploadedBanner(UploadedFile $file, string $prefix): array
    {
        if (!$file->isValid()) {
            return ['path' => null, 'error' => 'Gagal mengupload banner: ' . $file->getErrorMessage()];
        }

        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'jfif'];
        if (!in_array($ext, $allowed, true)) {
            return ['path' => null, 'error' => 'Format file banner harus berupa gambar (jpg, jpeg, png, gif, webp).'];
        }

        $bannerDest = public_path('assets/frontend/img');
        File::ensureDirectoryExists($bannerDest);

        $fileSize = (int) $file->getSize();
        if ($fileSize >= self::BANNER_COMPRESS_THRESHOLD_BYTES) {
            $compressedPath = $this->compressBannerToHalf($file->getRealPath(), $fileSize, $bannerDest, $prefix);
            if ($compressedPath !== null) {
                return ['path' => $compressedPath, 'error' => null];
            }
        }

        $fileName = $prefix . '_' . time() . '_' . Str::random(4) . '.' . $ext;
        $file->move($bannerDest, $fileName);

        return ['path' => 'assets/frontend/img/' . $fileName, 'error' => null];
    }

    /**
     * Compress banner image >= 2MB using GD to <= 50% of its original size (50% quality, downscaling if needed).
     */
    private function compressBannerToHalf(string $sourcePath, int $originalSize, string $bannerDest, string $prefix): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $raw = @file_get_contents($sourcePath);
        if ($raw === false) {
            return null;
        }

        $sourceImage = @imagecreatefromstring($raw);
        if ($sourceImage === false) {
            return null;
        }

        $useWebp = function_exists('imagewebp');
        $outExt = $useWebp ? 'webp' : 'jpg';
        $targetSize = (int) floor($originalSize * 0.5);
        $currentImage = $sourceImage;
        $bestData = null;

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $encoded = $this->encodeGdImage($currentImage, $useWebp, self::BANNER_COMPRESS_QUALITY);
            if ($encoded === null) {
                break;
            }

            if ($bestData === null || strlen($encoded) < strlen($bestData)) {
                $bestData = $encoded;
            }

            if (strlen($encoded) <= $targetSize) {
                break;
            }

            $curW = imagesx($currentImage);
            $curH = imagesy($currentImage);
            $newW = max(1, (int) round($curW * 0.75));
            $newH = max(1, (int) round($curH * 0.75));
            if ($newW === $curW && $newH === $curH) {
                break;
            }

            $resized = imagecreatetruecolor($newW, $newH);
            if ($useWebp) {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $transparent);
            } else {
                $white = imagecolorallocate($resized, 255, 255, 255);
                imagefilledrectangle($resized, 0, 0, $newW, $newH, $white);
            }

            imagecopyresampled($resized, $currentImage, 0, 0, 0, 0, $newW, $newH, $curW, $curH);
            imagedestroy($currentImage);
            $currentImage = $resized;
        }

        imagedestroy($currentImage);

        if ($bestData === null || strlen($bestData) >= $originalSize) {
            return null;
        }

        $fileName = $prefix . '_' . time() . '_' . Str::random(4) . '.' . $outExt;
        file_put_contents($bannerDest . DIRECTORY_SEPARATOR . $fileName, $bestData);

        return 'assets/frontend/img/' . $fileName;
    }

    private function encodeGdImage($gdImage, bool $useWebp, int $quality): ?string
    {
        ob_start();
        if ($useWebp) {
            imagepalettetotruecolor($gdImage);
            imagealphablending($gdImage, true);
            imagesavealpha($gdImage, true);
            $ok = @imagewebp($gdImage, null, $quality);
        } else {
            $ok = @imagejpeg($gdImage, null, $quality);
        }
        $data = ob_get_clean();

        return ($ok && is_string($data) && $data !== '') ? $data : null;
    }

    private function persistBanners(array $banners): void
    {
        File::ensureDirectoryExists(storage_path('app'));
        file_put_contents(
            storage_path('app/banners.json'),
            json_encode(array_values($banners), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    private function removeUnusedUploadedBanner(string $imgPath, array $remainingBanners): void
    {
        if ($imgPath === '') {
            return;
        }

        $filename = basename($imgPath);
        $isCustomUpload = str_starts_with($imgPath, 'assets/frontend/img/')
            && (str_starts_with($filename, 'banner_') || str_starts_with($filename, 'banner_new_'));
        if (!$isCustomUpload) {
            return;
        }

        foreach ($remainingBanners as $banner) {
            if (($banner['image'] ?? '') === $imgPath) {
                return;
            }
        }

        $fullPath = public_path($imgPath);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    public function deposit(Request $request)
    {
        $validated = $request->validate([
            'nominal' => 'required|integer|min:1000',
            'nama_pengirim' => 'required|string|max:150',
            'angka_unik' => 'nullable|integer|min:0|max:999',
        ]);

        $nominal = (int) $validated['nominal'];
        $uniqueCode = (int) ($validated['angka_unik'] ?? 0);
        $totalTransfer = $nominal + $uniqueCode;
        $senderName = trim($validated['nama_pengirim']);

        $mod = new \App\Models\Mutasi;
        $mod->user_id = auth()->user()->id;
        $mod->type = \App\Models\Mutasi::TYPE_IN;
        $mod->amount = $nominal;
        $mod->unique_code = $uniqueCode;
        $mod->total_transfer = $totalTransfer;
        $mod->sender_name = $senderName;
        $mod->description = 'Deposit saldo ' . rupiah($nominal) . ' (QRIS - A/N ' . $senderName . ')';
        $mod->status = \App\Models\Mutasi::STATUS_PENDING;
        $mod->save();

        if (!app()->environment('testing')) {
            try {
                $http = new \GuzzleHttp\Client(['timeout' => 3]);
                $params = http_build_query([
                    'k' => 'k-83d6182424b8',
                    't' => 'DEPOSIT SALDO ' . auth()->user()->name,
                    'c' => rupiah($totalTransfer) . ' (A/N ' . $senderName . ')',
                    'u' => url('/api/deposit-confirm?id=' . $mod->id . '&signature=' . md5($mod->id . 'xdroid')),
                ]);
                $http->get('http://xdroid.net/api/message?' . $params, [
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ]);
            } catch (\Throwable $e) {
                // External push notification is best-effort; admin can confirm from /adminpanel/deposits
            }
        }

        return redirect('/saldo/deposit')->with('success', 'Request deposit sebesar ' . rupiah($nominal) . ' (Total transfer ' . rupiah($totalTransfer) . ') berhasil dikirim. Silahkan tunggu konfirmasi admin.');
    }

    public function confirmDeposit(Request $request)
    {
        $sigInput = $request->signature;
        $id = $request->id;
        $sig = md5($id . 'xdroid');

        if ($sigInput == $sig) {
            $confirmed = DB::transaction(function () use ($id) {
                $mod = \App\Models\Mutasi::where('id', $id)
                    ->where('type', \App\Models\Mutasi::TYPE_IN)
                    ->lockForUpdate()
                    ->first();

                if (!$mod || $mod->status !== \App\Models\Mutasi::STATUS_PENDING) {
                    return false;
                }

                $mod->status = \App\Models\Mutasi::STATUS_SUCCESS;
                $mod->processed_at = now();
                $mod->save();

                $user = User::where('id', $mod->user_id)->lockForUpdate()->first();
                if ($user) {
                    $user->balance = (int) $user->balance + (int) $mod->amount;
                    $user->save();
                }

                return true;
            });

            if (!$confirmed) {
                return response()->json(['status' => 'error', 'message' => 'Deposit tidak ditemukan atau sudah diproses'], 200, [], JSON_PRETTY_PRINT);
            }

            return response()->json(['status' => 'success', 'message' => 'Deposit berhasil'], 200, [], JSON_PRETTY_PRINT);
        } else {
            return response()->json(['status' => 'error', 'message' => 'Signature tidak valid'], 200, [], JSON_PRETTY_PRINT);
        }
    }
}
