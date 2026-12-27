import React, { useEffect, useState } from "react";
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer,
} from "recharts";
import client from "../api/client";
import type { DashboardData, KpiItem } from "../types";

const TONE_COLORS: Record<string, string> = {
  success: "#4ade80", warning: "#fb923c", danger: "#f87171",
  primary: "#60a5fa", neutral: "#94a3b8",
};
const TONE_BG: Record<string, string> = {
  success: "border-green-400", warning: "border-orange-400",
  danger: "border-red-400", primary: "border-blue-400", neutral: "border-gray-300",
};

function KpiCard({ kpi }: { kpi: KpiItem }) {
  return (
    <div className={`bg-white rounded-xl shadow p-5 border-l-4 ${TONE_BG[kpi.tone] || "border-gray-300"}`}>
      <p className="text-sm text-gray-500">{kpi.label}</p>
      <p className="text-3xl font-bold text-gray-800 mt-1">
        {typeof kpi.value === "number" ? kpi.value.toLocaleString() : kpi.value}
        <span className="text-lg font-normal text-gray-500 ml-1">{kpi.unit}</span>
      </p>
      <div className="flex items-center justify-between mt-2">
        {kpi.trend !== 0 && (
          <p className={`text-sm ${kpi.trend > 0 ? "text-green-600" : "text-red-600"}`}>
            {kpi.trend > 0 ? "▲" : "▼"} {Math.abs(kpi.trend)}
          </p>
        )}
        <div className="ml-auto text-xs text-gray-400">
          目標達成率 <span className="font-semibold text-gray-600">{kpi.achievement}%</span>
        </div>
      </div>
    </div>
  );
}

export default function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    client.get("/dashboard")
      .then((res) => { setData(res.data.data); setLoading(false); })
      .catch(() => { setError("ダッシュボードのデータを取得できませんでした"); setLoading(false); });
  }, []);

  if (loading) return <div className="flex items-center justify-center h-full"><p className="text-gray-500">読み込み中...</p></div>;
  if (error || !data) return <div className="p-8"><p className="text-red-600">{error || "データがありません"}</p></div>;

  return (
    <div className="p-6">
      <h2 className="text-2xl font-bold text-gray-800 mb-5">ダッシュボード</h2>

      {/* KPI カード */}
      <div className="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        {data.kpis.map((kpi) => <KpiCard key={kpi.key} kpi={kpi} />)}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-5 mb-5">
        {/* 在籍生徒数推移 */}
        {data.charts.student_trend?.length > 0 && (
          <div className="bg-white rounded-xl shadow p-5">
            <h3 className="text-base font-semibold text-gray-700 mb-4">在籍生徒数推移（12ヶ月）</h3>
            <ResponsiveContainer width="100%" height={220}>
              <BarChart data={data.charts.student_trend}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="month" tick={{ fontSize: 10 }} />
                <YAxis allowDecimals={false} />
                <Tooltip />
                <Bar dataKey="value" name="在籍数" fill="#60a5fa" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        )}

        {/* 入会ファネル */}
        {data.charts.funnel?.length > 0 && (
          <div className="bg-white rounded-xl shadow p-5">
            <h3 className="text-base font-semibold text-gray-700 mb-4">入会ファネル</h3>
            <ResponsiveContainer width="100%" height={220}>
              <BarChart data={data.charts.funnel} layout="vertical">
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis type="number" allowDecimals={false} />
                <YAxis dataKey="label" type="category" tick={{ fontSize: 11 }} width={90} />
                <Tooltip />
                <Bar dataKey="value" name="件数" fill="#a78bfa" radius={[0, 4, 4, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </div>
        )}
      </div>

      {/* アラート */}
      {data.alerts?.length > 0 && (
        <div className="bg-white rounded-xl shadow p-5 mb-5">
          <h3 className="text-base font-semibold text-gray-700 mb-3">アラート</h3>
          <div className="space-y-2">
            {data.alerts.map((alert, i) => (
              <div key={i} className="flex items-start gap-3 p-3 rounded-lg"
                style={{ backgroundColor: `${TONE_COLORS[alert.tone]}1a` }}>
                <span className="w-2 h-2 rounded-full mt-2 flex-shrink-0"
                  style={{ backgroundColor: TONE_COLORS[alert.tone] }} />
                <div>
                  <p className="font-medium text-gray-800 text-sm">{alert.title}</p>
                  <p className="text-gray-600 text-xs mt-0.5">{alert.body}</p>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* タスク */}
      {data.tasks?.length > 0 && (
        <div className="bg-white rounded-xl shadow p-5">
          <h3 className="text-base font-semibold text-gray-700 mb-3">本日のタスク</h3>
          <ul className="divide-y">
            {data.tasks.map((task, i) => (
              <li key={i} className="py-3 flex items-center gap-3">
                <span className="text-orange-500">📌</span>
                <div className="flex-1">
                  <p className="text-sm font-medium text-gray-800">{task.title}</p>
                  <p className="text-xs text-gray-500">期限: {task.due}</p>
                </div>
              </li>
            ))}
          </ul>
        </div>
      )}
    </div>
  );
}
