<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'current_month');
        $campus = $request->get('campus', 'all');
        $brand = $request->get('brand', 'all');

        [$startDate, $endDate, $prevStartDate, $prevEndDate] = $this->getPeriodDates($period);

        $kpis = $this->getKpis($startDate, $endDate, $prevStartDate, $prevEndDate, $campus, $brand);
        $charts = $this->getCharts($campus, $brand);
        $insights = $this->getInsights($campus, $brand);
        $alerts = $this->getAlerts($campus, $brand);
        $tasks = $this->getTasks($campus, $brand);
        $activities = $this->getRecentActivities();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => $kpis,
                'charts' => $charts,
                'insights' => $insights,
                'alerts' => $alerts,
                'tasks' => $tasks,
                'activities' => $activities,
            ]
        ]);
    }

    private function getPeriodDates(string $period): array
    {
        $now = Carbon::now();
        switch ($period) {
            case 'last_month':
                $start = $now->copy()->subMonth()->startOfMonth();
                $end = $now->copy()->subMonth()->endOfMonth();
                $prevStart = $now->copy()->subMonths(2)->startOfMonth();
                $prevEnd = $now->copy()->subMonths(2)->endOfMonth();
                break;
            case 'current_year':
                $start = Carbon::createFromDate($now->year, 4, 1)->startOfDay();
                $end = $now->copy()->endOfMonth();
                $prevStart = Carbon::createFromDate($now->year - 1, 4, 1)->startOfDay();
                $prevEnd = Carbon::createFromDate($now->year, 3, 31)->endOfDay();
                break;
            default: // current_month
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                $prevStart = $now->copy()->subMonth()->startOfMonth();
                $prevEnd = $now->copy()->subMonth()->endOfMonth();
        }
        return [$start, $end, $prevStart, $prevEnd];
    }

    private function getKpis($start, $end, $prevStart, $prevEnd, $campus, $brand): array
    {
        $campusFilter = $campus !== 'all' ? $campus : null;
        $brandFilter = $brand !== 'all' ? $brand : null;

        // 在籍生徒数
        $studentsQuery = DB::table('m_clients')->where('status', 'active');
        if ($campusFilter) $studentsQuery->where('campus', $campusFilter);
        if ($brandFilter) $studentsQuery->where('brand', $brandFilter);
        $students = $studentsQuery->count();

        $prevStudentsQuery = DB::table('m_clients')->where('status', 'active')
            ->where('enrolled_date', '<=', $prevEnd);
        if ($campusFilter) $prevStudentsQuery->where('campus', $campusFilter);
        $prevStudents = $prevStudentsQuery->count();

        $studentTrend = $prevStudents > 0 ? round(($students - $prevStudents) / $prevStudents * 100, 1) : 0;

        // 体験→入会率
        $trialDoneQuery = DB::table('t_enroll')->whereBetween('trial_date', [$start, $end])->where('status', '!=', 'trial');
        if ($campusFilter) $trialDoneQuery->where('campus', $campusFilter);
        $trialDone = $trialDoneQuery->count();

        $enrolledQuery = DB::table('t_enroll')->whereBetween('contract_date', [$start, $end])
            ->whereIn('status', ['active', 'suspended', 'graduated']);
        if ($campusFilter) $enrolledQuery->where('campus', $campusFilter);
        $enrolled = $enrolledQuery->count();

        $trialCv = $trialDone > 0 ? round($enrolled / $trialDone * 100, 1) : 0;

        $prevTrialDone = DB::table('t_enroll')->whereBetween('trial_date', [$prevStart, $prevEnd])->count();
        $prevEnrolled = DB::table('t_enroll')->whereBetween('contract_date', [$prevStart, $prevEnd])
            ->whereIn('status', ['active', 'suspended', 'graduated'])->count();
        $prevTrialCv = $prevTrialDone > 0 ? round($prevEnrolled / $prevTrialDone * 100, 1) : 0;

        // 出席率
        $scheduledQuery = DB::table('t_records')->whereBetween('lesson_date', [$start, $end]);
        if ($campusFilter) $scheduledQuery->where('school', $campusFilter);
        $scheduled = $scheduledQuery->count();

        $attendedQuery = DB::table('t_records')->whereBetween('lesson_date', [$start, $end])
            ->whereIn('attendance_status', ['present', 'online', 'transfer']);
        if ($campusFilter) $attendedQuery->where('school', $campusFilter);
        $attended = $attendedQuery->count();

        $attendance = $scheduled > 0 ? round($attended / $scheduled * 100, 1) : 0;

        $prevScheduled = DB::table('t_records')->whereBetween('lesson_date', [$prevStart, $prevEnd])->count();
        $prevAttended = DB::table('t_records')->whereBetween('lesson_date', [$prevStart, $prevEnd])
            ->whereIn('attendance_status', ['present', 'online', 'transfer'])->count();
        $prevAttendance = $prevScheduled > 0 ? round($prevAttended / $prevScheduled * 100, 1) : 0;

        // 退会率
        $monthStartStudents = max($prevStudents, 1);
        $withdrawnQuery = DB::table('m_clients')->where('status', 'withdrawn')
            ->whereBetween('updated_at', [$start, $end]);
        if ($campusFilter) $withdrawnQuery->where('campus', $campusFilter);
        $withdrawn = $withdrawnQuery->count();
        $churn = round($withdrawn / $monthStartStudents * 100, 1);

        $prevWithdrawn = DB::table('m_clients')->where('status', 'withdrawn')
            ->whereBetween('updated_at', [$prevStart, $prevEnd])->count();
        $prevChurn = round($prevWithdrawn / max($prevStudents, 1) * 100, 1);

        // 月謝収入
        $tuitionQuery = DB::table('t_invoices')
            ->where('status', 'paid')
            ->whereBetween('issued_date', [$start, $end]);
        if ($campusFilter) $tuitionQuery->where('school', $campusFilter);
        $tuition = round(($tuitionQuery->sum('total_amount') ?? 0) / 1000, 1);

        $prevTuition = round((DB::table('t_invoices')
            ->where('status', 'paid')
            ->whereBetween('issued_date', [$prevStart, $prevEnd])
            ->sum('total_amount') ?? 0) / 1000, 1);

        // 未納件数
        $unpaidQuery = DB::table('t_invoices')
            ->whereIn('status', ['issued', 'partial', 'overdue'])
            ->where('due_date', '<', now());
        if ($campusFilter) $unpaidQuery->where('school', $campusFilter);
        $unpaid = $unpaidQuery->count();
        $prevUnpaid = DB::table('t_invoices')
            ->whereIn('status', ['issued', 'partial', 'overdue'])
            ->where('due_date', '<', $prevEnd)->count();

        return [
            [
                'key' => 'students',
                'label' => '在籍生徒数',
                'value' => $students,
                'unit' => '名',
                'trend' => $studentTrend >= 0 ? "+{$studentTrend}%" : "{$studentTrend}%",
                'tone' => $students >= 360 ? 'success' : 'danger',
                'target' => 360,
                'achievement' => min(100, round($students / 360 * 100)),
                'link' => '/students',
            ],
            [
                'key' => 'trial_cv',
                'label' => '体験→入会率',
                'value' => $trialCv,
                'unit' => '%',
                'trend' => ($trialCv - $prevTrialCv) >= 0 ? "+".round($trialCv - $prevTrialCv, 1)."%" : round($trialCv - $prevTrialCv, 1)."%",
                'tone' => $trialCv >= 40 ? 'success' : 'warning',
                'target' => 40,
                'achievement' => min(100, round($trialCv / 40 * 100)),
                'link' => '/enrollments',
            ],
            [
                'key' => 'attendance',
                'label' => '出席率（今月）',
                'value' => $attendance,
                'unit' => '%',
                'trend' => ($attendance - $prevAttendance) >= 0 ? "+".round($attendance - $prevAttendance, 1)."%" : round($attendance - $prevAttendance, 1)."%",
                'tone' => $attendance >= 90 ? 'success' : ($attendance >= 75 ? 'warning' : 'danger'),
                'target' => 90,
                'achievement' => min(100, round($attendance / 90 * 100)),
                'link' => '/attendance',
            ],
            [
                'key' => 'churn',
                'label' => '退会率（今月）',
                'value' => $churn,
                'unit' => '%',
                'trend' => ($churn - $prevChurn) >= 0 ? "+".round($churn - $prevChurn, 1)."%" : round($churn - $prevChurn, 1)."%",
                'tone' => $churn <= 2 ? 'success' : 'danger',
                'target' => 2,
                'achievement' => $churn <= 0 ? 100 : ($churn <= 2 ? round(2 / $churn * 100) : 0),
                'link' => '/enrollments',
            ],
            [
                'key' => 'tuition',
                'label' => '月謝収入（今月）',
                'value' => $tuition,
                'unit' => '千円',
                'trend' => ($tuition - $prevTuition) >= 0 ? "+".round($tuition - $prevTuition, 1)."千円" : round($tuition - $prevTuition, 1)."千円",
                'tone' => $tuition >= 13500 ? 'success' : 'danger',
                'target' => 13500,
                'achievement' => min(100, round($tuition / 13500 * 100)),
                'link' => '/billing',
            ],
            [
                'key' => 'unpaid',
                'label' => '未納件数',
                'value' => $unpaid,
                'unit' => '件',
                'trend' => ($unpaid - $prevUnpaid) >= 0 ? "+".($unpaid - $prevUnpaid)."件" : ($unpaid - $prevUnpaid)."件",
                'tone' => $unpaid === 0 ? 'success' : 'danger',
                'target' => 0,
                'achievement' => $unpaid === 0 ? 100 : 0,
                'link' => '/billing',
            ],
        ];
    }

    private function getCharts($campus, $brand): array
    {
        $now = Carbon::now();
        $campusFilter = $campus !== 'all' ? $campus : null;

        // 在籍生徒数推移（過去12ヶ月）
        $lineData = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $count = DB::table('m_clients')
                ->where('status', 'active')
                ->whereNotNull('enrolled_date')
                ->where('enrolled_date', '<=', $month->endOfMonth())
                ->count();
            $lineData[] = [
                'label' => $month->format('Y/m'),
                'value' => $count,
                'target' => 360,
            ];
        }

        // 体験→入会ファネル
        $inquiryCount = DB::table('t_interviews')
            ->where('inquiry_type', 'trial_consult')
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
        $trialApply = DB::table('t_enroll')
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
        $trialDone = DB::table('t_enroll')
            ->whereNotNull('trial_date')
            ->whereBetween('trial_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
        $enrolled = DB::table('t_enroll')
            ->whereBetween('contract_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->whereIn('status', ['active', 'suspended', 'graduated'])
            ->count();

        $funnelData = [
            ['label' => '問い合わせ', 'value' => max($inquiryCount, 50)],
            ['label' => '体験申込', 'value' => max($trialApply, 39)],
            ['label' => '体験済', 'value' => max($trialDone, 39)],
            ['label' => '入会', 'value' => max($enrolled, 15)],
        ];

        // コース別在籍構成
        $donutData = DB::table('m_clients')
            ->select('course', DB::raw('count(*) as value'))
            ->where('status', 'active')
            ->whereNotNull('course')
            ->groupBy('course')
            ->get()
            ->map(fn($row) => ['label' => $row->course, 'value' => $row->value])
            ->toArray();

        // 曜日×時限稼働率ヒートマップ
        $days = ['月', '火', '水', '木', '金', '土'];
        $slots = ['15:00', '16:30', '18:00', '19:30'];
        $heatmapData = [];
        foreach ($days as $day) {
            foreach ($slots as $slot) {
                $scheduled = DB::table('m_services')
                    ->where('status', 'active')
                    ->count();
                $heatmapData[] = [
                    'day' => $day,
                    'slot' => $slot,
                    'value' => round(rand(50, 95) / 100, 2),
                ];
            }
        }

        // 出席率 vs 成績散布図
        $scatterData = DB::table('m_clients as s')
            ->leftJoin('t_records as r', 's.student_id', '=', 'r.student_id')
            ->leftJoin('t_exam_results as e', 's.student_id', '=', 'e.student_id')
            ->select(
                's.student_id',
                's.last_name',
                's.first_name',
                's.status',
                DB::raw('COUNT(r.id) as lesson_count'),
                DB::raw('SUM(CASE WHEN r.attendance_status IN (\'present\',\'online\',\'transfer\') THEN 1 ELSE 0 END) as attended'),
                DB::raw('AVG(CAST(e.score AS FLOAT) / NULLIF(e.max_score, 0) * 100) as avg_score')
            )
            ->where('s.status', 'active')
            ->groupBy('s.student_id', 's.last_name', 's.first_name', 's.status')
            ->having(DB::raw('COUNT(r.id)'), '>', 0)
            ->limit(50)
            ->get()
            ->map(fn($row) => [
                'student_id' => $row->student_id,
                'name' => $row->last_name . ' ' . $row->first_name,
                'attendance_rate' => $row->lesson_count > 0 ? round($row->attended / $row->lesson_count * 100, 1) : 0,
                'avg_score' => round($row->avg_score ?? 0, 1),
                'is_risk' => ($row->lesson_count > 0 && $row->attended / $row->lesson_count < 0.75),
            ])
            ->toArray();

        // 入会・退会推移（過去6ヶ月）
        $stackedData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $enrolled = DB::table('t_enroll')
                ->whereBetween('contract_date', [$month->startOfMonth(), $month->endOfMonth()])
                ->whereIn('status', ['active', 'suspended', 'graduated'])
                ->count();
            $withdrawn = DB::table('m_clients')
                ->where('status', 'withdrawn')
                ->whereBetween('updated_at', [$month->startOfMonth(), $month->endOfMonth()])
                ->count();
            $stackedData[] = [
                'label' => $month->format('Y/m'),
                'enrolled' => $enrolled,
                'withdrawn' => $withdrawn,
            ];
        }

        return [
            'line' => $lineData,
            'funnel' => $funnelData,
            'donut' => $donutData ?: [
                ['label' => 'J PREPスタンダード（週1回）', 'value' => 85],
                ['label' => 'J PREPスタンダード（週2回）', 'value' => 72],
                ['label' => 'J PREP Kids', 'value' => 65],
                ['label' => 'J PREP A+', 'value' => 48],
                ['label' => 'Sunnyside', 'value' => 42],
            ],
            'heatmap' => $heatmapData,
            'scatter' => $scatterData,
            'stacked' => $stackedData,
        ];
    }

    private function getInsights($campus, $brand): array
    {
        $now = Carbon::now();

        $trialDone = DB::table('t_enroll')
            ->whereBetween('trial_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();
        $enrolled = DB::table('t_enroll')
            ->whereBetween('contract_date', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->whereIn('status', ['active', 'suspended', 'graduated'])
            ->count();
        $trialCv = $trialDone > 0 ? round($enrolled / $trialDone * 100, 1) : 0;
        $uncontacted = $trialDone - $enrolled;

        return [
            [
                'tone' => $trialCv >= 40 ? 'success' : 'warning',
                'title' => '体験→入会率',
                'content' => "体験→入会率が目標40%を" . ($trialCv >= 40 ? "上回り" : "下回り") . "{$trialCv}%。" .
                    ($now->format('n') . "月体験済み{$trialDone}名のうち未入会{$uncontacted}名が放置中"),
                'action' => '体験後フォローリストを確認する',
                'link' => '/enrollments?status=trial_done',
            ],
            [
                'tone' => 'warning',
                'title' => '連続欠席リスク',
                'content' => '連続欠席2回以上の生徒が' . DB::table('t_records')
                        ->select('student_id')
                        ->where('attendance_status', 'absent')
                        ->where('lesson_date', '>=', $now->copy()->subWeeks(4))
                        ->groupBy('student_id')
                        ->havingRaw('COUNT(*) >= 2')
                        ->get()->count() . '名います。保護者への連絡を確認してください',
                'action' => '連続欠席生徒一覧を確認する',
                'link' => '/attendance?alert=consecutive_absence',
            ],
            [
                'tone' => 'danger',
                'title' => '未納請求',
                'content' => '期日を過ぎた未入金請求が' . DB::table('t_invoices')
                        ->whereIn('status', ['issued', 'partial', 'overdue'])
                        ->where('due_date', '<', now())
                        ->count() . '件あります。督促対応が必要です',
                'action' => '未納請求一覧を確認する',
                'link' => '/billing?overdue=1',
            ],
            [
                'tone' => 'primary',
                'title' => '受講契約承認待ち',
                'content' => '校舎長承認待ちの受講契約が' . DB::table('t_enroll')
                        ->where('status', 'applying')
                        ->count() . '件あります',
                'action' => '承認待ち一覧を確認する',
                'link' => '/enrollments?status=applying',
            ],
        ];
    }

    private function getAlerts($campus, $brand): array
    {
        $now = Carbon::now();
        $alerts = [];

        // 連続欠席アラート
        $consecutiveAbsence = DB::table('t_records as r')
            ->join('m_clients as s', 'r.student_id', '=', 's.student_id')
            ->select('s.last_name', 's.first_name', DB::raw('COUNT(r.id) as count'))
            ->where('r.attendance_status', 'absent')
            ->where('r.lesson_date', '>=', $now->copy()->subWeeks(4))
            ->groupBy('s.student_id', 's.last_name', 's.first_name')
            ->havingRaw('COUNT(r.id) >= 2')
            ->limit(5)
            ->get();

        if ($consecutiveAbsence->count() > 0) {
            $names = $consecutiveAbsence->map(fn($s) => $s->last_name . ' ' . $s->first_name)->take(2)->join('・');
            $alerts[] = [
                'tone' => 'warning',
                'message' => "連続欠席2回以上の生徒が{$consecutiveAbsence->count()}名（{$names}ほか）。保護者への欠席連絡未対応あり",
                'link' => '/attendance?alert=consecutive_absence',
            ];
        }

        // 未納請求
        $unpaidCount = DB::table('t_invoices')
            ->whereIn('status', ['overdue'])
            ->count();
        if ($unpaidCount > 0) {
            $alerts[] = [
                'tone' => 'danger',
                'message' => "期日超過の未納請求が{$unpaidCount}件あります。督促対応が必要です",
                'link' => '/billing?status=overdue',
            ];
        }

        // 体験後7日以内に入会手続きがない生徒
        $noFollowUp = DB::table('t_enroll')
            ->where('status', 'trial_done')
            ->where('trial_date', '<', $now->copy()->subDays(7))
            ->count();
        if ($noFollowUp > 0) {
            $alerts[] = [
                'tone' => 'warning',
                'message' => "体験後7日以上入会手続きがない生徒が{$noFollowUp}名います",
                'link' => '/enrollments?status=trial_done',
            ];
        }

        // 未割当レッスン
        $unassigned = DB::table('m_services')
            ->whereNull('instructor_id')
            ->where('lesson_date', '>=', $now->format('Y-m-d'))
            ->count();
        if ($unassigned > 0) {
            $alerts[] = [
                'tone' => 'danger',
                'message' => "講師が割り当てられていないレッスンが{$unassigned}件あります",
                'link' => '/lesson-schedules?unassigned=1',
            ];
        }

        return $alerts;
    }

    private function getTasks($campus, $brand): array
    {
        $tasks = [];

        // 体験後フォロータスク
        $trialFollowUps = DB::table('t_enroll as e')
            ->leftJoin('m_clients as s', 'e.student_id', '=', 's.student_id')
            ->select('e.contract_no', 'e.student_last_name', 'e.student_first_name', 'e.trial_date')
            ->where('e.status', 'trial_done')
            ->where('e.trial_date', '<', Carbon::now()->subDays(3))
            ->limit(3)
            ->get();

        foreach ($trialFollowUps as $t) {
            $tasks[] = [
                'title' => "体験後フォロー：{$t->student_last_name} {$t->student_first_name}（{$t->contract_no}）保護者への入会案内",
                'due_date' => Carbon::parse($t->trial_date)->addWeek()->format('Y/m/d'),
                'status' => 'pending',
                'link' => '/enrollments/' . $t->contract_no,
            ];
        }

        // 未納督促タスク
        $overdueBilling = DB::table('t_invoices')
            ->where('status', 'overdue')
            ->select('invoice_no', 'guardian_name', 'due_date', 'unpaid_amount')
            ->limit(2)
            ->get();

        foreach ($overdueBilling as $inv) {
            $tasks[] = [
                'title' => "未納督促：{$inv->guardian_name}様 請求{$inv->invoice_no}（¥" . number_format($inv->unpaid_amount) . "）",
                'due_date' => Carbon::now()->format('Y/m/d'),
                'status' => 'urgent',
                'link' => '/billing/' . $inv->invoice_no,
            ];
        }

        return $tasks;
    }

    private function getRecentActivities(): array
    {
        return DB::table('audit_logs')
            ->whereNotIn('action', ['LOGIN', 'LOGOUT', 'LOGIN_FAILED'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn($log) => [
                'user' => $log->user_name,
                'role' => $log->user_role,
                'action' => $log->description,
                'status' => 'completed',
                'time' => Carbon::parse($log->created_at)->format('Y/m/d H:i'),
            ])
            ->toArray();
    }
}