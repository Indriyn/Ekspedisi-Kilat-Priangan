import 'package:flutter/material.dart';

import '../models/cod_model.dart';
import '../services/api_service.dart';
import '../services/paket_service.dart';

class CodScreen extends StatefulWidget {
  const CodScreen({super.key});

  @override
  State<CodScreen> createState() => _CodScreenState();
}

class _CodScreenState extends State<CodScreen> {
  static const Color _primaryColor = Color(0xFFB82F59);
  static const Color _backgroundColor = Color(0xFFFFFAF5);

  late final PaketService _paketService;
  CodModel? _cod;
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _paketService = PaketService(apiService: ApiService());
    _loadCod();
  }

  @override
  void dispose() {
    _paketService.dispose();
    super.dispose();
  }

  Future<void> _loadCod() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await _paketService.getRingkasanCod();
      if (!mounted) return;
      setState(() {
        _cod = result;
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
        _errorMessage = 'Gagal mengambil data COD.';
        _isLoading = false;
      });
    }
  }

  String _rupiah(num value) {
    final valueText = value.round().toString();
    final formatted = valueText.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+(?!\d))'),
      (match) => '${match[1]}.',
    );
    return 'Rp$formatted';
  }

  String _tanggal(String? value) {
    if (value == null || value.isEmpty) return '-';
    try {
      final date = DateTime.parse(value).toLocal();
      return '${date.day.toString().padLeft(2, '0')}/'
          '${date.month.toString().padLeft(2, '0')}/${date.year}';
    } catch (_) {
      return value;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _backgroundColor,
      appBar: AppBar(
        backgroundColor: _backgroundColor,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          onPressed: () => Navigator.pop(context),
          icon: const Icon(Icons.arrow_back_rounded),
          color: const Color(0xFF26334D),
        ),
        title: const Text(
          'Rekap COD',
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
    if (_isLoading && _cod == null) {
      return const Center(
        child: CircularProgressIndicator(color: _primaryColor),
      );
    }

    if (_errorMessage != null && _cod == null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(25),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.error_outline, color: Colors.red, size: 44),
              const SizedBox(height: 12),
              Text(_errorMessage!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              ElevatedButton.icon(
                onPressed: _loadCod,
                icon: const Icon(Icons.refresh),
                label: const Text('Coba Lagi'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: _primaryColor,
                  foregroundColor: Colors.white,
                ),
              ),
            ],
          ),
        ),
      );
    }

    final cod = _cod!;
    return RefreshIndicator(
      color: _primaryColor,
      onRefresh: _loadCod,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(20, 12, 20, 30),
        children: [
          _buildKurirCard(cod.kurir),
          const SizedBox(height: 16),
          _buildSummary(cod.ringkasan),
          const SizedBox(height: 22),
          const Text(
            'Daftar Paket COD',
            style: TextStyle(
              color: Color(0xFF26334D),
              fontSize: 16,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 12),
          if (cod.daftarPaket.isEmpty)
            _buildEmpty()
          else
            ...cod.daftarPaket.map(_buildPaketCard),
        ],
      ),
    );
  }

  Widget _buildKurirCard(KurirCodModel kurir) {
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: _primaryColor,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Rekap COD Kurir',
            style: TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 7),
          Text(
            kurir.nama,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 19,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            kurir.kodeKurir,
            style: const TextStyle(color: Colors.white70, fontSize: 12),
          ),
        ],
      ),
    );
  }

  Widget _buildSummary(RingkasanCodModel data) {
    return Column(
      children: [
        _summaryCard(
          'Total COD Belum Disetor',
          _rupiah(data.totalBelumDisetor),
          Icons.account_balance_wallet_outlined,
          highlighted: true,
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _summaryCard(
                'Total COD',
                _rupiah(data.totalCod),
                Icons.payments_outlined,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _summaryCard(
                'Total Disetor',
                _rupiah(data.totalDisetor),
                Icons.check_circle_outline,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        _summaryCard(
          'Jumlah Paket COD',
          '${data.jumlahPaket} paket',
          Icons.inventory_2_outlined,
        ),
      ],
    );
  }

  Widget _summaryCard(
    String title,
    String value,
    IconData icon, {
    bool highlighted = false,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            icon,
            color: highlighted ? _primaryColor : Colors.grey,
            size: 20,
          ),
          const SizedBox(height: 9),
          Text(title, style: const TextStyle(color: Colors.grey, fontSize: 10)),
          const SizedBox(height: 5),
          Text(
            value,
            style: TextStyle(
              color: highlighted ? _primaryColor : const Color(0xFF26334D),
              fontSize: 15,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPaketCard(DaftarCodModel paket) {
    final sudahDisetor = paket.statusSetoran == 'Sudah Disetor';
    return Container(
      margin: const EdgeInsets.only(bottom: 11),
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
        border: Border.all(color: Colors.grey.shade100),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.receipt_long_outlined,
                color: _primaryColor,
                size: 19,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  paket.nomorResi,
                  style: const TextStyle(
                    color: Color(0xFF26334D),
                    fontWeight: FontWeight.bold,
                    fontSize: 13,
                  ),
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                decoration: BoxDecoration(
                  color: sudahDisetor
                      ? const Color(0xFFE8F5E9)
                      : const Color(0xFFFFF3E0),
                  borderRadius: BorderRadius.circular(7),
                ),
                child: Text(
                  paket.statusSetoran,
                  style: TextStyle(
                    color: sudahDisetor
                        ? Colors.green.shade800
                        : Colors.orange.shade900,
                    fontSize: 9,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          _infoRow('Nama penerima', paket.namaPenerima),
          _infoRow('Nilai COD', _rupiah(paket.nilaiCod)),
          _infoRow('Jumlah setoran', _rupiah(paket.jumlahSetoran)),
          _infoRow('Tanggal setoran', _tanggal(paket.tanggalSetoran)),
        ],
      ),
    );
  }

  Widget _infoRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(color: Colors.grey, fontSize: 11),
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: Color(0xFF26334D),
                fontSize: 11,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmpty() {
    return Container(
      padding: const EdgeInsets.all(25),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(15),
      ),
      child: const Column(
        children: [
          Icon(
            Icons.account_balance_wallet_outlined,
            color: Colors.grey,
            size: 42,
          ),
          SizedBox(height: 10),
          Text(
            'Belum ada paket COD yang terkirim.',
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.grey, fontSize: 12),
          ),
        ],
      ),
    );
  }
}
