import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiClient {
  static const String _baseUrl =
      String.fromEnvironment('API_BASE', defaultValue: '/api');
  static String? _token;

  static void setToken(String token) {
    _token = token;
  }

  static void clearToken() {
    _token = null;
  }

  static Map<String, String> get _headers => {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  static Uri _uri(String path, [Map<String, dynamic>? params]) {
    final base = Uri.parse(_baseUrl + path);
    if (params != null && params.isNotEmpty) {
      return base.replace(
        queryParameters: params.map((k, v) => MapEntry(k, v.toString())),
      );
    }
    return base;
  }

  static Future<Map<String, dynamic>> get(
    String path, [
    Map<String, dynamic>? params,
  ]) async {
    final response = await http
        .get(_uri(path, params), headers: _headers)
        .timeout(const Duration(seconds: 30));
    return _parse(response);
  }

  static Future<Map<String, dynamic>> post(
    String path,
    Map<String, dynamic> body, {
    String? idempotencyKey,
  }) async {
    final headers = Map<String, String>.from(_headers);
    if (idempotencyKey != null) {
      headers['Idempotency-Key'] = idempotencyKey;
    }
    final response = await http
        .post(
          _uri(path),
          headers: headers,
          body: jsonEncode(body),
        )
        .timeout(const Duration(seconds: 30));
    return _parse(response);
  }

  static Future<Map<String, dynamic>> put(
    String path,
    Map<String, dynamic> body,
  ) async {
    final response = await http
        .put(
          _uri(path),
          headers: _headers,
          body: jsonEncode(body),
        )
        .timeout(const Duration(seconds: 30));
    return _parse(response);
  }

  static Future<Map<String, dynamic>> delete(String path) async {
    final response = await http
        .delete(_uri(path), headers: _headers)
        .timeout(const Duration(seconds: 30));
    return _parse(response);
  }

  static Map<String, dynamic> _parse(http.Response response) {
    try {
      final data = jsonDecode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 401) {
        clearToken();
      }
      return data;
    } catch (_) {
      return {
        'status': 'error',
        'message': 'レスポンスの解析に失敗しました (${response.statusCode})',
      };
    }
  }
}