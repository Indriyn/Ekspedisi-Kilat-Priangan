import 'package:flutter_test/flutter_test.dart';
import 'package:ekspedisi_kilat_mobile/main.dart';

void main() {
  testWidgets('Aplikasi menampilkan halaman login kurir', (
    WidgetTester tester,
  ) async {
    await tester.pumpWidget(const EkspedisiKilatApp());

    expect(find.text('Ekspedisi Kilat Priangan'), findsOneWidget);
    expect(find.text('Kode Kurir'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
  });
}
