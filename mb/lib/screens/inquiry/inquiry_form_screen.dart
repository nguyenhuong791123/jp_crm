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
  String? _campus;
  String? _brand;
  String? _type;
  String? _channel;
  String _priority = '通常';
  String _status = '未対応';
  final _guardianNameCtrl = TextEditingController();
  final _studentNameCtrl = TextEditingController();
  final _contentCtrl = TextEditingController();
  final _responseCtrl = TextEditingController();
  String? _assignee;
  bool _isLoading = false;
  String? _error;

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    setState(() { _isLoading = true; _error = null; });

    final user = context.read<AuthProvider>().user;
    final body = <String, dynamic>{
      'inquiry_datetime': DateTime.now().toIso8601String().replaceFirst('T', ' ').substring(0, 16),
      'campus': _campus ?? '渋谷校',
      'brand': _brand,
      'inquiry_type': _type ?? '入塾・体験相談',
      'channel': _channel ?? '電話（CTI）',
      'priority': _priority,
      'status': 'open',
      'guardian_name': _guardianNameCtrl.text,
      'student_name': _studentNameCtrl.text,
      'inquiry_content': _contentCtrl.text,
      'response_note': _responseCtrl.text,
      'assignee': _assignee ?? user?.name,
    };

    try {
      final result = await ApiClient.post(
        '/inquiries',
        body,
        idempotencyKey: 'inq-${DateTime.now().millisecondsSinceEpoch}',
      );
      if (result['status'] == 'success') {
        final id = (result['data'] as Map?)?['id'];
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('問い合わせを登録しました')),
          );
          if (id != null) {
            context.go('/inquiries/$id');
          } else {
            context.go('/inquiries');
          }
        }
      } else {
        setState(() {
          _error = result['message'] as String? ?? '保存できませんでした。入力内容は端末に保持されています';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '保存できませんでした。入力内容は端末に保持されています';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(icon: const Icon(Icons.arrow_back_ios), onPressed: () => context.pop()),
        title: const Text('問い合わせを登録する'),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null)
                Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: theme.colorScheme.error.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(_error!, style: TextStyle(color: theme.colorScheme.error, fontSize: 13)),
                ),
              _SectionCard(title: '基本情報', children: [
                DropdownButtonFormField<String>(
                  decoration: const InputDecoration(labelText: '対象校舎 *'),
                  value: _campus,
                  items: ['渋谷校', '自由が丘校', '吉祥寺校', '四谷校', '横浜校', 'あざみ野校', 'オンライン']
                      .map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                  onChanged: (v) => setState(() => _campus = v),
                  validator: (v) => v == null ? '校舎を選択してください' : null,
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  decoration: const InputDecoration(labelText: 'ブランド区分'),
                  value: _brand,
                  items: ['J PREP（小5〜高3）', 'J PREP Kids（小1〜小4）', 'J PREP A+（英語学童）', 'Sunnyside（幼児園）']
                      .map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                  onChanged: (v) => setState(() => _brand = v),
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  decoration: const InputDecoration(labelText: '対応区分 *'),
                  value: _type,
                  items: ['入塾・体験相談', '欠席・振替連絡', '定期面談', '進路・学習相談', '料金・手続き相談', 'クレーム・重要連絡', '再入塾相談']
                      .map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                  onChanged: (v) => setState(() => _type = v),
                  validator: (v) => v == null ? '対応区分を選択してください' : null,
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  decoration: const InputDecoration(labelText: '受付チャネル *'),
                  value: _channel,
                  items: ['電話（CTI）', 'メール', '対面・来校', 'Webフォーム', 'オンライン面談']
                      .map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                  onChanged: (v) => setState(() => _channel = v),
                  validator: (v) => v == null ? '受付チャネルを選択してください' : null,
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<String>(
                  decoration: const InputDecoration(labelText: '優先度'),
                  value: _priority,
                  items: ['通常', '高（当日中）', '緊急（即対応）']
                      .map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                  onChanged: (v) => setState(() => _priority = v ?? '通常'),
                ),
              ]),
              _SectionCard(title: '保護者・生徒情報', children: [
                TextFormField(
                  controller: _guardianNameCtrl,
                  decoration: const InputDecoration(labelText: '保護者名'),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _studentNameCtrl,
                  decoration: const InputDecoration(labelText: '生徒名'),
                ),
              ]),
              _SectionCard(title: '対応内容', children: [
                TextFormField(
                  controller: _contentCtrl,
                  decoration: const InputDecoration(labelText: '対応内容・備考 *'),
                  maxLines: 4,
                  validator: (v) => (v == null || v.isEmpty) ? '対応内容を入力してください' : null,
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _responseCtrl,
                  decoration: const InputDecoration(labelText: '対応結果・申し送り'),
                  maxLines: 3,
                ),
              ]),
              const SizedBox(height: 24),
              ElevatedButton(
                onPressed: _isLoading ? null : _save,
                child: _isLoading
                    ? const SizedBox(height: 20, width: 20,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                    : const Text('問い合わせを保存する'),
              ),
              const SizedBox(height: 12),
              OutlinedButton(onPressed: () => context.pop(), child: const Text('キャンセル')),
              const SizedBox(height: 32),
            ],
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    _guardianNameCtrl.dispose();
    _studentNameCtrl.dispose();
    _contentCtrl.dispose();
    _responseCtrl.dispose();
    super.dispose();
  }
}

class _SectionCard extends StatelessWidget {
  final String title;
  final List<Widget> children;
  const _SectionCard({required this.title, required this.children});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: theme.colorScheme.outline),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: theme.textTheme.titleSmall),
          const SizedBox(height: 14),
          ...children,
        ],
      ),
    );
  }
}