import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { Billing, PaginatedMeta } from "../types";

const STATUS_LABEL: Record<string, string> = {
  draft: "作成中", issued: "発行済", partial: "一部入金", paid: "入金完了", overdue: "期日超過",
};
const STATUS_COLOR: Record<string, string> = {
  draft: "bg-gray-100 text-gray-600", issued: "bg-blue-100 text-blue-700",
  partial: "bg-yellow-100 text-yellow-700", paid: "bg-green-100 text-green-700",
  overdue: "bg-red-100 text-red-700",
};

export default function BillingsPage() {
  const [items, setItems] = useState<Billing[]>([]);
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
      const res = await client.get("/billings", { params });
      setItems(res.data.data ?? []);
      setMeta(res.data.meta ?? { total: 0, per_page: 20, current_page: 1, last_page: 1 });
    } catch { setItems([]); } finally { setLoading(false); }
  }, [page, search, statusFilter]);

  useEffect(() => { load(); }, [load]);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">月謝請求管理</h2>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow p-4 mb-5 flex gap-3 flex-wrap">
        <form onSubmit={(e) => { e.preventDefault(); setSearch(searchInput); setPage(1); }} className="flex gap-2 flex-1">
          <input className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="請求番号・保護者名・生徒コードで検索" value={searchInput} onChange={(e) => setSearchInput(e.target.value)} />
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
                <th className="px-4 py-3 font-medium">請求番号</th>
                <th className="px-4 py-3 font-medium">請求月</th>
                <th className="px-4 py-3 font-medium">校舎</th>
                <th className="px-4 py-3 font-medium">保護者名</th>
                <th className="px-4 py-3 font-medium">請求額</th>
                <th className="px-4 py-3 font-medium">入金額</th>
                <th className="px-4 py-3 font-medium">支払方法</th>
                <th className="px-4 py-3 font-medium">期日</th>
                <th className="px-4 py-3 font-medium">ステータス</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {items.length === 0 && <tr><td colSpan={9} className="px-4 py-10 text-center text-gray-400">該当する請求がありません</td></tr>}
              {items.map((b) => (
                <tr key={b.id} className={`hover:bg-gray-50 ${b.status === "overdue" ? "bg-red-50" : ""}`}>
                  <td className="px-4 py-3 font-mono text-xs text-gray-500">{b.invoice_no}</td>
                  <td className="px-4 py-3 text-gray-700">{b.billing_month}</td>
                  <td className="px-4 py-3 text-gray-600">{b.school}</td>
                  <td className="px-4 py-3 text-gray-800">{b.guardian_name || "-"}</td>
                  <td className="px-4 py-3 text-gray-800 font-medium">¥{Number(b.total_amount).toLocaleString()}</td>
                  <td className="px-4 py-3 text-green-700">¥{Number(b.paid_amount).toLocaleString()}</td>
                  <td className="px-4 py-3 text-gray-600">{b.payment_method}</td>
                  <td className="px-4 py-3 text-gray-600">{b.due_date}</td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${STATUS_COLOR[b.status] || "bg-gray-100 text-gray-500"}`}>
                      {STATUS_LABEL[b.status] || b.status}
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
