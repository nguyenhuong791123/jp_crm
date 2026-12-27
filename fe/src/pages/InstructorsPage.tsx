import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Instructor, PaginatedResponse } from "../types";

const STATUS_LABELS: Record<string, { label: string; color: string }> = {
  稼働中: { label: "稼働中", color: "bg-green-100 text-green-700" },
  試用期間中: { label: "試用期間", color: "bg-blue-100 text-blue-700" },
  一時休止: { label: "一時休止", color: "bg-yellow-100 text-yellow-700" },
  退職済: { label: "退職済", color: "bg-gray-100 text-gray-500" },
};

export default function InstructorsPage() {
  const [instructors, setInstructors] = useState<Instructor[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const perPage = 20;

  const fetchInstructors = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const params: Record<string, string | number> = { page, per_page: perPage };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get<PaginatedResponse<Instructor>>("/instructors", { params });
      setInstructors(res.data.data);
      setTotal(res.data.meta.total);
    } catch {
      setError("講師一覧の取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => {
    fetchInstructors();
  }, [fetchInstructors]);

  const lastPage = Math.ceil(total / perPage);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">講師管理</h1>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3">
        <input
          type="text"
          placeholder="氏名・講師コードで検索"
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
                <th className="text-left px-4 py-3 font-medium text-gray-600">講師コード</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">氏名</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">雇用区分</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">所属校舎</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ステータス</th>
                <th className="text-right px-4 py-3 font-medium text-gray-600">時給</th>
                <th className="text-right px-4 py-3 font-medium text-gray-600">月間授業数</th>
                <th className="text-right px-4 py-3 font-medium text-gray-600">評価</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {instructors.length === 0 ? (
                <tr>
                  <td colSpan={8} className="text-center py-12 text-gray-400">
                    該当する講師が見つかりません
                  </td>
                </tr>
              ) : (
                instructors.map((ins) => {
                  const st = STATUS_LABELS[ins.status] ?? { label: ins.status, color: "bg-gray-100 text-gray-600" };
                  return (
                    <tr key={ins.id} className="hover:bg-gray-50 transition-colors">
                      <td className="px-4 py-3 font-mono text-xs text-gray-500">{ins.instructor_code}</td>
                      <td className="px-4 py-3 font-medium text-gray-900">
                        {ins.name_kanji}
                        <div className="text-xs text-gray-400">{ins.name_kana}</div>
                      </td>
                      <td className="px-4 py-3 text-xs text-gray-600">{ins.employment_type}</td>
                      <td className="px-4 py-3 text-xs text-gray-600">{ins.primary_school ?? "-"}</td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${st.color}`}>
                          {st.label}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-right text-gray-600">¥{ins.hourly_rate.toLocaleString()}</td>
                      <td className="px-4 py-3 text-right text-gray-600">{ins.monthly_lessons}</td>
                      <td className="px-4 py-3 text-right text-gray-600">{ins.avg_rating.toFixed(1)} ★</td>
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
