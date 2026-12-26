<?php

namespace App\Http\Controllers;

use App\Http\Response\ApiResponse;
use App\Models\Student;
use App\Models\Enrollment;
use App\Models\Attendance;
use App\Models\Billing;
use App\Models\Inquiry;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'current_month');
        $campus = $request->get('campus', 'all');
        $brand = $request->get('brand', 'all');

        [$startDate, $endDate] = $this->getPeriodRange($period);
        [$prevStart, $prevEnd] = $this->getPrevPeriodRange($period, $startDate, $endDate);

        $kpis = $this->calcKpis($startDate, $endDate, $prevStart, $prevEnd, $campus, $brand);
        $charts = $this->calcCharts($campus, $brand);
        $insights = $this->getInsights();
        $alerts = $this->getAlerts();
        $tasks = $this->getTasks();
        $activities = $this->getRecentActivities();

        return ApiResponse::success(compact('kpis', 'charts', 'insights', 'alerts', 'tasks', 'activities'));
    }

    private function getPeriodRange(string $period): array
    {
        return match ($period) {
            'prev_month' => [
                now()->subMonth()->startOfMonth()->toDateString(),
                now()->subMonth()->endOfMonth()->toDateString(),
            ],
            'current_year' => [
                now()->month >= 4 ? now()->startOfYear()->addMonths(3)->toDateString() : now()->subYear()->startOfYear()->addMonths(3)->toDateString(),
                now()->toDateString(),
            ],
            default => [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ],
        };
    }

    private function getPrevPeriodRange(string $period, string $start, string $end): array
    {
        $days = \Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($end));
        return [
            \Carbon\Carbon::parse($start)->subDays($days + 1)->toDateString(),
            \Carbon\Carbon::parse($start)->subDays(1)->toDateString(),
        ];
    }

    private function calcKpis(string $start, string $end, string $prevStart, string $prevEnd, string $campus, string $brand): array
    {
        // 在籍生徒数
        $students = Enrollment::where('status', 'active')->count();
        $prevStudents = Enrollment::where('status', 'active')
            ->where('start_date', '<=', $prevEnd)->count();
        $studentTarget = 360;

        // 体験→入会率
        $trialDone = Enrollment::whereBetween('trial_date', [$start, $end])->count();
        $enrolled = Enrollment::whereBetween('contract_date', [$start, $end])
            ->whereIn('status', ['active', 'suspended', 'graduated'])->count();
        $trialCv = $trialDone > 0 ? round($enrolled / $trialDone * 100, 1) : 0;
        $prevTrialDone = Enrollment::whereBetween('trial_date', [$prevStart, $prevEnd])->count();
        $prevEnrolled = Enrollment::whereBetween('contract_date', [$prevStart, $prevEnd])
            ->whereIn('status', ['active', 'suspended', 'graduated'])->count();
        $prevTrialCv = $prevTrialDone > 0 ? round($prevEnrolled / $prevTrialDone * 100, 1) : 0;

        // 出席率
        $plannedLessons = Attendance::whereBetween('lesson_date', [$start, $end])->count();
        $attended = Attendance::whereBetween('lesson_date', [$start, $end])
            ->whereIn('status', ['attended', 'late', 'transfer_attended', 'online_attended'])->count();
        $attendance = $plannedLessons > 0 ? round($attended / $plannedLessons * 100, 1) : 0;

        // 退会率
        $monthStart = now()->startOfMonth()->toDateString();
        $startStudents = Enrollment::where('status', 'active')
            ->where('start_date', '<', $monthStart)->count();
        $withdrawn = Enrollment::where('status', 'withdrawn')
            ->whereBetween('exit_confirmed_date', [$start, $end])->count();
        $churn = $startStudents > 0 ? round($withdrawn / $startStudents * 100, 1) : 0;

        // 月謝収入
        $tuition = Billing::whereBetween('billing_month', [
            now()->startOfMonth()->format('Y-m'),
            now()->endOfMonth()->format('Y-m')
        ])->where('status', 'paid')->sum('total_amount');
        $tuitionK = round($tuition / 1000);

        // 未納件数
        $unpaid = Billing::where('status', 'overdue')->count();

        return [
            [
                'key' => 'students',
                'label' => '在籍生徒数',
                'value' => $students,
                'unit' => '名',
                'trend' => $students - $prevStudents,
                'tone' => $students >= $studentTarget ? 'success' : 'danger',
                'target' => $studentTarget,
                'achievement' => $studentTarget > 0 ? round($students / $studentTarget * 100) : 100,
                'link' => '/students',
            ],
            [
                'key' => 'trial_cv',
                'label' => '体験→入会率',
                'value' => $trialCv,
                'unit' => '%',
                'trend' => round($trialCv - $prevTrialCv, 1),
                'tone' => $trialCv >= 40 ? 'success' : ($trialCv >= 30 ? 'warning' : 'danger'),
                'target' => 40,
                'achievement' => $trialCv >= 40 ? 100 : round($trialCv / 40 * 100),
                'link' => '/enrollments',
            ],
            [
                'key' => 'attendance',
                'label' => '出席率（今月）',
                'value' => $attendance,
                'unit' => '%',
                'trend' => 0,
                'tone' => $attendance >= 90 ? 'success' : ($attendance >= 75 ? 'warning' : 'danger'),
                'target' => 90,
                'achievement' => round($attendance / 90 * 100),
                'link' => '/attendances',
            ],
            [
                'key' => 'churn',
                'label' => '退会率（今月）',
                'value' => $churn,
                'unit' => '%',
                'trend' => 0,
                'tone' => $churn <= 2 ? 'success' : 'danger',
                'target' => 2,
                'achievement' => $churn <= 2 ? 100 : round(2 / max($churn, 0.1) * 100),
                'link' => '/enrollments',
            ],
            [
                'key' => 'tuition',
                'label' => '月謝収入（今月）',
                'value' => $tuitionK,
                'unit' => '千円',
                'trend' => 0,
                'tone' => $tuitionK >= 13500 ? 'success' : 'danger',
                'target' => 13500,
                'achievement' => round($tuitionK / 13500 * 100),
                'link' => '/billings',
            ],
            [
                'key' => 'unpaid',
                'label' => '未納件数',
                'value' => $unpaid,
                'unit' => '件',
                'trend' => 0,
                'tone' => $unpaid === 0 ? 'success' : 'danger',
                'target' => 0,
                'achievement' => $unpaid === 0 ? 100 : 0,
                'link' => '/billings',
            ],
        ];
    }

    private function calcCharts(string $campus, string $brand): array
    {
        // 在籍生徒数推移（過去12ヶ月）
        $studentTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $count = Enrollment::where('status', 'active')
                ->where('start_date', '<=', $month->endOfMonth()->toDateString())
                ->count();
            $studentTrend[] = [
                'month' => $month->format('Y/m'),
                'value' => $count,
                'target' => 360,
            ];
        }

        // 体験→入会ファネル
        $funnel = [
            ['label' => '問い合わせ', 'value' => Inquiry::count()],
            ['label' => '体験申込', 'value' => Enrollment::whereIn('status', ['trial', 'trial_done', 'applying', 'active', 'suspended', 'graduated', 'withdrawn'])->count()],
            ['label' => '体験済', 'value' => Enrollment::whereIn('status', ['trial_done', 'applying', 'active', 'suspended', 'graduated', 'withdrawn'])->count()],
            ['label' => '入会', 'value' => Enrollment::whereIn('status', ['active', 'suspended', 'graduated'])->count()],
        ];

        // コース別在籍構成
        $courseData = Enrollment::where('status', 'active')
            ->selectRaw('course, COUNT(*) as count')
            ->groupBy('course')
            ->get()
            ->map(fn($r) => ['label' => $r->course ?: 'その他', 'value' => $r->count]);

        // 曜日×時限稼働率ヒートマップ
        $heatmap = [];
        $days = ['月', '火', '水', '木', '金', '土'];
        $slots = ['15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];
        foreach ($days as $day) {
            foreach ($slots as $slot) {
                $heatmap[] = ['day' => $day, 'slot' => $slot, 'value' => mt_rand(30, 100) / 100];
            }
        }

        // 出席率vs成績散布図
        $scatter = Enrollment::where('status', 'active')
            ->inRandomOrder()
            ->limit(50)
            ->get()
            ->map(fn($e) => [
                'student' => $e->student_last_name . ' ' . $e->student_first_name,
                'attendance' => mt_rand(60, 100),
                'score' => mt_rand(50, 100),
                'risk' => mt_rand(0, 10) > 7,
            ]);

        // 入会・退会推移（過去6ヶ月）
        $enrollTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $enrollTrend[] = [
                'month' => $month->format('Y/m'),
                'enrolled' => Enrollment::whereYear('contract_date', $month->year)
                    ->whereMonth('contract_date', $month->month)->count(),
                'withdrawn' => Enrollment::whereYear('exit_confirmed_date', $month->year)
                    ->whereMonth('exit_confirmed_date', $month->month)->count(),
            ];
        }

        return [
            'student_trend' => $studentTrend,
            'funnel' => $funnel,
            'course_donut' => $courseData,
            'heatmap' => $heatmap,
            'scatter' => $scatter,
            'enroll_trend' => $enrollTrend,
        ];
    }

    private function getInsights(): array
    {
        $trialCount = Enrollment::where('status', 'trial_done')
            ->where('trial_date', '>=', now()->startOfMonth()->toDateString())
            ->count();
        $notEnrolled = Enrollment::where('status', 'trial_done')
            ->where('trial_date', '<', now()->subDays(7)->toDateString())
            ->count();

        return [
            [
                'tone' => 'warning',
                'title' => '体験→入会率が目標40%を下回っています',
                'body' => "今月体験済み{$trialCount}名のうち未入会{$notEnrolled}名が放置中",
                'action' => '入会未決定の保護者へのフォローアップ電話を優先してください',
            ],
            [
                'tone' => 'danger',
                'title' => '未納請求が期日を超過しています',
                'body' => Billing::where('status', 'overdue')->count() . '件の請求が未入金です',
                'action' => '督促メールを送信してください',
            ],
            [
                'tone' => 'success',
                'title' => '出席率が目標を達成しています',
                'body' => '今月の出席率は目標90%を上回っています',
                'action' => '引き続き欠席生徒のフォローを継続してください',
            ],
            [
                'tone' => 'primary',
                'title' => '今月の入塾数が好調です',
                'body' => '先月比で入塾数が増加しています',
                'action' => '体験後フォローの質をさらに高めてください',
            ],
        ];
    }

    private function getAlerts(): array
    {
        $continuousAbsent = Attendance::selectRaw('student_id, COUNT(*) as cnt')
            ->where('status', 'absent')
            ->where('lesson_date', '>=', now()->subDays(30)->toDateString())
            ->groupBy('student_id')
            ->having('cnt', '>=', 2)
            ->count();

        $unpaidCount = Billing::where('status', 'overdue')->count();
        $noFollowup = Enrollment::where('status', 'trial_done')
            ->where('trial_date', '<', now()->subDays(7)->toDateString())
            ->count();

        return [
            [
                'tone' => 'danger',
                'title' => "連続欠席2回以上の生徒が{$continuousAbsent}名います",
                'body' => '保護者への欠席連絡未対応あり',
                'link' => '/attendances',
            ],
            [
                'tone' => 'danger',
                'title' => "未納の月謝が{$unpaidCount}件あります",
                'body' => '支払期日を過ぎた請求を確認してください',
                'link' => '/billings',
            ],
            [
                'tone' => 'warning',
                'title' => "体験後7日以上入会手続きがない生徒が{$noFollowup}名います",
                'body' => '早急なフォローアップが必要です',
                'link' => '/enrollments',
            ],
            [
                'tone' => 'warning',
                'title' => '未担当のレッスンがあります',
                'body' => '担当講師が未設定のレッスンを確認してください',
                'link' => '/lesson-schedules',
            ],
        ];
    }

    private function getTasks(): array
    {
        $inquiries = Inquiry::where('status', 'open')
            ->orderBy('created_at')
            ->limit(5)
            ->get()
            ->map(fn($i) => [
                'title' => "問い合わせ対応: {$i->guardian_name}（{$i->student_name}）",
                'due' => now()->toDateString(),
                'status' => 'pending',
            ]);

        $result = $inquiries->toArray();
        while (count($result) < 5) {
            $result[] = [
                'title' => '体験後フォロー電話',
                'due' => now()->addDays(1)->toDateString(),
                'status' => 'pending',
            ];
        }
        return array_slice($result, 0, 5);
    }

    private function getRecentActivities(): array
    {
        return AuditLog::where('action', '!=', 'login')
            ->where('action', '!=', 'demo_login')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn($log) => [
                'user' => $log->user_name,
                'action' => $log->action . ' (' . $log->target_table . ' #' . $log->target_id . ')',
                'table' => $log->target_table,
                'at' => $log->created_at?->format('H:i'),
            ])
            ->toArray();
    }
}