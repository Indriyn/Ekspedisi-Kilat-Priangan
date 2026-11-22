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

    await TokenStorage.saveToken(loginData.accessToken);

    return loginData;
  }

  Future<void> changeFirstPassword({
    required String password,
    required String passwordConfirmation,
  }) async {
    final token = await _getRequiredToken();

    final response = await _apiService.put(
      'kurir/password/pertama',
      token: token,
      body: {
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );

    if (response['success'] != true) {
      throw ApiException(
        message:
            response['message']?.toString() ??
            'Gagal mengganti password pertama.',
        statusCode: 200,
      );
    }
  }

  Future<void> changePassword({
    required String oldPassword,
    required String newPassword,
    required String passwordConfirmation,
  }) async {
    final token = await _getRequiredToken();

    final response = await _apiService.put(
      'kurir/password',
      token: token,
      body: {
        'password_lama': oldPassword,
        'password': newPassword,
        'password_confirmation': passwordConfirmation,
      },
    );

    if (response['success'] != true) {
      throw ApiException(
        message: response['message']?.toString() ?? 'Gagal mengganti password.',
        statusCode: 200,
      );
    }
  }

  Future<void> logout() async {
    final token = await TokenStorage.getToken();

    try {
      if (token != null && token.isNotEmpty) {
        await _apiService.post('kurir/logout', token: token);
      }
    } finally {
      await TokenStorage.clearToken();
    }
  }

  Future<String> _getRequiredToken() async {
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
