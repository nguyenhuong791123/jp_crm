import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Student, PaginatedMeta } from "../types";

const STATUS_LABEL: Record<string, string> = {
  受講中: "受講中",
  体験申込: "体験申込",
  体験済: "体験済",
  入塾手続き中: "手続き中",
  休会: "休会",
  卒業: "卒業",
  退会: "退会",
};

const STATUS_COLOR: Record<string, string> = {
  受講中: "bg-green-100 text-green-700",
  体験申込: "bg-blue-100 text-blue-700",
  体験済: "bg-cyan-100 text-cyan-700",
  入塾手続き中: "bg-yellow-100 text-yellow-700",
  休会: "bg-orange-100 text-orange-700",
  卒業: "bg-purple-100 text-purple-700",
  退会: "bg-gray-100 text-gray-500",
};

export default function StudentsPage() {
  const [students, setStudents] = useState<Student[]>([]);
  const [meta, setMeta] = useState<PaginatedMeta>({ total: 0, per_page: 20, current_page: 1, last_page: 1 });
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [searchInput, setSearchInput] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [page, setPage] = useState(1);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params: Record<string, string> = { per_page: "20", page: String(page) };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get("/students", { params });
      setStudents(res.data.data ?? []);
      setMeta(res.data.meta ?? { total: 0, per_page: 20, current_page: 1, last_page: 1 });
    } catch {
      setStudents([]);
    } finally {
      setLoading(false);
    }
  }, [page, search, statusFilter]);

  useEffect(() => { load(); }, [load]);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    setSearch(searchInput);
    setPage(1);
  };

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">生徒管理</h2>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow p-4 mb-5 flex gap-3 flex-wrap">
        <form onSubmit={handleSearch} className="flex gap-2 flex-1 min-w-0">
          <input
            className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="氏名・生徒ID・保護者名で検索"
            value={searchInput}
            onChange={(e) => setSearchInput(e.target.value)}
          />
          <button type="submit" className="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800">
            検索
          </button>
        </form>
        <select
          className="border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          value={statusFilter}
          onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}
        >
          <option value="">すべての在籍状況</option>
          {Object.keys(STATUS_LABEL).map((s) => (
            <option key={s} value={s}>{STATUS_LABEL[s]}</option>
          ))}
        </select>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? (
          <div className="p-8 text-center text-gray-400">読み込み中...</div>
        ) : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">生徒ID</th>
                <th className="px-4 py-3 font-medium">氏名</th>
                <th className="px-4 py-3 font-medium">学年</th>
                <th className="px-4 py-3 font-medium">校舎</th>
                <th className="px-4 py-3 font-medium">保護者</th>
                <th className="px-4 py-3 font-medium">月謝</th>
                <th className="px-4 py-3 font-medium">在籍状況</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {students.length === 0 && (
                <tr><td colSpan={7} className="px-4 py-10 text-center text-gray-400">該当する生徒がいません</td></tr>
              )}
              {students.map((s) => (
                <tr key={s.id} className="hover:bg-gray-50">
                  <td className="px-4 py-3 font-mono text-xs text-gray-500">{s.student_id}</td>
                  <td className="px-4 py-3">
                    <div className="font-medium text-gray-800">{s.last_name} {s.first_name}</div>
                    <div className="text-xs text-gray-400">{s.last_name_kana} {s.first_name_kana}</div>
                  </td>
                  <td className="px-4 py-3 text-gray-600">{s.grade}</td>
                  <td className="px-4 py-3 text-gray-600">{s.campus || "-"}</td>
                  <td className="px-4 py-3 text-gray-600">{s.guardian1_name || "-"}</td>
                  <td className="px-4 py-3 text-gray-700">
                    {s.monthly_fee ? `¥${Number(s.monthly_fee).toLocaleString()}` : "-"}
                  </td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${STATUS_COLOR[s.status] || "bg-gray-100 text-gray-500"}`}>
                      {STATUS_LABEL[s.status] || s.status}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {meta.last_page > 1 && (
        <div className="flex justify-center gap-2 mt-4">
          <button onClick={() => setPage((p) => Math.max(1, p - 1))} disabled={page === 1}
            className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">前へ</button>
          <span className="px-3 py-1 text-sm text-gray-600">{page} / {meta.last_page}</span>
          <button onClick={() => setPage((p) => p + 1)} disabled={page >= meta.last_page}
            className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">次へ</button>
        </div>
      )}
    </div>
  );
}
