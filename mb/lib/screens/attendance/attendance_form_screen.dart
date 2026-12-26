import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/auth_provider.dart';
import '../../core/formatters.dart';
import '../../core/theme.dart';

class AttendanceFormScreen extends StatefulWidget {
  final String? studentId;
  const AttendanceFormScreen({super.key, this.studentId});

  @override
  State<AttendanceFormScreen> createState() => _AttendanceFormScreenState();
}

class _AttendanceFormScreenState extends State<AttendanceFormScreen> {
  final _formKey = GlobalKey<FormState>();
  String _status = 'attended';
  String? _absenceType;
  String? _absenceReason;
  String? _absenceChannel;
  bool _grantTicket = false;
  final _memoController = TextEditingController();
  final _studentController = TextEditingController();
  final _lessonController = TextEditingController();
  bool _isLoading = false;
  String? _error;
  String _selectedStudentId = '';

  final List<String> _statusOptions = ['出席', '欠席', '遅刻', '振替出席', 'オンライン出席', '公欠'];
  final List<String> _statusValues = [
    'attended', 'absent', 'late', 'transfer_attended', 'online_attended', 'official_absent'
  ];

  @override
  void initState() {
    super.initState();
    if (widget.studentId != null) {
      _selectedStudentId = widget.studentId!;
      _studentController.text = widget.studentId!;
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    if (_selectedStudentId.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('生徒を選択してください')),
      );
      return;
    }

    setState(() {
      _isLoading = true;
      _error = null;
    });

    final user = context.read<AuthProvider>().user;
    final body = <String, dynamic>{
      'student_id': _selectedStudentId,
      'lesson_date': DateTime.now().toIso8601String().substring(0, 10),
      'program': 'J PREP',
      'lesson_name': _lessonController.text.isNotEmpty
          ? _lessonController.text
          : 'レッスン',
      'school': '渋谷校',
      'instructor': 'Michael Sato',
      'status': _statusValues[_statusOptions.indexOf(_status)],
      'recorded_by': user?.name ?? '',
      if (_absenceType != null) 'absence_type': _absenceType,
      if (_absenceReason != null) 'absence_reason': _absenceReason,
      if (_absenceChannel != null) 'absence_contact_channel': _absenceChannel,
      if (_memoController.text.isNotEmpty) 'staff_memo': _memoController.text,
    };

