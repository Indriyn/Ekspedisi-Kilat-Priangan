<?php

namespace App\Http\Controllers;

use App\Models\Paket;
use App\Models\RiwayatStatus;
use App\Models\Pelanggan;
use App\Models\Zona;
use App\Services\ResiGenerator;
use App\Services\PaketCalculationService;
use App\Services\PaketStatusService;
use App\Models\Kurir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaketController extends Controller
{ 
    // Mengubah status paket menggunakan PaketStatusService.
    public function updateStatus(
        Request $request,
        Paket $paket,
        PaketStatusService $statusService
    ) {
        $validated = $request->validate([
            'status_paket' => [
                'required',
                Rule::in(['Transit', 'Dikirim']),
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:500',
            ],
        ], [
            'status_paket.required' => 'Status paket wajib dipilih.',
            'status_paket.in' => 'Status paket yang dipilih tidak valid.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        // Menyerahkan proses perubahan status kepada Service.
        $statusService->ubahStatus(
            $paket,
            $validated['status_paket'],
            $validated['catatan'] ?? null,
            Auth::id()
        );

        return redirect()
            ->route('admin.paket.show', $paket->id)
            ->with(
                'success',
                'Status paket berhasil diubah menjadi ' .
                $validated['status_paket'] . '.'
            );
    }

    // Menampilkan daftar seluruh paket.
    public function index(Request $request)
    {
        $query = Paket::with([
            'pelanggan',
            'zona',
            'penugasan' => function ($query) {
                $query->whereNull('tanggal_selesai')
                    ->with('kurir');
            },
        ]);

        // Pencarian berdasarkan nomor resi atau nama penerima.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('nomor_resi', 'like', "%{$search}%")
                    ->orWhere('nama_penerima', 'like', "%{$search}%");
            });
        }

        // Paket paling lama ditampilkan terlebih dahulu.
        $paket = $query->oldest('id')
            ->paginate(10)
            ->withQueryString();

        return view('paket.index', compact('paket'));
    }

    // Menampilkan halaman khusus Penugasan Kurir.
    public function penugasan(Request $request)
    {
        $query = Paket::with([
            'pelanggan',
            'penugasanTerakhir.kurir.user',
        ])
            ->where(function ($q) {
                $q->where('status_paket', 'Transit')
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('status_paket', 'Gagal Kirim')
                            ->where('jumlah_gagal', 1);
                    });
            })
            ->whereDoesntHave('penugasan', function ($q) {
                $q->whereNull('tanggal_selesai');
            });

        // Pencarian nomor resi, penerima, atau kota tujuan.
        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('nomor_resi', 'like', "%{$search}%")
                    ->orWhere('nama_penerima', 'like', "%{$search}%")
                    ->orWhere('kota_tujuan', 'like', "%{$search}%");
            });
        }

        $jumlahMenunggu = (clone $query)->count();

        $paket = $query->oldest('id')
            ->paginate(10)
            ->withQueryString();

        // Mengambil kurir aktif yang belum mencapai kapasitas.
        $kurir = Kurir::whereHas('user', function ($q) {
            $q->where('role', 'kurir')
                ->where('is_active', true);
        })
            ->with('user')
            ->withCount([
                'penugasan as jumlah_paket_dikirim' => function ($q) {
                    $q->whereNull('tanggal_selesai')
                        ->whereHas('paket', function ($paketQuery) {
                            $paketQuery->where('status_paket', 'Dikirim');
                        });
                },
            ])
            ->having('jumlah_paket_dikirim', '<', 20)
            ->oldest('id')
            ->get();

        return view('paket.penugasan', compact(
            'paket',
            'kurir',
            'jumlahMenunggu'
        ));
    }

    public function show(Paket $paket)
    {
        $paket->load([
            'pelanggan',
            'zona',
            'riwayatStatus' => function ($query) {
                $query->orderBy('created_at', 'asc');
            },
            'penugasan' => function ($query) {
                $query->orderBy('tanggal_penugasan', 'asc');
            },
            'penugasan.kurir.user',
            'penugasan.admin',
        ]);

        $kurir = Kurir::whereHas('user', function ($query) {
        $query->where('role', 'kurir')
            ->where('is_active', true);
    })
        ->with('user')
        ->withCount([
            'penugasan as jumlah_paket_dikirim' => function ($query) {
                $query->whereNull('tanggal_selesai')
                    ->whereHas('paket', function ($paketQuery) {
                        $paketQuery->where('status_paket', 'Dikirim');
                    });
            },
        ])
        ->having('jumlah_paket_dikirim', '<', 20)
        ->oldest('id')
        ->get();

        return view('paket.show', compact('paket', 'kurir'));
    }

    public function assignKurir(Request $request, Paket $paket)
    {
        $validated = $request->validate([
            'kurir_id' => [
                'required',
                'integer',
                'exists:kurir,id',
            ],

            'source' => [
                'nullable',
                'in:penugasan',
            ],
        ], [
            'kurir_id.required' => 'Kurir wajib dipilih.',
            'kurir_id.exists' => 'Data kurir tidak ditemukan.',
        ]);

        DB::transaction(function () use ($paket, $validated) {

            $paketTerkunci = Paket::whereKey($paket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $penugasanUlang = (
                $paketTerkunci->status_paket === 'Gagal Kirim' &&
                (int) $paketTerkunci->jumlah_gagal === 1
            );

            if (
                $paketTerkunci->status_paket !== 'Transit' &&
                !$penugasanUlang
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kurir_id' => 'Paket hanya dapat ditugaskan ketika berstatus Transit atau Gagal Kirim pertama.',
                ]);
            }

            $penugasanAktif = $paketTerkunci->penugasan()
                ->whereNull('tanggal_selesai')
                ->exists();

            if ($penugasanAktif) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kurir_id' => 'Paket masih memiliki penugasan kurir aktif.',
                ]);
            }

            $kurir = Kurir::whereKey($validated['kurir_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $kurir->load('user');

            if (
                !$kurir->user ||
                !$kurir->user->is_active ||
                $kurir->user->role !== 'kurir'
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kurir_id' => 'Kurir tidak aktif atau akun kurir tidak valid.',
                ]);
            }

            $jumlahPaketAktif = $kurir->penugasan()
                ->whereNull('tanggal_selesai')
                ->whereHas('paket', function ($query) {
                    $query->where('status_paket', 'Dikirim');
                })
                ->count();

            if ($jumlahPaketAktif >= 20) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kurir_id' => 'Kurir sudah menangani maksimal 20 paket Dikirim. Silakan pilih kurir lain.',
                ]);
            }

            // Membuat penugasan kurir baru.
            $paketTerkunci->penugasan()->create([
                'kurir_id' => $kurir->id,
                'admin_user_id' => Auth::id(),
                'tanggal_penugasan' => now(),
                'tanggal_selesai' => null,
            ]);

            // Jika penugasan ulang, paket kembali menjadi Dikirim.
            if ($penugasanUlang) {
                $paketTerkunci->update([
                    'status_paket' => 'Dikirim',
                ]);

                RiwayatStatus::create([
                    'paket_id' => $paketTerkunci->id,
                    'actor_user_id' => Auth::id(),
                    'status' => 'Dikirim',
                    'catatan' => 'Paket dikirim ulang setelah penugasan kurir baru.',
                    'created_at' => now(),
                ]);
            }
        });

        if (($validated['source'] ?? null) === 'penugasan') {
            return redirect()
                ->route('admin.penugasan.index')
                ->with('success', 'Kurir berhasil ditugaskan untuk paket ini.');
        }

        return redirect()
            ->route('admin.paket.show', $paket->id)
            ->with('success', 'Kurir berhasil ditugaskan untuk paket ini.');
    }


    // Menampilkan form input paket.
    public function create()
    {
        $pelanggan = Pelanggan::oldest('id')->get();

        return view('paket.create', compact('pelanggan'));
    }

    // Memvalidasi data, menghitung ongkir, dan menyimpan paket.
    public function validateInput(
        Request $request,
        PaketCalculationService $calculator,
        ResiGenerator $resiGenerator
    ) {
        $validated = $request->validate([
            'zona_id' => [
                'required',
                'integer',
                'exists:zona,id',
            ],

            'zona_manual' => [
                'required',
                'in:0,1',
            ],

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
            'zona_id.required' => 'Zona pengiriman wajib diperiksa dan dipilih terlebih dahulu.',
            'zona_id.exists' => 'Zona pengiriman tidak ditemukan.',

            'zona_manual.required' => 'Status zona manual wajib ditentukan.',
            'zona_manual.in' => 'Status zona manual tidak valid.',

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
            'nilai_cod.prohibited_unless' => 'Nilai COD hanya boleh diisi jika menggunakan COD.',
            'nilai_cod.integer' => 'Nilai COD harus berupa angka bulat.',
            'nilai_cod.min' => 'Nilai COD minimal Rp1.',
        ]);

        // Memastikan zona tersedia di database.
        Zona::findOrFail($validated['zona_id']);

        // Menghitung ulang di server agar nilai yang disimpan
        // tidak bergantung pada hasil perhitungan dari browser.
        $hasilPerhitungan = $calculator->hitung($validated);

        // Tombol Hitung Ongkir dan COD hanya menampilkan hasil.
        if ($request->input('aksi') !== 'simpan') {
            return redirect()
                ->route('admin.paket.create')
                ->withInput()
                ->with('hasil_perhitungan', $hasilPerhitungan)
                ->with('success_validasi', 'Data paket berhasil divalidasi dan dihitung.')
                ->withFragment('hasil-perhitungan');
        }

        // Tombol Simpan Paket menyimpan paket dan riwayat awal.
        $paket = DB::transaction(function () use (
            $validated,
            $hasilPerhitungan,
            $resiGenerator
        ) {
            // Membuat nomor resi otomatis.
            $nomorResi = $resiGenerator->generate();

            // Menyimpan data paket.
            $paket = Paket::create([
                'pelanggan_id' => $validated['pelanggan_id'],
                'nomor_resi' => $nomorResi,

                'nama_penerima' => $validated['nama_penerima'],
                'no_telepon_penerima' => $validated['no_telepon_penerima'],
                'kota_tujuan' => $validated['kota_tujuan'],
                'alamat_tujuan' => $validated['alamat_tujuan'],

                'zona_id' => $validated['zona_id'],
                'zona_manual' => $validated['zona_manual'] === '1',

                'berat_aktual' => $hasilPerhitungan['berat_aktual'],
                'berat_tagih' => $hasilPerhitungan['berat_tagih'],

                'jenis_layanan' => $hasilPerhitungan['jenis_layanan'],

                // Menyimpan tarif per kg saat paket dibuat.
                'tarif_per_kg_snapshot' => $hasilPerhitungan['tarif_per_kg'],

                'ongkir' => $hasilPerhitungan['ongkir'],

                'is_cod' => $validated['is_cod'] === '1',
                'nilai_cod' => $validated['is_cod'] === '1'
                    ? $validated['nilai_cod']
                    : 0,
                'biaya_cod' => $hasilPerhitungan['biaya_cod'],

                'jumlah_gagal' => 0,
                'status_paket' => 'Diterima',
                'tanggal_masuk' => now()->toDateString(),
            ]);

            // Membuat riwayat status pertama.
            RiwayatStatus::create([
                'paket_id' => $paket->id,
                'actor_user_id' => Auth::id(),
                'status' => 'Diterima',
                'catatan' => 'Paket berhasil dibuat oleh Admin.',
                'created_at' => now(),
            ]);

            return $paket;
        });

        return redirect()
            ->route('admin.paket.create')
            ->with('success', 'Paket berhasil disimpan dengan nomor resi ' . $paket->nomor_resi . '.');
    }

    // Memeriksa zona kota tujuan melalui API perusahaan.
    public function cekZona(Request $request)
    {
        $validated = $request->validate([
            'kota_tujuan' => [
                'required',
                'string',
                'max:100',
            ],
        ], [
            'kota_tujuan.required' => 'Kota tujuan wajib diisi.',
            'kota_tujuan.max' => 'Kota tujuan maksimal 100 karakter.',
        ]);

        $kota = trim($validated['kota_tujuan']);

        // Mengambil konfigurasi API dari services.php.
        $url = rtrim(config('services.ekspedisi.url') ?? '', '/');
        $apiKey = config('services.ekspedisi.api_key');

        // Jika konfigurasi tidak tersedia, gunakan zona manual.
        if (!$url || !$apiKey) {
            return $this->zonaManual(
                'Konfigurasi API tidak tersedia. Silakan pilih zona secara manual.'
            );
        }

        try {
            // Laravel menghubungi API perusahaan.
            $response = Http::acceptJson()
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                ])
                ->connectTimeout(5)
                ->timeout(10)
                ->get($url . '/wilayah', [
                    'kota' => $kota,
                ]);

            // API key salah atau layanan mengalami masalah.
            if (
                $response->status() === 401 ||
                $response->serverError()
            ) {
                return $this->zonaManual(
                    'Layanan wilayah tidak tersedia. Silakan pilih zona secara manual.'
                );
            }

            // Kota kosong atau permintaan tidak valid.
            if ($response->status() === 400) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permintaan tidak valid. Periksa kota tujuan.',
                ], 422);
            }

            // Status selain 200 dianggap layanan tidak tersedia.
            if (!$response->successful()) {
                return $this->zonaManual(
                    'Layanan wilayah tidak dapat digunakan. Silakan pilih zona secara manual.'
                );
            }

            $data = $response->json();

            // Jika respons tidak memiliki zona atau zona bernilai null.
            if (
                !is_array($data) ||
                !isset($data['zona']) ||
                $data['zona'] === null
            ) {
                return $this->zonaManual(
                    'Kota tidak ditemukan oleh layanan wilayah. Silakan pilih zona secara manual.'
                );
            }

            // Memastikan zona yang diterima berupa nomor 1 sampai 3.
            $nomorZona = filter_var(
                $data['zona'],
                FILTER_VALIDATE_INT
            );

            if (
                $nomorZona === false ||
                !in_array($nomorZona, [1, 2, 3], true)
            ) {
                return $this->zonaManual(
                    'Zona dari layanan tidak valid. Silakan pilih zona secara manual.'
                );
            }

            // Mencari zona yang sesuai di database lokal.
            $zona = Zona::where('nama_zona', 'Zona ' . $nomorZona)
                ->first();

            if (!$zona) {
                return $this->zonaManual(
                    'Data zona belum tersedia di database. Silakan pilih zona secara manual.'
                );
            }

            // Jika API berhasil menemukan zona.
            return response()->json([
                'success' => true,
                'zona_id' => $zona->id,
                'nama_zona' => $zona->nama_zona,
                'keterangan' => $zona->keterangan,
                'zona_manual' => false,
                'message' => 'Zona berhasil ditemukan melalui layanan wilayah.',
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('Koneksi API wilayah gagal.', [
                'message' => $e->getMessage(),
            ]);

            return $this->zonaManual(
                'Layanan wilayah tidak dapat dihubungi. Silakan pilih zona secara manual.'
            );

        } catch (\Throwable $e) {
            Log::error('Terjadi kesalahan saat memeriksa zona wilayah.', [
                'message' => $e->getMessage(),
            ]);

            return $this->zonaManual(
                'Terjadi kendala pada layanan wilayah. Silakan pilih zona secara manual.'
            );
        }
    }

    // Respons ketika Admin harus menentukan zona secara manual.
    private function zonaManual(string $pesan)
    {
        $zona = Zona::oldest('id')->get();

        return response()->json([
            'success' => true,
            'zona_manual' => true,
            'zona_id' => null,
            'nama_zona' => null,
            'message' => $pesan,
            'pilihan_zona' => $zona->map(function ($item) {
                return [
                    'id' => $item->id,
                    'nama_zona' => $item->nama_zona,
                    'keterangan' => $item->keterangan,
                ];
            })->values(),
        ]);
    }
}
