import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/theme.dart';
import '../../core/formatters.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/info_row.dart';

class StudentDetailScreen extends StatefulWidget {
  final String id;
  const StudentDetailScreen({super.key, required this.id});

  @override
  State<StudentDetailScreen> createState() => _StudentDetailScreenState();
}

class _StudentDetailScreenState extends State<StudentDetailScreen> {
  Map<String, dynamic>? _student;
  bool _isLoading = true;
  String? _error;
  bool _basicExpanded = true;
  bool _guardianExpanded = false;
  bool _enrollmentExpanded = false;
  bool _noteExpanded = false;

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
    try {
      final result = await ApiClient.get('/students/${widget.id}');
      if (result['status'] == 'success') {
        setState(() {
          _student = result['data'] as Map<String, dynamic>?;
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = '生徒情報を取得できませんでした。再試行する';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '生徒情報を取得できませんでした。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final name = _student != null
        ? '${_student!['last_name'] ?? ''} ${_student!['first_name'] ?? ''}'.trim()
        : '';

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios),
          onPressed: () => context.pop(),
        ),
        title: Text(name.isNotEmpty ? name : '生徒詳細'),
        actions: [
          IconButton(
            icon: const Icon(Icons.edit_outlined),
            onPressed: _student != null
                ? () => _showEditNotImplemented()
                : null,
          ),
        ],
      ),
      body: _isLoading
          ? const SkeletonList(count: 4, itemHeight: 100)
          : _error != null
              ? ErrorState(message: _error!, onRetry: _fetch)
              : _buildContent(theme),
      bottomNavigationBar: _student != null ? _buildBottomBar() : null,
    );
  }

  Widget _buildContent(ThemeData theme) {
    final student = _student!;
    final name = '${student['last_name'] ?? ''} ${student['first_name'] ?? ''}'.trim();
    final status = student['status'] as String? ?? '';

    return ListView(
      padding: const EdgeInsets.only(bottom: 100),
      children: [
        // ヘッダー
        Container(
          padding: const EdgeInsets.all(16),
          color: theme.colorScheme.surface,
          child: Row(
            children: [
              Container(
                width: 56,
                height: 56,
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
                      fontSize: 22,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(name, style: theme.textTheme.titleMedium),
                    Text(
                      '${student['first_name_kana'] ?? ''} ${student['last_name_kana'] ?? ''}'.trim(),
                      style: theme.textTheme.bodySmall,
                    ),
                    const SizedBox(height: 4),
                    StatusBadge(
                      label: statusLabel(status),
                      tone: statusTone(status),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const Divider(height: 1),

        // サマリーカード
        Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              _SummaryChip(
                label: '入塾日',
                value: Fmt.date(student['enrolled_date']),
              ),
              const SizedBox(width: 8),
              _SummaryChip(
                label: '担当',
                value: student['staff'] as String? ?? '-',
              ),
            ],
          ),
        ),

        // 基本情報
        _ExpandableSection(
          title: '基本情報',
          isExpanded: _basicExpanded,
          onToggle: () => setState(() => _basicExpanded = !_basicExpanded),
          children: [
            InfoRow(label: '生徒ID', value: student['student_id'] as String?),
            InfoRow(label: '氏名', value: name),
            InfoRow(label: '学年', value: student['grade'] as String?),
            InfoRow(label: '校舎', value: student['campus'] as String?),
            InfoRow(label: 'ブランド', value: student['brand'] as String?),
            InfoRow(label: '英語レベル', value: student['english_level'] as String?),
            InfoRow(label: '入塾日', value: Fmt.date(student['enrolled_date'])),
            InfoRow(label: '担当スタッフ', value: student['staff'] as String?),
          ],
        ),

        // 保護者情報
        _ExpandableSection(
          title: '保護者情報',
          isExpanded: _guardianExpanded,
          onToggle: () => setState(() => _guardianExpanded = !_guardianExpanded),
          children: [
            InfoRow(label: '保護者氏名', value: student['guardian1_name'] as String?),
            InfoRow(label: '電話番号', value: student['guardian1_phone'] as String?),
            InfoRow(label: '支払方法', value: student['payment_method'] as String?),
            if (student['guardian2_name'] != null) ...[
              const Divider(),
              InfoRow(label: '保護者②氏名', value: student['guardian2_name'] as String?),
              InfoRow(label: '電話番号②', value: student['guardian2_phone'] as String?),
            ],
          ],
        ),

        // 受講情報
        _ExpandableSection(
          title: '受講情報',
          isExpanded: _enrollmentExpanded,
          onToggle: () => setState(() => _enrollmentExpanded = !_enrollmentExpanded),
          children: [
            InfoRow(label: 'コース', value: student['course'] as String?),
            InfoRow(label: '受講曜日', value: student['lesson_schedule'] as String?),
            InfoRow(label: '担当講師', value: student['teacher'] as String?),
            InfoRow(label: '月謝（税込）', value: Fmt.money(student['monthly_fee'])),
          ],
        ),

        // 特記事項
        if (student['special_note_detail'] != null ||
            student['internal_memo'] != null)
          _ExpandableSection(
            title: '特記事項',
            isExpanded: _noteExpanded,
            onToggle: () => setState(() => _noteExpanded = !_noteExpanded),
            children: [
              if (student['special_note_detail'] != null)
                InfoRow(label: '特記事項', value: student['special_note_detail'] as String?),
              if (student['internal_memo'] != null)
                InfoRow(label: '内部メモ', value: student['internal_memo'] as String?),
            ],
          ),

        // 最近の出欠（デモ用）
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          child: Text('最近の出欠（直近5件）', style: Theme.of(context).textTheme.titleSmall),
        ),
        _RecentAttendanceWidget(studentId: widget.id),
      ],
    );
  }

  Widget _buildBottomBar() {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        child: ElevatedButton.icon(
          onPressed: () => context.go('/attendances/new?studentId=${widget.id}'),
          icon: const Icon(Icons.check_circle_outline),
          label: const Text('出欠を入力する'),
        ),
      ),
    );
  }

  void _showEditNotImplemented() {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('編集はWeb画面からご利用ください')),
    );
  }
}

