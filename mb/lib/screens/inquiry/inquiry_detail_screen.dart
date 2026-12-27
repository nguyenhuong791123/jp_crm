import 'package:flutter/material.dart';
import '../../core/api_client.dart';
import '../../core/formatters.dart';
import '../../widgets/info_row.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class InquiryDetailScreen extends StatefulWidget {
  final String id;
  const InquiryDetailScreen({super.key, required this.id});

  @override
  State<InquiryDetailScreen> createState() => _InquiryDetailScreenState();
}

class _InquiryDetailScreenState extends State<InquiryDetailScreen> {
  Map<String, dynamic>? _inquiry;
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
      final res = await ApiClient.get('/inquiries/${widget.id}');
      if (mounted) setState(() { _inquiry = res['data'] as Map<String, dynamic>?; _loading = false; });
    } catch (_) {
      if (mounted) setState(() { _error = 'データを取得できませんでした'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    final status = _inquiry?['status'] as String? ?? '';
    return Scaffold(
      appBar: AppBar(
        title: Text(_inquiry?['inquiry_id'] as String? ?? '問い合わせ詳細'),
        actions: [
          if (_inquiry != null)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: Center(child: StatusBadge.fromTone(_label[status] ?? status, _tone[status] ?? 'neutral')),
            ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error.isNotEmpty
              ? ErrorState(message: _error, onRetry: _load)
              : _inquiry == null
                  ? const EmptyState(message: '問い合わせが見つかりません')
                  : _buildDetail(),
    );
  }

  Widget _buildDetail() {
    final inq = _inquiry!;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('問い合わせ情報', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1E3A8A))),
              const Divider(height: 16),
              InfoRow(label: '受付日時', value: Fmt.datetime(inq['inquiry_datetime'])),
              InfoRow(label: '校舎', value: inq['campus'] as String? ?? ''),
              InfoRow(label: '種別', value: inq['inquiry_type'] as String? ?? ''),
              InfoRow(label: 'チャネル', value: inq['channel'] as String? ?? ''),
              InfoRow(label: '優先度', value: inq['priority'] as String? ?? ''),
              InfoRow(label: '担当者', value: inq['assignee'] as String? ?? ''),
            ]),
          ),
        ),
        const SizedBox(height: 10),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('生徒・保護者情報', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1E3A8A))),
              const Divider(height: 16),
              InfoRow(label: '生徒名', value: inq['student_name'] as String? ?? ''),
              InfoRow(label: '保護者名', value: inq['guardian_name'] as String? ?? ''),
              InfoRow(label: '電話番号', value: inq['guardian_phone'] as String? ?? ''),
              InfoRow(label: 'メール', value: inq['guardian_email'] as String? ?? ''),
            ]),
          ),
        ),
        const SizedBox(height: 10),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              const Text('問い合わせ内容', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1E3A8A))),
              const Divider(height: 16),
              Text(inq['inquiry_content'] as String? ?? '(内容なし)', style: const TextStyle(fontSize: 14)),
              if ((inq['response_note'] as String?)?.isNotEmpty == true) ...[
                const SizedBox(height: 12),
                const Text('対応メモ', style: TextStyle(fontWeight: FontWeight.w600, color: Colors.grey)),
                const SizedBox(height: 4),
                Text(inq['response_note'] as String, style: const TextStyle(fontSize: 14)),
              ],
            ]),
          ),
        ),
      ],
    );
  }
}
