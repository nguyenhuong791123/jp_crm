import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/formatters.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';

class AttendanceListScreen extends StatefulWidget {
  const AttendanceListScreen({super.key});

  @override
  State<AttendanceListScreen> createState() => _AttendanceListScreenState();
}

class _AttendanceListScreenState extends State<AttendanceListScreen> {
  final _searchController = TextEditingController();
  List<dynamic> _records = [];
  bool _isLoading = true;
  String? _error;
  String _statusFilter = '';
  bool _alertOnly = false;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    final params = <String, dynamic>{
      'per_page': 30,
      'lesson_from': DateTime.now().toIso8601String().substring(0, 10),
      'lesson_to': DateTime.now().toIso8601String().substring(0, 10),
      if (_searchController.text.isNotEmpty) 'search': _searchController.text,
      if (_statusFilter.isNotEmpty) 'status': _statusFilter,
      if (_alertOnly) 'alert_only': '1',
    };
    try {
      final result = await ApiClient.get('/attendances', params);
      if (result['status'] == 'success') {
        final data = result['data'];
        setState(() {
          _records = (data is List ? data : (data?['data'] as List?) ?? []) as List;
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = '出欠一覧を取得できませんでした。再試行する';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '出欠一覧を取得できませんでした。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(
        title: Text('出欠管理（${Fmt.date(DateTime.now().toIso8601String())}）'),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.go('/attendances/new'),
        icon: const Icon(Icons.add),
        label: const Text('出欠を記録する'),
        backgroundColor: theme.colorScheme.primary,
        foregroundColor: Colors.white,
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: TextField(
              controller: _searchController,
              decoration: const InputDecoration(
                hintText: '生徒氏名・レッスン名で検索',
                prefixIcon: Icon(Icons.search),
              ),
              onChanged: (_) => _fetch(),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _ChipFilter(
                    label: 'すべて',
                    isSelected: _statusFilter.isEmpty,
                    onTap: () {
                      setState(() => _statusFilter = '');
                      _fetch();
                    },
                  ),
                  const SizedBox(width: 6),
                  _ChipFilter(
                    label: '未記録',
                    isSelected: _statusFilter == 'pending',
                    onTap: () {
                      setState(() => _statusFilter = 'pending');
                      _fetch();
                    },
                  ),
                  const SizedBox(width: 6),
                  _ChipFilter(
                    label: '出席',
                    isSelected: _statusFilter == 'attended',
                    onTap: () {
                      setState(() => _statusFilter = 'attended');
                      _fetch();
                    },
                  ),
                  const SizedBox(width: 6),
                  _ChipFilter(
                    label: '欠席',
                    isSelected: _statusFilter == 'absent',
                    onTap: () {
                      setState(() => _statusFilter = 'absent');
                      _fetch();
                    },
                  ),
                  const SizedBox(width: 6),
                  _ChipFilter(
                    label: '連続欠席アラート',
                    isSelected: _alertOnly,
                    onTap: () {
                      setState(() => _alertOnly = !_alertOnly);
                      _fetch();
                    },
                    isDanger: true,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 8),
          if (_isLoading)
            const Expanded(child: SkeletonList(count: 5))
          else if (_error != null)
            Expanded(
              child: ErrorState(
                message: _error!,
                onRetry: _fetch,
              ),
            )
          else if (_records.isEmpty)
            const Expanded(
              child: EmptyState(
                message: '本日の出欠記録はすべて完了しています',
                icon: Icons.check_circle_outline,
              ),
            )
          else
            Expanded(
              child: RefreshIndicator(
                onRefresh: _fetch,
                child: ListView.builder(
                  padding: const EdgeInsets.only(bottom: 80),
                  itemCount: _records.length,
                  itemBuilder: (context, index) {
                    final record = _records[index] as Map<String, dynamic>;
                    return _AttendanceCard(record: record);
                  },
                ),
              ),
            ),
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

class _ChipFilter extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;
  final bool isDanger;

  const _ChipFilter({
    required this.label,
    required this.isSelected,
    required this.onTap,
    this.isDanger = false,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final activeColor = isDanger ? (appColors?.danger ?? Colors.red) : theme.colorScheme.primary;

    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? activeColor.withOpacity(0.12) : theme.colorScheme.surface,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected ? activeColor : theme.colorScheme.outline,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
            color: isSelected ? activeColor : theme.colorScheme.onSurface,
          ),
        ),
      ),
    );
  }
}

class _AttendanceCard extends StatelessWidget {
  final Map<String, dynamic> record;
  const _AttendanceCard({required this.record});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final studentName = record['student_name'] as String? ?? '';
    final lessonName = record['lesson_name'] as String? ?? '';
    final status = record['status'] as String? ?? '';
    final alertFlag = record['alert_flag'] as bool? ?? false;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                color: theme.colorScheme.primary.withOpacity(0.1),
                shape: BoxShape.circle,
              ),
              child: Center(
                child: Text(
                  studentName.isNotEmpty ? studentName.substring(0, 1) : '？',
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
                        child: Text(studentName, style: theme.textTheme.titleSmall),
                      ),
                      if (alertFlag)
                        StatusBadge(label: '連続欠席', tone: 'danger'),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    lessonName,
                    style: theme.textTheme.bodySmall,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            StatusBadge(
              label: status.isEmpty ? '未記録' : statusLabel(status),
              tone: status.isEmpty ? 'neutral' : statusTone(status),
            ),
          ],
        ),
      ),
    );
  }
}