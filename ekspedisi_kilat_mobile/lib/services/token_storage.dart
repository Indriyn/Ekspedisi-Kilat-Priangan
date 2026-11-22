import 'package:shared_preferences/shared_preferences.dart';

class TokenStorage {
  static const String _tokenKey = 'auth_token';

  // Menyimpan token login
  static Future<void> saveToken(String token) async {
    if (token.isEmpty) {
      throw Exception('Token tidak boleh kosong.');
    }

    final prefs = await SharedPreferences.getInstance();
    final saved = await prefs.setString(_tokenKey, token);

    if (!saved) {
      throw Exception('Token gagal disimpan.');
    }
  }

  // Mengambil token yang tersimpan
  static Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_tokenKey);
  }

  // Memeriksa apakah token tersedia
  static Future<bool> hasToken() async {
    final token = await getToken();
    return token != null && token.isNotEmpty;
  }

  // Menghapus token saat logout
  static Future<void> clearToken() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
  }
}
