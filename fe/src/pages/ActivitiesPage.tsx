import React, { useEffect, useState } from "react";
import client from "../api/client";

interface Enrollment {
  id: number;
  contract_no: string;
  student_last_name: string;
  student_first_name: string;
  brand: string;
  campus: string;
  course: string;
  status: string;
  contract_date: string;
  monthly_fee: number;
  guardian_last_name: string;
  guardian_first_name: string;
  guardian_email: string;
}

const STATUS_LABEL: Record<string, string> = {
  trial: "体験申込",
  trial_done: "体験済",
  applying: "入塾手続き中",
  active: "受講中",
  suspended: "休会",
  graduated: "卒業",
  withdrawn: "退会",
};

const STATUS_COLOR: Record<string, string> = {
  active: "bg-green-100 text-green-700",
  trial: "bg-blue-100 text-blue-700",
  trial_done: "bg-cyan-100 text-cyan-700",
  applying: "bg-yellow-100 text-yellow-700",
  suspended: "bg-orange-100 text-orange-700",
  graduated: "bg-purple-100 text-purple-700",
  withdrawn: "bg-gray-100 text-gray-500",
};

export default function ActivitiesPage() {
  const [enrollments, setEnrollments] = useState<Enrollment[]>([]);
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
        data: Enrollment[];
        meta: { total: number };
      }>("/enrollments", { params });
      setEnrollments(res.data.data);
      setTotal(res.data.meta?.total ?? 0);
    } catch {
      setEnrollments([]);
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
        <h2 className="text-2xl font-bold text-gray-800">受講契約管理</h2>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      {/* 検索・フィルター */}
      <div className="bg-white rounded-xl shadow p-4 mb-6 flex gap-3 flex-wrap">
        <form onSubmit={handleSearch} className="flex gap-2 flex-1">
          <input
            className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="契約番号・生徒名・保護者名で検索"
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
              <th className="text-left px-4 py-3">契約番号</th>
              <th className="text-left px-4 py-3">生徒名</th>
              <th className="text-left px-4 py-3">ブランド / 校舎</th>
              <th className="text-left px-4 py-3">コース</th>
              <th className="text-left px-4 py-3">月謝</th>
              <th className="text-left px-4 py-3">ステータス</th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {enrollments.length === 0 && (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-gray-400">
                  該当する受講契約がありません
                </td>
              </tr>
            )}
            {enrollments.map((e) => (
              <tr key={e.id} className="hover:bg-gray-50">
                <td className="px-4 py-3 font-mono text-xs text-gray-500">{e.contract_no}</td>
                <td className="px-4 py-3 font-medium text-gray-800">
                  {e.student_last_name} {e.student_first_name}
                </td>
                <td className="px-4 py-3 text-gray-600">
                  <div>{e.brand}</div>
                  <div className="text-xs text-gray-400">{e.campus}</div>
                </td>
                <td className="px-4 py-3 text-gray-600">{e.course}</td>
                <td className="px-4 py-3 text-gray-700">
                  ¥{Number(e.monthly_fee).toLocaleString()}
                </td>
                <td className="px-4 py-3">
                  <span
                    className={`px-2 py-1 rounded-full text-xs font-medium ${
                      STATUS_COLOR[e.status] || "bg-gray-100 text-gray-600"
                    }`}
                  >
                    {STATUS_LABEL[e.status] || e.status}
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
