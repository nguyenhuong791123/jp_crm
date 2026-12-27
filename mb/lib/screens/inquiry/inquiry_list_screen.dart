import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class InquiryListScreen extends StatefulWidget {
  const InquiryListScreen({super.key});

  @override
  State<InquiryListScreen> createState() => _InquiryListScreenState();
}

class _InquiryListScreenState extends State<InquiryListScreen> {
  List<Map<String, dynamic>> _items = [];
  int _total = 0;
  int _page = 1;
  bool _loading = true;
  String _error = '';

  static const Map<String, String> _tone = {
    'open': 'danger', 'in_progress': 'primary', 'escalated': 'warning', 'closed': 'success',
  };
  static const Map<String, String> _label = {
    'open': '未対応', 'in_progress': '対応中', 'escalated': 'エスカレーション', 'closed': '完了',
  };

  @override
  void initState() { super.initState(); _load(); }

  Future<void> _load() async {
    setState(() { _loading = true; _error = ''; });
    try {
      final res = await ApiClient.get('/inquiries', {'per_page': 20, 'page': _page});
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
        title: const Text('問い合わせ管理'),
        actions: [
          IconButton(icon: const Icon(Icons.add), onPressed: () => context.go('/inquiries/new')),
        ],
      ),
      body: _loading
          ? ListView.builder(itemCount: 8, itemBuilder: (_, __) => const SkeletonListItem())
          : _error.isNotEmpty
              ? ErrorState(message: _error, onRetry: _load)
              : _items.isEmpty
                  ? const EmptyState(message: '問い合わせがありません', icon: Icons.chat_bubble_outline)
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
                          final inq = _items[i];
                          final status = inq['status'] as String? ?? '';
                          return ListTile(
                            leading: const CircleAvatar(
                              backgroundColor: Color(0xFFDBEAFE),
                              child: Icon(Icons.chat_bubble_outline, color: Color(0xFF1D4ED8), size: 20),
                            ),
                            title: Text(inq['student_name'] as String? ?? '(氏名なし)',
                                style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              '${inq['inquiry_type'] ?? ''} · ${inq['guardian_name'] ?? ''}',
                              style: const TextStyle(fontSize: 12),
                            ),
                            trailing: StatusBadge.fromTone(_label[status] ?? status, _tone[status] ?? 'neutral'),
                            onTap: () => context.go('/inquiries/${inq['id']}'),
                          );
                        },
                      ),
                    ),
    );
  }
}
