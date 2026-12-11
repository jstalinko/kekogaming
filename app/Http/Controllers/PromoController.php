<?php

namespace App\Http\Controllers;

use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    /**
     * Store a newly created voucher/promo in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $rules = [
            'code' => 'nullable|string|max:64|regex:/^[A-Za-z0-9_-]+$/',
            'type' => 'required|in:nominal,percent',
            'value' => 'required|integer|min:1',
            'quota' => 'required|integer|min:1',
            'status' => 'nullable|in:active,inactive',
            'desc' => 'nullable|string|max:255',
        ];
        if ($request->input('type') === Promo::TYPE_PERCENT) {
            $rules['value'] = 'required|integer|min:1|max:99';
        }

        $validated = $request->validate($rules, [
            'code.regex' => 'Kode voucher hanya boleh berisi huruf, angka, garis bawah (_), atau tanda hubung (-).',
            'value.max' => 'Diskon persentase maksimal 99%.',
        ]);

        $type = $validated['type'];
        $value = (int) $validated['value'];
        $quota = (int) $validated['quota'];
        $desc = trim((string) ($validated['desc'] ?? ''));
        $status = $validated['status'] ?? Promo::STATUS_ACTIVE;

        $customCode = strtoupper(trim((string) ($validated['code'] ?? '')));
        if ($customCode !== '') {
            if (Promo::findByCode($customCode)) {
                return redirect()->back()->withInput()->withErrors(['code' => 'Kode voucher sudah digunakan.']);
            }
            $code = $customCode;
        } else {
            do {
                $code = makeVoucher($type, $value, $quota);
            } while (Promo::findByCode($code));
        }

        $promo = new Promo();
        $promo->code = $code;
        $promo->type = $type;
        $promo->value = $value;
        $promo->quota = $quota;
        $promo->used = 0;
        $promo->status = $status;
        $promo->description = $desc !== '' ? $desc : ('Diskon ' . ($type === Promo::TYPE_PERCENT ? ($value . '%') : rupiah($value)));
        $promo->save();

        return redirect('/adminpanel/voucher')->with('success', 'Voucher berhasil dibuat (' . $code . ')');
    }

    /**
     * Update the specified voucher/promo in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $promo = Promo::find($id);
        if (!$promo) {
            return redirect('/adminpanel/voucher')->with('error', 'Voucher tidak ditemukan');
        }

        $rules = [
            'code' => 'nullable|string|max:64|regex:/^[A-Za-z0-9_-]+$/',
            'type' => 'required|in:nominal,percent',
            'value' => 'required|integer|min:1',
            'quota' => 'required|integer|min:1',
            'status' => 'nullable|in:active,inactive',
            'desc' => 'nullable|string|max:255',
        ];
        if ($request->input('type') === Promo::TYPE_PERCENT) {
            $rules['value'] = 'required|integer|min:1|max:99';
        }

        $validated = $request->validate($rules, [
            'code.regex' => 'Kode voucher hanya boleh berisi huruf, angka, garis bawah (_), atau tanda hubung (-).',
            'value.max' => 'Diskon persentase maksimal 99%.',
        ]);

        $customCode = strtoupper(trim((string) ($validated['code'] ?? '')));
        if ($customCode !== '' && strtoupper((string) $promo->code) !== $customCode) {
            $existing = Promo::findByCode($customCode);
            if ($existing && (int) $existing->id !== (int) $promo->id) {
                return redirect()->back()->withInput()->withErrors(['code' => 'Kode voucher sudah digunakan.']);
            }
            $promo->code = $customCode;
        }

        $promo->type = $validated['type'];
        $promo->value = (int) $validated['value'];
        $promo->quota = (int) $validated['quota'];
        if (isset($validated['status'])) {
            $promo->status = $validated['status'];
        }
        $desc = trim((string) ($validated['desc'] ?? ''));
        $promo->description = $desc !== '' ? $desc : $promo->description;
        $promo->save();

        return redirect('/adminpanel/voucher')->with('success', 'Voucher berhasil diubah');
    }

    /**
     * Remove the specified voucher/promo from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $promo = Promo::find($id);
        if (!$promo) {
            return redirect('/adminpanel/voucher')->with('error', 'Voucher tidak ditemukan');
        }
        $promo->delete();

        return redirect('/adminpanel/voucher')->with('success', 'Voucher berhasil dihapus');
    }
}
