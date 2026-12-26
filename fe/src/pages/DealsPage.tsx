import React, { useEffect, useState } from "react";
import client from "../api/client";

interface Inquiry {
  id: number;
  inquiry_id: string;
  inquiry_datetime: string | null;
  campus: string | null;
  inquiry_type: string | null;
  channel: string | null;
  priority: string;
  status: string;
  student_name: string | null;
  guardian_name: string | null;
  guardian_phone: string | null;
  inquiry_content: string | null;
  assignee: string | null;
  created_at: string;
}

const STATUS_LABEL: Record<string, string> = {
  open: "未対応",
  in_progress: "対応中",
  escalated: "エスカレーション中",
  closed: "完了",
};

const STATUS_COLOR: Record<string, string> = {
  open: "bg-red-100 text-red-700",
  in_progress: "bg-blue-100 text-blue-700",
  escalated: "bg-orange-100 text-orange-700",
  closed: "bg-green-100 text-green-700",
};

const PRIORITY_COLOR: Record<string, string> = {
  通常: "bg-gray-100 text-gray-600",
  "高（当日中）": "bg-orange-100 text-orange-700",
  "緊急（即対応）": "bg-red-100 text-red-700",
};

export default function DealsPage() {
  const [inquiries, setInquiries] = useState<Inquiry[]>([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [page, setPage] = useState(1);

  const load = async () => {
    setLoading(true);
    try {
      const params: Record<string, string> = { per_page: "20", page: String(page) };
      if (search) params.search = search;
      if (statusFilter) params.status = statusFilter;
      const res = await client.get<{
        status: string;
        data: Inquiry[];
        meta: { total: number };
      }>("/inquiries", { params });
      setInquiries(res.data.data);
      setTotal(res.data.meta?.total ?? 0);
    } catch {
      setInquiries([]);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, [page, statusFilter]);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    setPage(1);
    load();
  };

  if (loading) return <div className="p-8 text-gray-500">読み込み中...</div>;

  return (
    <div className="p-8">
      <div className="flex items-center justify-between mb-6">
        <h2 className="text-2xl font-bold text-gray-800">問い合わせ管理</h2>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      {/* 検索・フィルター */}
      <div className="bg-white rounded-xl shadow p-4 mb-6 flex gap-3 flex-wrap">
        <form onSubmit={handleSearch} className="flex gap-2 flex-1">
          <input
            className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="生徒名・保護者名・内容で検索"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <button
            type="submit"
            className="bg-blue-700 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-800"
          >
            検索
          </button>
        </form>
        <select
          className="border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
          value={statusFilter}
          onChange={(e) => { setStatusFilter(e.target.value); setPage(1); }}
        >
          <option value="">すべてのステータス</option>
          {Object.entries(STATUS_LABEL).map(([v, l]) => (
            <option key={v} value={v}>{l}</option>
          ))}
        </select>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-gray-600">
            <tr>
              <th className="text-left px-4 py-3">問い合わせID</th>
              <th className="text-left px-4 py-3">生徒名 / 保護者名</th>
              <th className="text-left px-4 py-3">種別</th>
              <th className="text-left px-4 py-3">優先度</th>
              <th className="text-left px-4 py-3">担当者</th>
              <th className="text-left px-4 py-3">ステータス</th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {inquiries.length === 0 && (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-gray-400">
                  該当する問い合わせがありません
                </td>
              </tr>
            )}
            {inquiries.map((inq) => (
              <tr key={inq.id} className="hover:bg-gray-50">
                <td className="px-4 py-3 font-mono text-xs text-gray-500">{inq.inquiry_id}</td>
                <td className="px-4 py-3">
                  <div className="font-medium text-gray-800">{inq.student_name || "-"}</div>
                  <div className="text-xs text-gray-500">{inq.guardian_name || "-"}</div>
                </td>
                <td className="px-4 py-3 text-gray-600">{inq.inquiry_type || "-"}</td>
                <td className="px-4 py-3">
                  <span
                    className={`px-2 py-1 rounded-full text-xs font-medium ${
                      PRIORITY_COLOR[inq.priority] || "bg-gray-100 text-gray-600"
                    }`}
                  >
                    {inq.priority}
                  </span>
                </td>
                <td className="px-4 py-3 text-gray-600">{inq.assignee || "未割り当て"}</td>
                <td className="px-4 py-3">
                  <span
                    className={`px-2 py-1 rounded-full text-xs font-medium ${
                      STATUS_COLOR[inq.status] || "bg-gray-100 text-gray-600"
                    }`}
                  >
                    {STATUS_LABEL[inq.status] || inq.status}
                  </span>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {total > 20 && (
        <div className="flex justify-center gap-2 mt-4">
          <button
            onClick={() => setPage((p) => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50"
          >
            前へ
          </button>
          <span className="px-3 py-1 text-sm text-gray-600">
            {page} / {Math.ceil(total / 20)}
          </span>
          <button
            onClick={() => setPage((p) => p + 1)}
            disabled={page >= Math.ceil(total / 20)}
            className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50"
          >
            次へ
          </button>
        </div>
      )}
    </div>
  );
}
