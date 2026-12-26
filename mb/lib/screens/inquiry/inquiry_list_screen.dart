import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';

class InquiryListScreen extends StatefulWidget {
  const InquiryListScreen({super.key});

  @override
  State<InquiryListScreen> createState() => _InquiryListScreenState();
}

class _InquiryListScreenState extends State<InquiryListScreen> {
  final _searchController = TextEditingController();
  List<dynamic> _inquiries = [];
  bool _isLoading = true;
  String? _error;
  String _statusFilter = '';
  String _priorityFilter = '';

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() { _isLoading = true; _error = null; });
    final params = <String, dynamic>{
      'per_page': 30,
      if (_searchController.text.isNotEmpty) 'search': _searchController.text,
      if (_statusFilter.isNotEmpty) 'status': _statusFilter,
      if (_priorityFilter.isNotEmpty) 'priority': _priorityFilter,
    };
    try {
      final result = await ApiClient.get('/inquiries', params);
      if (result['status'] == 'success') {
        final data = result['data'];
        setState(() {
          _inquiries = (data is List ? data : (data?['data'] as List?) ?? []) as List;
          _isLoading = false;
        });
      } else {
        setState(() { _error = '問い合わせ一覧を取得できませんでした。再試行する'; _isLoading = false; });
      }
    } catch (_) {
      setState(() { _error = '問い合わせ一覧を取得できませんでした。再試行する'; _isLoading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(title: const Text('問い合わせ管理')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.go('/inquiries/new'),
        icon: const Icon(Icons.add),
        label: const Text('問い合わせを登録する'),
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
                hintText: '保護者名・生徒名・対応IDで検索',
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
                  _ChipFilter(label: 'すべて', isSelected: _statusFilter.isEmpty,
                      onTap: () { setState(() => _statusFilter = ''); _fetch(); }),
                  const SizedBox(width: 6),
                  _ChipFilter(label: '未対応', isSelected: _statusFilter == 'open',
                      onTap: () { setState(() => _statusFilter = 'open'); _fetch(); }, isDanger: true),
                  const SizedBox(width: 6),
                  _ChipFilter(label: '対応中', isSelected: _statusFilter == 'in_progress',
                      onTap: () { setState(() => _statusFilter = 'in_progress'); _fetch(); }),
                  const SizedBox(width: 6),
                  _ChipFilter(label: '緊急', isSelected: _priorityFilter == '緊急（即対応）',
                      onTap: () {
                        setState(() => _priorityFilter = _priorityFilter == '緊急（即対応）' ? '' : '緊急（即対応）');
                        _fetch();
                      }, isDanger: true),
                ],
              ),
            ),
          ),
          const SizedBox(height: 8),
          if (_isLoading)
            const Expanded(child: SkeletonList(count: 5))
          else if (_error != null)
            Expanded(child: ErrorState(message: _error!, onRetry: _fetch))
          else if (_inquiries.isEmpty)
            const Expanded(
              child: EmptyState(
                message: '未対応の問い合わせはありません',
                icon: Icons.check_circle_outline,
              ),
            )
          else
            Expanded(
              child: RefreshIndicator(
                onRefresh: _fetch,
                child: ListView.builder(
                  padding: const EdgeInsets.only(bottom: 80),
                  itemCount: _inquiries.length,
                  itemBuilder: (context, i) {
                    final inq = _inquiries[i] as Map<String, dynamic>;
                    return _InquiryCard(
                      inquiry: inq,
                      onTap: () => context.go('/inquiries/${inq['id']}'),
                    );
                  },
                ),
              ),
            ),
        ],
      ),
    );
  }

  @override
  void dispose() { _searchController.dispose(); super.dispose(); }
}

class _ChipFilter extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;
  final bool isDanger;
  const _ChipFilter({required this.label, required this.isSelected, required this.onTap, this.isDanger = false});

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
          border: Border.all(color: isSelected ? activeColor : theme.colorScheme.outline),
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

class _InquiryCard extends StatelessWidget {
  final Map<String, dynamic> inquiry;
  final VoidCallback onTap;
  const _InquiryCard({required this.inquiry, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final status = inquiry['status'] as String? ?? '';
    final priority = inquiry['priority'] as String? ?? '';
    final isUrgent = priority == '緊急（即対応）';
    final guardianName = inquiry['guardian_name'] as String? ?? '';
    final studentName = inquiry['student_name'] as String? ?? '';
    final inquiryId = inquiry['inquiry_id'] as String? ?? '';
    final type = inquiry['inquiry_type'] as String? ?? '';

    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(
                      inquiryId,
                      style: TextStyle(
                        fontSize: 11,
                        color: appColors?.textSecondary ?? Colors.grey,
                        fontFamily: 'monospace',
                      ),
                    ),
                  ),
                  if (isUrgent)
                    StatusBadge(label: '緊急', tone: 'danger'),
                  const SizedBox(width: 6),
                  StatusBadge(label: statusLabel(status), tone: statusTone(status)),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                '$guardianName / $studentName',
                style: theme.textTheme.titleSmall,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 2),
              Row(
                children: [
                  Text(type, style: theme.textTheme.bodySmall),
                  const SizedBox(width: 8),
                  Text(
                    Fmt.date(inquiry['inquiry_datetime']),
                    style: theme.textTheme.labelSmall,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}