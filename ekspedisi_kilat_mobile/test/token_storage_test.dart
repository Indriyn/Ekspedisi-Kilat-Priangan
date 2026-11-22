import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:ekspedisi_kilat_mobile/services/token_storage.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  group('TokenStorage Test', () {
    test('Token berhasil disimpan', () async {
      await TokenStorage.saveToken('token_pengujian_123');

      final token = await TokenStorage.getToken();

      expect(token, 'token_pengujian_123');
    });

    test('Token berhasil diperiksa', () async {
      await TokenStorage.saveToken('token_pengujian_123');

      final result = await TokenStorage.hasToken();

      expect(result, true);
    });

    test('Token berhasil dihapus', () async {
      await TokenStorage.saveToken('token_pengujian_123');

      await TokenStorage.clearToken();

      final token = await TokenStorage.getToken();

      expect(token, isNull);
    });

    test('Token kosong tidak dapat disimpan', () async {
      expect(() => TokenStorage.saveToken(''), throwsException);
    });
  });
}
