import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/notification_provider.dart';
import '../core/formatters.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<NotificationProvider>().markAllRead();
    });
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<NotificationProvider>();
    final notifications = provider.notifications;

    return Scaffold(
      appBar: AppBar(title: const Text('通知')),
      body: notifications.isEmpty
          ? const Center(child: Text('通知はありません', style: TextStyle(color: Colors.grey)))
          : ListView.separated(
              itemCount: notifications.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, i) {
                final n = notifications[i];
                final isRead = n['read'] as bool? ?? true;
                return ListTile(
                  tileColor: isRead ? null : const Color(0xFFEFF6FF),
                  leading: CircleAvatar(
                    backgroundColor: isRead ? Colors.grey.shade200 : const Color(0xFFDBEAFE),
                    child: Icon(
                      Icons.notifications_outlined,
                      color: isRead ? Colors.grey : const Color(0xFF1D4ED8),
                      size: 20,
                    ),
                  ),
                  title: Text(n['title'] as String? ?? '',
                      style: TextStyle(fontWeight: isRead ? FontWeight.normal : FontWeight.bold)),
                  subtitle: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(n['body'] as String? ?? '', style: const TextStyle(fontSize: 13)),
                    const SizedBox(height: 2),
                    Text(
                      Fmt.relativeTime(DateTime.parse(n['at'] as String? ?? DateTime.now().toIso8601String())),
                      style: const TextStyle(fontSize: 11, color: Colors.grey),
                    ),
                  ]),
                  isThreeLine: true,
                );
              },
            ),
    );
  }
}
