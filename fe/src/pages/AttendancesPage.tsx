import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Attendance, PaginatedResponse } from "../types";

const STATUS_LABELS: Record<string, { label: string; color: string }> = {
  attended: { label: "出席", color: "bg-green-100 text-green-700" },
  absent: { label: "欠席", color: "bg-red-100 text-red-700" },
  late: { label: "遅刻", color: "bg-yellow-100 text-yellow-700" },
  transfer_attended: { label: "振替出席", color: "bg-blue-100 text-blue-700" },
  online_attended: { label: "オンライン出席", color: "bg-cyan-100 text-cyan-700" },
};

export default function AttendancesPage() {
  const [attendances, setAttendances] = useState<Attendance[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const perPage = 20;

  const fetchAttendances = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const params: Record<string, string | number> = { page, per_page: perPage };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get<PaginatedResponse<Attendance>>("/attendances", { params });
      setAttendances(res.data.data);
      setTotal(res.data.meta.total);
    } catch {
      setError("出欠一覧の取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => {
    fetchAttendances();
  }, [fetchAttendances]);

  const lastPage = Math.ceil(total / perPage);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">出欠管理</h1>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3">
        <input
          type="text"
          placeholder="生徒名・生徒ID・レッスン名で検索"
          value={search}
          onChange={(e) => { setSearch(e.target.value); setPage(1); }}
          className="border border-gray-300 rounded-lg px-3 py-2 text-sm flex-1 min-w-48 focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
        <select
          value={statusFilter}
          onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}
          className="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        >
          <option value="">すべてのステータス</option>
          {Object.entries(STATUS_LABELS).map(([k, v]) => (
            <option key={k} value={k}>{v.label}</option>
          ))}
        </select>
      </div>

      {error && (
        <div className="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm">{error}</div>
      )}

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20 text-gray-400">読み込み中...</div>
        ) : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 border-b border-gray-100">
              <tr>
                <th className="text-left px-4 py-3 font-medium text-gray-600">レッスン日</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">生徒名</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">プログラム</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">校舎</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">講師</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ステータス</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">アラート</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {attendances.length === 0 ? (
                <tr>
                  <td colSpan={7} className="text-center py-12 text-gray-400">
                    該当する出欠記録が見つかりません
                  </td>
                </tr>
              ) : (
                attendances.map((a) => {
                  const st = STATUS_LABELS[a.status] ?? { label: a.status, color: "bg-gray-100 text-gray-600" };
                  return (
                    <tr key={a.id} className="hover:bg-gray-50 transition-colors">
                      <td className="px-4 py-3 text-gray-700">{a.lesson_date}</td>
                      <td className="px-4 py-3 font-medium text-gray-900">{a.student_name ?? a.student_id}</td>
                      <td className="px-4 py-3 text-xs text-gray-600">{a.program}</td>
                      <td className="px-4 py-3 text-gray-600">{a.school}</td>
                      <td className="px-4 py-3 text-xs text-gray-500">{a.instructor}</td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${st.color}`}>
                          {st.label}
                        </span>
                      </td>
                      <td className="px-4 py-3">
                        {a.alert_flag && (
                          <span className="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">
                            ⚠ {a.alert_message}
                          </span>
                        )}
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        )}
      </div>

      {lastPage > 1 && (
        <div className="flex items-center justify-between mt-4">
          <span className="text-sm text-gray-500">
            {(page - 1) * perPage + 1}–{Math.min(page * perPage, total)} 件 / {total} 件
          </span>
          <div className="flex gap-2">
            <button
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              disabled={page === 1}
              className="px-3 py-1 text-sm border border-gray-300 rounded-lg disabled:opacity-40 hover:bg-gray-50"
            >
              前へ
            </button>
            <button
              onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
              disabled={page === lastPage}
              className="px-3 py-1 text-sm border border-gray-300 rounded-lg disabled:opacity-40 hover:bg-gray-50"
            >
              次へ
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
