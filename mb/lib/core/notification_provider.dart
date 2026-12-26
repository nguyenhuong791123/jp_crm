import 'package:flutter/material.dart';
import 'api_client.dart';

class AppNotification {
  final String id;
  final String title;
  final String body;
  final String type;
  final String? link;
  final bool isRead;
  final DateTime createdAt;

  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    required this.type,
    this.link,
    required this.isRead,
    required this.createdAt,
  });

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    return AppNotification(
      id: json['id'].toString(),
      title: json['title'] as String? ?? '',
      body: json['body'] as String? ?? '',
      type: json['type'] as String? ?? 'info',
      link: json['link'] as String?,
      isRead: json['is_read'] as bool? ?? false,
      createdAt: DateTime.tryParse(json['created_at'] as String? ?? '') ??
          DateTime.now(),
    );
  }
}

class NotificationProvider extends ChangeNotifier {
  List<AppNotification> _notifications = [];
  int _unreadCount = 0;
  bool _isLoading = false;

  List<AppNotification> get notifications => _notifications;
  int get unreadCount => _unreadCount;
  bool get isLoading => _isLoading;

  // デモ用ローカル通知データ
  void loadDemoNotifications() {
    final now = DateTime.now();
    _notifications = [
      AppNotification(
        id: '1',
        title: '【承認依頼】受講契約 ENR-2026-1226-001',
        body: '清水 ひかる の受講契約が校舎長承認待ちです',
        type: 'approval',
        link: '/approvals',
        isRead: false,
        createdAt: now,
      ),
      AppNotification(
        id: '2',
        title: '【連続欠席アラート】山本 蒼',
        body: '山本 蒼（J PREP Thursday）が2回連続で欠席しています',
        type: 'alert',
        link: '/attendances',
        isRead: false,
        createdAt: now,
      ),
      AppNotification(
        id: '3',
        title: '【期日超過】INV-2026-12-0089 伊藤 颯太',
        body: '月謝請求 ¥38,500 が期日を超過しています',
        type: 'billing',
        link: '/billings',
        isRead: false,
        createdAt: now,
      ),
      AppNotification(
        id: '4',
        title: '【承認完了】受講契約 ENR-2026-1220-002',
        body: '田中 優斗 の受講契約が承認されました',
        type: 'success',
        link: '/approvals',
        isRead: true,
        createdAt: now.subtract(const Duration(days: 1)),
      ),
      AppNotification(
        id: '5',
        title: '【問い合わせ未対応】IQ-2026-1226-003',
        body: '山本 蒼 保護者からの問い合わせが未対応です',
        type: 'inquiry',
        link: '/inquiries',
        isRead: true,
        createdAt: now.subtract(const Duration(days: 1)),
      ),
    ];
    _unreadCount = _notifications.where((n) => !n.isRead).length;
    notifyListeners();
  }

  void markAsRead(String id) {
    final index = _notifications.indexWhere((n) => n.id == id);
    if (index != -1) {
      final n = _notifications[index];
      _notifications[index] = AppNotification(
        id: n.id,
        title: n.title,
        body: n.body,
        type: n.type,
        link: n.link,
        isRead: true,
        createdAt: n.createdAt,
      );
      _unreadCount = _notifications.where((n) => !n.isRead).length;
      notifyListeners();
    }
  }

  void markAllAsRead() {
    _notifications = _notifications
        .map((n) => AppNotification(
              id: n.id,
              title: n.title,
              body: n.body,
              type: n.type,
              link: n.link,
              isRead: true,
              createdAt: n.createdAt,
            ))
        .toList();
    _unreadCount = 0;
    notifyListeners();
  }
}