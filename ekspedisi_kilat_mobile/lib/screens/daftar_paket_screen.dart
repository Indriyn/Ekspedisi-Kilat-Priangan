import 'package:flutter/material.dart';

import '../models/kurir_model.dart';
import '../models/paket_model.dart';
import '../services/api_service.dart';
import '../services/paket_service.dart';
import 'detail_paket_screen.dart';

class DaftarPaketScreen extends StatefulWidget {
  final KurirModel kurir;

  const DaftarPaketScreen({super.key, required this.kurir});

  @override
  State<DaftarPaketScreen> createState() => _DaftarPaketScreenState();
}

class _DaftarPaketScreenState extends State<DaftarPaketScreen> {
  static const Color _primaryColor = Color(0xFFB82F59);
  static const Color _backgroundColor = Color(0xFFFFFAF5);
  static const Color _textColor = Color(0xFF26334D);

  late final PaketService _paketService;
  late final TextEditingController _searchController;

  final List<PaketModel> _daftarPaket = [];

  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _hasUpdatedPackages = false;

  String? _errorMessage;

  int _totalPaket = 0;
  int _currentPage = 1;
  int _lastPage = 1;

  String _searchQuery = '';
  String _filter = 'Semua';

  bool get _hasMore => _currentPage < _lastPage;

  @override
  void initState() {
    super.initState();

    _paketService = PaketService(apiService: ApiService());

    _searchController = TextEditingController();

    _loadPaket();
  }

  @override
  void dispose() {
    _searchController.dispose();
    _paketService.dispose();
    super.dispose();
  }

  // Memuat halaman pertama.
  Future<void> _loadPaket() async {
    if (!mounted) return;

    setState(() {
      _isLoading = true;
      _errorMessage = null;
      _currentPage = 1;
    });

    try {
      final result = await _paketService.getDaftarPaket(page: 1);

      if (!mounted) return;

      setState(() {
        _daftarPaket
          ..clear()
          ..addAll(result.paket);

        _totalPaket = result.total;
        _currentPage = result.currentPage;
        _lastPage = result.lastPage;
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
        _errorMessage = 'Gagal mengambil daftar paket.';
        _isLoading = false;
      });
    }
  }