class _SummaryChip extends StatelessWidget {
  final String label;
  final String value;
  const _SummaryChip({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: theme.colorScheme.surface,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: theme.colorScheme.outline),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: theme.textTheme.labelSmall),
            Text(value, style: theme.textTheme.bodySmall?.copyWith(fontWeight: FontWeight.w600)),
          ],
        ),
      ),
    );
  }
}

class _ExpandableSection extends StatelessWidget {
  final String title;
  final bool isExpanded;
  final VoidCallback onToggle;
  final List<Widget> children;

  const _ExpandableSection({
    required this.title,
    required this.isExpanded,
    required this.onToggle,
    required this.children,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Card(
      child: Column(
        children: [
          InkWell(
            onTap: onToggle,
            borderRadius: BorderRadius.circular(14),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              child: Row(
                children: [
                  Text(title, style: theme.textTheme.titleSmall),
                  const Spacer(),
                  Icon(
                    isExpanded ? Icons.keyboard_arrow_up : Icons.keyboard_arrow_down,
                    size: 20,
                    color: theme.colorScheme.outline,
                  ),
                ],
              ),
            ),
          ),
          if (isExpanded) ...[
            const Divider(height: 1),
            Padding(
              padding: const EdgeInsets.all(16),
              child: Column(children: children),
            ),
          ],
        ],
      ),
    );
  }
}

class _RecentAttendanceWidget extends StatefulWidget {
  final String studentId;
  const _RecentAttendanceWidget({required this.studentId});

  @override
  State<_RecentAttendanceWidget> createState() => _RecentAttendanceWidgetState();
}

class _RecentAttendanceWidgetState extends State<_RecentAttendanceWidget> {
  List<dynamic> _records = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    try {
      final result = await ApiClient.get('/attendances', {
        'student_id': widget.studentId,
        'per_page': '5',
      });
      if (result['status'] == 'success') {
        final data = result['data'];
        setState(() {
          _records = (data is List ? data : (data?['data'] as List?) ?? []) as List;
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    } catch (_) {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    if (_isLoading) return const SkeletonCard(height: 120);
    if (_records.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        child: Text('出欠記録がありません', style: theme.textTheme.bodySmall),
      );
    }
    return Card(
      child: ListView.separated(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: _records.length,
        separatorBuilder: (_, __) => const Divider(height: 1),
        itemBuilder: (context, index) {
          final record = _records[index] as Map<String, dynamic>;
          final status = record['status'] as String? ?? '';
          return ListTile(
            dense: true,
            title: Text(
              record['lesson_name'] as String? ?? '',
              style: theme.textTheme.bodySmall,
            ),
            subtitle: Text(
              Fmt.date(record['lesson_date']),
              style: theme.textTheme.labelSmall,
            ),
            trailing: StatusBadge(
              label: statusLabel(status),
              tone: statusTone(status),
            ),
          );
        },
      ),
    );
  }
}