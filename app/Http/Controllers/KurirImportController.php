<?php

namespace App\Http\Controllers;

use App\Models\Kurir;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class KurirImportController extends Controller
{
    public function index()
    {
        return view('kurir.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $handle = fopen($request->file('file_csv')->getRealPath(), 'r');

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

        $requiredColumns = ['kode', 'nama', 'telepon'];
        $columns = [];

        foreach ($requiredColumns as $field) {
            $position = array_search($field, $header, true);

            if ($position === false) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'file_csv' => 'Kolom wajib CSV kurir adalah kode, nama, dan telepon.',
                ]);
            }

            $columns[$field] = $position;
        }

        $result = [
            'berhasil' => 0,
            'sudah_ada' => 0,
            'gagal' => 0,
            'detail_gagal' => [],
        ];

        $seenPhones = [];
        $seenCodes = [];
        $rowNumber = 1;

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

                $csvCode = strtoupper(trim(
                    (string) ($row[$columns['kode']] ?? '')
                ));

                $name = Str::title(mb_strtolower(trim(
                    (string) ($row[$columns['nama']] ?? '')
                )));

                $phone = $this->normalizePhone(
                    (string) ($row[$columns['telepon']] ?? '')
                );

                if ($csvCode === '' || $name === '' || $phone === '') {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Kode, nama, dan telepon wajib diisi.'
                    );

                    continue;
                }

                if (!preg_match('/^KUR-\d{2,3}$/', $csvCode)) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Format kode kurir tidak sesuai. Contoh: KUR-01.'
                    );

                    continue;
                }

                if (!preg_match('/^08\d{8,13}$/', $phone)) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        'Nomor telepon tidak valid setelah dinormalisasi.'
                    );

                    continue;
                }

                if (
                    isset($seenCodes[$csvCode]) ||
                    isset($seenPhones[$phone])
                ) {
                    $result['sudah_ada']++;
                    continue;
                }

                $seenCodes[$csvCode] = true;
                $seenPhones[$phone] = true;

                $existing = Kurir::with('user')
                    ->get()
                    ->first(function ($kurir) use ($phone) {
                        return $this->normalizePhone(
                            $kurir->no_telepon
                        ) === $phone;
                    });

                if ($existing) {
                    if (!$existing->user) {
                        $this->addFailure(
                            $result,
                            $rowNumber,
                            'Data kurir ditemukan tetapi akun penggunanya tidak tersedia.'
                        );

                        continue;
                    }

                    $usernameOwner = User::where(
                        'username',
                        $csvCode
                    )->first();

                    if (
                        $usernameOwner &&
                        $usernameOwner->id !== $existing->user->id
                    ) {
                        $this->addFailure(
                            $result,
                            $rowNumber,
                            "Username {$csvCode} sudah digunakan akun lain."
                        );

                        continue;
                    }

                    $existing->user->update([
                        'username' => $csvCode,
                    ]);

                    $result['sudah_ada']++;

                    continue;
                }

                if (User::where('username', $csvCode)->exists()) {
                    $this->addFailure(
                        $result,
                        $rowNumber,
                        "Username {$csvCode} sudah digunakan akun lain."
                    );

                    continue;
                }

                $internalCode = $this->generateInternalCourierCode();

                $user = User::create([
                    'name' => $name,
                    'username' => $csvCode,
                    'email' => strtolower($csvCode) . '@kurir.test',
                    'password' => Hash::make(Str::random(48)),
                    'role' => 'kurir',
                    'force_change_password' => true,
                    'is_active' => true,
                ]);

                $user->kurir()->create([
                    'kode_kurir' => $internalCode,
                    'no_telepon' => $phone,
                    'alamat' => null,
                ]);

                $result['berhasil']++;
            }

            DB::commit();
        } catch (\Throwable $exception) {
            DB::rollBack();
            fclose($handle);

            throw $exception;
        }

        fclose($handle);

        return redirect()
            ->route('admin.kurir.import')
            ->with('import_result', $result);
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', trim($phone));

        $phone = ltrim($phone, '+');

        if (str_starts_with($phone, '62')) {
            $phone = '0' . substr($phone, 2);
        }

        return $phone;
    }

    private function generateInternalCourierCode(): string
    {
        $year = now()->year;

        $codes = Kurir::where(
            'kode_kurir',
            'like',
            "KUR-%-{$year}"
        )
            ->lockForUpdate()
            ->pluck('kode_kurir');

        $lastNumber = 0;

        foreach ($codes as $code) {
            if (preg_match(
                '/^KUR-(\d+)-' . $year . '$/',
                $code,
                $matches
            )) {
                $lastNumber = max(
                    $lastNumber,
                    (int) $matches[1]
                );
            }
        }

        return 'KUR-' .
            str_pad(
                (string) ($lastNumber + 1),
                3,
                '0',
                STR_PAD_LEFT
            ) .
            '-' . $year;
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
