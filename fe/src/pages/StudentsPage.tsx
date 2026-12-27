import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Student, PaginatedResponse } from "../types";

const STATUS_LABELS: Record<string, { label: string; color: string }> = {
  受講中: { label: "受講中", color: "bg-green-100 text-green-700" },
  体験申込: { label: "体験申込", color: "bg-blue-100 text-blue-700" },
  体験済: { label: "体験済", color: "bg-cyan-100 text-cyan-700" },
  入塾手続き中: { label: "手続き中", color: "bg-yellow-100 text-yellow-700" },
  休会: { label: "休会", color: "bg-orange-100 text-orange-700" },
  退会: { label: "退会", color: "bg-red-100 text-red-700" },
  卒業: { label: "卒業", color: "bg-gray-100 text-gray-700" },
};

export default function StudentsPage() {
  const [students, setStudents] = useState<Student[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const perPage = 20;

  const fetchStudents = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const params: Record<string, string | number> = { page, per_page: perPage };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get<PaginatedResponse<Student>>("/students", { params });
      setStudents(res.data.data);
      setTotal(res.data.meta.total);
    } catch {
      setError("生徒一覧の取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => {
    fetchStudents();
  }, [fetchStudents]);

  const lastPage = Math.ceil(total / perPage);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">生徒管理</h1>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      {/* フィルター */}
      <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3">
        <input
          type="text"
          placeholder="氏名・生徒ID・保護者名で検索"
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
          {Object.keys(STATUS_LABELS).map((s) => (
            <option key={s} value={s}>{STATUS_LABELS[s].label}</option>
          ))}
        </select>
      </div>

      {error && (
        <div className="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm">{error}</div>
      )}

      {/* テーブル */}
      <div className="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        {loading ? (
          <div className="flex items-center justify-center py-20 text-gray-400">読み込み中...</div>
        ) : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 border-b border-gray-100">
              <tr>
                <th className="text-left px-4 py-3 font-medium text-gray-600">生徒ID</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">氏名</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">学年</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">校舎</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ステータス</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">保護者</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">入塾日</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {students.length === 0 ? (
                <tr>
                  <td colSpan={7} className="text-center py-12 text-gray-400">
                    該当する生徒が見つかりません
                  </td>
                </tr>
              ) : (
                students.map((s) => {
                  const st = STATUS_LABELS[s.status] ?? { label: s.status, color: "bg-gray-100 text-gray-600" };
                  return (
                    <tr key={s.id} className="hover:bg-gray-50 transition-colors">
                      <td className="px-4 py-3 font-mono text-xs text-gray-500">{s.student_id}</td>
                      <td className="px-4 py-3 font-medium text-gray-900">
                        {s.last_name} {s.first_name}
                        <div className="text-xs text-gray-400">{s.last_name_kana} {s.first_name_kana}</div>
                      </td>
                      <td className="px-4 py-3 text-gray-600">{s.grade}</td>
                      <td className="px-4 py-3 text-gray-600">{s.campus}</td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${st.color}`}>
                          {st.label}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-600 text-xs">{s.guardian1_name}</td>
                      <td className="px-4 py-3 text-gray-500 text-xs">{s.enrolled_date ?? "-"}</td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        )}
      </div>

      {/* ページネーション */}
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
