import 'package:intl/intl.dart';

class Fmt {
  static final _money = NumberFormat('#,###', 'ja_JP');
  static final _date = DateFormat('yyyy/MM/dd', 'ja_JP');
  static final _datetime = DateFormat('yyyy/MM/dd HH:mm', 'ja_JP');

  static String money(dynamic value) {
    if (value == null) return '-';
    final num = int.tryParse(value.toString()) ?? 0;
    return '¥${_money.format(num)}';
  }

  static String date(dynamic value) {
    if (value == null || value.toString().isEmpty) return '-';
    final dt = DateTime.tryParse(value.toString());
    if (dt == null) return value.toString();
    return _date.format(dt);
  }

  static String datetime(dynamic value) {
    if (value == null || value.toString().isEmpty) return '-';
    final dt = DateTime.tryParse(value.toString());
    if (dt == null) return value.toString();
    return _datetime.format(dt);
  }

  static String relativeTime(DateTime dt) {
    final diff = DateTime.now().difference(dt);
    if (diff.inMinutes < 1) return 'たった今';
    if (diff.inHours < 1) return '${diff.inMinutes}分前';
    if (diff.inDays < 1) return '${diff.inHours}時間前';
    if (diff.inDays < 7) return '${diff.inDays}日前';
    return _date.format(dt);
  }
}