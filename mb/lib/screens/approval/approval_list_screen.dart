import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/auth_provider.dart';
import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';

class ApprovalListScreen extends StatefulWidget {
  const ApprovalListScreen({super.key});

  @override
  State<ApprovalListScreen> createState() => _ApprovalListScreenState();
}

class _ApprovalListScreenState extends State<ApprovalListScreen> {
  List<dynamic> _enrollments = [];
  List<dynamic> _reenrolls = [];
  bool _isLoading = true;
  String? _error;
  String _typeFilter = '';

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() { _isLoading = true; _error = null; });
    try {
      final eResult = await ApiClient.get('/enrollments', {'status': 'applying', 'per_page': 20});
      final rResult = await ApiClient.get('/reenrolls', {'status': 'applying', 'per_page': 20});

      final eData = eResult['data'];
      final rData = rResult['data'];
      setState(() {
        _enrollments = eData is List ? eData : ((eData?['data'] as List?) ?? []);
        _reenrolls = rData is List ? rData : ((rData?['data'] as List?) ?? []);
        _isLoading = false;
      });
    } catch (_) {
      setState(() { _error = '承認一覧を取得できませんでした。再試行する'; _isLoading = false; });
    }
  }

  List<dynamic> get _filtered {
    if (_typeFilter == 'enrollment') return _enrollments;
    if (_typeFilter == 'reenroll') return _reenrolls;
    return [..._enrollments.map((e) => {'...': e, '_type': 'enrollment'}),
             ..._reenrolls.map((r) => {'...': r, '_type': 'reenroll'})];
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final canApprove = context.watch<AuthProvider>().user?.canApprove ?? false;

    return Scaffold(
      appBar: AppBar(
        leading: IconButton(icon: const Icon(Icons.arrow_back_ios), onPressed: () => context.go('/home')),
        title: const Text('承認一覧'),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _ChipFilter(label: 'すべて', isSelected: _typeFilter.isEmpty,
                      onTap: () { setState(() => _typeFilter = ''); }),
                  const SizedBox(width: 6),
                  _ChipFilter(label: '受講契約', isSelected: _typeFilter == 'enrollment',
                      onTap: () { setState(() => _typeFilter = 'enrollment'); }),
                  const SizedBox(width: 6),
                  _ChipFilter(label: '再入塾申請', isSelected: _typeFilter == 'reenroll',
                      onTap: () { setState(() => _typeFilter = 'reenroll'); }),
                ],
              ),
            ),
          ),
          const SizedBox(height: 8),
          if (_isLoading)
            const Expanded(child: SkeletonList(count: 4))
          else if (_error != null)
            Expanded(child: ErrorState(message: _error!, onRetry: _fetch))
          else if (_enrollments.isEmpty && _reenrolls.isEmpty)
            const Expanded(
              child: EmptyState(
                message: '承認待ちの申請はありません',
                icon: Icons.check_circle_outline,
              ),
            )
          else
            Expanded(
              child: RefreshIndicator(
                onRefresh: _fetch,
                child: ListView(
                  padding: const EdgeInsets.only(bottom: 32),
                  children: [
                    if (_typeFilter != 'reenroll' && _enrollments.isNotEmpty) ...[
                      _ListSectionHeader(title: '受講契約 承認待ち (${_enrollments.length}件)'),
                      ..._enrollments.map((e) => _ApprovalCard(
                        item: e as Map<String, dynamic>,
                        type: 'enrollment',
                        canApprove: canApprove,
                        onApprove: () => _approveEnrollment(e),
                        onReject: () {},
                      )),
                    ],
                    if (_typeFilter != 'enrollment' && _reenrolls.isNotEmpty) ...[
                      _ListSectionHeader(title: '再入塾申請 承認待ち (${_reenrolls.length}件)'),
                      ..._reenrolls.map((r) => _ApprovalCard(
                        item: r as Map<String, dynamic>,
                        type: 'reenroll',
                        canApprove: canApprove,
                        onApprove: () => _approveReenroll(r),
                        onReject: () {},
                      )),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _approveEnrollment(Map<String, dynamic> item) async {
    final confirmed = await _showApproveDialog(
      context,
      title: '受講契約を承認する',
      id: item['contract_no'] as String? ?? '',
      version: item['state_version'] as int? ?? 1,
    );
    if (!confirmed) return;

    try {
      final result = await ApiClient.post('/enrollments/${item['id']}/status', {
        'status': 'active',
        'state_version': item['state_version'] ?? 1,
      });
      if (result['status'] == 'success') {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('承認しました。ステータスを更新しました')),
          );
          _fetch();
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(result['message'] as String? ?? '承認できませんでした')),
          );
          if (result['message']?.toString().contains('409') == true) _fetch();
        }
      }
    } catch (_) {}
  }

  Future<void> _approveReenroll(Map<String, dynamic> item) async {
    final confirmed = await _showApproveDialog(
      context,
      title: '再入塾申請を承認する',
      id: item['app_no'] as String? ?? '',
      version: item['state_version'] as int? ?? 1,
    );
    if (!confirmed) return;

    try {
      final result = await ApiClient.post('/reenrolls/${item['id']}/status', {
        'status': 'campus_approved',
        'state_version': item['state_version'] ?? 1,
      });
      if (result['status'] == 'success') {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('承認しました')),
          );
          _fetch();
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(result['message'] as String? ?? '承認できませんでした')),
          );
        }
      }
    } catch (_) {}
  }

  Future<bool> _showApproveDialog(
    BuildContext context, {
    required String title,
    required String id,
    required int version,
  }) async {
    final result = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(title),
        content: Text('対象: $id\nバージョン: $version\n\n内容を確認して承認してください。'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('キャンセル')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('承認する'),
          ),
        ],
      ),
    );
    return result ?? false;
  }
}

