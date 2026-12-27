import 'package:flutter/material.dart';

class StatusBadge extends StatelessWidget {
  final String label;
  final Color backgroundColor;
  final Color textColor;

  const StatusBadge({
    super.key,
    required this.label,
    required this.backgroundColor,
    required this.textColor,
  });

  factory StatusBadge.fromTone(String label, String tone) {
    final colors = _toneColors[tone] ?? _toneColors['neutral']!;
    return StatusBadge(
      label: label,
      backgroundColor: colors[0],
      textColor: colors[1],
    );
  }

  static const Map<String, List<Color>> _toneColors = {
    'success': [Color(0xFFDCFCE7), Color(0xFF15803D)],
    'warning': [Color(0xFFFEF3C7), Color(0xFFB45309)],
    'danger': [Color(0xFFFEE2E2), Color(0xFFB91C1C)],
    'primary': [Color(0xFFDBEAFE), Color(0xFF1D4ED8)],
    'neutral': [Color(0xFFF1F5F9), Color(0xFF475569)],
  };

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: textColor,
          fontSize: 11,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }
}
