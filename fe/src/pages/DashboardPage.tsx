import React, { useEffect, useState } from "react";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
  Legend,
} from "recharts";
import client from "../api/client";

interface KpiItem {
  key: string;
  label: string;
  value: number | string;
  unit: string;
  trend: number;
  tone: string;
  target: number;
  achievement: number;
  link: string;
}

interface DashboardData {
  kpis: KpiItem[];
  charts: {
    student_trend: { month: string; value: number; target: number }[];
    funnel: { label: string; value: number }[];
    course_donut: { label: string; value: number }[];
    enroll_trend: { month: string; enrolled: number; withdrawn: number }[];
  };
  alerts: { tone: string; title: string; body: string; link: string }[];
  tasks: { title: string; due: string; status: string }[];
}

const TONE_COLORS: Record<string, string> = {
  success: "#4ade80",
  warning: "#fb923c",
  danger: "#f87171",
  primary: "#60a5fa",
  neutral: "#94a3b8",
};

export default function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  useEffect(() => {
    client
      .get<{ status: string; data: DashboardData }>("/dashboard")
      .then((res) => {
        setData(res.data.data);
        setLoading(false);
      })
      .catch(() => {
        setError("ダッシュボードのデータを取得できませんでした");
        setLoading(false);
      });
  }, []);

  if (loading) {
    return (
      <div className="flex items-center justify-center h-full">
        <p className="text-gray-500">読み込み中...</p>
      </div>
    );
  }

  if (error || !data) {
    return (
      <div className="p-8">
        <p className="text-red-600">{error || "データがありません"}</p>
      </div>
    );
  }

  return (
    <div className="p-8">
      <h2 className="text-2xl font-bold text-gray-800 mb-6">ダッシュボード</h2>

      {/* KPI カード */}
      <div className="grid grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
        {data.kpis.map((kpi) => (
          <div
            key={kpi.key}
            className="bg-white rounded-xl shadow p-5 border-l-4"
            style={{ borderColor: TONE_COLORS[kpi.tone] || "#94a3b8" }}
          >
            <p className="text-sm text-gray-500">{kpi.label}</p>
            <p className="text-3xl font-bold text-gray-800 mt-1">
              {kpi.value}
              <span className="text-lg font-normal text-gray-500 ml-1">{kpi.unit}</span>
            </p>
            {kpi.trend !== 0 && (
              <p
                className={`text-sm mt-1 ${
                  kpi.trend > 0 ? "text-green-600" : "text-red-600"
                }`}
              >
                {kpi.trend > 0 ? "▲" : "▼"} {Math.abs(kpi.trend)}
              </p>
            )}
          </div>
        ))}
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {/* 在籍生徒数推移 */}
        {data.charts.student_trend && data.charts.student_trend.length > 0 && (
          <div className="bg-white rounded-xl shadow p-6">
            <h3 className="text-lg font-semibold text-gray-700 mb-4">在籍生徒数推移（12ヶ月）</h3>
            <ResponsiveContainer width="100%" height={240}>
              <BarChart data={data.charts.student_trend}>
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis dataKey="month" tick={{ fontSize: 10 }} />
                <YAxis allowDecimals={false} />
                <Tooltip />
                <Bar dataKey="value" name="在籍数" fill="#60a5fa" />
              </BarChart>
            </ResponsiveContainer>
          </div>
        )}

        {/* 入会ファネル */}
        {data.charts.funnel && data.charts.funnel.length > 0 && (
          <div className="bg-white rounded-xl shadow p-6">
            <h3 className="text-lg font-semibold text-gray-700 mb-4">入会ファネル</h3>
            <ResponsiveContainer width="100%" height={240}>
              <BarChart data={data.charts.funnel} layout="vertical">
                <CartesianGrid strokeDasharray="3 3" />
                <XAxis type="number" allowDecimals={false} />
                <YAxis dataKey="label" type="category" tick={{ fontSize: 12 }} width={80} />
                <Tooltip />
                <Bar dataKey="value" name="件数" fill="#a78bfa" />
              </BarChart>
            </ResponsiveContainer>
          </div>
        )}
      </div>

      {/* アラート */}
      {data.alerts && data.alerts.length > 0 && (
        <div className="bg-white rounded-xl shadow p-6 mb-6">
          <h3 className="text-lg font-semibold text-gray-700 mb-4">アラート</h3>
          <div className="space-y-3">
            {data.alerts.map((alert, i) => (
              <div
                key={i}
                className="flex items-start gap-3 p-3 rounded-lg"
                style={{ backgroundColor: `${TONE_COLORS[alert.tone]}20` }}
              >
                <span
                  className="w-2 h-2 rounded-full mt-2 flex-shrink-0"
                  style={{ backgroundColor: TONE_COLORS[alert.tone] }}
                />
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
      {data.tasks && data.tasks.length > 0 && (
        <div className="bg-white rounded-xl shadow p-6">
          <h3 className="text-lg font-semibold text-gray-700 mb-4">本日のタスク</h3>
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
