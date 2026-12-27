import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../core/api_client.dart';
import '../../core/auth_provider.dart';
import 'package:provider/provider.dart';

class AttendanceFormScreen extends StatefulWidget {
  final String? studentId;
  const AttendanceFormScreen({super.key, this.studentId});

  @override
  State<AttendanceFormScreen> createState() => _AttendanceFormScreenState();
}

class _AttendanceFormScreenState extends State<AttendanceFormScreen> {
  final _formKey = GlobalKey<FormState>();
  String _studentId = '';
  String _studentName = '';
  String _program = '';
  String _lessonName = '';
  String _school = '';
  String _instructor = '';
  String _status = 'attended';
  DateTime _lessonDate = DateTime.now();
  bool _loading = false;
  String _error = '';

  final _statuses = ['attended', 'absent', 'late', 'transfer_attended', 'online_attended'];
  final _statusLabels = {'attended': '出席', 'absent': '欠席', 'late': '遅刻', 'transfer_attended': '振替出席', 'online_attended': 'オンライン出席'};

  @override
  void initState() {
    super.initState();
    if (widget.studentId != null) _studentId = widget.studentId!;
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    _formKey.currentState!.save();
    setState(() { _loading = true; _error = ''; });
    try {
      final auth = context.read<AuthProvider>();
      await ApiClient.post('/attendances', {
        'student_id': _studentId,
        'student_name': _studentName,
        'lesson_date': _lessonDate.toIso8601String().substring(0, 10),
        'program': _program,
        'lesson_name': _lessonName,
        'school': _school,
        'instructor': _instructor,
        'status': _status,
        'recorded_by': auth.userName,
      });
      if (mounted) context.pop();
    } catch (_) {
      setState(() { _error = '登録に失敗しました'; _loading = false; });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('出欠記録')),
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
              initialValue: _studentId,
              decoration: const InputDecoration(labelText: '生徒ID *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _studentId = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              initialValue: _studentName,
              decoration: const InputDecoration(labelText: '生徒名'),
              onSaved: (v) => _studentName = v ?? '',
            ),
            const SizedBox(height: 12),
            InkWell(
              onTap: () async {
                final d = await showDatePicker(
                  context: context, initialDate: _lessonDate,
                  firstDate: DateTime(2020), lastDate: DateTime(2030),
                );
                if (d != null) setState(() => _lessonDate = d);
              },
              child: InputDecorator(
                decoration: const InputDecoration(labelText: 'レッスン日 *'),
                child: Text(_lessonDate.toIso8601String().substring(0, 10)),
              ),
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: 'プログラム *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _program = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: 'レッスン名 *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _lessonName = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '校舎 *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _school = v ?? '',
            ),
            const SizedBox(height: 12),
            TextFormField(
              decoration: const InputDecoration(labelText: '講師 *'),
              validator: (v) => v == null || v.isEmpty ? '必須です' : null,
              onSaved: (v) => _instructor = v ?? '',
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              value: _status,
              decoration: const InputDecoration(labelText: '出欠ステータス *'),
              items: _statuses.map((s) => DropdownMenuItem(value: s, child: Text(_statusLabels[s] ?? s))).toList(),
              onChanged: (v) => setState(() => _status = v ?? 'attended'),
            ),
            const SizedBox(height: 24),
            ElevatedButton(
              onPressed: _loading ? null : _submit,
              child: _loading ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Text('登録する'),
            ),
          ],
        ),
      ),
    );
  }
}
