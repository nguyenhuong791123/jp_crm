import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../lib/core/api_client.dart';
import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';

class StudentListScreen extends StatefulWidget {
  const StudentListScreen({super.key});

  @override
  State<StudentListScreen> createState() => _StudentListScreenState();
}

class _StudentListScreenState extends State<StudentListScreen> {
  final _searchController = TextEditingController();
  List<dynamic> _students = [];
  bool _isLoading = true;
  String? _error;
  String _statusFilter = '';
  String _campusFilter = '';
  int _page = 1;
  int _total = 0;
  static const _perPage = 20;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch({bool reset = false}) async {
    if (reset) {
      _page = 1;
      _students = [];
    }
    setState(() {
      _isLoading = true;
      _error = null;
    });

    final params = <String, dynamic>{
      'per_page': _perPage,
      'page': _page,
      if (_searchController.text.isNotEmpty) 'search': _searchController.text,
      if (_statusFilter.isNotEmpty) 'status': _statusFilter,
      if (_campusFilter.isNotEmpty) 'campus': _campusFilter,
    };

    try {
      final result = await ApiClient.get('/students', params);
      if (result['status'] == 'success') {
        final data = result['data'];
        final items = (data is List ? data : (data?['data'] as List?) ?? []) as List;
        setState(() {
          if (reset || _page == 1) {
            _students = items;
          } else {
            _students.addAll(items);
          }
          _total = (result['meta']?['total'] ?? items.length) as int;
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = '生徒一覧を取得できませんでした。再試行する';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '生徒一覧を取得できませんでした。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(
        title: const Text('生徒管理'),
        actions: [
          IconButton(
            icon: const Icon(Icons.notifications_outlined),
            onPressed: () => context.go('/notifications'),
          ),
        ],
      ),
      body: Column(
        children: [
          // 検索・絞り込み
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: TextField(
              controller: _searchController,
              decoration: const InputDecoration(
                hintText: '生徒氏名・生徒IDで検索',
                prefixIcon: Icon(Icons.search),
              ),
              onChanged: (_) => _fetch(reset: true),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
            child: Row(
              children: [
                Expanded(
                  child: _FilterChip(
                    label: _statusFilter.isEmpty ? '在籍状況' : statusLabel(_statusFilter),
                    onTap: () => _showStatusFilter(),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: _FilterChip(
                    label: _campusFilter.isEmpty ? '校舎' : _campusFilter,
                    onTap: () => _showCampusFilter(),
                  ),
                ),
              ],
            ),
          ),
          if (_isLoading && _students.isEmpty)
            const Expanded(child: SkeletonList(count: 5))
          else if (_error != null && _students.isEmpty)
            Expanded(
              child: ErrorState(
                message: _error!,
                onRetry: () => _fetch(reset: true),
              ),
            )
          else if (_students.isEmpty)
            const Expanded(
              child: EmptyState(
                message: '条件に一致する生徒が見つかりませんでした',
                icon: Icons.people_outline,
              ),
            )
          else
            Expanded(
              child: RefreshIndicator(
                onRefresh: () => _fetch(reset: true),
                child: ListView.builder(
                  padding: const EdgeInsets.only(bottom: 80),
                  itemCount: _students.length,
                  itemBuilder: (context, index) {
                    final student = _students[index] as Map<String, dynamic>;
                    return _StudentCard(
                      student: student,
                      onTap: () => context.go(
                        '/students/${student['id']}',
                      ),
                    );
                  },
                ),
              ),
            ),
        ],
      ),
    );
  }

  void _showStatusFilter() async {
    final options = ['', '体験申込', '体験済', '入塾手続き中', '受講中', '休会', '卒業', '退会'];
    final apiValues = ['', 'trial', 'trial_done', 'applying', 'active', 'suspended', 'graduated', 'withdrawn'];
    final selected = await _showPickerSheet(
      context,
      title: '在籍状況で絞り込み',
      options: options,
      current: apiValues.indexOf(_statusFilter) >= 0
          ? options[apiValues.indexOf(_statusFilter)]
          : '',
    );
    if (selected != null) {
      final idx = options.indexOf(selected);
      setState(() => _statusFilter = idx >= 0 ? apiValues[idx] : '');
      _fetch(reset: true);
    }
  }

  void _showCampusFilter() async {
    final options = ['すべて', '渋谷校', '自由が丘校', '吉祥寺校', '横浜校', '二子玉川校'];
    final selected = await _showPickerSheet(
      context,
      title: '校舎で絞り込み',
      options: options,
      current: _campusFilter.isEmpty ? 'すべて' : _campusFilter,
    );
    if (selected != null) {
      setState(() => _campusFilter = selected == 'すべて' ? '' : selected);
      _fetch(reset: true);
    }
  }

  Future<String?> _showPickerSheet(
    BuildContext context, {
    required String title,
    required List<String> options,
    required String current,
  }) {
    return showModalBottomSheet<String>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (context) => Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: Text(title, style: Theme.of(context).textTheme.titleMedium),
          ),
          const Divider(height: 1),
          Flexible(
            child: ListView.builder(
              shrinkWrap: true,
              itemCount: options.length,
              itemBuilder: (context, index) {
                final opt = options[index];
                return ListTile(
                  title: Text(opt.isEmpty ? 'すべて' : opt),
                  trailing: opt == current
                      ? Icon(Icons.check, color: Theme.of(context).colorScheme.primary)
                      : null,
                  onTap: () => Navigator.pop(context, opt),
                );
              },
            ),
          ),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }
}

class _FilterChip extends StatelessWidget {
  final String label;
  final VoidCallback onTap;

  const _FilterChip({required this.label, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: theme.colorScheme.surface,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: theme.colorScheme.outline),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Expanded(
              child: Text(
                label,
                style: theme.textTheme.bodySmall,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            Icon(Icons.keyboard_arrow_down, size: 16, color: theme.colorScheme.outline),
          ],
        ),
      ),
    );
  }
}

class _StudentCard extends StatelessWidget {
  final Map<String, dynamic> student;
  final VoidCallback onTap;

  const _StudentCard({required this.student, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final name = '${student['last_name'] ?? ''} ${student['first_name'] ?? ''}'.trim();
    final studentId = student['student_id']?.toString() ?? '';
    final status = student['status'] as String? ?? '';
    final campus = student['campus'] as String? ?? '';
    final grade = student['grade'] as String? ?? '';
    final brand = student['brand'] as String? ?? '';

    return Semantics(
      label: '$name、${statusLabel(status)}、$campus、$grade、入塾日${student['enrolled_date'] ?? ''}',
      child: Card(
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              children: [
                // アバター
                Container(
                  width: 44,
                  height: 44,
                  decoration: BoxDecoration(
                    color: theme.colorScheme.primary.withOpacity(0.12),
                    shape: BoxShape.circle,
                  ),
                  child: Center(
                    child: Text(
                      name.isNotEmpty ? name.substring(0, 1) : '？',
                      style: TextStyle(
                        color: theme.colorScheme.primary,
                        fontWeight: FontWeight.w700,
                        fontSize: 18,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              name,
                              style: theme.textTheme.titleSmall,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          StatusBadge(
                            label: statusLabel(status),
                            tone: statusTone(status),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        '$studentId ｜ $grade ｜ $campus',
                        style: theme.textTheme.bodySmall,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      if (brand.isNotEmpty)
                        Text(
                          brand,
                          style: theme.textTheme.labelSmall,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                    ],
                  ),
                ),
                const SizedBox(width: 4),
                Icon(Icons.chevron_right, size: 18, color: theme.colorScheme.outline),
              ],
            ),
          ),
        ),
      ),
    );
  }
}