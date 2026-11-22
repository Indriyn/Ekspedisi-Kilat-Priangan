import 'package:flutter/material.dart';

import '../models/paket_model.dart';
import '../services/api_service.dart';
import '../services/paket_service.dart';

class DetailPaketScreen extends StatefulWidget {
  final int paketId;

  const DetailPaketScreen({super.key, required this.paketId});

  @override
  State<DetailPaketScreen> createState() => _DetailPaketScreenState();
}

class _DetailPaketScreenState extends State<DetailPaketScreen> {
  static const Color primaryColor = Color(0xFFB82F59);
  static const Color backgroundColor = Color(0xFFFFFAF5);

  late final PaketService _paketService;

  PaketModel? _paket;
  bool _isLoading = true;
  String? _errorMessage;
  bool _isSubmittingStatus = false;

  @override
  void initState() {
    super.initState();

    _paketService = PaketService(apiService: ApiService());

    _loadDetail();
  }

  @override
  void dispose() {
    _paketService.dispose();
    super.dispose();
  }

  Future<void> _loadDetail() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await _paketService.getDetailPaket(widget.paketId);

      if (!mounted) return;

      setState(() {
        _paket = result;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;

      setState(() {
        _errorMessage = e.message;
        _isLoading = false;
      });
    } catch (_) {
      if (!mounted) return;

      setState(() {
        _errorMessage = 'Gagal mengambil detail paket.';
        _isLoading = false;
      });
    }
  }

  Future<String?> _showCatatanDialog({required bool wajib}) async {
    final controller = TextEditingController();
    final formKey = GlobalKey<FormState>();

    final result = await showDialog<String>(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) => AlertDialog(
        title: Text(wajib ? 'Laporkan Gagal Kirim' : 'Konfirmasi Terkirim'),
        content: Form(
          key: formKey,
          child: TextFormField(
            controller: controller,
            maxLines: 3,
            maxLength: 500,
            decoration: InputDecoration(
              hintText: wajib
                  ? 'Jelaskan alasan paket gagal dikirim.'
                  : 'Catatan tambahan (opsional).',
              border: const OutlineInputBorder(),
            ),
            validator: (value) {
              final text = value?.trim() ?? '';
              if (wajib && text.isEmpty) return 'Catatan wajib diisi.';
              if (text.length > 500) return 'Maksimal 500 karakter.';
              return null;
            },
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () {
              if (formKey.currentState!.validate()) {
                Navigator.pop(dialogContext, controller.text.trim());
              }
            },
            child: Text(wajib ? 'Kirim Laporan' : 'Konfirmasi'),
          ),
        ],
      ),
    );

