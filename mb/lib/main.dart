import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';
import 'package:provider/provider.dart';
import 'package:go_router/go_router.dart';
import 'core/theme.dart';
import 'core/auth_provider.dart';
import 'core/notification_provider.dart';
import 'screens/login_screen.dart';
import 'screens/home_screen.dart';
import 'screens/student/student_list_screen.dart';
import 'screens/student/student_detail_screen.dart';
import 'screens/attendance/attendance_list_screen.dart';
import 'screens/attendance/attendance_form_screen.dart';
import 'screens/inquiry/inquiry_list_screen.dart';
import 'screens/inquiry/inquiry_detail_screen.dart';
import 'screens/inquiry/inquiry_form_screen.dart';
import 'screens/notifications_screen.dart';
import 'screens/settings_screen.dart';
import 'screens/approval/approval_list_screen.dart';
import 'screens/billing/billing_list_screen.dart';

void main() {
  runApp(
    MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (_) => AuthProvider()),
        ChangeNotifierProvider(create: (_) => NotificationProvider()),
      ],
      child: const JprepCrmApp(),
    ),
  );
}

class JprepCrmApp extends StatelessWidget {
  const JprepCrmApp({super.key});

  @override
  Widget build(BuildContext context) {
    final authProvider = context.watch<AuthProvider>();
    return MaterialApp.router(
      title: 'J PREP 新CRMシステム',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.lightTheme,
      darkTheme: AppTheme.darkTheme,
      themeMode: authProvider.themeMode,
      routerConfig: _buildRouter(authProvider),
    );
  }

  GoRouter _buildRouter(AuthProvider authProvider) {
    return GoRouter(
      initialLocation: '/login',
      redirect: (context, state) {
        final isLoggedIn = authProvider.isLoggedIn;
        final isLoginPage = state.matchedLocation == '/login';
        if (!isLoggedIn && !isLoginPage) return '/login';
        if (isLoggedIn && isLoginPage) return '/home';
        return null;
      },
      routes: [
        GoRoute(
          path: '/login',
          builder: (context, state) => const LoginScreen(),
        ),
        ShellRoute(
          builder: (context, state, child) => MainShell(child: child),
          routes: [
            GoRoute(
              path: '/home',
              builder: (context, state) => const HomeScreen(),
            ),
            GoRoute(
              path: '/students',
              builder: (context, state) => const StudentListScreen(),
              routes: [
                GoRoute(
                  path: ':id',
                  builder: (context, state) =>
                      StudentDetailScreen(id: state.pathParameters['id']!),
                ),
              ],
            ),
            GoRoute(
              path: '/attendances',
              builder: (context, state) => const AttendanceListScreen(),
              routes: [
                GoRoute(
                  path: 'new',
                  builder: (context, state) => AttendanceFormScreen(
                    studentId: state.uri.queryParameters['studentId'],
                  ),
                ),
              ],
            ),
            GoRoute(
              path: '/inquiries',
              builder: (context, state) => const InquiryListScreen(),
              routes: [
                GoRoute(
                  path: 'new',
                  builder: (context, state) => const InquiryFormScreen(),
                ),
                GoRoute(
                  path: ':id',
                  builder: (context, state) =>
                      InquiryDetailScreen(id: state.pathParameters['id']!),
                ),
              ],
            ),
            GoRoute(
              path: '/notifications',
              builder: (context, state) => const NotificationsScreen(),
            ),
            GoRoute(
              path: '/settings',
              builder: (context, state) => const SettingsScreen(),
            ),
            GoRoute(
              path: '/approvals',
              builder: (context, state) => const ApprovalListScreen(),
            ),
            GoRoute(
              path: '/billings',
              builder: (context, state) => const BillingListScreen(),
            ),
          ],
        ),
      ],
    );
  }
}

class MainShell extends StatefulWidget {
  final Widget child;
  const MainShell({super.key, required this.child});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _currentIndex = 0;

  final List<_TabItem> _tabs = const [
    _TabItem(path: '/home', icon: Icons.home_outlined, activeIcon: Icons.home, label: 'ホーム'),
    _TabItem(path: '/students', icon: Icons.people_outline, activeIcon: Icons.people, label: '生徒'),
    _TabItem(path: '/attendances', icon: Icons.check_circle_outline, activeIcon: Icons.check_circle, label: '出欠'),
    _TabItem(path: '/inquiries', icon: Icons.chat_bubble_outline, activeIcon: Icons.chat_bubble, label: '問い合わせ'),
    _TabItem(path: '/notifications', icon: Icons.notifications_outlined, activeIcon: Icons.notifications, label: '通知'),
  ];

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final notificationProvider = context.watch<NotificationProvider>();

    return Scaffold(
      body: widget.child,
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentIndex,
        onDestinationSelected: (index) {
          setState(() => _currentIndex = index);
          context.go(_tabs[index].path);
        },
        destinations: _tabs.map((tab) {
          final isNotification = tab.path == '/notifications';
          return NavigationDestination(
            icon: isNotification && notificationProvider.unreadCount > 0
                ? Badge(
                    count: notificationProvider.unreadCount,
                    child: Icon(tab.icon),
                  )
                : Icon(tab.icon),
            selectedIcon: Icon(tab.activeIcon),
            label: tab.label,
          );
        }).toList(),
      ),
    );
  }
}

class _TabItem {
  final String path;
  final IconData icon;
  final IconData activeIcon;
  final String label;
  const _TabItem({
    required this.path,
    required this.icon,
    required this.activeIcon,
    required this.label,
  });
}