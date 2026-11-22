import 'package:flutter/material.dart';

import 'screens/login_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();

  runApp(const EkspedisiKilatApp());
}

class EkspedisiKilatApp extends StatelessWidget {
  const EkspedisiKilatApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Ekspedisi Kilat Priangan',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        fontFamily: 'Roboto',
        colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFFB82F59)),
      ),
      home: const LoginScreen(),
    );
  }
}
