import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import '../core/api_client.dart';
import '../core/auth_provider.dart';
import '../core/notification_provider.dart';
import '../core/theme.dart';
import '../core/formatters.dart';
import '../widgets/status_badge.dart';
import '../widgets/skeleton_loader.dart';
import '../widgets/error_state.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  Map<String, dynamic>? _dashboardData;
  bool _isLoading = true;
  String? _error;
  DateTime? _lastFetched;

  @override
  void initState() {
    super.initState();
    _fetchDashboard();
    context.read<NotificationProvider>().loadDemoNotifications();
  }

  Future<void> _fetchDashboard() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final result = await ApiClient.get('/dashboard');
      if (result['status'] == 'success') {
        setState(() {
          _dashboardData = result['data'] as Map<String, dynamic>;
          _lastFetched = DateTime.now();
          _isLoading = false;
        });
      } else {
        setState(() {
          _error = result['message'] as String? ?? 'データを取得できませんでした';
          _isLoading = false;
        });
      }
    } catch (e) {
      setState(() {
        _error = 'データを取得できませんでした。再試行する';
        _isLoading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final user = context.watch<AuthProvider>().user;

    return Scaffold(
      appBar: AppBar(
        title: const Text('スクール運営ダッシュボード'),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _fetchDashboard,
          ),
          _NotificationIcon(),
          IconButton(
            icon: const Icon(Icons.settings_outlined),
            onPressed: () => context.go('/settings'),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _fetchDashboard,
        child: _buildBody(theme, user),
      ),
    );
  }

  Widget _buildBody(ThemeData theme, UserInfo? user) {
    if (_isLoading) {
      return ListView(
        padding: const EdgeInsets.only(top: 16, bottom: 32),
        children: const [
          SkeletonCard(height: 60),
          SkeletonList(count: 4, itemHeight: 100),
        ],
      );
    }

    if (_error != null) {
      return ErrorState(
        message: _error!,
        onRetry: _fetchDashboard,
      );
    }

    final kpis = (_dashboardData?['kpis'] as List?) ?? [];
    final alerts = (_dashboardData?['alerts'] as List?) ?? [];
    final tasks = (_dashboardData?['tasks'] as List?) ?? [];
    final activities = (_dashboardData?['activities'] as List?) ?? [];

    return ListView(
      padding: const EdgeInsets.only(bottom: 32),
      children: [
        // ユーザー挨拶
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  'おはようございます、${user?.name ?? ''}さん',
                  style: theme.textTheme.titleMedium,
                ),
              ),
              if (_lastFetched != null)
                Text(
                  Fmt.relativeTime(_lastFetched!),
                  style: theme.textTheme.bodySmall,
                ),
            ],
          ),
        ),
        // クイック操作
        _QuickActionsSection(),
        // KPIカード (4件のみ表示)
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: Text('主要指標', style: theme.textTheme.titleSmall),
        ),
        GridView.builder(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          padding: const EdgeInsets.symmetric(horizontal: 16),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            childAspectRatio: 1.5,
            crossAxisSpacing: 12,
            mainAxisSpacing: 12,
          ),
          itemCount: kpis.length > 4 ? 4 : kpis.length,
          itemBuilder: (context, index) {
            final kpi = kpis[index] as Map<String, dynamic>;
            return _KpiCard(kpi: kpi);
          },
        ),
        // 承認待ち・要対応
        const SizedBox(height: 16),
        _SectionHeader(title: '承認待ち・要対応'),
        _ApprovalPendingCard(),
        // アラート
        if (alerts.isNotEmpty) ...[
          _SectionHeader(title: 'アラート'),
          ...alerts.take(3).map((a) => _AlertCard(alert: a as Map<String, dynamic>)),
        ],
        // 本日のタスク
        if (tasks.isNotEmpty) ...[
          _SectionHeader(title: '本日のタスク'),
          ...tasks.take(3).map((t) => _TaskCard(task: t as Map<String, dynamic>)),
        ],
        // 最近の活動
        if (activities.isNotEmpty) ...[
          _SectionHeader(title: '最近の活動'),
          ...activities.take(5).map((a) => _ActivityItem(activity: a as Map<String, dynamic>)),
        ],
        const SizedBox(height: 16),
      ],
    );
  }
}

