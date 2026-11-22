import '../models/kurir_model.dart';
import 'api_service.dart';
import 'token_storage.dart';

class AuthService {
  final ApiService _apiService;

  AuthService({ApiService? apiService})
    : _apiService = apiService ?? ApiService();

  Future<LoginDataModel> login({
    required String kodeKurir,
    required String password,
  }) async {
    final response = await _apiService.post(
      'kurir/login',
      body: {'kode_kurir': kodeKurir.trim(), 'password': password},
    );

    if (response['success'] != true) {
      throw ApiException(
        message: response['message']?.toString() ?? 'Login gagal.',
        statusCode: 200,
      );
    }

    final data = response['data'];

    if (data is! Map) {
      throw ApiException(
        message: 'Data login dari server tidak valid.',
        statusCode: 200,
      );
    }

    final loginData = LoginDataModel.fromJson(Map<String, dynamic>.from(data));

    // Simpan token setelah login berhasil
    await TokenStorage.saveToken(loginData.accessToken);

    return loginData;
  }

  void dispose() {
    _apiService.dispose();
  }
}
