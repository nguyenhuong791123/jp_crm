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
import type { Deal, Customer, Activity } from "../types";

const STAGE_LABELS: Record<string, string> = {
  prospecting: "見込み",
  qualification: "要件確認",
  proposal: "提案",
  negotiation: "交渉",
  closed_won: "受注",
  closed_lost: "失注",
};

const STAGE_COLORS: Record<string, string> = {
  prospecting: "#94a3b8",
  qualification: "#60a5fa",
  proposal: "#a78bfa",
  negotiation: "#fb923c",
  closed_won: "#4ade80",
  closed_lost: "#f87171",
};

export default function DashboardPage() {
  const [deals, setDeals] = useState<Deal[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [activities, setActivities] = useState<Activity[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    Promise.all([
      client.get<Deal[]>("/deals"),
      client.get<Customer[]>("/customers"),
      client.get<Activity[]>("/activities"),
    ]).then(([d, c, a]) => {
      setDeals(d.data);
      setCustomers(c.data);
      setActivities(a.data);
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

  const totalAmount = deals
    .filter((d) => d.stage !== "closed_lost")
    .reduce((sum, d) => sum + (d.amount || 0), 0);

  const wonAmount = deals
    .filter((d) => d.stage === "closed_won")
    .reduce((sum, d) => sum + (d.amount || 0), 0);

  // ステージ別件数
  const stageData = Object.entries(STAGE_LABELS).map(([key, label]) => ({
    stage: label,
    count: deals.filter((d) => d.stage === key).length,
    color: STAGE_COLORS[key],
  }));

  const pieData = stageData.filter((s) => s.count > 0);

  return (
    <div className="p-8">
      <h2 className="text-2xl font-bold text-gray-800 mb-6">ダッシュボード</h2>

      {/* KPI カード */}
      <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <KpiCard label="顧客数" value={customers.length} unit="社" color="blue" />
        <KpiCard label="商談数" value={deals.length} unit="件" color="purple" />
        <KpiCard
          label="パイプライン金額"
          value={`¥${(totalAmount / 10000).toFixed(0)}万`}
          color="orange"
        />
        <KpiCard
          label="受注金額"
          value={`¥${(wonAmount / 10000).toFixed(0)}万`}
          color="green"
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {/* ステージ別商談数 棒グラフ */}
        <div className="bg-white rounded-xl shadow p-6">
          <h3 className="text-lg font-semibold text-gray-700 mb-4">ステージ別商談数</h3>
          <ResponsiveContainer width="100%" height={240}>
            <BarChart data={stageData}>
              <CartesianGrid strokeDasharray="3 3" />
              <XAxis dataKey="stage" tick={{ fontSize: 12 }} />
              <YAxis allowDecimals={false} />
              <Tooltip />
              <Bar dataKey="count" name="件数">
                {stageData.map((entry, index) => (
                  <Cell key={index} fill={entry.color} />
                ))}
              </Bar>
            </BarChart>
          </ResponsiveContainer>
        </div>

        {/* ステージ別 円グラフ */}
        <div className="bg-white rounded-xl shadow p-6">
          <h3 className="text-lg font-semibold text-gray-700 mb-4">商談ステージ構成</h3>
          <ResponsiveContainer width="100%" height={240}>
            <PieChart>
              <Pie
                data={pieData}
                dataKey="count"
                nameKey="stage"
                cx="50%"
                cy="50%"
                outerRadius={80}
                label={({ stage, percent }) =>
                  `${stage} ${(percent * 100).toFixed(0)}%`
                }
              >
                {pieData.map((entry, index) => (
                  <Cell key={index} fill={entry.color} />
                ))}
              </Pie>
              <Legend />
            </PieChart>
          </ResponsiveContainer>
        </div>
      </div>

      {/* 最近の活動 */}
      <div className="bg-white rounded-xl shadow p-6">
        <h3 className="text-lg font-semibold text-gray-700 mb-4">最近の活動</h3>
        {activities.slice(0, 5).length === 0 ? (
          <p className="text-gray-400">活動履歴はありません</p>
        ) : (
          <ul className="divide-y">
            {activities.slice(0, 5).map((a) => (
              <li key={a.id} className="py-3 flex items-start gap-3">
                <span className="text-lg">
                  {a.type === "call" ? "📞" : a.type === "meeting" ? "🤝" : "✉️"}
                </span>
                <div>
                  <p className="font-medium text-gray-800">{a.subject}</p>
                  <p className="text-sm text-gray-500">
                    {new Date(a.created_at).toLocaleDateString("ja-JP")}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        )}
      </div>
    </div>
  );
}

function KpiCard({
  label,
  value,
  unit,
  color,
}: {
  label: string;
  value: number | string;
  unit?: string;
  color: "blue" | "purple" | "orange" | "green";
}) {
  const colors = {
    blue: "bg-blue-50 text-blue-700 border-blue-200",
    purple: "bg-purple-50 text-purple-700 border-purple-200",
    orange: "bg-orange-50 text-orange-700 border-orange-200",
    green: "bg-green-50 text-green-700 border-green-200",
  };
  return (
    <div className={`rounded-xl border p-6 ${colors[color]}`}>
      <p className="text-sm font-medium opacity-80">{label}</p>
      <p className="text-3xl font-bold mt-1">
        {value}
        {unit && <span className="text-lg font-normal ml-1">{unit}</span>}
      </p>
    </div>
  );
}
