import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Attendance, PaginatedMeta } from "../types";

const STATUS_LABEL: Record<string, string> = {
  attended: "出席", absent: "欠席", late: "遅刻",
  transfer_attended: "振替出席", online_attended: "オンライン出席",
  official_absence: "公欠", transfer_pending: "振替待ち",
};
const STATUS_COLOR: Record<string, string> = {
  attended: "bg-green-100 text-green-700",
  absent: "bg-red-100 text-red-700",
  late: "bg-yellow-100 text-yellow-700",
  transfer_attended: "bg-blue-100 text-blue-700",
  online_attended: "bg-cyan-100 text-cyan-700",
  official_absence: "bg-gray-100 text-gray-500",
  transfer_pending: "bg-orange-100 text-orange-700",
};

export default function AttendancesPage() {
  const [items, setItems] = useState<Attendance[]>([]);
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
      const res = await client.get("/attendances", { params });
      setItems(res.data.data ?? []);
      setMeta(res.data.meta ?? { total: 0, per_page: 20, current_page: 1, last_page: 1 });
    } catch { setItems([]); } finally { setLoading(false); }
  }, [page, search, statusFilter]);

  useEffect(() => { load(); }, [load]);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">出欠管理</h2>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow p-4 mb-5 flex gap-3 flex-wrap">
        <form onSubmit={(e) => { e.preventDefault(); setSearch(searchInput); setPage(1); }} className="flex gap-2 flex-1">
          <input className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="生徒名・レッスン名で検索" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
          <button type="submit" className="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800">検索</button>
        </form>
        <select className="border rounded-lg px-3 py-2 text-sm" value={statusFilter}
          onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}>
          <option value="">すべてのステータス</option>
          {Object.entries(STATUS_LABEL).map(([v, l]) => <option key={v} value={v}>{l}</option>)}
        </select>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? <div className="p-8 text-center text-gray-400">読み込み中...</div> : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">レッスン日</th>
                <th className="px-4 py-3 font-medium">生徒名</th>
                <th className="px-4 py-3 font-medium">プログラム</th>
                <th className="px-4 py-3 font-medium">校舎</th>
                <th className="px-4 py-3 font-medium">講師</th>
                <th className="px-4 py-3 font-medium">時間</th>
                <th className="px-4 py-3 font-medium">出欠</th>
                <th className="px-4 py-3 font-medium">アラート</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {items.length === 0 && <tr><td colSpan={8} className="px-4 py-10 text-center text-gray-400">該当する出欠記録がありません</td></tr>}
              {items.map((a) => (
                <tr key={a.id} className={`hover:bg-gray-50 ${a.alert_flag ? "bg-red-50" : ""}`}>
                  <td className="px-4 py-3 text-gray-700">{a.lesson_date}</td>
                  <td className="px-4 py-3 font-medium text-gray-800">{a.student_name || a.student_id}</td>
                  <td className="px-4 py-3 text-gray-600">{a.program || "-"}</td>
                  <td className="px-4 py-3 text-gray-600">{a.school || "-"}</td>
                  <td className="px-4 py-3 text-gray-600">{a.instructor || "-"}</td>
                  <td className="px-4 py-3 text-gray-500 text-xs">
                    {a.lesson_start_time && a.lesson_end_time ? `${a.lesson_start_time}〜${a.lesson_end_time}` : "-"}
                  </td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${STATUS_COLOR[a.status] || "bg-gray-100 text-gray-500"}`}>
                      {STATUS_LABEL[a.status] || a.status}
                    </span>
                  </td>
                  <td className="px-4 py-3">
                    {a.alert_flag && <span className="text-red-600 text-xs font-medium">⚠️ {a.alert_message}</span>}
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
