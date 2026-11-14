<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaketController extends Controller
{
    // Menampilkan form input paket.
    public function create()
    {
        $pelanggan = Pelanggan::oldest('id')->get();

        return view('paket.create', compact('pelanggan'));
    }

    // Memeriksa data paket sebelum diproses lebih lanjut.
    public function validateInput(Request $request)
    {
        $validated = $request->validate([
            'pelanggan_id' => [
                'required',
                'integer',
                'exists:pelanggan,id',
            ],

            'nama_penerima' => [
                'required',
                'string',
                'max:100',
            ],

            'no_telepon_penerima' => [
                'required',
                'regex:/^[0-9]+$/',
                'digits_between:10,15',
            ],

            'kota_tujuan' => [
                'required',
                'string',
                'max:100',
            ],

            'alamat_tujuan' => [
                'required',
                'string',
                'max:500',
            ],

            'berat_aktual' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'jenis_layanan' => [
                'required',
                Rule::in(['Reguler', 'Express']),
            ],

            'is_cod' => [
                'required',
                Rule::in(['0', '1']),
            ],

            'nilai_cod' => [
                'nullable',
                'prohibited_unless:is_cod,1',
                'required_if:is_cod,1',
                'integer',
                'min:1',
            ],
        ], [
            'pelanggan_id.required' => 'Nama pengirim wajib dipilih.',
            'pelanggan_id.exists' => 'Data pelanggan tidak ditemukan.',

            'nama_penerima.required' => 'Nama penerima wajib diisi.',
            'nama_penerima.max' => 'Nama penerima maksimal 100 karakter.',

            'no_telepon_penerima.required' => 'Nomor telepon penerima wajib diisi.',
            'no_telepon_penerima.regex' => 'Nomor telepon hanya boleh berisi angka.',
            'no_telepon_penerima.digits_between' => 'Nomor telepon harus terdiri dari 10 sampai 15 angka.',

            'kota_tujuan.required' => 'Kota tujuan wajib diisi.',
            'kota_tujuan.max' => 'Kota tujuan maksimal 100 karakter.',

            'alamat_tujuan.required' => 'Alamat tujuan wajib diisi.',
            'alamat_tujuan.max' => 'Alamat tujuan maksimal 500 karakter.',

            'berat_aktual.required' => 'Berat paket wajib diisi.',
            'berat_aktual.numeric' => 'Berat paket harus berupa angka.',
            'berat_aktual.gt' => 'Berat paket harus lebih dari 0 kg.',

            'jenis_layanan.required' => 'Jenis layanan wajib dipilih.',
            'jenis_layanan.in' => 'Jenis layanan tidak valid.',

            'is_cod.required' => 'Jenis pembayaran wajib dipilih.',
            'is_cod.in' => 'Jenis pembayaran tidak valid.',

            'nilai_cod.required_if' => 'Nilai COD wajib diisi jika menggunakan COD.',
            'nilai_cod.integer' => 'Nilai COD harus berupa angka bulat.',
            'nilai_cod.min' => 'Nilai COD minimal Rp1.',
        ]);


        return redirect()
            ->route('admin.paket.create')
            ->withInput()
            ->with('success_validasi', 'Data paket berhasil melewati validasi.');
    }
}