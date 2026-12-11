<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Orders;
use App\Models\Products;
use App\Models\Services;
use Illuminate\Http\Request;

class VipaymentController extends Controller
{
    private $API_ID;
    private $API_KEY;
    private $VIP_URL;
    public function __construct()
    {
        $this->API_ID = env('VIP_API_ID');
        $this->API_KEY = env('VIP_API_KEY');
        $this->VIP_URL = 'https://vip-reseller.co.id/api/';
    }

    private function sign()
    {
        return md5($this->API_ID . $this->API_KEY);
    }
    public function profile()
    {
        $endPoint = 'profile';
        $url = $this->VIP_URL . $endPoint;

        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @method prepaidMake ( order ) 
     * @param $serviceCode (https://vip-reseller.co.id/page/product)
     * @param $data_no 
     */
    public function prepaidMake($serviceCode, $data_no)
    {
        $endPoint = 'prepaid';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
                'type' => 'order',
                'service' => $serviceCode,
                'data_no' => $data_no,
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }
    /**
     * @method prepaidCheck ( check )
     * @param $trx_id
     * @param $limit = default null
     */
    public function prepaidCheck($trx_id, $limit = null)
    {
        $formParams = [
            'key' => $this->API_KEY,
            'sign' => $this->sign(),
            'type' => 'status',
            'trx_id' => $trx_id,
        ];
        if ($limit === null) {
            // No limit parameter
        } else {
            $formParams['limit'] = $limit;
        }
        $endPoint = 'prepaid';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => $formParams,
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Fetch service list from a VIPayment endpoint.
     *
     * @param  string  $endPoint
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    private function fetchServiceList(string $endPoint, Request $request)
    {
        if (empty($this->API_ID) || empty($this->API_KEY)) {
            return response()->json([
                'result' => false,
                'data' => [],
                'message' => 'VIP_API_ID atau VIP_API_KEY belum dikonfigurasi.',
            ], 422);
        }

        $formParams = [
            'key' => $this->API_KEY,
            'sign' => $this->sign(),
            'type' => 'services',
        ];

        $filterType = trim((string) $request->input('filter_type', ''));
        $filterValue = trim((string) $request->input('filter_value', ''));

        if ($filterType !== '') {
            $formParams['filter_type'] = $filterType;
        }
        if ($filterValue !== '') {
            $formParams['filter_value'] = $filterValue;
        }

        try {
            $http = new \GuzzleHttp\Client(['timeout' => 60]);
            $response = $http->post($this->VIP_URL . $endPoint, [
                'form_params' => $formParams,
            ]);
            $data = json_decode($response->getBody()->getContents(), true);

            if (!is_array($data)) {
                return response()->json([
                    'result' => false,
                    'data' => [],
                    'message' => 'Invalid response from VIPayment API.',
                ], 502);
            }

            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        } catch (\Throwable $e) {
            return response()->json([
                'result' => false,
                'data' => [],
                'message' => 'Gagal menghubungi VIPayment API: ' . $e->getMessage(),
            ], 502);
        }
    }

    /**
     * @method prepaidAll ( services )
     * @param $filterType = default type
     * @return json
     */
    public function prepaidAll(Request $request)
    {
        return $this->fetchServiceList('prepaid', $request);
    }

    /**
     * @method postpaidValidate ( validate )
     * @param $serviceCode
     * @param $data_no
     */
    public function postpaidValidate($serviceCode, $data_no)
    {
        $endPoint = 'postpaid';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
                'type' => 'inq-pasca',
                'service' => $serviceCode,
                'data_no' => $data_no,
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @method postpaidMake
     * @param $serviceCode
     * @param $data_no
     */
    public function postpaidMake($serviceCode, $data_no)
    {
        $endPoint = 'postpaid';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
                'type' => 'pay-pasca',
                'service' => $serviceCode,
                'data_no' => $data_no,
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @method postpaidCheck
     * @param $trx_id
     * @param $limit = default null
     */
    public function postpaidCheck($trx_id, $limit = null)
    {
        $formParams = [
            'key' => $this->API_KEY,
            'sign' => $this->sign(),
            'type' => 'status',
            'trx_id' => $trx_id,
        ];
        if ($limit === null) {
            // No limit parameter
        } else {
            $formParams['limit'] = $limit;
        }
        $endPoint = 'postpaid';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => $formParams,
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }
    /**
     * @method postpaidAll ( services )
     * @param $filterType = default type
     * @return json
     */
    public function postpaidAll(Request $request)
    {
        return $this->fetchServiceList('postpaid', $request);
    }
    /**
     * @method gameValidate ( validate )
     * @param $code 
     * @param $target
     * @param $addtional_target
     */
    public function gameValidate(Request $request)
    {
        $code = trim((string) $request->input('code', ''));
        $target = trim((string) $request->input('target', ''));
        $additionalTarget = trim((string) $request->input('additional_target', $request->input('target2', '')));

        if ($code === '' || strlen($code) > 100 || $target === '' || strlen($target) > 100 || strlen($additionalTarget) > 100) {
            return response()->json([
                'result' => false,
                'message' => 'Parameter code dan target tidak valid.',
            ], 422);
        }

        $endPoint = 'game-feature';
        $url = $this->VIP_URL . $endPoint;

        try {
            $http = new \GuzzleHttp\Client(['timeout' => 15]);
            $response = $http->post($url, [
                'form_params' => [
                    'key' => $this->API_KEY,
                    'sign' => $this->sign(),
                    'type' => 'get-nickname',
                    'code' => $code,
                    'target' => $target,
                    'additional_target' => $additionalTarget,
                ],
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
            if (!is_array($data)) {
                return response()->json([
                    'result' => false,
                    'message' => 'Respon provider tidak valid.',
                ], 502);
            }

            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        } catch (\Throwable $e) {
            return response()->json([
                'result' => false,
                'message' => 'Gagal memvalidasi akun game.',
            ], 502);
        }
    }

    /**
     * @method gameMake
     * @param $serviceCode 
     * @param $data_no
     * @param $data_zone
     */
    public function gameMake($serviceCode, $data_no, $data_zone)
    {
        $endPoint = 'game-feature';
        $url = $this->VIP_URL . $endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url, [
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
                'type' => 'order',
                'service' => $serviceCode,
                'data_no' => $data_no,
                'data_zone' => $data_zone
            ]
        ]);
        $data = json_decode($response->getBody()->getContents(), true);
        return response()->json($data, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @method gameCheck
     * @param $trx_id
     */

    public function gameCheck(Request $request)
    {
        $trx_id = trim((string) $request->input('trxid', ''));
        $invoice = trim((string) $request->input('invoice', ''));

        if ($trx_id === '' || $invoice === '') {
            return response()->json([
                'result' => false,
                'message' => 'Parameter trxid dan invoice wajib diisi.',
            ], 422);
        }

        $order = Orders::where('trxid', $trx_id)->where('invoice', $invoice)->first();
        if (!$order) {
            return response()->json([
                'result' => false,
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        if ((int) $order->user_id > 0) {
            if (!auth()->check() || ((int) auth()->id() !== (int) $order->user_id && auth()->user()->level !== 'admin')) {
                return response()->json([
                    'result' => false,
                    'message' => 'Akses ditolak.',
                ], 403);
            }
        }

        $endPoint = 'game-feature';
        $url = $this->VIP_URL . $endPoint;

        try {
            $http = new \GuzzleHttp\Client(['timeout' => 15]);
            $response = $http->post($url, [
                'form_params' => [
                    'key' => $this->API_KEY,
                    'sign' => $this->sign(),
                    'type' => 'status',
                    'trxid' => $order->trxid,
                    'limit' => 1,
                ],
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
        } catch (\Throwable $e) {
            return response()->json([
                'result' => false,
                'message' => 'Gagal memeriksa status transaksi.',
            ], 502);
        }

        if (!is_array($data) || empty($data['result']) || empty($data['data'][0]) || !is_array($data['data'][0])) {
            return response()->json([
                'result' => false,
                'message' => 'Status transaksi tidak tersedia.',
            ], 200);
        }

        $row = $data['data'][0];
        if ((string) ($row['trxid'] ?? '') !== (string) $order->trxid) {
            return response()->json([
                'result' => false,
                'message' => 'Data transaksi tidak cocok.',
            ], 200);
        }

        $providerStatus = strtolower(trim((string) ($row['status'] ?? '')));
        $providerMessage = isset($row['message']) ? (string) $row['message'] : '';

        if ($providerStatus === 'success') {
            $order->order_status = 'completed';
            if ($providerMessage !== '') {
                $order->note = $providerMessage;
            }
            $order->save();
        } elseif (in_array($providerStatus, ['error', 'failed'], true)) {
            $order->order_status = 'cancelled';
            if ($providerMessage !== '') {
                $order->note = $providerMessage;
            }
            $order->save();
        } else {
            $order->order_status = 'processing';
            if ($providerMessage !== '') {
                $order->note = $providerMessage;
            }
            $order->save();
        }

        return response()->json([
            'result' => true,
            'data' => [
                'trxid' => $order->trxid,
                'status' => $providerStatus,
                'order_status' => $order->order_status,
                'message' => $providerMessage,
            ],
        ], 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * @method gameAll ( services )
     * @param $filterType = default type
     * @return json
     */

    public function gameAll(Request $request)
    {
        return $this->fetchServiceList('game-feature', $request);
    }

    public function refreshGameAll(Request $request)
    {
        $serviceId = $request->input('service_id');
        $service = $serviceId ? Services::find($serviceId) : null;
        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Service tidak ditemukan.',
            ], 422);
        }

        $rawPercent = $request->input('percent');
        if ($rawPercent === null || $rawPercent === '' || !is_numeric($rawPercent) || (float) $rawPercent < 0 || (float) $rawPercent > 500) {
            return response()->json([
                'success' => false,
                'message' => 'Margin persentase harus berupa angka antara 0 sampai 500.',
            ], 422);
        }

        $percent = (float) $rawPercent;
        $filterType = trim((string) $request->input('filter_type', ''));
        $filterValue = trim((string) $request->input('filter_value', ''));
        $endPoint = 'game-feature';
        $url = $this->VIP_URL . $endPoint;

        try {
            $http = new \GuzzleHttp\Client(['timeout' => 60]);
            $response = $http->post($url, [
                'form_params' => [
                    'key' => $this->API_KEY,
                    'sign' => $this->sign(),
                    'type' => 'services',
                    'filter_type' => $filterType,
                    'filter_value' => $filterValue,
                ],
            ]);
            $data = json_decode($response->getBody()->getContents(), true);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi VIPayment API.',
            ], 502);
        }

        if (is_array($data) && !empty($data['result']) && is_array($data['data'] ?? null)) {
            $dihapus = 0;
            $diupdate = 0;
            $ditambah = 0;
            foreach ($data['data'] as $d1) {
                $check = Products::where('service_id', $service->id)->where('provider_item', $d1['code']);
                if ($check->count() > 0) {
                    if ($d1['status'] == 'empty') {
                        $dihapus++;
                        $check->delete();
                    } elseif ($d1['status'] == 'available') {
                        $harga = (float) $d1['price']['special'];
                        $hargaUpdate = (int) round($harga + ($harga * $percent / 100));
                        $diupdate++;
                        $up = $check->first();
                        $up->cost_price = (int) round($harga);
                        $up->price = $hargaUpdate;
                        $up->reseller_price = (int) round($hargaUpdate - ($hargaUpdate * 0.05));
                        $up->save();
                    }
                } else {
                    if ($d1['status'] == 'available') {
                        $ditambah++;
                        $harga = (float) $d1['price']['special'];
                        $hargaUpdate = (int) round($harga + ($harga * $percent / 100));
                        $new = new Products;
                        $new->provider_id = 1;
                        $new->service_id = $service->id;
                        $new->provider_item = $d1['code'];
                        $new->cost_price = (int) round($harga);
                        $new->price = $hargaUpdate;
                        $new->reseller_price = (int) round($hargaUpdate - ($hargaUpdate * 0.05));
                        $new->name = $d1['game'];
                        $new->item = $d1['name'];
                        $new->save();
                    }
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Berhasil di refresh | ' . $dihapus . ' produk terhapus,  ' . $diupdate . ' produk di update , ' . $ditambah . ' produk di tambah',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => is_array($data) && !empty($data['message']) ? (string) $data['message'] : 'Gagal mengambil data produk dari provider.',
        ], 502);
    }

    /**
     * @method SosmedAll ( service )
     */

     public function sosmedAll(Request $request)
     {
        return $this->fetchServiceList('social-media', $request);
     }
     /**
      * @method sosmedMake
      */

      public function sosmedMake($serviceCode , $qty = 0, $data = null)
      {
        $endPoint = 'social-media';
        $url = $this->VIP_URL .$endPoint;
        $http = new \GuzzleHttp\Client;
        $response = $http->post($url,[
            'form_params' => [
                'key' => $this->API_KEY,
                'sign' => $this->sign(),
                'type' => 'order',
                'service' => $serviceCode,
                'quantity' => $qty,
                'data' => $data
            ]
            ]);
        $data = json_decode($response->getBody()->getContents(),true);
        return response()->json($data,200,[],JSON_PRETTY_PRINT);
      }

}
