import 'package:flutter/material.dart';

import '../models/cod_model.dart';
import '../models/kurir_model.dart';
import '../models/paket_model.dart';
import '../services/api_service.dart';
import '../services/paket_service.dart';
import '../services/auth_service.dart';
import 'daftar_paket_screen.dart';
import 'cod_screen.dart';
import 'login_screen.dart';

class DashboardScreen extends StatefulWidget {
  final KurirModel kurir;

  const DashboardScreen({super.key, required this.kurir});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  static const Color _primaryColor = Color(0xFFB82F59);
  static const Color _backgroundColor = Color(0xFFFFFAF5);

  late final PaketService _paketService;
  late final AuthService _authService;
  bool _isLoggingOut = false;

  List<PaketModel> _daftarPaket = [];
  int _totalPaketAktif = 0;

  RingkasanCodModel? _ringkasanCod;

  bool _loadingPaket = true;
  bool _loadingCod = true;

  String? _errorPaket;
  String? _errorCod;

  @override
  void initState() {
    super.initState();

    _paketService = PaketService(apiService: ApiService());
    _authService = AuthService(apiService: ApiService());

    _loadDashboard();
  }

  @override
  void dispose() {
    _paketService.dispose();
    _authService.dispose();
    super.dispose();
  }

  // Memuat data paket dan COD secara bersamaan.
  Future<void> _loadDashboard() async {
    await Future.wait([_loadPaket(), _loadCod()]);
  }