  // Memuat halaman selanjutnya.
  Future<void> _loadMore() async {
    if (_isLoadingMore || _isLoading || !_hasMore) {
      return;
    }

    setState(() {
      _isLoadingMore = true;
    });

    try {
      final nextPage = _currentPage + 1;

      final result = await _paketService.getDaftarPaket(page: nextPage);

      if (!mounted) return;

      setState(() {
        final existingIds = _daftarPaket.map((paket) => paket.id).toSet();

        for (final paket in result.paket) {
          if (!existingIds.contains(paket.id)) {
            _daftarPaket.add(paket);
          }
        }

        _totalPaket = result.total;
        _currentPage = result.currentPage;
        _lastPage = result.lastPage;
        _isLoadingMore = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;

      setState(() {
        _isLoadingMore = false;
      });

      _showMessage(e.message, isError: true);
    } catch (_) {
      if (!mounted) return;

      setState(() {
        _isLoadingMore = false;
      });

      _showMessage('Gagal memuat halaman berikutnya.', isError: true);
    }
  }

  // Filter dan pencarian dilakukan pada data yang sudah dimuat.
  List<PaketModel> get _filteredPaket {
    final query = _searchQuery.trim().toLowerCase();

    return _daftarPaket.where((paket) {
      final cocokPencarian =
          query.isEmpty ||
          paket.nomorResi.toLowerCase().contains(query) ||
          paket.namaPenerima.toLowerCase().contains(query) ||
          paket.kotaTujuan.toLowerCase().contains(query);

      final cocokFilter = switch (_filter) {
        'Dikirim' => paket.statusPaket == 'Dikirim',
        'COD' => paket.isCod,
        _ => true,
      };

      return cocokPencarian && cocokFilter;
    }).toList();
  }

  // Format Rupiah.
  String _formatRupiah(num value) {
    final nominal = value.round().toString();

    final formatted = nominal.replaceAllMapped(
      RegExp(r'(\d)(?=(\d{3})+(?!\d))'),
      (match) => '${match[1]}.',
    );

    return 'Rp$formatted';
  }

  void _showMessage(String message, {bool isError = false}) {
    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? Colors.red.shade700 : null,
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  // Membuka detail. Muat ulang daftar jika status paket berubah.
  Future<void> _bukaDetailPaket(PaketModel paket) async {
    final result = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (context) => DetailPaketScreen(paketId: paket.id),
      ),
    );

    if (!mounted || result != true) return;

    _hasUpdatedPackages = true;
    await _loadPaket();
    if (mounted) _showMessage('Status paket berhasil diperbarui.');
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _filteredPaket;

    return Scaffold(
      backgroundColor: _backgroundColor,
      appBar: AppBar(
        backgroundColor: _backgroundColor,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          onPressed: () => Navigator.pop(context, _hasUpdatedPackages),
          icon: const Icon(Icons.arrow_back_rounded),
          color: _textColor,
        ),
        title: const Text(
          'Daftar Paket',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 18,
            color: _textColor,
          ),
        ),
      ),
      body: RefreshIndicator(
        color: _primaryColor,
        onRefresh: _loadPaket,
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 10, 20, 0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildHeading(),

                    const SizedBox(height: 18),

                    _buildTotalCard(),

                    const SizedBox(height: 20),

                    _buildSearchField(),

                    const SizedBox(height: 15),

                    _buildFilters(),

                    const SizedBox(height: 18),

                    _buildListHeading(filtered.length),

                    const SizedBox(height: 12),
                  ],
                ),
              ),
            ),

            if (_isLoading && _daftarPaket.isEmpty)
              const SliverFillRemaining(
                hasScrollBody: false,
                child: Center(
                  child: CircularProgressIndicator(color: _primaryColor),
                ),
              )
            else if (_errorMessage != null && _daftarPaket.isEmpty)
              SliverFillRemaining(
                hasScrollBody: false,
                child: _buildErrorState(),
              )
            else if (filtered.isEmpty)
              SliverFillRemaining(
                hasScrollBody: false,
                child: _buildEmptyState(),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 12),
                sliver: SliverList(
                  delegate: SliverChildBuilderDelegate((context, index) {
                    return _buildPackageCard(filtered[index]);
                  }, childCount: filtered.length),
                ),
              ),

            if (!_isLoading &&
                _daftarPaket.isNotEmpty &&
                _hasMore &&
                _searchQuery.isEmpty &&
                _filter == 'Semua')
              SliverToBoxAdapter(child: _buildLoadMoreButton()),

            if (_isLoadingMore)
              const SliverToBoxAdapter(
                child: Padding(
                  padding: EdgeInsets.all(18),
                  child: Center(
                    child: CircularProgressIndicator(color: _primaryColor),
                  ),
                ),
              ),

            if (!_isLoading && _daftarPaket.isNotEmpty)
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(20, 5, 20, 25),
                  child: Center(
                    child: Text(
                      'Menampilkan ${_daftarPaket.length} '
                      'dari $_totalPaket paket',
                      style: const TextStyle(color: Colors.grey, fontSize: 11),
                    ),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildHeading() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Paket Pengiriman',
          style: TextStyle(
            fontSize: 21,
            fontWeight: FontWeight.bold,
            color: _textColor,
          ),
        ),

        const SizedBox(height: 5),

        Text(
          'Halo, ${widget.kurir.nama}. Berikut daftar paket '
          'yang menjadi tugas pengiriman kamu.',
          style: const TextStyle(fontSize: 12, color: Colors.grey, height: 1.5),
        ),
      ],
    );
  }

  Widget _buildTotalCard() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(17),
      decoration: BoxDecoration(
        color: _primaryColor,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Total paket aktif',
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),

                const SizedBox(height: 5),

                Text(
                  _isLoading && _daftarPaket.isEmpty
                      ? '...'
                      : '$_totalPaket paket',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 25,
                    fontWeight: FontWeight.bold,
                  ),
                ),

                const SizedBox(height: 4),

                const Text(
                  'Batas maksimal 20 paket aktif',
                  style: TextStyle(color: Colors.white70, fontSize: 10),
                ),
              ],
            ),
          ),

          const Icon(Icons.inventory_2_rounded, size: 43, color: Colors.white),
        ],
      ),
    );
  }

  Widget _buildSearchField() {
    return TextField(
      controller: _searchController,
      onChanged: (value) {
        setState(() {
          _searchQuery = value;
        });
      },
      decoration: InputDecoration(
        hintText: 'Cari resi, nama penerima, atau kota...',
        hintStyle: const TextStyle(fontSize: 12, color: Colors.grey),
        prefixIcon: const Icon(Icons.search_rounded, color: _primaryColor),
        suffixIcon: _searchQuery.isNotEmpty
            ? IconButton(
                onPressed: () {
                  _searchController.clear();

                  setState(() {
                    _searchQuery = '';
                  });
                },
                icon: const Icon(Icons.close),
              )
            : null,
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(13),
          borderSide: BorderSide(color: Colors.grey.shade200),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(13),
          borderSide: BorderSide(color: Colors.grey.shade200),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(13),
          borderSide: const BorderSide(color: _primaryColor, width: 1.3),
        ),
      ),
    );
  }

  Widget _buildFilters() {
    const filters = ['Semua', 'Dikirim', 'COD'];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: filters.map((filter) {
          final selected = _filter == filter;

          return Padding(
            padding: const EdgeInsets.only(right: 8),
            child: ChoiceChip(
              label: Text(filter),
              selected: selected,
              showCheckmark: false,
              selectedColor: _primaryColor,
              backgroundColor: Colors.white,
              side: BorderSide(
                color: selected ? _primaryColor : Colors.grey.shade200,
              ),
              labelStyle: TextStyle(
                color: selected ? Colors.white : _textColor,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
              onSelected: (_) {
                setState(() {
                  _filter = filter;
                });
              },
            ),
          );
        }).toList(),
      ),
    );
  }

  Widget _buildListHeading(int count) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        const Text(
          'Daftar Pengiriman',
          style: TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.bold,
            color: _textColor,
          ),
        ),

        Text(
          '$count ditampilkan',
          style: const TextStyle(color: Colors.grey, fontSize: 11),
        ),
      ],
    );
  }

  // Kartu paket yang bisa ditekan untuk membuka detail.
  Widget _buildPackageCard(PaketModel paket) {
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      child: Material(
        color: Colors.white,
        borderRadius: BorderRadius.circular(17),
        child: InkWell(
          borderRadius: BorderRadius.circular(17),
          onTap: () => _bukaDetailPaket(paket),
          child: Container(
            padding: const EdgeInsets.all(15),
            decoration: BoxDecoration(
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
                          color: _textColor,
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),

                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF2DE),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        paket.statusPaket,
                        style: const TextStyle(
                          color: Color(0xFFB97818),
                          fontSize: 10,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                  ],
                ),

                const SizedBox(height: 14),

                _buildInfoRow(Icons.person_outline_rounded, paket.namaPenerima),

                const SizedBox(height: 9),

                _buildInfoRow(
                  Icons.location_on_outlined,
                  '${paket.kotaTujuan}, ${paket.alamatTujuan}',
                ),

                if (paket.noTeleponPenerima.isNotEmpty) ...[
                  const SizedBox(height: 9),

                  _buildInfoRow(Icons.phone_outlined, paket.noTeleponPenerima),
                ],

                if (paket.isCod) ...[
                  const SizedBox(height: 13),

                  Divider(color: Colors.grey.shade100, height: 1),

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
                          color: _textColor,
                          fontSize: 12,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ],

                const SizedBox(height: 13),

                Align(
                  alignment: Alignment.centerRight,
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Text(
                        'Lihat Detail Paket',
                        style: TextStyle(
                          color: _primaryColor,
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),

                      const SizedBox(width: 5),

                      const Icon(
                        Icons.arrow_forward_ios_rounded,
                        size: 11,
                        color: _primaryColor,
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildInfoRow(IconData icon, String text) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, color: Colors.grey, size: 17),

        const SizedBox(width: 8),

        Expanded(
          child: Text(
            text,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Color(0xFF555555),
              fontSize: 12,
              height: 1.4,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildLoadMoreButton() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 8),
      child: SizedBox(
        width: double.infinity,
        child: OutlinedButton.icon(
          onPressed: _isLoadingMore ? null : _loadMore,
          icon: const Icon(Icons.expand_more_rounded),
          label: const Text('Muat Lebih Banyak'),
          style: OutlinedButton.styleFrom(
            foregroundColor: _primaryColor,
            side: const BorderSide(color: _primaryColor),
            padding: const EdgeInsets.symmetric(vertical: 13),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildErrorState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(25),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.wifi_off_rounded, color: Colors.red, size: 42),

            const SizedBox(height: 12),

            const Text(
              'Gagal Memuat Paket',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
            ),

            const SizedBox(height: 7),

            Text(
              _errorMessage ?? 'Terjadi kesalahan.',
              textAlign: TextAlign.center,
              style: const TextStyle(color: Colors.grey, fontSize: 12),
            ),

            const SizedBox(height: 12),

            ElevatedButton.icon(
              onPressed: _loadPaket,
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

  Widget _buildEmptyState() {
    final hasSearch = _searchQuery.isNotEmpty || _filter != 'Semua';

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(25),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              hasSearch ? Icons.search_off_rounded : Icons.inventory_2_outlined,
              size: 48,
              color: Colors.grey.shade400,
            ),

            const SizedBox(height: 12),

            Text(
              hasSearch ? 'Paket tidak ditemukan' : 'Belum Ada Paket',
              style: const TextStyle(
                fontWeight: FontWeight.bold,
                fontSize: 15,
                color: _textColor,
              ),
            ),

            const SizedBox(height: 6),

            Text(
              hasSearch
                  ? 'Coba gunakan kata kunci atau filter lain.'
                  : 'Saat ada paket yang ditugaskan kepada kamu, '
                        'paket akan muncul di sini.',
              textAlign: TextAlign.center,
              style: const TextStyle(
                color: Colors.grey,
                fontSize: 12,
                height: 1.5,
              ),
            ),

            if (hasSearch) ...[
              const SizedBox(height: 12),

              TextButton(
                onPressed: () {
                  _searchController.clear();

                  setState(() {
                    _searchQuery = '';
                    _filter = 'Semua';
                  });
                },
                child: const Text('Hapus pencarian dan filter'),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
