import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:go_router/go_router.dart';
import '../core/auth_provider.dart';
import '../core/notification_provider.dart';
import '../core/api_client.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  Map<String, dynamic>? _dashboard;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
    context.read<NotificationProvider>().loadDemoNotifications();
  }

  Future<void> _load() async {
    try {
      final res = await ApiClient.get('/dashboard');
      if (mounted) setState(() { _dashboard = res['data'] as Map<String, dynamic>?; _loading = false; });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final kpis = (_dashboard?['kpis'] as List?)?.cast<Map<String, dynamic>>() ?? [];

    return Scaffold(
      appBar: AppBar(
        title: const Text('J PREP CRM', style: TextStyle(fontWeight: FontWeight.bold)),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: () { setState(() => _loading = true); _load(); },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            // ユーザー情報
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Row(
                  children: [
                    CircleAvatar(
                      backgroundColor: const Color(0xFF1D4ED8),
                      child: Text(
                        auth.userName.isNotEmpty ? auth.userName[0] : 'U',
                        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(auth.userName, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                          Text(auth.userCampus.isNotEmpty ? auth.userCampus : auth.userRole,
                              style: const TextStyle(color: Colors.grey, fontSize: 13)),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.settings_outlined),
                      onPressed: () => context.go('/settings'),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),

            // KPI
            const Text('KPI', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            const SizedBox(height: 8),
            if (_loading)
              const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()))
            else if (kpis.isEmpty)
              const Card(child: Padding(padding: EdgeInsets.all(16), child: Text('データがありません')))
            else
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisSpacing: 10,
                mainAxisSpacing: 10,
                childAspectRatio: 1.5,
                children: kpis.take(6).map((kpi) => _KpiCard(kpi: kpi)).toList(),
              ),

            const SizedBox(height: 20),
            const Text('クイックアクセス', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
            const SizedBox(height: 8),
            GridView.count(
              crossAxisCount: 3,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
              children: [
                _QuickBtn(icon: Icons.people, label: '生徒', onTap: () => context.go('/students')),
                _QuickBtn(icon: Icons.check_circle_outline, label: '出欠', onTap: () => context.go('/attendances')),
                _QuickBtn(icon: Icons.chat_bubble_outline, label: '問い合わせ', onTap: () => context.go('/inquiries')),
                _QuickBtn(icon: Icons.approval, label: '承認', onTap: () => context.go('/approvals')),
                _QuickBtn(icon: Icons.receipt_long, label: '請求', onTap: () => context.go('/billings')),
                _QuickBtn(icon: Icons.notifications_outlined, label: '通知', onTap: () => context.go('/notifications')),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _KpiCard extends StatelessWidget {
  final Map<String, dynamic> kpi;
  const _KpiCard({required this.kpi});

  Color _toneColor(String? tone) {
    switch (tone) {
      case 'success': return Colors.green;
      case 'warning': return Colors.orange;
      case 'danger': return Colors.red;
      case 'primary': return Colors.blue;
      default: return Colors.grey;
    }
  }

  @override
  Widget build(BuildContext context) {
    final tone = kpi['tone'] as String? ?? 'neutral';
    final value = kpi['value'];
    final unit = kpi['unit'] as String? ?? '';
    return Card(
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: _toneColor(tone).withOpacity(0.4), width: 1.5),
      ),
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(kpi['label'] as String? ?? '', style: const TextStyle(fontSize: 11, color: Colors.grey)),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text('$value', style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: _toneColor(tone))),
                const SizedBox(width: 2),
                Text(unit, style: const TextStyle(fontSize: 11, color: Colors.grey)),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickBtn extends StatelessWidget {
  final IconData icon;
  final String label;
  final VoidCallback onTap;
  const _QuickBtn({required this.icon, required this.label, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        decoration: BoxDecoration(
          color: const Color(0xFFEFF6FF),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, color: const Color(0xFF1D4ED8), size: 28),
            const SizedBox(height: 4),
            Text(label, style: const TextStyle(fontSize: 11, color: Color(0xFF1D4ED8), fontWeight: FontWeight.w500)),
          ],
        ),
      ),
    );
  }
}
