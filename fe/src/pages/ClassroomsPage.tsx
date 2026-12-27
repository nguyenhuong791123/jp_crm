import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Classroom, PaginatedResponse } from "../types";

const STATUS_LABELS: Record<string, { label: string; color: string }> = {
  開校中: { label: "開校中", color: "bg-green-100 text-green-700" },
  準備中: { label: "準備中", color: "bg-blue-100 text-blue-700" },
  休校中: { label: "休校中", color: "bg-yellow-100 text-yellow-700" },
  閉校: { label: "閉校", color: "bg-gray-100 text-gray-500" },
};

export default function ClassroomsPage() {
  const [classrooms, setClassrooms] = useState<Classroom[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const perPage = 20;

  const fetchClassrooms = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const params: Record<string, string | number> = { page, per_page: perPage };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get<PaginatedResponse<Classroom>>("/classrooms", { params });
      setClassrooms(res.data.data);
      setTotal(res.data.meta.total);
    } catch {
      setError("校舎一覧の取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => {
    fetchClassrooms();
  }, [fetchClassrooms]);

  const lastPage = Math.ceil(total / perPage);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">校舎管理</h1>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-4 flex flex-wrap gap-3">
        <input
          type="text"
          placeholder="校舎名・校舎コード・市区町村で検索"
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
                <th className="text-left px-4 py-3 font-medium text-gray-600">校舎コード</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">校舎名</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">所在地</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ステータス</th>
                <th className="text-right px-4 py-3 font-medium text-gray-600">定員</th>
                <th className="text-right px-4 py-3 font-medium text-gray-600">在籍数</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">電話</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {classrooms.length === 0 ? (
                <tr>
                  <td colSpan={7} className="text-center py-12 text-gray-400">
                    該当する校舎が見つかりません
                  </td>
                </tr>
              ) : (
                classrooms.map((c) => {
                  const st = STATUS_LABELS[c.status] ?? { label: c.status, color: "bg-gray-100 text-gray-600" };
                  return (
                    <tr key={c.id} className="hover:bg-gray-50 transition-colors">
                      <td className="px-4 py-3 font-mono text-xs text-gray-500">{c.school_code}</td>
                      <td className="px-4 py-3 font-medium text-gray-900">
                        {c.school_name}
                        <div className="text-xs text-gray-400">{c.school_name_kana}</div>
                      </td>
                      <td className="px-4 py-3 text-xs text-gray-600">
                        {c.prefecture} {c.city}
                      </td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${st.color}`}>
                          {st.label}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-right text-gray-600">{c.total_capacity}</td>
                      <td className="px-4 py-3 text-right text-gray-600">{c.current_enrollment}</td>
                      <td className="px-4 py-3 text-xs text-gray-500">{c.phone}</td>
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
