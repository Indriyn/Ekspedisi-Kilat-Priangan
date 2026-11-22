import '../models/cod_model.dart';
import '../models/paket_model.dart';
import 'api_service.dart';
import 'token_storage.dart';

class PaketListResult {
  final List<PaketModel> paket;
  final int total;
  final int currentPage;
  final int lastPage;

  const PaketListResult({
    required this.paket,
    required this.total,
    required this.currentPage,
    required this.lastPage,
  });

  bool get hasMore => currentPage < lastPage;
}

class PaketService {
  final ApiService _apiService;

  PaketService({ApiService? apiService})
    : _apiService = apiService ?? ApiService();

  Future<PaketListResult> getDaftarPaket({int page = 1}) async {
    final token = await _getToken();
    final response = await _apiService.get(
      'kurir/paket?page=$page',
      token: token,
    );
    final data = response['data'];

    if (data is! Map || data['data'] is! List) {
      throw ApiException(
        message: 'Format daftar paket dari server tidak sesuai.',
        statusCode: 200,
      );
    }

    final daftarPaket = (data['data'] as List)
        .map((item) => PaketModel.fromJson(Map<String, dynamic>.from(item)))
        .toList();

    return PaketListResult(
      paket: daftarPaket,
      total: (data['total'] as num?)?.toInt() ?? daftarPaket.length,
      currentPage: (data['current_page'] as num?)?.toInt() ?? page,
      lastPage: (data['last_page'] as num?)?.toInt() ?? page,
    );
  }

  Future<CodModel> getRingkasanCod() async {
    final token = await _getToken();
    final response = await _apiService.get('kurir/cod', token: token);
    final data = response['data'];

    if (data is! Map) {
      throw ApiException(
        message: 'Format ringkasan COD dari server tidak sesuai.',
        statusCode: 200,
      );
    }

    return CodModel.fromJson(Map<String, dynamic>.from(data));
  }

  Future<PaketModel> getDetailPaket(int id) async {
    final token = await _getToken();
    final response = await _apiService.get('kurir/paket/$id', token: token);
    final data = response['data'];

    if (data is! Map) {
      throw ApiException(
        message: 'Format detail paket dari server tidak sesuai.',
        statusCode: 200,
      );
    }

    return PaketModel.fromJson(Map<String, dynamic>.from(data));
  }

  Future<void> konfirmasiTerkirim({
    required int paketId,
    String? catatan,
  }) async {
    final token = await _getToken();
    final response = await _apiService.put(
      'kurir/paket/$paketId/terkirim',
      token: token,
      body: {'catatan': catatan},
    );

    if (response['success'] != true) {
      throw ApiException(
        message:
            response['message']?.toString() ??
            'Gagal mengonfirmasi paket terkirim.',
        statusCode: 200,
      );
    }
  }

  Future<void> laporkanGagalKirim({
    required int paketId,
    required String catatan,
  }) async {
    final token = await _getToken();
    final response = await _apiService.put(
      'kurir/paket/$paketId/gagal-kirim',
      token: token,
      body: {'catatan': catatan},
    );

    if (response['success'] != true) {
      throw ApiException(
        message:
            response['message']?.toString() ??
            'Gagal mencatat pengiriman gagal.',
        statusCode: 200,
      );
    }
  }

  Future<String> _getToken() async {
    final token = await TokenStorage.getToken();
    if (token == null || token.isEmpty) {
      throw ApiException(
        message: 'Sesi login tidak ditemukan. Silakan login kembali.',
        statusCode: 401,
      );
    }
    return token;
  }

  void dispose() {
    _apiService.dispose();
  }
}
