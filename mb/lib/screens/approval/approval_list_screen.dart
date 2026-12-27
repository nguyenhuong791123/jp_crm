import 'package:flutter/material.dart';
import '../../core/api_client.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class ApprovalListScreen extends StatefulWidget {
  const ApprovalListScreen({super.key});

  @override
  State<ApprovalListScreen> createState() => _ApprovalListScreenState();
}

class _ApprovalListScreenState extends State<ApprovalListScreen> {
  List<Map<String, dynamic>> _items = [];
  bool _loading = true;
  String _error = '';

  @override
  void initState() { super.initState(); _load(); }

  Future<void> _load() async {
    setState(() { _loading = true; _error = ''; });
    try {
      final res = await ApiClient.get('/enrollments', {'status': 'applying', 'per_page': 50});
      if (mounted) setState(() {
        _items = (res['data'] as List?)?.cast<Map<String, dynamic>>() ?? [];
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() { _error = 'データを取得できませんでした'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('承認待ち')),
      body: _loading
          ? ListView.builder(itemCount: 6, itemBuilder: (_, __) => const SkeletonListItem())
          : _error.isNotEmpty
              ? ErrorState(message: _error, onRetry: _load)
              : _items.isEmpty
                  ? const EmptyState(message: '承認待ちの申請はありません', icon: Icons.approval)
                  : RefreshIndicator(
                      onRefresh: _load,
                      child: ListView.separated(
                        itemCount: _items.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (context, i) {
                          final e = _items[i];
                          return ListTile(
                            leading: const CircleAvatar(
                              backgroundColor: Color(0xFFFEF3C7),
                              child: Icon(Icons.pending_actions, color: Color(0xFFB45309), size: 20),
                            ),
                            title: Text('${e['student_last_name']} ${e['student_first_name']}',
                                style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              '${e['contract_no']} · ${e['campus']}',
                              style: const TextStyle(fontSize: 12),
                            ),
                            trailing: const StatusBadge(label: '承認待ち', backgroundColor: Color(0xFFFEF3C7), textColor: Color(0xFFB45309)),
                          );
                        },
                      ),
                    ),
    );
  }
}
