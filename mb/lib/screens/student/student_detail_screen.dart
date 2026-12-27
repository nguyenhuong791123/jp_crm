import 'package:flutter/material.dart';
import '../../core/api_client.dart';
import '../../widgets/info_row.dart';
import '../../widgets/status_badge.dart';
import '../../widgets/error_state.dart';

class StudentDetailScreen extends StatefulWidget {
  final String id;
  const StudentDetailScreen({super.key, required this.id});

  @override
  State<StudentDetailScreen> createState() => _StudentDetailScreenState();
}

class _StudentDetailScreenState extends State<StudentDetailScreen> {
  Map<String, dynamic>? _student;
  bool _loading = true;
  String _error = '';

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
      final res = await ApiClient.get('/students/${widget.id}');
      if (mounted) setState(() { _student = res['data'] as Map<String, dynamic>?; _loading = false; });
    } catch (_) {
      if (mounted) setState(() { _error = 'データを取得できませんでした'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_student != null ? '${_student!['last_name']} ${_student!['first_name']}' : '生徒詳細'),
        actions: [
          if (_student != null)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: Center(child: StatusBadge.fromTone(
                _student!['status'] as String? ?? '',
                _statusTone[_student!['status']] ?? 'neutral',
              )),
            ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error.isNotEmpty
              ? ErrorState(message: _error, onRetry: _load)
              : _student == null
                  ? const EmptyState(message: '生徒が見つかりません')
                  : _buildDetail(),
    );
  }

  Widget _buildDetail() {
    final s = _student!;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        _section('基本情報', [
          InfoRow(label: '生徒ID', value: s['student_id'] ?? ''),
          InfoRow(label: '氏名', value: '${s['last_name']} ${s['first_name']}'),
          InfoRow(label: 'ふりがな', value: '${s['last_name_kana']} ${s['first_name_kana']}'),
          InfoRow(label: '性別', value: s['gender'] ?? ''),
          InfoRow(label: '学年', value: s['grade'] ?? ''),
          InfoRow(label: '在籍状況', value: s['status'] ?? ''),
        ]),
        _section('在籍・コース', [
          InfoRow(label: 'ブランド', value: s['brand'] ?? ''),
          InfoRow(label: '校舎', value: s['campus'] ?? ''),
          InfoRow(label: 'コース', value: s['course'] ?? ''),
          InfoRow(label: '英語レベル', value: s['english_level'] ?? ''),
          InfoRow(label: '月謝', value: s['monthly_fee'] != null ? '¥${(s['monthly_fee'] as num).toInt().toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (_) => ',')}' : '-'),
          InfoRow(label: '入塾日', value: s['enrolled_date'] ?? ''),
          InfoRow(label: '担当スタッフ', value: s['staff'] ?? ''),
        ]),
        _section('保護者情報', [
          InfoRow(label: '保護者氏名', value: s['guardian1_name'] ?? ''),
          InfoRow(label: '続柄', value: s['guardian1_relation'] ?? ''),
          InfoRow(label: '電話番号', value: s['guardian1_phone'] ?? ''),
          InfoRow(label: 'メール', value: s['guardian1_email'] ?? ''),
        ]),
      ],
    );
  }

  Widget _section(String title, List<Widget> children) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15, color: Color(0xFF1E3A8A))),
            const Divider(height: 16),
            ...children,
          ],
        ),
      ),
    );
  }
}
