import React, { useEffect, useState } from "react";
import client from "../api/client";

interface Student {
  id: number;
  student_id: string;
  last_name: string;
  first_name: string;
  last_name_kana: string;
  first_name_kana: string;
  grade: string;
  status: string;
  brand: string | null;
  campus: string | null;
  guardian1_name: string | null;
  guardian1_phone: string | null;
  guardian1_email: string | null;
  enrolled_date: string | null;
  created_at: string;
}

const STATUS_LABEL: Record<string, string> = {
  体験申込: "体験申込",
  体験済: "体験済",
  入塾手続き中: "手続き中",
  受講中: "受講中",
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

export default function CustomersPage() {
  const [students, setStudents] = useState<Student[]>([]);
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
        data: Student[];
        meta: { total: number };
      }>("/students", { params });
      setStudents(res.data.data);
      setTotal(res.data.meta?.total ?? 0);
    } catch {
      setStudents([]);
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
        <h2 className="text-2xl font-bold text-gray-800">生徒管理</h2>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      {/* 検索・フィルター */}
      <div className="bg-white rounded-xl shadow p-4 mb-6 flex gap-3 flex-wrap">
        <form onSubmit={handleSearch} className="flex gap-2 flex-1">
          <input
            className="flex-1 border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            placeholder="氏名・生徒ID・保護者名で検索"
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
          <option value="">すべての在籍状況</option>
          {Object.keys(STATUS_LABEL).map((s) => (
            <option key={s} value={s}>{STATUS_LABEL[s]}</option>
          ))}
        </select>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-gray-600">
            <tr>
              <th className="text-left px-4 py-3">生徒ID</th>
              <th className="text-left px-4 py-3">氏名</th>
              <th className="text-left px-4 py-3">学年</th>
              <th className="text-left px-4 py-3">校舎</th>
              <th className="text-left px-4 py-3">保護者</th>
              <th className="text-left px-4 py-3">在籍状況</th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {students.length === 0 && (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-gray-400">
                  該当する生徒がいません
                </td>
              </tr>
            )}
            {students.map((s) => (
              <tr key={s.id} className="hover:bg-gray-50">
                <td className="px-4 py-3 font-mono text-xs text-gray-500">{s.student_id}</td>
                <td className="px-4 py-3 font-medium text-gray-800">
                  {s.last_name} {s.first_name}
                  <span className="block text-xs text-gray-400">
                    {s.last_name_kana} {s.first_name_kana}
                  </span>
                </td>
                <td className="px-4 py-3 text-gray-600">{s.grade}</td>
                <td className="px-4 py-3 text-gray-600">{s.campus || "-"}</td>
                <td className="px-4 py-3 text-gray-600">{s.guardian1_name || "-"}</td>
                <td className="px-4 py-3">
                  <span
                    className={`px-2 py-1 rounded-full text-xs font-medium ${
                      STATUS_COLOR[s.status] || "bg-gray-100 text-gray-500"
                    }`}
                  >
                    {STATUS_LABEL[s.status] || s.status}
                  </span>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* ページネーション */}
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
