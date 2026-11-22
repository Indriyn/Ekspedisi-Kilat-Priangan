import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';

class ApiService {
  // Client HTTP yang digunakan untuk request ke Laravel.
  final http.Client _client;

  ApiService({http.Client? client}) : _client = client ?? http.Client();

  // Header standar untuk request JSON.
  Map<String, String> _headers({String? token}) {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  // Membuat alamat endpoint.
  Uri _uri(String endpoint) {
    final path = endpoint.startsWith('/') ? endpoint.substring(1) : endpoint;

    return Uri.parse('${ApiConfig.baseUrl}/$path');
  }

  // Mengirim request HTTP.
  Future<Map<String, dynamic>> _sendRequest({
    required String method,
    required String endpoint,
    Map<String, dynamic>? body,
    String? token,
  }) async {
    try {
      final uri = _uri(endpoint);
      final headers = _headers(token: token);

      late http.Response response;

      if (method == 'GET') {
        response = await _client
            .get(uri, headers: headers)
            .timeout(ApiConfig.timeout);
      } else if (method == 'POST') {
        response = await _client
            .post(
              uri,
              headers: headers,
              body: body == null ? null : jsonEncode(body),
            )
            .timeout(ApiConfig.timeout);
      } else if (method == 'PUT') {
        response = await _client
            .put(
              uri,
              headers: headers,
              body: body == null ? null : jsonEncode(body),
            )
            .timeout(ApiConfig.timeout);
      } else {
        throw ApiException(
          message: 'Metode HTTP tidak didukung.',
          statusCode: 0,
        );
      }

      return _handleResponse(response);
    } on TimeoutException {
      throw ApiException(
        message: 'Koneksi ke server terlalu lama. Coba lagi.',
        statusCode: 0,
      );
    } on http.ClientException {
      throw ApiException(
        message: 'Tidak dapat terhubung ke server.',
        statusCode: 0,
      );
    } on FormatException {
      throw ApiException(
        message: 'Format respons dari server tidak valid.',
        statusCode: 0,
      );
    }
  }

  // Membaca dan memeriksa respons Laravel.
  Map<String, dynamic> _handleResponse(http.Response response) {
    final dynamic decoded;

    try {
      decoded = jsonDecode(response.body);
    } on FormatException {
      throw ApiException(
        message: 'Server mengirim respons yang tidak valid.',
        statusCode: response.statusCode,
      );
    }

    if (decoded is! Map) {
      throw ApiException(
        message: 'Format respons server tidak sesuai.',
        statusCode: response.statusCode,
      );
    }

    final data = Map<String, dynamic>.from(decoded);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return data;
    }

    throw ApiException(
      message: data['message']?.toString() ?? 'Terjadi kesalahan pada server.',
      statusCode: response.statusCode,
      errors: data['errors'] is Map
          ? Map<String, dynamic>.from(data['errors'])
          : null,
    );
  }

  // Request GET.
  Future<Map<String, dynamic>> get(String endpoint, {String? token}) {
    return _sendRequest(method: 'GET', endpoint: endpoint, token: token);
  }

  // Request POST.
  Future<Map<String, dynamic>> post(
    String endpoint, {
    Map<String, dynamic>? body,
    String? token,
  }) {
    return _sendRequest(
      method: 'POST',
      endpoint: endpoint,
      body: body,
      token: token,
    );
  }

  // Request PUT.
  Future<Map<String, dynamic>> put(
    String endpoint, {
    Map<String, dynamic>? body,
    String? token,
  }) {
    return _sendRequest(
      method: 'PUT',
      endpoint: endpoint,
      body: body,
      token: token,
    );
  }

  // Menutup HTTP client ketika sudah tidak digunakan.
  void dispose() {
    _client.close();
  }
}

// Kelas khusus untuk menyimpan informasi error API.
class ApiException implements Exception {
  final String message;
  final int statusCode;
  final Map<String, dynamic>? errors;

  ApiException({required this.message, required this.statusCode, this.errors});

  @override
  String toString() {
    return 'ApiException($statusCode): $message';
  }
}