class _ListSectionHeader extends StatelessWidget {
  final String title;
  const _ListSectionHeader({required this.title});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      child: Text(title, style: Theme.of(context).textTheme.labelMedium),
    );
  }
}

class _ChipFilter extends StatelessWidget {
  final String label;
  final bool isSelected;
  final VoidCallback onTap;
  const _ChipFilter({required this.label, required this.isSelected, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? theme.colorScheme.primary.withOpacity(0.12) : theme.colorScheme.surface,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: isSelected ? theme.colorScheme.primary : theme.colorScheme.outline),
        ),
        child: Text(label, style: TextStyle(
          fontSize: 12,
          fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
          color: isSelected ? theme.colorScheme.primary : theme.colorScheme.onSurface,
        )),
      ),
    );
  }
}

class _ApprovalCard extends StatelessWidget {
  final Map<String, dynamic> item;
  final String type;
  final bool canApprove;
  final VoidCallback onApprove;
  final VoidCallback onReject;
  const _ApprovalCard({
    required this.item,
    required this.type,
    required this.canApprove,
    required this.onApprove,
    required this.onReject,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final id = type == 'enrollment'
        ? item['contract_no'] as String? ?? ''
        : item['app_no'] as String? ?? '';
    final name = type == 'enrollment'
        ? '${item['student_last_name'] ?? ''} ${item['student_first_name'] ?? ''}'.trim()
        : item['student_name'] as String? ?? '';
    final amount = type == 'enrollment'
        ? Fmt.money(item['monthly_fee'])
        : Fmt.money(item['monthly_fee']);
    final date = type == 'enrollment'
        ? Fmt.date(item['contract_date'])
        : Fmt.date(item['applied_at']);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(child: Text(id, style: TextStyle(fontSize: 11, fontFamily: 'monospace',
                    color: theme.colorScheme.outline))),
                StatusBadge(label: '承認待ち', tone: 'warning'),
              ],
            ),
            const SizedBox(height: 6),
            Text(name, style: theme.textTheme.titleSmall),
            const SizedBox(height: 2),
            Row(
              children: [
                Text('月額: $amount', style: theme.textTheme.bodySmall),
                const SizedBox(width: 12),
                Text(date, style: theme.textTheme.labelSmall),
              ],
            ),
            if (canApprove) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: onReject,
                      style: OutlinedButton.styleFrom(
                        minimumSize: const Size(0, 38),
                        foregroundColor: theme.colorScheme.error,
                        side: BorderSide(color: theme.colorScheme.error.withOpacity(0.5)),
                      ),
                      child: const Text('差し戻す'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: onApprove,
                      style: ElevatedButton.styleFrom(minimumSize: const Size(0, 38)),
                      child: const Text('承認する'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}