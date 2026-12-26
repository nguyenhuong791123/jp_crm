import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';

class BillingListScreen extends StatefulWidget {
  const BillingListScreen({super.key});

  @override
  State<BillingListScreen> createState() => _BillingListScreenState();
}

class _BillingListScreenState extends State<BillingListScreen> {
  final _searchController = TextEditingController();
  List<dynamic> _billings = [];
  bool _isLoading = true;
  String? _error;
  String _statusFilter = '';
  bool _unpaidOnly = false;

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
      if (_unpaidOnly) 'unpaid_only': '1',
    };
    try {
      final result = await ApiClient.get('/billings', params);
      if (result['status'] == 'success') {
        final data = result['data'];
        setState(() {
          _billings = (data is List ? data : (data?['data'] as List?) ?? []) as List;
          _isLoading = false;
        });
      } else {
        setState(() { _error = '請求一覧を取得できませんでした。再試行する'; _isLoading = false; });
      }
    } catch (_) {
      setState(() { _error = '請求一覧を取得できませんでした。再試行する'; _isLoading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(icon: const Icon(Icons.arrow_back_ios), onPressed: () => context.go('/home')),
        title: const Text('請求一覧'),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: TextField(
              controller: _searchController,
              decoration: const InputDecoration(
                hintText: '生徒氏名・請求番号で検索',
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
                  _ChipBtn(label: 'すべて', isSelected: _statusFilter.isEmpty && !_unpaidOnly,
                      onTap: () { setState(() { _statusFilter = ''; _unpaidOnly = false; }); _fetch(); }),
                  const SizedBox(width: 6),
                  _ChipBtn(label: '未納のみ', isSelected: _unpaidOnly, isDanger: true,
                      onTap: () { setState(() { _unpaidOnly = !_unpaidOnly; _statusFilter = ''; }); _fetch(); }),
                  const SizedBox(width: 6),
                  _ChipBtn(label: '期日超過', isSelected: _statusFilter == 'overdue', isDanger: true,
                      onTap: () { setState(() { _statusFilter = 'overdue'; _unpaidOnly = false; }); _fetch(); }),
                  const SizedBox(width: 6),
                  _ChipBtn(label: '発行済', isSelected: _statusFilter == 'issued',
                      onTap: () { setState(() { _statusFilter = 'issued'; _unpaidOnly = false; }); _fetch(); }),
                ],
              ),
            ),
          ),
          const SizedBox(height: 8),
          if (_isLoading)
            const Expanded(child: SkeletonList(count: 5))
          else if (_error != null)
            Expanded(child: ErrorState(message: _error!, onRetry: _fetch))
          else if (_billings.isEmpty)
            const Expanded(child: EmptyState(message: '条件に一致する請求がありません', icon: Icons.receipt_long_outlined))
          else
            Expanded(
              child: RefreshIndicator(
                onRefresh: _fetch,
                child: ListView.builder(
                  padding: const EdgeInsets.only(bottom: 32),
                  itemCount: _billings.length,
                  itemBuilder: (context, i) {
                    final billing = _billings[i] as Map<String, dynamic>;
                    return _BillingCard(billing: billing);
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

class _ChipBtn extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;
  final bool isDanger;
  const _ChipBtn({required this.label, required this.isSelected, required this.onTap, this.isDanger = false});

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
        child: Text(label, style: TextStyle(
          fontSize: 12,
          fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
          color: isSelected ? activeColor : theme.colorScheme.onSurface,
        )),
      ),
    );
  }
}

class _BillingCard extends StatelessWidget {
  final Map<String, dynamic> billing;
  const _BillingCard({required this.billing});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final status = billing['status'] as String? ?? '';
    final isOverdue = status == 'overdue';

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    billing['invoice_no'] as String? ?? '',
                    style: TextStyle(fontSize: 11, fontFamily: 'monospace', color: theme.colorScheme.outline),
                  ),
                ),
                StatusBadge(label: statusLabel(status), tone: statusTone(status)),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              '${billing['student_name'] ?? ''} / ${billing['guardian_name'] ?? ''}',
              style: theme.textTheme.titleSmall,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 4),
            Row(
              children: [
                Text(
                  Fmt.money(billing['total_amount']),
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: isOverdue ? (appColors?.danger ?? Colors.red) : theme.colorScheme.onSurface,
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  '期日: ${Fmt.date(billing['due_date'])}',
                  style: theme.textTheme.bodySmall?.copyWith(
                    color: isOverdue ? (appColors?.danger ?? Colors.red) : null,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}