class _NotificationIcon extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final count = context.watch<NotificationProvider>().unreadCount;
    return Stack(
      children: [
        IconButton(
          icon: const Icon(Icons.notifications_outlined),
          onPressed: () => context.go('/notifications'),
        ),
        if (count > 0)
          Positioned(
            right: 8,
            top: 8,
            child: Container(
              width: 16,
              height: 16,
              decoration: BoxDecoration(
                color: Theme.of(context).colorScheme.error,
                shape: BoxShape.circle,
              ),
              child: Center(
                child: Text(
                  count.toString(),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class _QuickActionsSection extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final actions = [
      ('生徒を登録する', Icons.person_add_outlined, '/students'),
      ('出欠を入力する', Icons.check_circle_outline, '/attendances/new'),
      ('請求を発行する', Icons.receipt_long_outlined, '/billings'),
      ('成績表を出力する', Icons.bar_chart_outlined, '/students'),
    ];
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Row(
        children: actions.map((action) {
          final isLast = action == actions.last;
          return Expanded(
            child: Padding(
              padding: EdgeInsets.only(right: isLast ? 0 : 8),
              child: GestureDetector(
                onTap: () => context.go(action.$3),
                child: Container(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  decoration: BoxDecoration(
                    color: isLast
                        ? theme.colorScheme.primary
                        : theme.colorScheme.surface,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: isLast
                          ? theme.colorScheme.primary
                          : theme.colorScheme.outline,
                    ),
                  ),
                  child: Column(
                    children: [
                      Icon(
                        action.$2,
                        size: 20,
                        color: isLast
                            ? Colors.white
                            : theme.colorScheme.primary,
                      ),
                      const SizedBox(height: 4),
                      Text(
                        action.$1,
                        style: TextStyle(
                          fontSize: 9,
                          fontWeight: FontWeight.w600,
                          color: isLast
                              ? Colors.white
                              : theme.colorScheme.onSurface,
                        ),
                        textAlign: TextAlign.center,
                        maxLines: 2,
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        }).toList(),
      ),
    );
  }
}

class _SectionHeader extends StatelessWidget {
  final String title;
  const _SectionHeader({required this.title});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
      child: Text(
        title,
        style: Theme.of(context).textTheme.titleSmall,
      ),
    );
  }
}

class _KpiCard extends StatelessWidget {
  final Map<String, dynamic> kpi;
  const _KpiCard({required this.kpi});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final tone = kpi['tone'] as String? ?? 'neutral';
    final achievement = (kpi['achievement'] as num?)?.toInt() ?? 0;

    Color toneColor;
    switch (tone) {
      case 'success':
        toneColor = appColors?.success ?? Colors.green;
        break;
      case 'warning':
        toneColor = appColors?.warning ?? Colors.orange;
        break;
      case 'danger':
        toneColor = appColors?.danger ?? Colors.red;
        break;
      default:
        toneColor = theme.colorScheme.primary;
    }

    return GestureDetector(
      onTap: () {
        final link = kpi['link'] as String?;
        if (link != null) context.go(link);
      },
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: theme.colorScheme.surface,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: theme.colorScheme.outline),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              kpi['label'] as String? ?? '',
              style: theme.textTheme.labelSmall,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            const SizedBox(height: 4),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Text(
                  kpi['value']?.toString() ?? '-',
                  style: TextStyle(
                    fontSize: 22,
                    fontWeight: FontWeight.w700,
                    color: toneColor,
                    fontFamily: 'Manrope',
                  ),
                ),
                const SizedBox(width: 2),
                Padding(
                  padding: const EdgeInsets.only(bottom: 3),
                  child: Text(
                    kpi['unit'] as String? ?? '',
                    style: theme.textTheme.bodySmall,
                  ),
                ),
              ],
            ),
            const Spacer(),
            LinearProgressIndicator(
              value: achievement / 100,
              backgroundColor: theme.colorScheme.outline.withOpacity(0.3),
              valueColor: AlwaysStoppedAnimation<Color>(
                achievement >= 100 ? (appColors?.success ?? Colors.green) : toneColor,
              ),
              minHeight: 4,
              borderRadius: BorderRadius.circular(2),
            ),
            const SizedBox(height: 2),
            Text(
              '達成率 $achievement%',
              style: theme.textTheme.labelSmall?.copyWith(
                color: achievement >= 100
                    ? (appColors?.success ?? Colors.green)
                    : toneColor,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _ApprovalPendingCard extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final items = [
      ('受講契約 承認待ち', '3件', '/approvals'),
      ('再入塾申請 承認待ち', '1件', '/approvals'),
      ('未納請求 期日超過', '2件', '/billings'),
    ];

    return Card(
      child: Column(
        children: items.map((item) {
          return ListTile(
            dense: true,
            title: Text(item.$1, style: theme.textTheme.bodyMedium),
            trailing: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                StatusBadge(
                  label: item.$2,
                  tone: item.$3 == '/billings' ? 'danger' : 'warning',
                ),
                const SizedBox(width: 4),
                Icon(Icons.chevron_right,
                    size: 18, color: theme.colorScheme.outline),
              ],
            ),
            onTap: () => context.go(item.$3),
          );
        }).toList(),
      ),
    );
  }
}

class _AlertCard extends StatelessWidget {
  final Map<String, dynamic> alert;
  const _AlertCard({required this.alert});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final appColors = theme.extension<AppColors>();
    final tone = alert['tone'] as String? ?? 'warning';

    Color color;
    switch (tone) {
      case 'danger':
        color = appColors?.danger ?? Colors.red;
        break;
      case 'success':
        color = appColors?.success ?? Colors.green;
        break;
      default:
        color = appColors?.warning ?? Colors.orange;
    }

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: theme.colorScheme.outline),
      ),
      child: Row(
        children: [
          Container(
            width: 4,
            height: 60,
            decoration: BoxDecoration(
              color: color,
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(14),
                bottomLeft: Radius.circular(14),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    alert['title'] as String? ?? '',
                    style: theme.textTheme.bodyMedium?.copyWith(
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    alert['body'] as String? ?? '',
                    style: theme.textTheme.bodySmall,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 8),
          Icon(Icons.chevron_right, size: 18, color: theme.colorScheme.outline),
          const SizedBox(width: 8),
        ],
      ),
    );
  }
}

class _TaskCard extends StatelessWidget {
  final Map<String, dynamic> task;
  const _TaskCard({required this.task});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Card(
      child: ListTile(
        leading: Icon(
          Icons.task_alt_outlined,
          color: theme.colorScheme.primary,
        ),
        title: Text(
          task['title'] as String? ?? '',
          style: theme.textTheme.bodyMedium,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        subtitle: Text(
          task['due_date'] as String? ?? '',
          style: theme.textTheme.bodySmall,
        ),
        trailing: task['status'] != null
            ? StatusBadge(
                label: task['status'] as String,
                tone: 'warning',
              )
            : null,
      ),
    );
  }
}

class _ActivityItem extends StatelessWidget {
  final Map<String, dynamic> activity;
  const _ActivityItem({required this.activity});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: theme.colorScheme.primary.withOpacity(0.12),
              shape: BoxShape.circle,
            ),
            child: Center(
              child: Text(
                (activity['user'] as String? ?? '？').substring(0, 1),
                style: TextStyle(
                  color: theme.colorScheme.primary,
                  fontWeight: FontWeight.w700,
                  fontSize: 13,
                ),
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              activity['description'] as String? ?? '',
              style: theme.textTheme.bodySmall,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          const SizedBox(width: 8),
          Text(
            activity['time'] as String? ?? '',
            style: theme.textTheme.labelSmall,
          ),
        ],
      ),
    );
  }
}