    controller.dispose();
    return result;
  }

  Future<void> _konfirmasiTerkirim() async {
    final catatan = await _showCatatanDialog(wajib: false);
    if (catatan == null || !mounted) return;

    setState(() => _isSubmittingStatus = true);
    try {
      await _paketService.konfirmasiTerkirim(
        paketId: widget.paketId,
        catatan: catatan.isEmpty ? null : catatan,
      );
      if (!mounted) return;
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) _showStatusMessage(e.message, isError: true);
    } catch (_) {
      if (mounted) {
        _showStatusMessage(
          'Gagal mengonfirmasi paket terkirim.',
          isError: true,
        );
      }
    } finally {
      if (mounted) setState(() => _isSubmittingStatus = false);
    }
  }

  Future<void> _laporkanGagalKirim() async {
    final catatan = await _showCatatanDialog(wajib: true);
    if (catatan == null || !mounted) return;

    setState(() => _isSubmittingStatus = true);
    try {
      await _paketService.laporkanGagalKirim(
        paketId: widget.paketId,
        catatan: catatan,
      );
      if (!mounted) return;
      Navigator.pop(context, true);
    } on ApiException catch (e) {
      if (mounted) _showStatusMessage(e.message, isError: true);
    } catch (_) {
      if (mounted) {
        _showStatusMessage('Gagal mencatat pengiriman gagal.', isError: true);
      }
    } finally {
      if (mounted) setState(() => _isSubmittingStatus = false);
    }
  }

  void _showStatusMessage(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? Colors.red.shade700 : Colors.green.shade700,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Widget _buildAksiPengiriman() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(17),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text(
            'Tindakan Pengiriman',
            style: TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.bold,
              color: Color(0xFF26334D),
            ),
          ),
          const SizedBox(height: 7),
          const Text(
            'Pilih tindakan sesuai hasil pengiriman paket.',
            style: TextStyle(fontSize: 12, color: Colors.grey),
          ),
          const SizedBox(height: 15),
          ElevatedButton.icon(
            onPressed: _isSubmittingStatus ? null : _konfirmasiTerkirim,
            icon: const Icon(Icons.check_circle_outline),
            label: const Text('Konfirmasi Terkirim'),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF2E7D32),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 13),
            ),
          ),
          const SizedBox(height: 9),
          OutlinedButton.icon(
            onPressed: _isSubmittingStatus ? null : _laporkanGagalKirim,
            icon: const Icon(Icons.warning_amber_rounded),
            label: const Text('Gagal Kirim'),
            style: OutlinedButton.styleFrom(
              foregroundColor: Colors.red,
              side: BorderSide(color: Colors.red.shade300),
              padding: const EdgeInsets.symmetric(vertical: 13),
            ),
          ),
          if (_isSubmittingStatus) ...[
            const SizedBox(height: 12),
            const Center(child: CircularProgressIndicator(color: primaryColor)),
          ],
        ],
      ),
    );
  }

  String _formatRupiah(num value) {
    final nominal = value.round().toString();

    final formatted = nominal.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+(?!\d))'),
      (match) => '${match[1]}.',
    );

    return 'Rp$formatted';
  }

  String _formatAngka(double? value, {String suffix = ''}) {
    if (value == null) return '-';

    return '${value.toStringAsFixed(value % 1 == 0 ? 0 : 2)}$suffix';
  }

  String _formatTanggal(String value) {
    if (value.isEmpty) return '-';

    try {
      final date = DateTime.parse(value).toLocal();

      const bulan = [
        'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember',
      ];

      final tanggal = date.day.toString().padLeft(2, '0');
      final jam = date.hour.toString().padLeft(2, '0');
      final menit = date.minute.toString().padLeft(2, '0');

      return '$tanggal ${bulan[date.month - 1]} '
          '${date.year}, $jam:$menit';
    } catch (_) {
      return value;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: backgroundColor,
      appBar: AppBar(
        backgroundColor: backgroundColor,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          onPressed: () => Navigator.pop(context),
          icon: const Icon(Icons.arrow_back_rounded),
          color: const Color(0xFF26334D),
        ),
        title: const Text(
          'Detail Paket',
          style: TextStyle(
            color: Color(0xFF26334D),
            fontWeight: FontWeight.bold,
            fontSize: 18,
          ),
        ),
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return const Center(
        child: CircularProgressIndicator(color: primaryColor),
      );
    }

    if (_errorMessage != null || _paket == null) {
      return _buildError();
    }

    final paket = _paket!;

    return RefreshIndicator(
      color: primaryColor,
      onRefresh: _loadDetail,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(20, 10, 20, 30),
        children: [
          _buildResiCard(paket),

          const SizedBox(height: 18),

          if (paket.statusPaket == 'Dikirim') ...[
            _buildAksiPengiriman(),
            const SizedBox(height: 18),
          ],

          _buildSection(
            title: 'Informasi Penerima',
            icon: Icons.person_outline_rounded,
            children: [
              _buildInfoRow('Nama penerima', paket.namaPenerima),
              _buildInfoRow(
                'Nomor telepon',
                paket.noTeleponPenerima.isEmpty ? '-' : paket.noTeleponPenerima,
              ),
              _buildInfoRow('Kota tujuan', paket.kotaTujuan),
              _buildInfoRow('Alamat tujuan', paket.alamatTujuan),
            ],
          ),

          const SizedBox(height: 15),

          _buildSection(
            title: 'Informasi Pengiriman',
            icon: Icons.local_shipping_outlined,
            children: [
              _buildInfoRow(
                'Berat aktual',
                _formatAngka(paket.beratAktual, suffix: ' kg'),
              ),
              _buildInfoRow(
                'Berat tagih',
                _formatAngka(paket.beratTagih, suffix: ' kg'),
              ),
              _buildInfoRow('Jenis layanan', paket.jenisLayanan ?? '-'),
              _buildInfoRow(
                'Ongkos kirim',
                paket.ongkir == null ? '-' : _formatRupiah(paket.ongkir!),
              ),
              _buildInfoRow('Tanggal masuk', paket.tanggalMasuk),
              _buildInfoRow(
                'Tanggal penugasan',
                _formatTanggal(paket.tanggalPenugasan),
              ),
            ],
          ),

          const SizedBox(height: 15),

          if (paket.isCod) ...[
            _buildCodCard(paket),
            const SizedBox(height: 15),
          ],

          _buildSection(
            title: 'Informasi Pengiriman Gagal',
            icon: Icons.warning_amber_rounded,
            children: [
              _buildInfoRow(
                'Jumlah gagal kirim',
                '${paket.jumlahGagal ?? 0} kali',
              ),
            ],
          ),

          const SizedBox(height: 15),

          _buildHistory(paket.riwayatStatus),
        ],
      ),
    );
  }

  Widget _buildResiCard(PaketModel paket) {
    return Container(
      padding: const EdgeInsets.all(19),
      decoration: BoxDecoration(
        color: primaryColor,
        borderRadius: BorderRadius.circular(19),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Nomor Resi',
            style: TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 6),
          Text(
            paket.nomorResi,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 20,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 15),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.18),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              paket.statusPaket,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSection({
    required String title,
    required IconData icon,
    required List<Widget> children,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(17),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: primaryColor, size: 21),
              const SizedBox(width: 9),
              Text(
                title,
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                  color: Color(0xFF26334D),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ...children,
        ],
      ),
    );
  }

  Widget _buildInfoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 5,
            child: Text(
              label,
              style: const TextStyle(color: Colors.grey, fontSize: 12),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            flex: 6,
            child: Text(
              value.isEmpty ? '-' : value,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: Color(0xFF26334D),
                fontSize: 12,
                fontWeight: FontWeight.w600,
                height: 1.4,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCodCard(PaketModel paket) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: const Color(0xFFEAF6EC),
        borderRadius: BorderRadius.circular(17),
        border: Border.all(color: const Color(0xFFD1EAD5)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.account_balance_wallet_outlined,
                color: Color(0xFF2E7D32),
              ),
              const SizedBox(width: 8),
              const Text(
                'Informasi COD',
                style: TextStyle(
                  color: Color(0xFF2E7D32),
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                ),
              ),
              const Spacer(),
              const Text(
                'COD',
                style: TextStyle(
                  color: Color(0xFF2E7D32),
                  fontWeight: FontWeight.bold,
                  fontSize: 11,
                ),
              ),
            ],
          ),
          const SizedBox(height: 15),
          const Text(
            'Nilai COD',
            style: TextStyle(color: Colors.grey, fontSize: 11),
          ),
          const SizedBox(height: 5),
          Text(
            _formatRupiah(paket.nilaiCod),
            style: const TextStyle(
              color: Color(0xFF2E7D32),
              fontSize: 24,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 12),
          Divider(color: Colors.green.shade100),
          _buildInfoRow(
            'Biaya COD',
            paket.biayaCod == null ? '-' : _formatRupiah(paket.biayaCod!),
          ),
        ],
      ),
    );
  }

  Widget _buildHistory(List<RiwayatStatusModel> riwayat) {
    return Container(
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(17),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Row(
            children: [
              Icon(Icons.history_rounded, color: primaryColor, size: 21),
              SizedBox(width: 9),
              Text(
                'Riwayat Status Paket',
                style: TextStyle(
                  color: Color(0xFF26334D),
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          if (riwayat.isEmpty)
            const Text(
              'Belum ada riwayat status paket.',
              style: TextStyle(color: Colors.grey, fontSize: 12),
            )
          else
            ...List.generate(riwayat.length, (index) {
              final item = riwayat[index];
              final isLast = index == riwayat.length - 1;

              return IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    SizedBox(
                      width: 24,
                      child: Column(
                        children: [
                          Container(
                            width: 13,
                            height: 13,
                            decoration: BoxDecoration(
                              color: isLast ? primaryColor : Colors.green,
                              shape: BoxShape.circle,
                            ),
                          ),
                          if (!isLast)
                            Expanded(
                              child: Container(
                                width: 2,
                                color: Colors.grey.shade300,
                              ),
                            ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: Padding(
                        padding: const EdgeInsets.only(left: 8, bottom: 20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.status,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF26334D),
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              _formatTanggal(item.waktu),
                              style: const TextStyle(
                                fontSize: 10,
                                color: Colors.grey,
                              ),
                            ),
                            if (item.catatan != null &&
                                item.catatan!.isNotEmpty) ...[
                              const SizedBox(height: 5),
                              Text(
                                'Catatan: ${item.catatan}',
                                style: const TextStyle(
                                  fontSize: 11,
                                  color: Colors.black54,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildError() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(25),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(
              Icons.error_outline_rounded,
              color: Colors.red,
              size: 45,
            ),
            const SizedBox(height: 12),
            const Text(
              'Detail Paket Tidak Tersedia',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
            ),
            const SizedBox(height: 7),
            Text(
              _errorMessage ?? 'Paket tidak ditemukan.',
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.grey, fontSize: 12),
            ),
            const SizedBox(height: 12),
            ElevatedButton.icon(
              onPressed: _loadDetail,
              icon: const Icon(Icons.refresh),
              label: const Text('Coba Lagi'),
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryColor,
                foregroundColor: Colors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
