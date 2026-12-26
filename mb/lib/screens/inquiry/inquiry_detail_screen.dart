import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/formatters.dart';
import '../../core/theme.dart';
import '../../widgets/skeleton_loader.dart';
import '../../widgets/error_state.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/info_row.dart';

class InquiryDetailScreen extends StatefulWidget {
  final String id;
  const InquiryDetailScreen({super.key, required this.id});

  @override
  State<InquiryDetailScreen> createState() => _InquiryDetailScreenState();
}

class _InquiryDetailScreenState extends State<InquiryDetailScreen> {
  Map<String, dynamic>? _inquiry;
  bool _isLoading = true;
  String? _error;
  bool _isSaving = false;

  @override
  void initState() {
    super.initState();
    _fetch();
  }

  Future<void> _fetch() async {
    setState(() { _isLoading = true; _error = null; });
    try {
      final result = await ApiClient.get('/inquiries/${widget.id}');
      if (result['status'] == 'success') {
        setState(() { _inquiry = result['data'] as Map<String, dynamic>?; _isLoading = false; });
      } else {
        setState(() { _error = '詳細を取得できませんでした。再試行する'; _isLoading = false; });
      }
    } catch (_) {
      setState(() { _error = '詳細を取得できませんでした。再試行する'; _isLoading = false; });
    }
  }

