import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../core/auth_provider.dart';
import '../core/theme.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final authProvider = context.watch<AuthProvider>();
    final user = authProvider.user;

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios),
          onPressed: () => context.pop(),
        ),
        title: const Text('設定'),
      ),
      body: ListView(
        children: [
          // アカウント
          _SectionHeader(title: 'アカウント'),
          Card(
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: ListTile(
              leading: Container(
                width: 40, height: 40,
                decoration: BoxDecoration(
                  color: theme.colorScheme.primary.withOpacity(0.12),
                  shape: BoxShape.circle,
                ),
                child: Center(
                  child: Text(
                    user?.name.isNotEmpty == true ? user!.name.substring(0, 1) : '？',
                    style: TextStyle(color: theme.colorScheme.primary, fontWeight: FontWeight.w700),
                  ),
                ),
              ),
              title: Text(user?.name ?? ''),
              subtitle: Text('${user?.email ?? ''} ｜ ${user?.roleLabel ?? ''}'),
            ),
          ),
          // 表示設定
          _SectionHeader(title: '表示設定'),
          Card(
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              children: [
                ListTile(
                  title: const Text('テーマ'),
                  trailing: DropdownButton<ThemeMode>(
                    value: authProvider.themeMode,
                    underline: const SizedBox(),
                    items: const [
                      DropdownMenuItem(value: ThemeMode.system, child: Text('システム')),
                      DropdownMenuItem(value: ThemeMode.light, child: Text('ライト')),
                      DropdownMenuItem(value: ThemeMode.dark, child: Text('ダーク')),
                    ],
                    onChanged: (v) {
                      if (v != null) authProvider.setThemeMode(v);
                    },
                  ),
                ),
                const Divider(height: 1),
                ListTile(
                  title: const Text('表示校舎（既定）'),
                  trailing: Text(user?.campus ?? 'すべて',
                      style: theme.textTheme.bodySmall),
                ),
              ],
            ),
          ),
          // セキュリティ
          _SectionHeader(title: 'セキュリティ'),
          Card(
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              children: [
                if (!kIsWeb)
                  SwitchListTile(
                    title: const Text('Face ID / 指紋認証でログイン'),
                    value: authProvider.biometricEnabled,
                    onChanged: (v) => authProvider.setBiometricEnabled(v),
                  ),
                if (!kIsWeb) const Divider(height: 1),
                ListTile(
                  title: const Text('パスワードを変更する'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('パスワード変更はWeb画面からご利用ください')),
                  ),
                ),
              ],
            ),
          ),
          // 通知設定
          _SectionHeader(title: '通知設定'),
          Card(
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              children: [
                SwitchListTile(
                  title: const Text('承認依頼通知'),
                  value: true,
                  onChanged: (_) {},
                ),
                const Divider(height: 1),
                SwitchListTile(
                  title: const Text('連続欠席アラート'),
                  value: true,
                  onChanged: (_) {},
                ),
                const Divider(height: 1),
                SwitchListTile(
                  title: const Text('請求期日超過通知'),
                  value: true,
                  onChanged: (_) {},
                ),
              ],
            ),
          ),
          // その他
          _SectionHeader(title: 'その他'),
          Card(
            margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              children: [
                ListTile(
                  title: const Text('利用規約・プライバシーポリシー'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {},
                ),
                const Divider(height: 1),
                ListTile(
                  title: const Text('バージョン情報'),
                  trailing: Text('1.0.0', style: theme.textTheme.bodySmall),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: Icon(Icons.logout, color: theme.colorScheme.error),
                  title: Text('ログアウト', style: TextStyle(color: theme.colorScheme.error)),
                  onTap: () => _confirmLogout(context, authProvider),
                ),
              ],
            ),
          ),
          const SizedBox(height: 32),
        ],
      ),
    );
  }

  void _confirmLogout(BuildContext context, AuthProvider authProvider) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('ログアウト'),
        content: const Text('ログアウトしますか？'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('キャンセル')),
          TextButton(
            onPressed: () async {
              Navigator.pop(ctx);
              await authProvider.logout();
              if (context.mounted) context.go('/login');
            },
            child: Text('ログアウト', style: TextStyle(color: Theme.of(context).colorScheme.error)),
          ),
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
      padding: const EdgeInsets.fromLTRB(16, 20, 16, 8),
      child: Text(title, style: Theme.of(context).textTheme.labelMedium),
    );
  }
}