    try {
      final result = await ApiClient.post(
        '/attendances',
        body,
        idempotencyKey: 'attend-${DateTime.now().millisecondsSinceEpoch}',
      );

      if (result['status'] == 'success') {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('出欠を記録しました')),
          );
          context.go('/attendances');
        }
      } else {
        setState(() {
          _error = result['message'] as String? ?? '保存できませんでした。入力内容は端末に保持されています。再試行する';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '保存できませんでした。入力内容は端末に保持されています。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);FILE: mb/lib/screens/attendance/attendance_form_screen.dart
```dart
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../../core/api_client.dart';
import '../../core/auth_provider.dart';
import '../../core/theme.dart';

class AttendanceFormScreen extends StatefulWidget {
  final String? studentId;
  const AttendanceFormScreen({super.key, this.studentId});

  @override
  State<AttendanceFormScreen> createState() => _AttendanceFormScreenState();
}

class _AttendanceFormScreenState extends State<AttendanceFormScreen> {
  final _formKey = GlobalKey<FormState>();
  String _status = '出席';
  String? _absenceType;
  String? _absenceReason;
  String? _absenceChannel;
  bool _grantTicket = false;
  final _memoController = TextEditingController();
  final _lessonController = TextEditingController();
  bool _isLoading = false;
  String? _error;
  String _selectedStudentId = '';
  String _selectedStudentName = '';

  final List<String> _statusOptions = ['出席', '欠席', '遅刻', '振替出席', 'オンライン出席', '公欠'];
  final List<String> _statusApiValues = [
    'attended', 'absent', 'late', 'transfer_attended', 'online_attended', 'official_absent'
  ];

  bool get _isAbsent => _status == '欠席' || _status == '公欠';

  @override
  void initState() {
    super.initState();
    if (widget.studentId != null) {
      _selectedStudentId = widget.studentId!;
      _selectedStudentName = widget.studentId!;
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    if (_selectedStudentId.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('生徒を選択してください')),
      );
      return;
    }

    setState(() { _isLoading = true; _error = null; });

    final user = context.read<AuthProvider>().user;
    final statusIdx = _statusOptions.indexOf(_status);
    final apiStatus = statusIdx >= 0 ? _statusApiValues[statusIdx] : 'attended';

    final body = <String, dynamic>{
      'student_id': _selectedStudentId,
      'lesson_date': DateTime.now().toIso8601String().substring(0, 10),
      'program': 'J PREP',
      'lesson_name': _lessonController.text.isNotEmpty ? _lessonController.text : 'レッスン',
      'school': '渋谷校',
      'instructor': 'Michael Sato',
      'status': apiStatus,
      'recorded_by': user?.name ?? '',
      if (_absenceType != null) 'absence_type': _absenceType,
      if (_absenceReason != null) 'absence_reason': _absenceReason,
      if (_absenceChannel != null) 'absence_contact_channel': _absenceChannel,
      if (_memoController.text.isNotEmpty) 'staff_memo': _memoController.text,
      'grant_transfer_ticket': _grantTicket,
    };

    try {
      final result = await ApiClient.post(
        '/attendances',
        body,
        idempotencyKey: 'attend-${_selectedStudentId}-${DateTime.now().millisecondsSinceEpoch}',
      );
      if (result['status'] == 'success') {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(content: Text('出欠を記録しました')),
          );
          context.go('/attendances');
        }
      } else {
        setState(() {
          _error = result['message'] as String? ?? '保存できませんでした。入力内容は端末に保持されています。再試行する';
          _isLoading = false;
        });
      }
    } catch (_) {
      setState(() {
        _error = '保存できませんでした。入力内容は端末に保持されています。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios),
          onPressed: () => context.pop(),
        ),
        title: const Text('出欠を記録する'),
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
              // 出欠情報セクション
              _SectionCard(
                title: '出欠情報',
                children: [
                  TextFormField(
                    initialValue: _selectedStudentName.isNotEmpty ? _selectedStudentName : null,
                    decoration: const InputDecoration(labelText: '生徒'),
                    readOnly: _selectedStudentId.isNotEmpty,
                    onChanged: (v) => setState(() { _selectedStudentId = v; _selectedStudentName = v; }),
                    validator: (v) => (v == null || v.isEmpty) ? '生徒を入力してください' : null,
                  ),
                  const SizedBox(height: 14),
                  TextFormField(
                    controller: _lessonController,
                    decoration: const InputDecoration(labelText: 'レッスン名'),
                  ),
                  const SizedBox(height: 14),
                  Text('出欠ステータス *', style: theme.textTheme.labelMedium),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _statusOptions.map((opt) {
                      final isSelected = _status == opt;
                      return GestureDetector(
                        onTap: () => setState(() => _status = opt),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
                          decoration: BoxDecoration(
                            color: isSelected
                                ? theme.colorScheme.primary
                                : theme.colorScheme.surface,
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color: isSelected
                                  ? theme.colorScheme.primary
                                  : theme.colorScheme.outline,
                            ),
                          ),
                          child: Text(
                            opt,
                            style: TextStyle(
                              color: isSelected ? Colors.white : theme.colorScheme.onSurface,
                              fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
                              fontSize: 13,
                            ),
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ],
              ),
              // 欠席時のみ表示
              if (_isAbsent)
                _SectionCard(
                  title: '欠席の場合',
                  children: [
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(labelText: '欠席区分 *'),
                      value: _absenceType,
                      items: ['保護者連絡あり欠席', '無断欠席', '公欠（学校行事）', '公欠（入試）', '体調不良欠席', '家庭の都合欠席']
                          .map((e) => DropdownMenuItem(value: e, child: Text(e)))
                          .toList(),
                      onChanged: (v) => setState(() => _absenceType = v),
                      validator: (v) => v == null ? '欠席区分を選択してください' : null,
                    ),
                    const SizedBox(height: 14),
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(labelText: '欠席理由 *'),
                      value: _absenceReason,
                      items: ['発熱・体調不良', '感染症（インフルエンザ等）', '家庭の都合', '学校行事・遠足', '入学試験', 'その他']
                          .map((e) => DropdownMenuItem(value: e, child: Text(e)))
                          .toList(),
                      onChanged: (v) => setState(() => _absenceReason = v),
                      validator: (v) => v == null ? '欠席理由を選択してください' : null,
                    ),
                    const SizedBox(height: 14),
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(labelText: '欠席連絡チャネル *'),
                      value: _absenceChannel,
                      items: ['電話', 'メール', 'LINE', '保護者自身が来校', '連絡なし（無断欠席）']
                          .map((e) => DropdownMenuItem(value: e, child: Text(e)))
                          .toList(),
                      onChanged: (v) => setState(() => _absenceChannel = v),
                      validator: (v) => v == null ? '欠席連絡チャネルを選択してください' : null,
                    ),
                    const SizedBox(height: 14),
                    SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('振替チケットを付与する'),
                      value: _grantTicket,
                      onChanged: (v) => setState(() => _grantTicket = v),
                    ),
                  ],
                ),
              // 備考
              _SectionCard(
                title: '備考・所見',
                children: [
                  TextFormField(
                    controller: _memoController,
                    decoration: const InputDecoration(labelText: '備考・所見'),
                    maxLines: 3,
                  ),
                ],
              ),
              const SizedBox(height: 24),
              ElevatedButton(
                onPressed: _isLoading ? null : _save,
                child: _isLoading
                    ? const SizedBox(
                        height: 20, width: 20,
                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                      )
                    : const Text('出欠を保存する'),
              ),
              const SizedBox(height: 12),
              OutlinedButton(
                onPressed: () => context.pop(),
                child: const Text('キャンセル'),
              ),
              const SizedBox(height: 32),
            ],
          ),
        ),
      ),
    );
  }

  @override
  void dispose() {
    _memoController.dispose();
    _lessonController.dispose();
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
```
