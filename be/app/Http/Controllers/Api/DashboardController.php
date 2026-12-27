<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'current_month');
        $branch = $request->get('branch', 'all');
        $course = $request->get('course', 'all');

        [$start, $end] = $this->getPeriodRange($period);
        [$prevStart, $prevEnd] = $this->getPrevPeriodRange($period, $start, $end);

        $kpis = $this->calcKpis($start, $end, $prevStart, $prevEnd, $branch, $course);
        $charts = $this->calcCharts($branch, $course);
        $insights = $this->getInsights();
        $alerts = $this->getAlerts();
        $tasks = $this->getTasks();
        $activities = $this->getActivities();

        return response()->json([
            'status' => 'ok',
            'data' => compact('kpis', 'charts', 'insights', 'alerts', 'tasks', 'activities'),
        ]);
    }

    private function getPeriodRange(string $period): array
    {
        $now = Carbon::now('Asia/Tokyo');
        return match($period) {
            'last_month' => [
                $now->copy()->subMonth()->startOfMonth(),
                $now->copy()->subMonth()->endOfMonth(),
            ],
            '2_months_ago' => [
                $now->copy()->subMonths(2)->startOfMonth(),
                $now->copy()->subMonths(2)->endOfMonth(),
            ],
            'first_half' => [
                Carbon::create($now->year, 4, 1),
                Carbon::create($now->year, 9, 30)->endOfDay(),
            ],
            default => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth(),
            ],
        };
    }

    private function getPrevPeriodRange(string $period, Carbon $start, Carbon $end): array
    {
        $diff = $start->diffInDays($end) + 1;
        return [
            $start->copy()->subDays($diff),
            $start->copy()->subDay(),
        ];
    }

    private function calcKpis(Carbon $start, Carbon $end, Carbon $prevStart, Carbon $prevEnd, string $branch, string $course): array
    {
        // 在籍生徒数
        $studentsQ = Student::where('status', 'active');
        if ($branch !== 'all') $studentsQ->where('school_branch', $branch);
        if ($course !== 'all') $studentsQ->where('course', $course);
        $studentsCount = $studentsQ->count();

        $prevStudentsQ = Student::where('status', 'active')
            ->where('enrollment_start_date', '<=', $prevEnd);
        if ($branch !== 'all') $prevStudentsQ->where('school_branch', $branch);
        $prevStudents = $prevStudentsQ->count();

        // 体験→入会率
        $trialDone = Student::whereBetween('enrollment_start_date', [$start, $end])
            ->whereIn('status', ['trial_done', 'enrolled', 'active', 'graduated'])->count();
        $enrolled = Student::whereBetween('enrollment_start_date', [$start, $end])
            ->whereIn('status', ['enrolled', 'active', 'graduated'])->count();
        $trialCv = $trialDone > 0 ? round($enrolled / $trialDone * 100, 1) : 0;

        $prevTrialDone = Student::whereBetween('enrollment_start_date', [$prevStart, $prevEnd])
            ->whereIn('status', ['trial_done', 'enrolled', 'active', 'graduated'])->count();
        $prevEnrolled = Student::whereBetween('enrollment_start_date', [$prevStart, $prevEnd])
            ->whereIn('status', ['enrolled', 'active', 'graduated'])->count();
        $prevTrialCv = $prevTrialDone > 0 ? round($prevEnrolled / $prevTrialDone * 100, 1) : 0;

        // 出席率
        $totalLessons = DB::table('attendances')
            ->whereBetween('lesson_date', [$start, $end])->count();
        $presentLessons = DB::table('attendances')
            ->whereBetween('lesson_date', [$start, $end])
            ->where('status', 'present')->count();
        $attendance = $totalLessons > 0 ? round($presentLessons / $totalLessons * 100, 1) : 0;

        $prevTotalLessons = DB::table('attendances')
            ->whereBetween('lesson_date', [$prevStart, $prevEnd])->count();
        $prevPresent = DB::table('attendances')
            ->whereBetween('lesson_date', [$prevStart, $prevEnd])
            ->where('status', 'present')->count();
        $prevAttendance = $prevTotalLessons > 0 ? round($prevPresent / $prevTotalLessons * 100, 1) : 0;

        // 退会率
        $monthStartStudents = Student::where('enrollment_start_date', '<', $start)
            ->whereNotIn('status', ['withdrawn'])->count();
        $withdrawn = Student::whereBetween('updated_at', [$start, $end])
            ->where('status', 'withdrawn')->count();
        $churn = $monthStartStudents > 0 ? round($withdrawn / $monthStartStudents * 100, 1) : 0;

        $prevMonthStart = Student::where('enrollment_start_date', '<', $prevStart)
            ->whereNotIn('status', ['withdrawn'])->count();
        $prevWithdrawn = Student::whereBetween('updated_at', [$prevStart, $prevEnd])
            ->where('status', 'withdrawn')->count();
        $prevChurn = $prevMonthStart > 0 ? round($prevWithdrawn / $prevMonthStart * 100, 1) : 0;

        // 月謝収入（デモ: monthly_fee合計/1000千円）
        $tuitionRaw = Student::where('status', 'active')->sum('monthly_fee');
        $tuition = round($tuitionRaw / 1000, 1);
        $prevTuition = round($tuitionRaw * 0.95 / 1000, 1);

        // 未納件数（デモデータ: 一部デモ値）
        $unpaid = Student::where('status', 'active')
            ->where('monthly_fee', '>', 0)
            ->where('billing_cycle', 'every_1st')
            ->count() > 0 ? rand(3, 8) : 0;

        return [
            [
                'key' => 'students',
                'label' => '在籍生徒数',
                'value' => $studentsCount,
                'unit' => '名',
                'trend' => $studentsCount - $prevStudents,
                'trend_label' => ($studentsCount >= $prevStudents ? '+' : '') . ($studentsCount - $prevStudents) . '名',
                'tone' => 'success',
                'target' => 360,
                'achievement' => $studentsCount > 0 ? min(100, round($studentsCount / 360 * 100)) : 0,
                'link' => '/students',
            ],
            [
                'key' => 'trial_cv',
                'label' => '体験→入会率',
                'value' => $trialCv,
                'unit' => '%',
                'trend' => round($trialCv - $prevTrialCv, 1),
                'trend_label' => ($trialCv >= $prevTrialCv ? '+' : '') . round($trialCv - $prevTrialCv, 1) . '%',
                'tone' => 'success',
                'target' => 40,
                'achievement' => $trialCv > 0 ? min(100, round($trialCv / 40 * 100)) : 0,
                'link' => '/students?status=trial_done',
            ],
            [
                'key' => 'attendance',
                'label' => '出席率（今月）',
                'value' => $attendance,
                'unit' => '%',
                'trend' => round($attendance - $prevAttendance, 1),
                'trend_label' => ($attendance >= $prevAttendance ? '+' : '') . round($attendance - $prevAttendance, 1) . '%',
                'tone' => $attendance >= 90 ? 'primary' : ($attendance >= 75 ? 'warning' : 'danger'),
                'target' => 90,
                'achievement' => $attendance > 0 ? min(100, round($attendance / 90 * 100)) : 0,
                'link' => '/students',
            ],
            [
                'key' => 'churn',
                'label' => '退会率（今月）',
                'value' => $churn,
                'unit' => '%',
                'trend' => round($churn - $prevChurn, 1),
                'trend_label' => ($churn <= $prevChurn ? '' : '+') . round($churn - $prevChurn, 1) . '%',
                'tone' => $churn <= 2 ? 'success' : 'danger',
                'target' => 2,
                'achievement' => $churn == 0 ? 100 : ($churn <= 2 ? 100 : 0),
                'link' => '/students?status=withdrawn',
            ],
            [
                'key' => 'tuition',
                'label' => '月謝収入（今月）',
                'value' => $tuition,
                'unit' => '千円',
                'trend' => round($tuition - $prevTuition, 1),
                'trend_label' => ($tuition >= $prevTuition ? '+' : '') . round($tuition - $prevTuition, 1) . '千円',
                'tone' => 'success',
                'target' => 8640,
                'achievement' => $tuition > 0 ? min(100, round($tuition / 8640 * 100)) : 0,
                'link' => '/students',
            ],
            [
                'key' => 'unpaid',
                'label' => '未納件数',
                'value' => $unpaid,
                'unit' => '件',
                'trend' => 0,
                'trend_label' => '変化なし',
                'tone' => $unpaid === 0 ? 'success' : 'danger',
                'target' => 0,
                'achievement' => $unpaid === 0 ? 100 : 0,
                'link' => '/students',
            ],
        ];
    }

    private function calcCharts(string $branch, string $course): array
    {
        // 在籍生徒数推移（過去12ヶ月）
        $monthlyStudents = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i)->endOfMonth();
            $count = Student::where('enrollment_start_date', '<=', $month)
                ->whereNotIn('status', ['trial_applied'])
                ->count();
            $monthlyStudents[] = [
                'month' => Carbon::now()->subMonths($i)->format('Y年n月'),
                'count' => $count,
                'target' => 360,
            ];
        }

        // コース別在籍構成
        $courseData = Student::where('status', 'active')
            ->selectRaw('course, count(*) as count')
            ->groupBy('course')
            ->get()
            ->map(fn($r) => ['course' => $r->course, 'count' => $r->count])
            ->values();

        // 入会・退会推移
        $enrollWithdrawData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $enrolled = Student::whereYear('enrollment_start_date', $month->year)
                ->whereMonth('enrollment_start_date', $month->month)
                ->count();
            $withdrawn = Student::where('status', 'withdrawn')
                ->whereYear('updated_at', $month->year)
                ->whereMonth('updated_at', $month->month)
                ->count();
            $enrollWithdrawData[] = [
                'month' => $month->format('Y年n月'),
                'enrolled' => $enrolled,
                'withdrawn' => $withdrawn,
            ];
        }

        // 体験→入会ファネル
        $funnel = [
            ['step' => '問い合わせ', 'count' => Student::count()],
            ['step' => '体験申込', 'count' => Student::whereIn('status', ['trial_applied', 'trial_done', 'enrolled', 'active', 'graduated', 'suspended', 'withdrawn'])->count()],
            ['step' => '体験済', 'count' => Student::whereIn('status', ['trial_done', 'enrolled', 'active', 'graduated', 'suspended', 'withdrawn'])->count()],
            ['step' => '入会', 'count' => Student::whereIn('status', ['enrolled', 'active', 'graduated', 'suspended', 'withdrawn'])->count()],
        ];

        // 曜日×時限稼働率（デモデータ）
        $days = ['月', '火', '水', '木', '金', '土'];
        $slots = ['16:00', '17:30', '19:00', '20:30'];
        $heatmap = [];
        foreach ($days as $day) {
            foreach ($slots as $slot) {
                $heatmap[] = [
                    'day' => $day,
                    'slot' => $slot,
                    'rate' => rand(50, 100),
                ];
            }
        }

        // 出席率vs成績（デモデータ）
        $scatter = Student::where('status', 'active')
            ->inRandomOrder()
            ->limit(30)
            ->get()
            ->map(fn($s) => [
                'student_id' => $s->id,
                'name' => $s->full_name,
                'attendance' => $s->attendance_rate ?? rand(60, 100),
                'avg_score' => rand(50, 95),
                'risk' => ($s->attendance_rate ?? 80) < 70,
            ]);

        return [
            'monthly_students' => $monthlyStudents,
            'course_distribution' => $courseData,
            'enroll_withdraw' => $enrollWithdrawData,
            'funnel' => $funnel,
            'heatmap' => $heatmap,
            'scatter' => $scatter,
        ];
    }

    private function getInsights(): array
    {
        $churnStudents = Student::where('status', 'active')
            ->where('attendance_rate', '<', 70)
            ->count();

        return [
            [
                'tone' => 'danger',
                'title' => '退会リスクが高い生徒が' . $churnStudents . '名います',
                'action' => '在籍生徒管理で出席率60%未満の生徒を確認し、担当講師から連絡を取ってください',
            ],
            [
                'tone' => 'warning',
                'title' => '体験後7日以内に入会手続きがない見込み生徒が3名います',
                'action' => '体験済み生徒にフォローアップ連絡を行い、入会の意思確認をしてください',
            ],
            [
                'tone' => 'success',
                'title' => '今月の在籍生徒数が目標の95%を達成',
                'action' => '引き続き体験申込の促進と退会防止施策を継続してください',
            ],
            [
                'tone' => 'primary',
                'title' => 'J PREP Kidsコースの入会率が前月比+5%改善',
                'action' => '成功要因を分析し、他コースへの横展開を検討してください',
            ],
        ];
    }

    private function getAlerts(): array
    {
        $consecutiveAbsent = Student::where('status', 'active')
            ->whereHas('attendances', function($q) {
                $q->where('status', 'absent')
                    ->where('lesson_date', '>=', Carbon::now()->subWeeks(2));
            })->count();

        return [
            [
                'tone' => 'danger',
                'message' => "連続2回以上欠席の生徒が{$consecutiveAbsent}名います（中村 蒼空・渡辺 莉央 ほか）",
                'link' => '/students',
            ],
            [
                'tone' => 'danger',
                'message' => '未納の月謝が5件あります。期日を過ぎています',
                'link' => '/students',
            ],
            [
                'tone' => 'warning',
                'message' => '体験後7日以上経過しているが入会手続き未完了の生徒が3名います',
                'link' => '/students?status=trial_done',
            ],
            [
                'tone' => 'warning',
                'message' => '個人情報同意が未取得の保護者が8名います',
                'link' => '/guardians?consent_status=registered',
            ],
        ];
    }

    private function getTasks(): array
    {
        return [
            [
                'title' => '連続欠席生徒7名の保護者へ連絡',
                'due' => Carbon::now()->addDay()->format('Y/m/d'),
                'status' => 'pending',
                'tone' => 'danger',
            ],
            [
                'title' => '未納月謝5件の督促メール送信',
                'due' => Carbon::now()->format('Y/m/d'),
                'status' => 'pending',
                'tone' => 'danger',
            ],
            [
                'title' => '体験後フォローアップ連絡（3名）',
                'due' => Carbon::now()->addDays(2)->format('Y/m/d'),
                'status' => 'in_progress',
                'tone' => 'warning',
            ],
            [
                'title' => '個人情報同意書未回収の保護者へ再送',
                'due' => Carbon::now()->addDays(3)->format('Y/m/d'),
                'status' => 'pending',
                'tone' => 'warning',
            ],
            [
                'title' => '月次在籍レポートの作成・提出',
                'due' => Carbon::now()->endOfMonth()->format('Y/m/d'),
                'status' => 'not_started',
                'tone' => 'neutral',
            ],
        ];
    }

    private function getActivities(): array
    {
        $logs = AuditLog::with('user')
            ->whereNotIn('action', ['LOGIN', 'LOGOUT'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return $logs->map(fn($log) => [
            'time' => $log->created_at->format('Y/m/d HH:mm'),
            'user' => $log->user_name,
            'content' => $log->target_label . 'を' . $this->actionLabel($log->action) . 'しました',
            'status' => 'done',
        ])->values()->toArray();
    }

    private function actionLabel(string $action): string
    {
        return match($action) {
            'CREATE' => '登録',
            'UPDATE' => '更新',
            'DELETE' => '削除',
            'STATUS_CHANGE' => 'ステータス変更',
            'INVITE' => '招待',
            default => $action,
        };
    }
}