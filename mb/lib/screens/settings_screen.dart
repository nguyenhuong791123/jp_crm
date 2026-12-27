import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:go_router/go_router.dart';
import '../core/auth_provider.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();

    return Scaffold(
      appBar: AppBar(title: const Text('設定')),
      body: ListView(
        children: [
          // ユーザー情報
          Card(
            margin: const EdgeInsets.all(16),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 28,
                    backgroundColor: const Color(0xFF1D4ED8),
                    child: Text(
                      auth.userName.isNotEmpty ? auth.userName[0] : 'U',
                      style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.bold),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(auth.userName, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                    Text(auth.userCampus.isNotEmpty ? auth.userCampus : '全校舎',
                        style: const TextStyle(color: Colors.grey, fontSize: 13)),
                    Text(auth.userRole, style: const TextStyle(color: Colors.blue, fontSize: 12)),
                  ]),
                ],
              ),
            ),
          ),

          // テーマ切替
          ListTile(
            leading: const Icon(Icons.dark_mode_outlined),
            title: const Text('ダークモード'),
            trailing: Switch(
              value: auth.themeMode == ThemeMode.dark,
              onChanged: (_) => auth.toggleTheme(),
            ),
          ),
          const Divider(height: 1),

          // ログアウト
          ListTile(
            leading: const Icon(Icons.logout, color: Colors.red),
            title: const Text('ログアウト', style: TextStyle(color: Colors.red)),
            onTap: () async {
              final confirmed = await showDialog<bool>(
                context: context,
                builder: (ctx) => AlertDialog(
                  title: const Text('ログアウト'),
                  content: const Text('ログアウトしますか？'),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('キャンセル')),
                    TextButton(onPressed: () => Navigator.pop(ctx, true),
                        child: const Text('ログアウト', style: TextStyle(color: Colors.red))),
                  ],
                ),
              );
              if (confirmed == true && context.mounted) {
                await auth.logout();
                context.go('/login');
              }
            },
          ),
          const Divider(height: 1),

          const SizedBox(height: 24),
          const Center(
            child: Text('J PREP CRM v1.0.0', style: TextStyle(color: Colors.grey, fontSize: 12)),
          ),
        ],
      ),
    );
  }
}