  Future<void> _changeStatus(String newStatus) async {
    if (_inquiry == null) return;
    setState(() => _isSaving = true);
    try {
      final result = await ApiClient.post(
        '/inquiries/${widget.id}/status',
        {
          'status': newStatus,
          'state_version': _inquiry!['state_version'] ?? 1,
        },
      );
      if (result['status'] == 'success') {
        setState(() { _inquiry = result['data'] as Map<String, dynamic>?; _isSaving = false; });
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('ステータスを更新しました')),
          );
        }
      } else if (result['status'] == 'error' && (result['code'] == 409 || result['message']?.toString().contains('409') == true)) {
        setState(() => _isSaving = false);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('申請内容が変更されています。最新状態を確認してください')),
          );
          _fetch();
        }
      } else {
        setState(() => _isSaving = false);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(result['message'] as String? ?? '更新できませんでした')),
          );
        }
      }
    } catch (_) {
      setState(() => _isSaving = false);
    }
  }

  void _showStatusSheet() {
    final status = _inquiry?['status'] as String? ?? '';
    final options = <Map<String, String>>[
      {'label': '対応を開始する', 'value': 'in_progress'},
      {'label': '上長にエスカレーションする', 'value': 'escalated'},
      {'label': '対応を完了する', 'value': 'closed'},
    ];

    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.all(16),
              child: Text('ステータスを更新する',
                  style: Theme.of(context).textTheme.titleMedium),
            ),
            const Divider(height: 1),
            ...options.map((opt) => ListTile(
                  title: Text(opt['label']!),
                  onTap: () {
                    Navigator.pop(ctx);
                    _showConfirmDialog(opt['label']!, opt['value']!);
                  },
                )),
            const SizedBox(height: 8),
          ],
        ),
      ),
    );
  }

  void _showConfirmDialog(String label, String value) {
    final inquiryId = _inquiry?['inquiry_id'] ?? '';
    final version = _inquiry?['state_version'] ?? 1;
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(label),
        content: Text('$inquiryId のステータスを変更します。\nバージョン: $version\n\nよろしいですか？'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('キャンセル')),
          ElevatedButton(
            onPressed: () {
              Navigator.pop(ctx);
              _changeStatus(value);
            },
            child: const Text('実行する'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final inquiryId = _inquiry?['inquiry_id'] as String? ?? '詳細';
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios),
          onPressed: () => context.pop(),
        ),
        title: Text(inquiryId),
      ),
      body: _isLoading
          ? const SkeletonList(count: 4, itemHeight: 100)
          : _error != null
              ? ErrorState(message: _error!, onRetry: _fetch)
              : _buildContent(theme),
      bottomNavigationBar: _inquiry != null ? _buildBottomBar() : null,
    );
  }

  Widget _buildContent(ThemeData theme) {
    final inq = _inquiry!;
    final status = inq['status'] as String? ?? '';
    final priority = inq['priority'] as String? ?? '';

    return ListView(
      padding: const EdgeInsets.only(bottom: 100),
      children: [
        // ヘッダー
        Container(
          padding: const EdgeInsets.all(16),
          color: theme.colorScheme.surface,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Text(inq['inquiry_id'] as String? ?? '', style: theme.textTheme.titleMedium),
                  ),
                  StatusBadge(label: statusLabel(status), tone: statusTone(status)),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                '${inq['guardian_name'] ?? ''}（${inq['student_name'] ?? ''}）',
                style: theme.textTheme.bodySmall,
              ),
            ],
          ),
        ),
        const Divider(height: 1),
        // サマリー
        Padding(
          padding: const EdgeInsets.all(16),
          child: Row(
            children: [
              Expanded(child: _InfoChip(label: '対応区分', value: inq['inquiry_type'] as String? ?? '-')),
              const SizedBox(width: 8),
              Expanded(child: _InfoChip(label: '優先度', value: priority.isEmpty ? '通常' : priority)),
            ],
          ),
        ),
        // 基本情報
        _DetailCard(
          title: '基本情報',
          rows: [
            InfoRow(label: '対応ID', value: inq['inquiry_id'] as String?),
            InfoRow(label: '対応日時', value: Fmt.datetime(inq['inquiry_datetime'])),
            InfoRow(label: '対象校舎', value: inq['campus'] as String?),
            InfoRow(label: '受付チャネル', value: inq['channel'] as String?),
            InfoRow(label: '担当スタッフ', value: inq['assignee'] as String?),
            InfoRow(label: '次回対応予定日', value: Fmt.date(inq['next_action_date'])),
          ],
        ),
        // 問い合わせ内容
        _DetailCard(
          title: '問い合わせ内容',
          rows: [
            InfoRow(label: '内容', value: inq['inquiry_content'] as String?),
            if (inq['ai_summary'] != null)
              InfoRow(label: 'AI要約', value: inq['ai_summary'] as String?),
          ],
        ),
        // 対応・申し送り
        if (inq['response_note'] != null)
          _DetailCard(
            title: '対応・申し送り',
            rows: [InfoRow(label: '対応結果', value: inq['response_note'] as String?)],
          ),
        // 対応履歴（ダミー表示）
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          child: Text('対応履歴', style: theme.textTheme.titleSmall),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              children: [
                _TimelineItem(
                  time: Fmt.datetime(inq['created_at']),
                  user: inq['created_by'] as String? ?? 'スタッフ',
                  action: '問い合わせを登録しました',
                ),
                if (inq['updated_at'] != null && inq['updated_at'] != inq['created_at'])
                  _TimelineItem(
                    time: Fmt.datetime(inq['updated_at']),
                    user: inq['updated_by'] as String? ?? 'スタッフ',
                    action: 'ステータスを更新しました',
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildBottomBar() {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
        child: ElevatedButton(
          onPressed: _isSaving ? null : _showStatusSheet,
          child: _isSaving
              ? const SizedBox(height: 20, width: 20,
                  child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
              : const Text('ステータスを更新する'),
        ),
      ),
    );
  }
}

class _InfoChip extends StatelessWidget {
  final String label;
  final String value;
  const _InfoChip({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Container(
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
    );
  }
}

class _DetailCard extends StatelessWidget {
  final String title;
  final List<Widget> rows;
  const _DetailCard({required this.title, required this.rows});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: theme.textTheme.titleSmall),
            const SizedBox(height: 10),
            ...rows,
          ],
        ),
      ),
    );
  }
}

class _TimelineItem extends StatelessWidget {
  final String time;
  final String user;
  final String action;
  const _TimelineItem({required this.time, required this.user, required this.action});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 8, height: 8,
            margin: const EdgeInsets.only(top: 5, right: 10),
            decoration: BoxDecoration(
              color: theme.colorScheme.primary,
              shape: BoxShape.circle,
            ),
          ),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(action, style: theme.textTheme.bodySmall?.copyWith(fontWeight: FontWeight.w500)),
                Text('$time ｜ $user', style: theme.textTheme.labelSmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}