import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import { useAuth } from "../contexts/AuthContext";

interface AuditLog {
  id: number;
  user_name: string | null;
  ip_address: string | null;
  action: string;
  target_table: string;
  target_id: string | null;
  created_at: string;
}

interface PaginatedMeta {
  total: number;
  per_page: number;
  current_page: number;
  last_page: number;
}

export default function AuditLogsPage() {
  const { user } = useAuth();
  const [logs, setLogs] = useState<AuditLog[]>([]);
  const [meta, setMeta] = useState<PaginatedMeta>({ total: 0, per_page: 20, current_page: 1, last_page: 1 });
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const perPage = 20;

  const fetchLogs = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const res = await client.get<{ status: string; data: AuditLog[]; meta: PaginatedMeta }>("/audit-logs", {
        params: { page, per_page: perPage },
      });
      setLogs(res.data.data);
      setMeta(res.data.meta);
    } catch {
      setError("監査ログの取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, [page]);

  useEffect(() => {
    fetchLogs();
  }, [fetchLogs]);

  if (!["system_admin", "hq_admin"].includes(user?.role ?? "")) {
    return (
      <div className="p-6">
        <div className="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
          この画面を表示する権限がありません。
        </div>
      </div>
    );
  }

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-6">
        <h1 className="text-2xl font-bold text-gray-900">監査ログ</h1>
        <span className="text-sm text-gray-500">全 {meta.total} 件</span>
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
                <th className="text-left px-4 py-3 font-medium text-gray-600">日時</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ユーザー</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">アクション</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">テーブル</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">対象ID</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">IPアドレス</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {logs.length === 0 ? (
                <tr>
                  <td colSpan={6} className="text-center py-12 text-gray-400">
                    監査ログが見つかりません
                  </td>
                </tr>
              ) : (
                logs.map((log) => (
                  <tr key={log.id} className="hover:bg-gray-50 transition-colors">
                    <td className="px-4 py-3 text-xs text-gray-500 whitespace-nowrap">
                      {new Date(log.created_at).toLocaleString("ja-JP")}
                    </td>
                    <td className="px-4 py-3 text-gray-700">{log.user_name ?? "-"}</td>
                    <td className="px-4 py-3">
                      <span className="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded">
                        {log.action}
                      </span>
                    </td>
                    <td className="px-4 py-3 font-mono text-xs text-gray-500">{log.target_table}</td>
                    <td className="px-4 py-3 font-mono text-xs text-gray-500">{log.target_id ?? "-"}</td>
                    <td className="px-4 py-3 font-mono text-xs text-gray-400">{log.ip_address ?? "-"}</td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        )}
      </div>

      {meta.last_page > 1 && (
        <div className="flex items-center justify-between mt-4">
          <span className="text-sm text-gray-500">
            {(page - 1) * perPage + 1}–{Math.min(page * perPage, meta.total)} 件 / {meta.total} 件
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
              onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
              disabled={page === meta.last_page}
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
