import React, { useEffect, useState } from "react";
import {
  LineChart,
  Line,
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  Legend,
  ResponsiveContainer,
  FunnelChart,
  Funnel,
  LabelList,
} from "recharts";
import client from "../api/client";
import type { DashboardData, KpiItem } from "../types";

const TONE_STYLES: Record<string, string> = {
  success: "bg-green-50 border-green-200 text-green-700",
  danger: "bg-red-50 border-red-200 text-red-700",
  warning: "bg-yellow-50 border-yellow-200 text-yellow-700",
  primary: "bg-blue-50 border-blue-200 text-blue-700",
};

function KpiCard({ kpi }: { kpi: KpiItem }) {
  const trendColor = kpi.trend > 0 ? "text-green-600" : kpi.trend < 0 ? "text-red-600" : "text-gray-400";
  return (
    <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
      <div className="flex justify-between items-start mb-3">
        <span className="text-sm text-gray-500">{kpi.label}</span>
        <span className={`text-xs font-medium ${trendColor}`}>
          {kpi.trend > 0 ? `+${kpi.trend}` : kpi.trend}
        </span>
      </div>
      <div className="flex items-end gap-1 mb-2">
        <span className="text-3xl font-bold text-gray-900">{kpi.value.toLocaleString()}</span>
        <span className="text-sm text-gray-400 mb-1">{kpi.unit}</span>
      </div>
      <div className="flex items-center gap-2 text-xs text-gray-400">
        <span>目標 {kpi.target.toLocaleString()}{kpi.unit}</span>
        <div className="flex-1 bg-gray-100 rounded-full h-1.5">
          <div
            className={`h-1.5 rounded-full ${kpi.tone === "success" ? "bg-green-500" : kpi.tone === "danger" ? "bg-red-500" : "bg-yellow-500"}`}
            style={{ width: `${Math.min(kpi.achievement, 100)}%` }}
          />
        </div>
        <span>{kpi.achievement}%</span>
      </div>
    </div>
  );
}

export default function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    client
      .get<{ status: string; data: DashboardData }>("/dashboard")
      .then((res) => setData(res.data.data))
      .catch(() => setError("ダッシュボードデータの取得に失敗しました"))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <div className="flex items-center justify-center h-full">
        <div className="text-gray-500">読み込み中...</div>
      </div>
    );
  }

  if (error || !data) {
    return (
      <div className="flex items-center justify-center h-full">
        <div className="text-red-500">{error || "データがありません"}</div>
      </div>
    );
  }

  return (
    <div className="p-6 space-y-6">
      <h1 className="text-2xl font-bold text-gray-900">ダッシュボード</h1>

      {/* KPI カード */}
      <div className="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
        {data.kpis.map((kpi) => (
          <KpiCard key={kpi.key} kpi={kpi} />
        ))}
      </div>

      {/* チャート */}
      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* 在籍生徒数推移 */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
          <h2 className="text-base font-semibold text-gray-700 mb-4">在籍生徒数推移（12ヶ月）</h2>
          <ResponsiveContainer width="100%" height={220}>
            <LineChart data={data.charts.student_trend}>
              <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
              <XAxis dataKey="month" tick={{ fontSize: 11 }} />
              <YAxis tick={{ fontSize: 11 }} />
              <Tooltip />
              <Legend />
              <Line type="monotone" dataKey="value" name="在籍数" stroke="#3b82f6" strokeWidth={2} dot={false} />
              <Line type="monotone" dataKey="target" name="目標" stroke="#e5e7eb" strokeDasharray="5 5" dot={false} />
            </LineChart>
          </ResponsiveContainer>
        </div>

        {/* 入会・退会推移 */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
          <h2 className="text-base font-semibold text-gray-700 mb-4">入会・退会推移（6ヶ月）</h2>
          <ResponsiveContainer width="100%" height={220}>
            <BarChart data={data.charts.enroll_trend}>
              <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
              <XAxis dataKey="month" tick={{ fontSize: 11 }} />
              <YAxis tick={{ fontSize: 11 }} />
              <Tooltip />
              <Legend />
              <Bar dataKey="enrolled" name="入会" fill="#3b82f6" radius={[4, 4, 0, 0]} />
              <Bar dataKey="withdrawn" name="退会" fill="#ef4444" radius={[4, 4, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* アラートとタスク */}
      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* アラート */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
          <h2 className="text-base font-semibold text-gray-700 mb-4">アラート</h2>
          <div className="space-y-3">
            {data.alerts.map((alert, i) => (
              <div
                key={i}
                className={`border rounded-lg p-3 text-sm ${TONE_STYLES[alert.tone] ?? TONE_STYLES.primary}`}
              >
                <div className="font-medium">{alert.title}</div>
                <div className="text-xs mt-1 opacity-80">{alert.body}</div>
              </div>
            ))}
          </div>
        </div>

        {/* タスク */}
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
          <h2 className="text-base font-semibold text-gray-700 mb-4">本日のタスク</h2>
          <div className="space-y-3">
            {data.tasks.map((task, i) => (
              <div key={i} className="flex items-center gap-3 text-sm border-b border-gray-50 pb-2 last:border-0">
                <span className="text-gray-400">□</span>
                <div className="flex-1">
                  <div className="text-gray-700">{task.title}</div>
                  <div className="text-xs text-gray-400">期限: {task.due}</div>
                </div>
                <span className="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full">
                  {task.status === "pending" ? "未対応" : task.status}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
