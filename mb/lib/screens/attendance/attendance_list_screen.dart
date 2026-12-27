import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class AttendanceListScreen extends StatefulWidget {
  const AttendanceListScreen({super.key});

  @override
  State<AttendanceListScreen> createState() => _AttendanceListScreenState();
}

class _AttendanceListScreenState extends State<AttendanceListScreen> {
  List<Map<String, dynamic>> _items = [];
  int _total = 0;
  int _page = 1;
  bool _loading = true;
  String _error = '';

  static const Map<String, String> _tone = {
    'attended': 'success', 'absent': 'danger', 'late': 'warning',
    'transfer_attended': 'primary', 'online_attended': 'primary',
    'official_absence': 'neutral', 'transfer_pending': 'warning',
  };
  static const Map<String, String> _label = {
    'attended': '出席', 'absent': '欠席', 'late': '遅刻',
    'transfer_attended': '振替出席', 'online_attended': 'オンライン',
    'official_absence': '公欠', 'transfer_pending': '振替待ち',
  };

  @override
  void initState() { super.initState(); _load(); }

  Future<void> _load() async {
    setState(() { _loading = true; _error = ''; });
    try {
      final res = await ApiClient.get('/attendances', {'per_page': 20, 'page': _page});
      if (mounted) setState(() {
        _items = (res['data'] as List?)?.cast<Map<String, dynamic>>() ?? [];
        _total = (res['meta']?['total'] as int?) ?? 0;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() { _error = 'データを取得できませんでした'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('出欠管理'),
        actions: [
          IconButton(
            icon: const Icon(Icons.add),
            onPressed: () => context.go('/attendances/new'),
          ),
        ],
      ),
      body: _loading
          ? ListView.builder(itemCount: 8, itemBuilder: (_, __) => const SkeletonListItem())
          : _error.isNotEmpty
              ? ErrorState(message: _error, onRetry: _load)
              : _items.isEmpty
                  ? const EmptyState(message: '出欠記録がありません', icon: Icons.check_circle_outline)
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.separated(
                        itemCount: _items.length + 1,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (context, i) {
                          if (i == _items.length) {
                            final lastPage = (_total / 20).ceil();
                            return Padding(
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              child: Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                                IconButton(icon: const Icon(Icons.chevron_left),
                                  onPressed: _page > 1 ? () { setState(() => _page--); _load(); } : null),
                                Text('$_page / $lastPage'),
                                IconButton(icon: const Icon(Icons.chevron_right),
                                  onPressed: _page * 20 < _total ? () { setState(() => _page++); _load(); } : null),
                              ]),
                            );
                          }
                          final a = _items[i];
                          final status = a['status'] as String? ?? '';
                          final alertFlag = a['alert_flag'] == true;
                          return ListTile(
                            tileColor: alertFlag ? Colors.red.shade50 : null,
                            leading: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                              Text(
                                (a['lesson_date'] as String? ?? '').length >= 10
                                    ? (a['lesson_date'] as String).substring(5)
                                    : a['lesson_date'] as String? ?? '',
                                style: const TextStyle(fontSize: 11, color: Colors.grey),
                              ),
                            ]),
                            title: Text(a['student_name'] as String? ?? a['student_id'] as String? ?? '',
                                style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text('${a['program'] ?? ''} · ${a['school'] ?? ''}',
                                style: const TextStyle(fontSize: 12)),
                            trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                              if (alertFlag) const Icon(Icons.warning_amber, color: Colors.red, size: 18),
                              const SizedBox(width: 4),
                              StatusBadge.fromTone(_label[status] ?? status, _tone[status] ?? 'neutral'),
                            ]),
                          );
                        },
                      ),
                    ),
    );
  }
}
