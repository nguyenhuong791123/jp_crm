import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../core/notification_provider.dart';
import '../core/formatters.dart';
import '../core/theme.dart';
import '../widgets/error_state.dart';

class NotificationsScreen extends StatelessWidget {
  const NotificationsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final provider = context.watch<NotificationProvider>();
    final notifications = provider.notifications;

    final today = notifications.where((n) =>
        n.createdAt.day == DateTime.now().day &&
        n.createdAt.month == DateTime.now().month).toList();
    final yesterday = notifications.where((n) =>
        n.createdAt.day == DateTime.now().subtract(const Duration(days: 1)).day).toList();
    final older = notifications.where((n) =>
        !today.contains(n) && !yesterday.contains(n)).toList();

    return Scaffold(
      appBar: AppBar(
        title: const Text('通知一覧'),
        actions: [
          if (provider.unreadCount > 0)
            TextButton(
              onPressed: () => provider.markAllAsRead(),
              child: const Text('すべて既読'),
            ),
        ],
      ),
      body: notifications.isEmpty
          ? const EmptyState(
              message: '新しい通知はありません',
              icon: Icons.notifications_none_outlined,
            )
          : ListView(
              children: [
                if (today.isNotEmpty) ...[
                  _SectionHeader(title: '今日（${Fmt.date(DateTime.now().toIso8601String())}）'),
                  ...today.map((n) => _NotificationItem(notification: n)),
                ],
                if (yesterday.isNotEmpty) ...[
                  _SectionHeader(
                      title: '昨日（${Fmt.date(DateTime.now().subtract(const Duration(days: 1)).toIso8601String())}）'),
                  ...yesterday.map((n) => _NotificationItem(notification: n)),
                ],
                if (older.isNotEmpty) ...[
                  const _SectionHeader(title: 'それ以前'),
                  ...older.map((n) => _NotificationItem(notification: n)),
                ],
                const SizedBox(height: 32),
              ],
            ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  const _SectionHeader({required this.title});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      child: Text(title, style: Theme.of(context).textTheme.labelMedium),
    );
  }
}

class _NotificationItem extends StatelessWidget {
  final AppNotification notification;
  const _NotificationItem({required this.notification});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();

    IconData icon;
    Color iconColor;
    switch (notification.type) {
      case 'approval':
        icon = Icons.approval_outlined;
        iconColor = theme.colorScheme.primary;
        break;
      case 'alert':
        icon = Icons.warning_amber_outlined;
        iconColor = appColors?.warning ?? Colors.orange;
        break;
      case 'billing':
        icon = Icons.receipt_long_outlined;
        iconColor = appColors?.danger ?? Colors.red;
        break;
      case 'success':
        icon = Icons.check_circle_outline;
        iconColor = appColors?.success ?? Colors.green;
        break;
      default:
        icon = Icons.info_outline;
        iconColor = theme.colorScheme.primary;
    }

    return Dismissible(
      key: Key(notification.id),
      direction: DismissDirection.endToStart,
      background: Container(
        color: appColors?.success ?? Colors.green,
        alignment: Alignment.centerRight,
        padding: const EdgeInsets.only(right: 16),
        child: const Icon(Icons.done, color: Colors.white),
      ),
      onDismissed: (_) => context.read<NotificationProvider>().markAsRead(notification.id),
      child: Container(
        color: notification.isRead
            ? Colors.transparent
            : theme.colorScheme.primary.withOpacity(0.04),
        child: ListTile(
          leading: Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: iconColor.withOpacity(0.12),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, color: iconColor, size: 20),
          ),
          title: Text(
            notification.title,
            style: theme.textTheme.bodyMedium?.copyWith(
              fontWeight: notification.isRead ? FontWeight.w400 : FontWeight.w600,
            ),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
          subtitle: Text(
            Fmt.relativeTime(notification.createdAt),
            style: theme.textTheme.labelSmall,
          ),
          trailing: notification.isRead
              ? null
              : Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: theme.colorScheme.primary,
                    shape: BoxShape.circle,
                  ),
                ),
          onTap: () {
            context.read<NotificationProvider>().markAsRead(notification.id);
            // サーバーから受け取ったリンクは内部パス（/始まり）のみ許可する
            final link = notification.link;
            if (link != null && link.startsWith('/')) {
              context.go(link);
            }
          },
        ),
      ),
    );
  }
}
