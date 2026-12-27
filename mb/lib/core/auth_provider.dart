import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api_client.dart';

class AuthProvider extends ChangeNotifier {
  String? _token;
  Map<String, dynamic>? _user;
  ThemeMode _themeMode = ThemeMode.light;
  bool _initialized = false;

  bool get isLoggedIn => _token != null;
  Map<String, dynamic>? get user => _user;
  ThemeMode get themeMode => _themeMode;
  bool get initialized => _initialized;
  String get userName => _user?['name'] as String? ?? '';
  String get userRole => _user?['role'] as String? ?? '';
  String get userCampus => _user?['campus'] as String? ?? '';

  AuthProvider() {
    _loadFromPrefs();
  }

  Future<void> _loadFromPrefs() async {
    final prefs = await SharedPreferences.getInstance();
    _token = prefs.getString('token');
    final email = prefs.getString('user_email');
    final name = prefs.getString('user_name');
    final role = prefs.getString('user_role');
    final campus = prefs.getString('user_campus');
    if (_token != null && name != null) {
      _user = {'email': email, 'name': name, 'role': role, 'campus': campus};
      ApiClient.setToken(_token!);
    }
    _initialized = true;
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    final res = await ApiClient.post('/auth/login', {
      'email': email,
      'password': password,
    });
    if (res['status'] != 'success') {
      throw Exception(res['error'] ?? 'ログインに失敗しました');
    }
    await _saveSession(res['data']);
  }

  Future<void> demoLogin(String role) async {
    final res = await ApiClient.post('/auth/demo-login', {'role': role});
    if (res['status'] != 'success') {
      throw Exception(res['error'] ?? 'デモログインに失敗しました');
    }
    await _saveSession(res['data']);
  }

  Future<void> _saveSession(Map<String, dynamic> data) async {
    final token = data['token'] as String;
    final user = data['user'] as Map<String, dynamic>;
    _token = token;
    _user = user;
    ApiClient.setToken(token);
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('token', token);
    await prefs.setString('user_email', user['email'] as String? ?? '');
    await prefs.setString('user_name', user['name'] as String? ?? '');
    await prefs.setString('user_role', user['role'] as String? ?? '');
    await prefs.setString('user_campus', user['campus'] as String? ?? '');
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      await ApiClient.post('/auth/logout', {});
    } catch (_) {}
    _token = null;
    _user = null;
    ApiClient.clearToken();
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('token');
    await prefs.remove('user_email');
    await prefs.remove('user_name');
    await prefs.remove('user_role');
    await prefs.remove('user_campus');
    notifyListeners();
  }

  void toggleTheme() {
    _themeMode = _themeMode == ThemeMode.light ? ThemeMode.dark : ThemeMode.light;
    notifyListeners();
  }
}