  Future<void> _loadPaket() async {
    if (mounted) {
      setState(() {
        _loadingPaket = true;
        _errorPaket = null;
      });
    }

    try {
      final result = await _paketService.getDaftarPaket();

      if (!mounted) return;

      setState(() {
        _daftarPaket = result.paket;
        _totalPaketAktif = result.total;
        _loadingPaket = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;

      setState(() {
        _errorPaket = e.message;
        _loadingPaket = false;
      });
    } catch (_) {
      if (!mounted) return;

      setState(() {
        _errorPaket = 'Gagal mengambil data paket.';
        _loadingPaket = false;
      });
    }
  }

  Future<void> _loadCod() async {
    if (mounted) {
      setState(() {
        _loadingCod = true;
        _errorCod = null;
      });
    }

    try {
      final result = await _paketService.getRingkasanCod();

      if (!mounted) return;

      setState(() {
        _ringkasanCod = result.ringkasan;
        _loadingCod = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;

      setState(() {
        _errorCod = e.message;
        _loadingCod = false;
      });
    } catch (_) {
      if (!mounted) return;

      setState(() {
        _errorCod = 'Gagal mengambil ringkasan COD.';
        _loadingCod = false;
      });
    }
  }

  Future<void> _bukaHalamanCod() async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const CodScreen()),
    );
    if (!mounted) return;
    await _loadCod();
  }

  Future<void> _konfirmasiLogout() async {
    final konfirmasi = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Konfirmasi Logout'),
        content: const Text('Apakah kamu yakin ingin keluar dari akun kurir?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: _primaryColor,
              foregroundColor: Colors.white,
            ),
            child: const Text('Logout'),
          ),
        ],
      ),
    );

    if (konfirmasi == true && mounted) await _prosesLogout();
  }

  Future<void> _prosesLogout() async {
    if (_isLoggingOut) return;
    setState(() => _isLoggingOut = true);

    String? pesanGagal;
    try {
      await _authService.logout();
    } on ApiException catch (e) {
      pesanGagal = e.message;
    } catch (_) {
      pesanGagal = 'Token lokal dihapus, tetapi server gagal dihubungi.';
    }

    if (!mounted) return;
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (context) => const LoginScreen()),
      (route) => false,
    );

    if (pesanGagal != null && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(pesanGagal),
          backgroundColor: Colors.orange.shade800,
        ),
      );
    }
  }

  Future<void> _refreshDashboard() async {
    await _loadDashboard();
  }

  // Format nominal Rupiah.
  String _formatRupiah(num value) {
    final nominal = value.round().toString();

    final formatted = nominal.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+(?!\d))'),
      (match) => '${match[1]}.',
    );

    return 'Rp$formatted';
  }

  @override
  Widget build(BuildContext context) {
    final double progress = (_totalPaketAktif / 20).clamp(0.0, 1.0).toDouble();

    return Scaffold(
      backgroundColor: _backgroundColor,
      body: SafeArea(
        child: RefreshIndicator(
          color: _primaryColor,
          onRefresh: _refreshDashboard,
          child: SingleChildScrollView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildHeader(),

                const SizedBox(height: 24),

                _buildWelcomeCard(progress),

                const SizedBox(height: 25),

                _buildSectionTitle('Ringkasan Hari Ini'),

                const SizedBox(height: 13),

                _buildSummaryCards(),

                const SizedBox(height: 26),

                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Expanded(
                      child: Text(
                        'Paket Dalam Pengiriman',
                        style: TextStyle(
                          color: Color(0xFF26334D),
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    TextButton(
                      onPressed: () async {
                        final updated = await Navigator.push<bool>(
                          context,
                          MaterialPageRoute(
                            builder: (context) =>
                                DaftarPaketScreen(kurir: widget.kurir),
                          ),
                        );
                        if (updated == true && mounted) {
                          await _loadDashboard();
                        }
                      },
                      child: const Text(
                        'Lihat Semua',
                        style: TextStyle(
                          color: _primaryColor,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),

                const SizedBox(height: 5),

                _buildPackageSection(),

                const SizedBox(height: 24),

                _buildCodSection(),

                const SizedBox(height: 24),

                _buildFooter(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // Header aplikasi.
  Widget _buildHeader() {
    return Row(
      children: [
        Container(
          width: 46,
          height: 46,
          decoration: BoxDecoration(
            color: _primaryColor,
            borderRadius: BorderRadius.circular(14),
          ),
          child: const Icon(
            Icons.local_shipping_rounded,
            color: Colors.white,
            size: 27,
          ),
        ),

        const SizedBox(width: 12),

        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Ekspedisi Kilat',
                style: TextStyle(
                  fontSize: 17,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF26334D),
                ),
              ),
              SizedBox(height: 2),
              Text(
                'Priangan',
                style: TextStyle(fontSize: 12, color: Colors.grey),
              ),
            ],
          ),
        ),

        PopupMenuButton<String>(
          tooltip: 'Menu akun',
          onSelected: (value) {
            if (value == 'logout') _konfirmasiLogout();
          },
          itemBuilder: (context) => const [
            PopupMenuItem<String>(
              value: 'logout',
              child: Row(
                children: [
                  Icon(Icons.logout_rounded, color: Colors.red),
                  SizedBox(width: 10),
                  Text('Logout'),
                ],
              ),
            ),
          ],
          child: Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(13),
              border: Border.all(color: Colors.grey.shade200),
            ),
            child: Icon(Icons.person_outline_rounded, color: _primaryColor),
          ),
        ),
      ],
    );
  }

  // Kartu sambutan dan jumlah paket.
  Widget _buildWelcomeCard(double progress) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: _primaryColor,
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: _primaryColor.withValues(alpha: 0.18),
            blurRadius: 18,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Selamat datang kembali,',
            style: TextStyle(color: Colors.white70, fontSize: 13),
          ),

          const SizedBox(height: 5),

          Text(
            widget.kurir.nama,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 22,
              fontWeight: FontWeight.bold,
            ),
          ),

          const SizedBox(height: 5),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              widget.kurir.kodeKurir,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),

          const SizedBox(height: 22),

          Row(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Paket dalam pengiriman',
                      style: TextStyle(color: Colors.white70, fontSize: 12),
                    ),

                    const SizedBox(height: 5),

                    if (_loadingPaket)
                      const SizedBox(
                        height: 32,
                        width: 32,
                        child: CircularProgressIndicator(
                          color: Colors.white,
                          strokeWidth: 2,
                        ),
                      )
                    else
                      Text(
                        '$_totalPaketAktif / 20',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 29,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                  ],
                ),
              ),

              const Icon(
                Icons.inventory_2_rounded,
                color: Colors.white,
                size: 42,
              ),
            ],
          ),

          const SizedBox(height: 13),

          ClipRRect(
            borderRadius: BorderRadius.circular(20),
            child: LinearProgressIndicator(
              value: _loadingPaket ? null : progress,
              minHeight: 7,
              backgroundColor: Colors.white24,
              valueColor: const AlwaysStoppedAnimation<Color>(
                Color(0xFFFFD3E0),
              ),
            ),
          ),

          const SizedBox(height: 8),

          const Text(
            'Batas maksimal 20 paket aktif',
            style: TextStyle(color: Colors.white70, fontSize: 11),
          ),
        ],
      ),
    );
  }

  Widget _buildSectionTitle(String title) {
    return Text(
      title,
      style: const TextStyle(
        color: Color(0xFF26334D),
        fontSize: 16,
        fontWeight: FontWeight.bold,
      ),
    );
  }

  // Kartu ringkasan paket dan COD.
  Widget _buildSummaryCards() {
    return Row(
      children: [
        Expanded(
          child: _buildSummaryCard(
            icon: Icons.inventory_2_outlined,
            title: 'Paket Aktif',
            value: _loadingPaket
                ? '...'
                : _errorPaket != null
                ? '-'
                : '$_totalPaketAktif',
            subtitle: 'Sedang dikirim',
            color: _primaryColor,
          ),
        ),

        const SizedBox(width: 12),

        Expanded(
          child: _buildSummaryCard(
            icon: Icons.account_balance_wallet_outlined,
            title: 'COD Belum Setor',
            value: _loadingCod
                ? '...'
                : _errorCod != null
                ? '-'
                : _formatRupiah(_ringkasanCod?.totalBelumDisetor ?? 0),
            subtitle: 'Perlu disetorkan',
            color: const Color(0xFFE69A35),
          ),
        ),
      ],
    );
  }

  Widget _buildSummaryCard({
    required IconData icon,
    required String title,
    required String value,
    required String subtitle,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.10),
              borderRadius: BorderRadius.circular(11),
            ),
            child: Icon(icon, color: color, size: 21),
          ),

          const SizedBox(height: 13),

          Text(title, style: const TextStyle(color: Colors.grey, fontSize: 11)),

          const SizedBox(height: 5),

          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: const TextStyle(
                color: Color(0xFF26334D),
                fontSize: 19,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),

          const SizedBox(height: 4),

          Text(
            subtitle,
            style: const TextStyle(color: Colors.grey, fontSize: 10),
          ),
        ],
      ),
    );
  }

  // Bagian daftar paket aktif.
  Widget _buildPackageSection() {
    if (_loadingPaket && _daftarPaket.isEmpty) {
      return const Padding(
        padding: EdgeInsets.all(25),
        child: Center(child: CircularProgressIndicator(color: _primaryColor)),
      );
    }

    if (_errorPaket != null && _daftarPaket.isEmpty) {
      return _buildErrorCard(message: _errorPaket!, onRetry: _loadPaket);
    }

    if (_daftarPaket.isEmpty) {
      return _buildEmptyCard(
        icon: Icons.inbox_outlined,
        message: 'Belum ada paket yang sedang dikirim.',
      );
    }

    final paketPreview = _daftarPaket.take(3).toList();

    return Column(
      children: [
        ...paketPreview.map(_buildPackageCard),

        if (_daftarPaket.length > 3)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              'Menampilkan 3 dari ${_daftarPaket.length} paket di halaman ini',
              style: const TextStyle(color: Colors.grey, fontSize: 11),
            ),
          ),

        if (_errorPaket != null)
          _buildErrorCard(message: _errorPaket!, onRetry: _loadPaket),
      ],
    );
  }

  Widget _buildPackageCard(PaketModel paket) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 11),
      padding: const EdgeInsets.all(15),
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
              Expanded(
                child: Text(
                  paket.nomorResi,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF26334D),
                  ),
                ),
              ),

              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                decoration: BoxDecoration(
                  color: const Color(0xFFFFF2DE),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Text(
                  'Dikirim',
                  style: TextStyle(
                    color: Color(0xFFB97818),
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 12),

          Row(
            children: [
              const Icon(Icons.person_outline, color: Colors.grey, size: 17),

              const SizedBox(width: 7),

              Expanded(
                child: Text(
                  paket.namaPenerima,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 8),

          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                Icons.location_on_outlined,
                color: Colors.grey,
                size: 17,
              ),

              const SizedBox(width: 7),

              Expanded(
                child: Text(
                  '${paket.kotaTujuan}, ${paket.alamatTujuan}',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Colors.grey,
                    fontSize: 11,
                    height: 1.4,
                  ),
                ),
              ),
            ],
          ),

          if (paket.isCod) ...[
            const SizedBox(height: 11),

            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFE8F5E9),
                    borderRadius: BorderRadius.circular(7),
                  ),
                  child: const Text(
                    'COD',
                    style: TextStyle(
                      color: Color(0xFF2E7D32),
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),

                const Spacer(),

                Text(
                  _formatRupiah(paket.nilaiCod),
                  style: const TextStyle(
                    color: Color(0xFF26334D),
                    fontWeight: FontWeight.bold,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  // Bagian ringkasan COD.
  Widget _buildCodSection() {
    if (_loadingCod && _ringkasanCod == null) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(15),
          child: CircularProgressIndicator(color: _primaryColor),
        ),
      );
    }

    if (_errorCod != null && _ringkasanCod == null) {
      return _buildErrorCard(message: _errorCod!, onRetry: _loadCod);
    }

    final cod = _ringkasanCod;

    if (cod == null) {
      return const SizedBox.shrink();
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.account_balance_wallet_outlined,
                color: _primaryColor,
              ),

              const SizedBox(width: 9),

              const Expanded(
                child: Text(
                  'Ringkasan COD',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                ),
              ),

              TextButton(
                onPressed: _bukaHalamanCod,
                child: const Text(
                  'Lihat Semua',
                  style: TextStyle(
                    color: _primaryColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),

              if (_loadingCod)
                const SizedBox(
                  width: 15,
                  height: 15,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    color: _primaryColor,
                  ),
                ),
            ],
          ),

          const SizedBox(height: 17),

          const Text(
            'Total COD belum disetor',
            style: TextStyle(color: Colors.grey, fontSize: 11),
          ),

          const SizedBox(height: 5),

          Text(
            _formatRupiah(cod.totalBelumDisetor),
            style: const TextStyle(
              color: _primaryColor,
              fontSize: 23,
              fontWeight: FontWeight.bold,
            ),
          ),

          const SizedBox(height: 16),

          Divider(color: Colors.grey.shade200),

          _buildCodRow('Jumlah paket COD', '${cod.jumlahPaket} paket'),

          const SizedBox(height: 10),

          _buildCodRow('Total COD', _formatRupiah(cod.totalCod)),

          const SizedBox(height: 10),

          _buildCodRow('Sudah disetor', _formatRupiah(cod.totalDisetor)),

          if (_errorCod != null) ...[
            const SizedBox(height: 10),
            Text(
              'Pembaruan COD gagal: $_errorCod',
              style: const TextStyle(color: Colors.red, fontSize: 11),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildCodRow(String label, String value) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(label, style: const TextStyle(color: Colors.grey, fontSize: 12)),

        Text(
          value,
          style: const TextStyle(
            color: Color(0xFF26334D),
            fontSize: 12,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }

  Widget _buildErrorCard({
    required String message,
    required Future<void> Function() onRetry,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: Colors.red.shade100),
      ),
      child: Column(
        children: [
          const Icon(Icons.wifi_off_rounded, color: Colors.red, size: 28),

          const SizedBox(height: 8),

          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12),
          ),

          const SizedBox(height: 10),

          TextButton.icon(
            onPressed: onRetry,
            icon: const Icon(Icons.refresh, size: 17),
            label: const Text('Coba Lagi'),
          ),
        ],
      ),
    );
  }

  Widget _buildEmptyCard({required IconData icon, required String message}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(25),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          Icon(icon, color: Colors.grey, size: 35),
          const SizedBox(height: 9),
          Text(
            message,
            textAlign: TextAlign.center,
            style: const TextStyle(color: Colors.grey, fontSize: 12),
          ),
        ],
      ),
    );
  }

  Widget _buildFooter() {
    return Center(
      child: Column(
        children: [
          Text(
            'Ekspedisi Kilat Priangan',
            style: TextStyle(
              color: Colors.grey.shade600,
              fontWeight: FontWeight.w600,
              fontSize: 11,
            ),
          ),

          const SizedBox(height: 4),

          Text(
            'Aplikasi Operasional Kurir',
            style: TextStyle(color: Colors.grey.shade500, fontSize: 10),
          ),
        ],
      ),
    );
  }
}
