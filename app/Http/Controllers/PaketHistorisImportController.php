<?php

namespace App\Http\Controllers;

use App\Models\Kurir;
use App\Models\Paket;
use App\Models\Pelanggan;
use App\Models\RiwayatStatus;
use App\Models\SetoranCod;
use App\Models\Zona;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaketHistorisImportController extends Controller
{
    private const TARIFFS = [
        1 => 8000,
        2 => 12000,
        3 => 20000,
    ];

    public function index()
    {
        return view('paket.import-historis');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_csv' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:5120',
            ],
        ]);

        $handle = fopen(
            $request->file('file_csv')->getRealPath(),
            'r'
        );

        if (!$handle) {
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

        $header = array_map(function ($value) {
            return strtolower(trim(
                preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)
            ));
        }, $header);

        $requiredColumns = [
            'no_resi',
            'tanggal_terima',
            'pengirim',
            'penerima',
            'telepon_penerima',
            'kota_tujuan',
            'berat_kg',
            'layanan',
            'status',
            'kode_kurir',
            'nilai_cod',
        ];

        $columns = [];

        foreach ($requiredColumns as $field) {
            $position = array_search($field, $header, true);

            if ($position === false) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file_csv' => 'Kolom CSV paket historis tidak lengkap. Gunakan file asli perusahaan.',
                ]);
            }

            $columns[$field] = $position;
        }

        $result = [
            'berhasil' => 0,
            'duplikat' => 0,
            'gagal' => 0,
            'perlu_verifikasi' => 0,
            'zona_manual' => 0,
            'detail_gagal' => [],
        ];

        $seenResi = [];
        $rowNumber = 1;
        $adminId = Auth::id();

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if (count(array_filter(
                    $row,
                    fn ($value) => trim((string) $value) !== ''
                )) === 0) {
                    continue;
                }

                $values = [];

                foreach ($columns as $field => $position) {
                    $values[$field] = trim(
                        (string) ($row[$position] ?? '')
                    );
                }

                $resi = strtoupper($values['no_resi']);

                if ($resi === '') {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Nomor resi wajib diisi.'
                    );

                    continue;
                }

                if (
                    isset($seenResi[$resi]) ||
                    Paket::where('nomor_resi', $resi)->exists()
                ) {
                    $result['duplikat']++;

                    continue;
                }

                $seenResi[$resi] = true;

                $date = \DateTime::createFromFormat(
                    '!Y-m-d',
                    $values['tanggal_terima']
                );

                if (
                    !$date ||
                    $date->format('Y-m-d') !== $values['tanggal_terima']
                ) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Tanggal terima harus berformat YYYY-MM-DD.'
                    );

                    continue;
                }

                $status = $this->normalizeStatus(
                    $values['status']
                );

                $service = $this->normalizeService(
                    $values['layanan']
                );

                $phone = $this->normalizePhone(
                    $values['telepon_penerima']
                );

                $weightMissing = $values['berat_kg'] === '';

                $weight = $weightMissing
                    ? null
                    : (float) str_replace(
                        ',',
                        '.',
                        $values['berat_kg']
                    );

                $codValue = is_numeric($values['nilai_cod'])
                    ? (int) $values['nilai_cod']
                    : null;

                if (!$status || !$service) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Status atau jenis layanan tidak dikenali.'
                    );

                    continue;
                }

                if (!preg_match('/^08\d{8,13}$/', $phone)) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Nomor telepon penerima tidak valid.'
                    );

                    continue;
                }

                if (
                    !$weightMissing &&
                    ($weight <= 0 || !is_finite($weight))
                ) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Berat harus lebih dari 0 kg atau dikosongkan untuk verifikasi.'
                    );

                    continue;
                }

                if ($codValue === null || $codValue < 0) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Nilai COD harus berupa angka nol atau lebih.'
                    );

                    continue;
                }

                $senderName = $this->normalizeName(
                    $values['pengirim']
                );

                $customerMatches = Pelanggan::all()->filter(
                    function ($customer) use ($senderName) {
                        return $this->normalizeName(
                            $customer->nama_pelanggan
                        ) === $senderName;
                    }
                );

                if ($customerMatches->count() !== 1) {
                    $reason = $customerMatches->isEmpty()
                        ? 'Pelanggan pengirim tidak ditemukan. Import pelanggan.csv terlebih dahulu.'
                        : 'Nama pengirim cocok dengan lebih dari satu pelanggan. Periksa data pelanggan.';

                    $this->addFailure(
                        $result,
                        $rowNumber,
                        $reason
                    );

                    continue;
                }

                $customer = $customerMatches->first();

                $courier = $this->findCourierByCompanyCode(
                    $values['kode_kurir']
                );

                if (!$courier) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Kurir tidak ditemukan. Import kurir.csv terlebih dahulu dan pastikan kode perusahaan cocok.'
                    );

                    continue;
                }

                $zone = $this->lookupZone(
                    $values['kota_tujuan']
                );

                $zoneManual = $zone === null;

                $zoneNumber = null;

                if ($zone) {
                    if (preg_match(
                        '/^Zona ([1-3])$/',
                        $zone->nama_zona,
                        $matches
                    )) {
                        $zoneNumber = (int) $matches[1];
                    }
                }

                $rate = $zoneNumber
                    ? self::TARIFFS[$zoneNumber]
                    : null;

                $billableWeight = $weightMissing
                    ? null
                    : max(1, (int) ceil($weight));

                $shippingCost = null;

                if (
                    $rate !== null &&
                    $billableWeight !== null
                ) {
                    $shippingCost = $billableWeight * $rate;

                    if ($service === 'Express') {
                        $shippingCost = (int) ceil(
                            $shippingCost * 1.5
                        );
                    }
                }

                $isCod = $codValue > 0;

                $codFee = $isCod
                    ? max(2000, (int) ceil($codValue * 0.02))
                    : 0;

                $needsReview = $weightMissing || $zoneManual;

                $package = Paket::create([
                    'pelanggan_id' => $customer->id,
                    'nomor_resi' => $resi,
                    'nama_penerima' => Str::title(
                        mb_strtolower($values['penerima'])
                    ),
                    'no_telepon_penerima' => $phone,
                    'kota_tujuan' => Str::title(
                        mb_strtolower($values['kota_tujuan'])
                    ),
                    'alamat_tujuan' => null,
                    'zona_id' => $zone?->id,
                    'zona_manual' => $zoneManual,
                    'berat_aktual' => $weight,
                    'berat_tagih' => $billableWeight,
                    'jenis_layanan' => $service,
                    'tarif_per_kg_snapshot' => $rate,
                    'ongkir' => $shippingCost,
                    'is_cod' => $isCod,
                    'nilai_cod' => $isCod ? $codValue : 0,
                    'biaya_cod' => $codFee,
                    'jumlah_gagal' => 0,
                    'status_paket' => $status,
                    'tanggal_masuk' => $date->format('Y-m-d'),
                    'perlu_verifikasi' => $needsReview,
                ]);

                RiwayatStatus::create([
                    'paket_id' => $package->id,
                    'actor_user_id' => $adminId,
                    'status' => $status,
                    'catatan' => 'Status awal diimpor dari data historis perusahaan.',
                    'created_at' => $date->format('Y-m-d') . ' 00:00:00',
                ]);

                $assignmentIsActive = $status === 'Dikirim';

                $package->penugasan()->create([
                    'kurir_id' => $courier->id,
                    'admin_user_id' => $adminId,
                    'tanggal_penugasan' => $date->format('Y-m-d') . ' 00:00:00',
                    'tanggal_selesai' => $assignmentIsActive
                        ? null
                        : now(),
                ]);

                if ($isCod && $status === 'Terkirim') {
                    SetoranCod::create([
                        'paket_id' => $package->id,
                        'admin_user_id' => $adminId,
                        'jumlah_setoran' => $codValue,
                        'tanggal_setoran' => now(),
                    ]);
                }

                $result['berhasil']++;

                if ($weightMissing) {
                    $result['perlu_verifikasi']++;
                }

                if ($zoneManual) {
                    $result['zona_manual']++;
                }
            }

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();
            fclose($handle);

            throw $exception;
        }

        fclose($handle);

        return redirect()
            ->route('admin.paket.import-historis')
            ->with('import_result', $result);
    }

    private function lookupZone(string $city): ?Zona
    {
        $url = rtrim(
            (string) config('services.ekspedisi.url'),
            '/'
        );

        $key = config('services.ekspedisi.api_key');

        if (!$url || !$key) {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $key,
                ])
                ->connectTimeout(3)
                ->timeout(5)
                ->get($url . '/wilayah', [
                    'kota' => $city,
                ]);

            $number = $response->json('zona');

            if (
                !$response->successful() ||
                !in_array((int) $number, [1, 2, 3], true)
            ) {
                return null;
            }

            return Zona::where(
                'nama_zona',
                'Zona ' . (int) $number
            )->first();
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function findCourierByCompanyCode(
        string $companyCode
    ): ?Kurir {
        $user = User::where(
            'username',
            strtoupper(trim($companyCode))
        )
            ->where('role', 'kurir')
            ->first();

        if (!$user) {
            return null;
        }

        return $user->kurir;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace(
            '/[\s\-\(\)]/',
            '',
            trim($phone)
        );

        $phone = ltrim($phone, '+');

        if (str_starts_with($phone, '62')) {
            $phone = '0' . substr($phone, 2);
        }

        return $phone;
    }

    private function normalizeName(string $name): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($name))
        );
    }

    private function normalizeStatus(string $status): ?string
    {
        $allowedStatuses = [
            'Diterima',
            'Transit',
            'Dikirim',
            'Terkirim',
            'Retur',
        ];

        foreach ($allowedStatuses as $allowed) {
            if (
                mb_strtolower(trim($status)) ===
                mb_strtolower($allowed)
            ) {
                return $allowed;
            }
        }

        return null;
    }

    private function normalizeService(string $service): ?string
    {
        return match (mb_strtolower(trim($service))) {
            'reguler', 'regular' => 'Reguler',
            'express', 'ekspres' => 'Express',
            default => null,
        };
    }

    private function addFailure(
        array &$result,
        int $row,
        string $reason
    ): void {
        $result['gagal']++;

        $result['detail_gagal'][] = [
            'baris' => $row,
            'alasan' => $reason,
        ];
    }
}
