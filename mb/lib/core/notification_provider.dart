import 'package:flutter/material.dart';

class NotificationProvider extends ChangeNotifier {
  int _unreadCount = 0;
  final List<Map<String, dynamic>> _notifications = [];

  int get unreadCount => _unreadCount;
  List<Map<String, dynamic>> get notifications => List.unmodifiable(_notifications);

  void addNotification(Map<String, dynamic> notification) {
    _notifications.insert(0, notification);
    _unreadCount++;
    notifyListeners();
  }

  void markAllRead() {
    _unreadCount = 0;
    notifyListeners();
  }

  void loadDemoNotifications() {
    _notifications.clear();
    _notifications.addAll([
      {
        'id': 1,
        'title': '連続欠席アラート',
        'body': '田中 陽太さんが2回連続で欠席しています',
        'at': DateTime.now().subtract(const Duration(hours: 1)).toIso8601String(),
        'read': false,
      },
      {
        'id': 2,
        'title': '未納請求のお知らせ',
        'body': '3件の請求が期日を超過しています',
        'at': DateTime.now().subtract(const Duration(hours: 3)).toIso8601String(),
        'read': false,
      },
      {
        'id': 3,
        'title': '体験後フォローアップ',
        'body': '鈴木 蓮さんの体験から7日が経過しました',
        'at': DateTime.now().subtract(const Duration(days: 1)).toIso8601String(),
        'read': true,
      },
    ]);
    _unreadCount = _notifications.where((n) => !(n['read'] as bool)).length;
    notifyListeners();
  }
}
