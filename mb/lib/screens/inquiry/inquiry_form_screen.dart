import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/auth_provider.dart';

class InquiryFormScreen extends StatefulWidget {
  const InquiryFormScreen({super.key});

  @override
  State<InquiryFormScreen> createState() => _InquiryFormScreenState();
}

class _InquiryFormScreenState extends State<InquiryFormScreen> {
  final _formKey = GlobalKey<FormState>();
  String _campus = '';
  String _inquiryType = '入塾・体験相談';
  String _channel = 'メール';
  String _studentName = '';
  String _guardianName = '';
  String _guardianPhone = '';
  String _guardianEmail = '';
  String _content = '';
  DateTime _inquiryDatetime = DateTime.now();
  bool _loading = false;
  String _error = '';

  final _types = ['入塾・体験相談', '欠席・振替連絡', '定期面談', '進路・学習相談', '料金・手続き相談', 'クレーム・重要連絡', '再入塾相談'];
  final _channels = ['電話（CTI）', 'メール', '対面・来校', 'Webフォーム', 'オンライン面談'];

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    _formKey.currentState!.save();
    setState(() { _loading = true; _error = ''; });
    try {
      await ApiClient.post('/inquiries', {
        'inquiry_datetime': _inquiryDatetime.toIso8601String(),
        'campus': _campus,
        'inquiry_type': _inquiryType,
        'channel': _channel,
        'status': 'open',
        'student_name': _studentName,
        'guardian_name': _guardianName,
        'guardian_phone': _guardianPhone,
        'guardian_email': _guardianEmail,
        'inquiry_content': _content,
        'priority': '通常',
        'assignee': context.read<AuthProvider>().userName,
      });
      if (mounted) context.pop();
    } catch (_) {
      setState(() { _error = '登録に失敗しました'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('問い合わせ登録')),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            if (_error.isNotEmpty)
              Container(margin: const EdgeInsets.only(bottom: 12), padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: Colors.red.shade50, borderRadius: BorderRadius.circular(8)),
                child: Text(_error, style: const TextStyle(color: Colors.red))),
            TextFormField(
              decoration: const InputDecoration(labelText: '校舎 *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _campus = v ?? '',
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              value: _inquiryType,
              decoration: const InputDecoration(labelText: '対応区分 *'),
              items: _types.map((t) => DropdownMenuItem(value: t, child: Text(t))).toList(),
              onChanged: (v) => setState(() => _inquiryType = v ?? _inquiryType),
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              value: _channel,
              decoration: const InputDecoration(labelText: '受付チャネル *'),
              items: _channels.map((c) => DropdownMenuItem(value: c, child: Text(c))).toList(),
              onChanged: (v) => setState(() => _channel = v ?? _channel),
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '生徒名'),
              onSaved: (v) => _studentName = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '保護者名'),
              onSaved: (v) => _guardianName = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '電話番号'),
              keyboardType: TextInputType.phone,
              onSaved: (v) => _guardianPhone = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: 'メールアドレス'),
              keyboardType: TextInputType.emailAddress,
              onSaved: (v) => _guardianEmail = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '問い合わせ内容 *'),
              maxLines: 5,
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _content = v ?? '',
            ),
            const SizedBox(height: 24),
            ElevatedButton(
              onPressed: _loading ? null : _submit,
              child: _loading
                  ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Text('登録する'),
            ),
          ],
        ),
      ),
    );
  }
}
