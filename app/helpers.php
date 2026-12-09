<?php

function rupiah($num)
{
    return "Rp. ".number_format($num, 0, ',', '.');
}

function sensor($text)
{
    // censored text
    $data = strlen($text);
    $censored = '';
    for ($i=0; $i < $data; $i++) { 
        if($i == 0 || $i == 1 || $i == 2 || $i == 3 || $i == $data-1 || $i == $data-2)
        {
            $censored .= $text[$i];
        }else{
            $censored .= '*';
        }
    }
    return $censored;

}

function makeInvoice($price , $product)
{
    $ip = request()->ip() ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $data = sha1($price.$product.date('dmY').rand(1,1000).date('H:i:s').$ip);
    $data = substr($data, 0, 10);
    return "INV".strtoupper($data);
}
function makeVoucher($type, $value , $quota)
{
    $ip = request()->ip() ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    $data = sha1($type.$value.$quota.date('dmY').rand(1,1000).date('H:i:s').$ip);
    $data = substr($data, 0, 10);
    return "TDY".strtoupper($data);
}

function webSetting()
{
    $data = new \App\Models\Settings;
    return $data->first();
}

function getWebBanners()
{
    $defaultBanners = [
        ['image' => 'assets/frontend/img/banner1.jpg', 'title' => 'Banner 1', 'url' => ''],
        ['image' => 'assets/frontend/img/banner2.jpg', 'title' => 'Banner 2', 'url' => ''],
        ['image' => 'assets/frontend/img/banner3.jpg', 'title' => 'Banner 3', 'url' => ''],
    ];

    $jsonPath = storage_path('app/banners.json');
    if (file_exists($jsonPath)) {
        $decoded = json_decode(file_get_contents($jsonPath), true);
        if (is_array($decoded)) {
            return array_values($decoded);
        }
    }

    try {
        $setting = \App\Models\Settings::first();
        if ($setting && !empty($setting->banners)) {
            $decoded = json_decode($setting->banners, true);
            if (is_array($decoded) && count($decoded) > 0) {
                return array_values($decoded);
            }
        }
    } catch (\Throwable $e) {
        // Fallback to default banners
    }

    return $defaultBanners;
}

function getMaintenanceConfig()
{
    $default = [
        'enabled' => false,
        'whitelist_ips' => '127.0.0.1',
        'message' => 'Kami sedang melakukan pemeliharaan dan peningkatan sistem untuk kenyamanan transaksi Anda. Silakan kembali beberapa saat lagi.',
    ];

    $jsonPath = storage_path('app/maintenance.json');
    if (file_exists($jsonPath)) {
        $decoded = json_decode(file_get_contents($jsonPath), true);
        if (is_array($decoded)) {
            return array_merge($default, $decoded);
        }
    }

    return $default;
}

function getClientIpAddress()
{
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return trim($_SERVER['HTTP_CF_CONNECTING_IP']);
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return request()->ip() ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

function isMaintenanceActive()
{
    $config = getMaintenanceConfig();
    if (empty($config['enabled'])) {
        return false;
    }

    $clientIp = getClientIpAddress();
    $rawWhitelist = $config['whitelist_ips'] ?? '';
    $whitelistedIps = preg_split('/[\s,]+/', $rawWhitelist, -1, PREG_SPLIT_NO_EMPTY);

    if (in_array($clientIp, $whitelistedIps, true)) {
        return false;
    }

    return true;
}

function statusClass($status)
{
    if($status == 'pending')
    {
        return 'warning';
    }elseif($status == 'completed')
    {
        return 'success';
    }elseif($status == 'cancelled')
    {
        return 'danger';
    }elseif($status == 'processing')
    {
        return 'info';
     }else{
        return 'secondary';
    }
}

function badgeStatusBayar($status)
{
    if($status == 'pending')
    {
        return '<span class="badge bg-warning">Menunggu Pembayaran</span>';
    }elseif($status == 'completed')
    {
        return '<span class="badge bg-success">LUNAS</span>';
    }elseif($status == 'cancelled')
    {
        return '<span class="badge bg-danger">Di Batalkan</span>';
    }elseif($status == 'processing')
    {
        return '<span class="badge bg-info">Di Proses</span>';
    }else{
        return '<span class="badge bg-secondary">Tidak di ketahui</span>';
    }
}

function badgeStatusOrder($status)
{
    if($status == 'pending')
    {
        return '<span class="badge bg-warning">Menunggu Pembayaran</span>';
    }elseif($status == 'completed')
    {
        return '<span class="badge bg-success">SELESAI</span>';
    }elseif($status == 'cancelled')
    {
        return '<span class="badge bg-danger">Di Batalkan</span>';
    }elseif($status == 'processing')
    {
        return '<span class="badge bg-info">Di Proses</span>';
    }else{
        return '<span class="badge bg-secondary">Tidak di ketahui</span>';
    }
}

function isReseller()
{
    if(auth()->check())
    {
        if(auth()->user()->level == 'reseller')
        {
            return true;
        }else{
            return false;
        }
    }

    return false;
}