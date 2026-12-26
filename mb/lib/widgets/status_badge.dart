import 'package:flutter/material.dart';
import '../core/theme.dart';

class StatusBadge extends StatelessWidget {
  final String label;
  final String tone;

  const StatusBadge({super.key, required this.label, required this.tone});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final isDark = theme.brightness == Brightness.dark;

    Color bg;
    Color fg;

    switch (tone) {
      case 'success':
        bg = (appColors?.success ?? Colors.green).withOpacity(0.15);
        fg = appColors?.success ?? Colors.green;
        break;
      case 'warning':
        bg = (appColors?.warning ?? Colors.orange).withOpacity(0.15);
        fg = appColors?.warning ?? Colors.orange;
        break;
      case 'danger':
        bg = (appColors?.danger ?? Colors.red).withOpacity(0.15);
        fg = appColors?.danger ?? Colors.red;
        break;
      case 'primary':
        bg = theme.colorScheme.primary.withOpacity(0.15);
        fg = theme.colorScheme.primary;
        break;
      default:
        bg = (isDark ? Colors.white : Colors.black).withOpacity(0.08);
        fg = appColors?.textSecondary ?? Colors.grey;
    }

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: fg,
          fontSize: 11,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}

String statusTone(String status) {
  return switch (status) {
    'active' || 'attended' || 'paid' || 'confirmed' || 'restarted' => 'success',
    'trial' || 'applying' || 'in_progress' || 'draft' || 'partial' => 'warning',
    'withdrawn' || 'overdue' || 'absent' => 'danger',
    'trial_done' || 'campus_approved' || 'hq_approved' || 'issued' => 'primary',
    _ => 'neutral',
  };
}

String statusLabel(String status) {
  return switch (status) {
    'trial' => '体験申込',
    'trial_done' => '体験済',
    'applying' => '入塾手続き中',
    'active' => '受講中',
    'suspended' => '休会',
    'graduated' => '卒業',
    'withdrawn' => '退会',
    'open' => '未対応',
    'in_progress' => '対応中',
    'escalated' => '上長確認中',
    'closed' => '完了',
    'draft' => '作成中',
    'issued' => '発行済',
    'partial' => '一部入金',
    'paid' => '入金完了',
    'overdue' => '期日超過',
    'attended' => '出席',
    'absent' => '欠席',
    'late' => '遅刻',
    'transfer_attended' => '振替出席',
    'online_attended' => 'オンライン出席',
    'campus_approved' => '校舎長承認済',
    'hq_approved' => '本部承認済',
    'restarted' => '契約再開済',
    _ => status,
  };
}