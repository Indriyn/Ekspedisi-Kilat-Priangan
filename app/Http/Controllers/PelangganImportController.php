<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PelangganImportController extends Controller
{
    /**
     * Menampilkan halaman import CSV pelanggan.
     */
    public function index()
    {
        return view('pelanggan.import');
    }

    /**
     * Memproses file CSV pelanggan.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_csv' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:5120',
            ],
        ], [
            'file_csv.required' => 'File CSV wajib dipilih.',
            'file_csv.file' => 'File yang diunggah tidak valid.',
            'file_csv.mimes' => 'File harus berformat CSV.',
            'file_csv.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $file = $request->file('file_csv');
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'file_csv' => 'File CSV tidak dapat dibaca.',
            ]);
        }

        $header = fgetcsv($handle);

        if (!$header) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file_csv' => 'File CSV kosong atau tidak memiliki header.',
            ]);
        }

        // Membersihkan BOM dan spasi pada header.
        $header = array_map(function ($item) {
            return strtolower(trim(
                preg_replace('/^\xEF\xBB\xBF/', '', (string) $item)
            ));
        }, $header);

        // Menyesuaikan nama kolom CSV.
        $alias = [
            'nama' => ['nama', 'nama_pelanggan'],
            'telepon' => ['telepon', 'no_telepon', 'nomor_telepon'],
            'alamat' => ['alamat'],
            'kota' => ['kota', 'kota_pelanggan'],
        ];

        $kolom = [];

        foreach ($alias as $field => $alternatives) {
            foreach ($alternatives as $alternative) {
                $posisi = array_search($alternative, $header, true);

                if ($posisi !== false) {
                    $kolom[$field] = $posisi;
                    break;
                }
            }
        }

        foreach (['nama', 'telepon', 'alamat', 'kota'] as $field) {
            if (!isset($kolom[$field])) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file_csv' => 'Kolom CSV tidak lengkap. Kolom yang dibutuhkan: nama, telepon, alamat, dan kota.',
                ]);
            }
        }

        $berhasil = 0;
        $duplikat = 0;
        $gagal = 0;
        $detailGagal = [];
        $nomorBaris = 1;

        // Menyimpan nomor telepon yang sudah ditemukan dalam file.
        $teleponDalamFile = [];

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $nomorBaris++;

                // Melewati baris kosong.
                if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                    continue;
                }

                $nama = trim((string) ($row[$kolom['nama']] ?? ''));
                $teleponAsli = trim((string) ($row[$kolom['telepon']] ?? ''));
                $alamat = trim((string) ($row[$kolom['alamat']] ?? ''));
                $kota = trim((string) ($row[$kolom['kota']] ?? ''));

                $telepon = $this->normalisasiTelepon($teleponAsli);

                // Memeriksa kelengkapan data.
                if ($nama === '' || $telepon === '' || $alamat === '' || $kota === '') {
                    $gagal++;
                    $detailGagal[] = [
                        'baris' => $nomorBaris,
                        'alasan' => 'Nama, telepon, alamat, dan kota wajib diisi.',
                    ];
                    continue;
                }

                // Memeriksa format nomor telepon.
                if (!preg_match('/^08[0-9]{8,13}$/', $telepon)) {
                    $gagal++;
                    $detailGagal[] = [
                        'baris' => $nomorBaris,
                        'alasan' => 'Nomor telepon tidak valid.',
                    ];
                    continue;
                }

                if (mb_strlen($nama) > 100 || mb_strlen($alamat) > 500 || mb_strlen($kota) > 100) {
                    $gagal++;
                    $detailGagal[] = [
                        'baris' => $nomorBaris,
                        'alasan' => 'Nama, alamat, atau kota melebihi batas karakter.',
                    ];
                    continue;
                }

                // Memeriksa duplikat dalam file yang sama.
                if (isset($teleponDalamFile[$telepon])) {
                    $duplikat++;
                    continue;
                }

                $teleponDalamFile[$telepon] = true;

                // Memeriksa duplikat di database.
                $sudahAda = Pelanggan::where('no_telepon', $telepon)->exists();

                if ($sudahAda) {
                    $duplikat++;
                    continue;
                }

                Pelanggan::create([
                    'nama_pelanggan' => Str::title(mb_strtolower($nama)),
                    'no_telepon' => $telepon,
                    'alamat' => $alamat,
                    'kota' => Str::title(mb_strtolower($kota)),
                ]);

                $berhasil++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);

            throw $e;
        }

        fclose($handle);

        return redirect()
            ->route('admin.pelanggan.import')
            ->with('import_result', [
                'berhasil' => $berhasil,
                'duplikat' => $duplikat,
                'gagal' => $gagal,
                'detail_gagal' => $detailGagal,
            ]);
    }

    /**
     * Menormalisasi nomor telepon Indonesia.
     */
    private function normalisasiTelepon(string $telepon): string
    {
        // Menghapus spasi, tanda hubung, dan tanda kurung.
        $telepon = preg_replace('/[\s\-\(\)]/', '', $telepon);

        // Menghapus tanda + di awal nomor.
        $telepon = ltrim($telepon, '+');

        if (str_starts_with($telepon, '62')) {
            $telepon = '0' . substr($telepon, 2);
        }

        return $telepon;
    }
}
