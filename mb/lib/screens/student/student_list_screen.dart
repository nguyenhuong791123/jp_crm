import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class StudentListScreen extends StatefulWidget {
  const StudentListScreen({super.key});

  @override
  State<StudentListScreen> createState() => _StudentListScreenState();
}

class _StudentListScreenState extends State<StudentListScreen> {
  List<Map<String, dynamic>> _students = [];
  int _total = 0;
  int _page = 1;
  bool _loading = true;
  String _error = '';
  String _search = '';
  final _searchCtrl = TextEditingController();

  static const Map<String, String> _statusTone = {
    '受講中': 'success', '体験申込': 'primary', '体験済': 'primary',
    '入塾手続き中': 'warning', '休会': 'warning', '退会': 'neutral', '卒業': 'success',
  };

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() { _loading = true; _error = ''; });
    try {
      final params = <String, dynamic>{'per_page': 20, 'page': _page};
      if (_search.isNotEmpty) params['search'] = _search;
      final res = await ApiClient.get('/students', params);
      if (mounted) {
        setState(() {
          _students = (res['data'] as List?)?.cast<Map<String, dynamic>>() ?? [];
          _total = (res['meta']?['total'] as int?) ?? 0;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() { _error = 'データを取得できませんでした'; _loading = false; });
    }
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('生徒管理'),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(56),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(12, 0, 12, 8),
            child: TextField(
              controller: _searchCtrl,
              decoration: InputDecoration(
                hintText: '氏名・生徒IDで検索',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _search.isNotEmpty
                    ? IconButton(icon: const Icon(Icons.clear), onPressed: () {
                        _searchCtrl.clear();
                        setState(() { _search = ''; _page = 1; });
                        _load();
                      })
                    : null,
                filled: true,
                fillColor: Colors.white,
                contentPadding: const EdgeInsets.symmetric(vertical: 8, horizontal: 12),
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(8), borderSide: BorderSide.none),
              ),
              onSubmitted: (v) { setState(() { _search = v; _page = 1; }); _load(); },
            ),
          ),
        ),
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return ListView.builder(itemCount: 10, itemBuilder: (_, __) => const SkeletonListItem());
    }
    if (_error.isNotEmpty) return ErrorState(message: _error, onRetry: _load);
    if (_students.isEmpty) return const EmptyState(message: '該当する生徒がいません', icon: Icons.people_outline);

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView.separated(
        itemCount: _students.length + 1,
        separatorBuilder: (_, __) => const Divider(height: 1),
        itemBuilder: (context, i) {
          if (i == _students.length) {
            return _PaginationBar(page: _page, total: _total, perPage: 20,
              onPrev: _page > 1 ? () { setState(() => _page--); _load(); } : null,
              onNext: _page * 20 < _total ? () { setState(() => _page++); _load(); } : null,
            );
          }
          final s = _students[i];
          final status = s['status'] as String? ?? '';
          return ListTile(
            leading: CircleAvatar(
              backgroundColor: const Color(0xFFDBEAFE),
              child: Text(
                (s['last_name'] as String? ?? '?').substring(0, 1),
                style: const TextStyle(color: Color(0xFF1D4ED8), fontWeight: FontWeight.bold),
              ),
            ),
            title: Text('${s['last_name']} ${s['first_name']}',
                style: const TextStyle(fontWeight: FontWeight.w600)),
            subtitle: Text('${s['student_id']} · ${s['grade']} · ${s['campus'] ?? '-'}',
                style: const TextStyle(fontSize: 12)),
            trailing: StatusBadge.fromTone(status, _statusTone[status] ?? 'neutral'),
            onTap: () => context.go('/students/${s['id']}'),
          );
        },
      ),
    );
  }
}

class _PaginationBar extends StatelessWidget {
  final int page;
  final int total;
  final int perPage;
  final VoidCallback? onPrev;
  final VoidCallback? onNext;
  const _PaginationBar({required this.page, required this.total, required this.perPage, this.onPrev, this.onNext});

  @override
  Widget build(BuildContext context) {
    final lastPage = (total / perPage).ceil();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          IconButton(icon: const Icon(Icons.chevron_left), onPressed: onPrev),
          Text('$page / $lastPage  (全$total件)', style: const TextStyle(fontSize: 13)),
          IconButton(icon: const Icon(Icons.chevron_right), onPressed: onNext),
        ],
      ),
    );
  }
}
