import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'api_client.dart';

class UserInfo {
  final String id;
  final String name;
  final String email;
  final String role;
  final String? campus;

  const UserInfo({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.campus,
  });

  factory UserInfo.fromJson(Map<String, dynamic> json) {
    return UserInfo(
      id: json['id'].toString(),
      name: json['name'] as String,
      email: json['email'] as String,
      role: json['role'] as String,
      campus: json['campus'] as String?,
    );
  }

  String get roleLabel {
    return switch (role) {
      'system_admin' => 'システム管理者',
      'hq_admin' => '本部管理者',
      'campus_admin' => '校舎管理者',
      'staff' => '教室スタッフ',
      _ => role,
    };
  }

  bool get canApprove => role == 'campus_admin' || role == 'hq_admin' || role == 'system_admin';
}

class AuthProvider extends ChangeNotifier {
  static const _storage = FlutterSecureStorage();
  static const _tokenKey = 'jwt_token';
  static const _themeKey = 'theme_mode';

  UserInfo? _user;
  bool _isLoading = false;
  String? _error;
  ThemeMode _themeMode = ThemeMode.system;
  bool _biometricEnabled = false;

  UserInfo? get user => _user;
  bool get isLoggedIn => _user != null;
  bool get isLoading => _isLoading;
  String? get error => _error;
  ThemeMode get themeMode => _themeMode;
  bool get biometricEnabled => _biometricEnabled;

  AuthProvider() {
    _init();
  }

  Future<void> _init() async {
    final prefs = await SharedPreferences.getInstance();
    final themeStr = prefs.getString(_themeKey) ?? 'system';
    _themeMode = switch (themeStr) {
      'light' => ThemeMode.light,
      'dark' => ThemeMode.dark,
      _ => ThemeMode.system,
    };
    _biometricEnabled = prefs.getBool('biometric_enabled') ?? false;

    final token = await _storage.read(key: _tokenKey);
    if (token != null) {
      await _fetchMe(token);
    }
    notifyListeners();
  }

  Future<bool> login(String email, String password) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final result = await ApiClient.post('/auth/login', {
        'email': email,
        'password': password,
      });

      if (result['status'] == 'success') {
        final data = result['data'] as Map<String, dynamic>;
        final token = data['token'] as String;
        await _storage.write(key: _tokenKey, value: token);
        ApiClient.setToken(token);
        _user = UserInfo.fromJson(data['user'] as Map<String, dynamic>);
        _isLoading = false;
        notifyListeners();
        return true;
      } else {
        _error = result['message'] as String? ?? 'ログインに失敗しました';
        _isLoading = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _error = 'ネットワークエラーが発生しました。接続を確認してください。';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<bool> demoLogin(String role) async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final result = await ApiClient.post('/auth/demo-login', {'role': role});
      if (result['status'] == 'success') {
        final data = result['data'] as Map<String, dynamic>;
        final token = data['token'] as String;
        await _storage.write(key: _tokenKey, value: token);
        ApiClient.setToken(token);
        _user = UserInfo.fromJson(data['user'] as Map<String, dynamic>);
        _isLoading = false;
        notifyListeners();
        return true;
      } else {
        _error = result['message'] as String? ?? 'デモログインに失敗しました';
        _isLoading = false;
        notifyListeners();
        return false;
      }
    } catch (e) {
      _error = 'ネットワークエラーが発生しました。';
      _isLoading = false;
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    try {
      await ApiClient.post('/auth/logout', {});
    } catch (_) {}
    await _storage.delete(key: _tokenKey);
    ApiClient.clearToken();
    _user = null;
    notifyListeners();
  }

  Future<void> _fetchMe(String token) async {
    try {
      ApiClient.setToken(token);
      final result = await ApiClient.get('/auth/me');
      if (result['status'] == 'success') {
        _user = UserInfo.fromJson(result['data'] as Map<String, dynamic>);
      } else {
        await _storage.delete(key: _tokenKey);
        ApiClient.clearToken();
      }
    } catch (_) {
      await _storage.delete(key: _tokenKey);
      ApiClient.clearToken();
    }
  }

  Future<void> setThemeMode(ThemeMode mode) async {
    _themeMode = mode;
    final prefs = await SharedPreferences.getInstance();
    final str = switch (mode) {
      ThemeMode.light => 'light',
      ThemeMode.dark => 'dark',
      _ => 'system',
    };
    await prefs.setString(_themeKey, str);
    notifyListeners();
  }

  Future<void> setBiometricEnabled(bool value) async {
    _biometricEnabled = value;
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool('biometric_enabled', value);
    notifyListeners();
  }

  Future<String?> getToken() => _storage.read(key: _tokenKey);
}