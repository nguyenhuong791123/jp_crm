import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Classroom, PaginatedMeta } from "../types";

const STATUS_COLOR: Record<string, string> = {
  "開校中": "bg-green-100 text-green-700",
  "準備中": "bg-yellow-100 text-yellow-700",
  "休校中": "bg-orange-100 text-orange-700",
  "閉校": "bg-gray-100 text-gray-500",
};

export default function ClassroomsPage() {
  const [items, setItems] = useState<Classroom[]>([]);
  const [meta, setMeta] = useState<PaginatedMeta>({ total: 0, per_page: 20, current_page: 1, last_page: 1 });
  const [loading, setLoading] = useState(true);
  const [searchInput, setSearchInput] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params: Record<string, string> = { per_page: "20", page: String(page) };
      if (search) params.search = search;
      const res = await client.get("/classrooms", { params });
      setItems(res.data.data ?? []);
      setMeta(res.data.meta ?? { total: 0, per_page: 20, current_page: 1, last_page: 1 });
    } catch { setItems([]); } finally { setLoading(false); }
  }, [page, search]);

  useEffect(() => { load(); }, [load]);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">校舎管理</h2>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow p-4 mb-5 flex gap-3">
        <form onSubmit={(e) => { e.preventDefault(); setSearch(searchInput); setPage(1); }} className="flex gap-2 flex-1">
          <input className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="校舎名・コードで検索" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
          <button type="submit" className="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800">検索</button>
        </form>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? <div className="p-8 text-center text-gray-400">読み込み中...</div> : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">校舎コード</th>
                <th className="px-4 py-3 font-medium">校舎名</th>
                <th className="px-4 py-3 font-medium">所在地</th>
                <th className="px-4 py-3 font-medium">プログラム</th>
                <th className="px-4 py-3 font-medium">教室数</th>
                <th className="px-4 py-3 font-medium">定員</th>
                <th className="px-4 py-3 font-medium">在籍数</th>
                <th className="px-4 py-3 font-medium">ステータス</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {items.length === 0 && <tr><td colSpan={8} className="px-4 py-10 text-center text-gray-400">該当する校舎がありません</td></tr>}
              {items.map((c) => (
                <tr key={c.id} className="hover:bg-gray-50">
                  <td className="px-4 py-3 font-mono text-xs text-gray-500">{c.school_code}</td>
                  <td className="px-4 py-3 font-medium text-gray-800">{c.school_name}</td>
                  <td className="px-4 py-3 text-gray-600">{c.prefecture} {c.city}</td>
                  <td className="px-4 py-3 text-gray-600 text-xs">{(c.program_types || []).join("、")}</td>
                  <td className="px-4 py-3 text-gray-700">{c.room_count} 室</td>
                  <td className="px-4 py-3 text-gray-700">{c.total_capacity} 名</td>
                  <td className="px-4 py-3 text-gray-700">{c.current_enrollment} 名</td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${STATUS_COLOR[c.status] || "bg-gray-100 text-gray-500"}`}>
                      {c.status}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
