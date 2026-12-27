import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Instructor, PaginatedMeta } from "../types";

const STATUS_COLOR: Record<string, string> = {
  "稼働中": "bg-green-100 text-green-700",
  "試用期間中": "bg-yellow-100 text-yellow-700",
  "一時休止": "bg-orange-100 text-orange-700",
  "退職済": "bg-gray-100 text-gray-500",
};

export default function InstructorsPage() {
  const [items, setItems] = useState<Instructor[]>([]);
  const [meta, setMeta] = useState<PaginatedMeta>({ total: 0, per_page: 20, current_page: 1, last_page: 1 });
  const [loading, setLoading] = useState(true);
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [page, setPage] = useState(1);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params: Record<string, string> = { per_page: "20", page: String(page) };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get("/instructors", { params });
      setItems(res.data.data ?? []);
      setMeta(res.data.meta ?? { total: 0, per_page: 20, current_page: 1, last_page: 1 });
    } catch { setItems([]); } finally { setLoading(false); }
  }, [page, search, statusFilter]);

  useEffect(() => { load(); }, [load]);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">講師管理</h2>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow p-4 mb-5 flex gap-3 flex-wrap">
        <form onSubmit={(e) => { e.preventDefault(); setSearch(searchInput); setPage(1); }} className="flex gap-2 flex-1">
          <input className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="講師名・コードで検索" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
          <button type="submit" className="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800">検索</button>
        </form>
        <select className="border rounded-lg px-3 py-2 text-sm" value={statusFilter}
          onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}>
          <option value="">すべての稼働状況</option>
          {["稼働中", "試用期間中", "一時休止", "退職済"].map((s) => <option key={s} value={s}>{s}</option>)}
        </select>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? <div className="p-8 text-center text-gray-400">読み込み中...</div> : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">講師コード</th>
                <th className="px-4 py-3 font-medium">氏名</th>
                <th className="px-4 py-3 font-medium">雇用区分</th>
                <th className="px-4 py-3 font-medium">担当校舎</th>
                <th className="px-4 py-3 font-medium">担当授業数</th>
                <th className="px-4 py-3 font-medium">平均評価</th>
                <th className="px-4 py-3 font-medium">ステータス</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {items.length === 0 && <tr><td colSpan={7} className="px-4 py-10 text-center text-gray-400">該当する講師がいません</td></tr>}
              {items.map((ins) => (
                <tr key={ins.id} className="hover:bg-gray-50">
                  <td className="px-4 py-3 font-mono text-xs text-gray-500">{ins.instructor_code}</td>
                  <td className="px-4 py-3 font-medium text-gray-800">{ins.name_kanji}</td>
                  <td className="px-4 py-3 text-gray-600">{ins.employment_type}</td>
                  <td className="px-4 py-3 text-gray-600">{ins.primary_school || "-"}</td>
                  <td className="px-4 py-3 text-gray-700">{ins.active_classes} 件</td>
                  <td className="px-4 py-3 text-yellow-600 font-medium">★ {ins.avg_rating.toFixed(1)}</td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${STATUS_COLOR[ins.status] || "bg-gray-100 text-gray-500"}`}>
                      {ins.status}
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
          <button onClick={() => setPage((p) => Math.max(1, p - 1))} disabled={page === 1} className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">前へ</button>
          <span className="px-3 py-1 text-sm text-gray-600">{page} / {meta.last_page}</span>
          <button onClick={() => setPage((p) => p + 1)} disabled={page >= meta.last_page} className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">次へ</button>
        </div>
      )}
    </div>
  );
}
