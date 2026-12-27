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

export default function AuditLogsPage() {
  const { user: me } = useAuth();
  const [logs, setLogs] = useState<AuditLog[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [page, setPage] = useState(1);
  const [total, setTotal] = useState(0);

  const load = useCallback(async () => {
    if (!["system_admin", "hq_admin"].includes(me?.role ?? "")) {
      setError("この画面を閲覧する権限がありません");
      setLoading(false);
      return;
    }
    try {
      const res = await client.get("/audit-logs", { params: { per_page: 30, page } });
      setLogs(res.data.data ?? []);
      setTotal(res.data.meta?.total ?? 0);
    } catch { setError("監査ログの取得に失敗しました"); } finally { setLoading(false); }
  }, [me, page]);

  useEffect(() => { load(); }, [load]);

  if (error) return <div className="p-8 text-red-600">{error}</div>;

  const lastPage = Math.ceil(total / 30);

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">監査ログ</h2>
        <span className="text-sm text-gray-500">全 {total} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? <div className="p-8 text-center text-gray-400">読み込み中...</div> : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">日時</th>
                <th className="px-4 py-3 font-medium">ユーザー</th>
                <th className="px-4 py-3 font-medium">操作</th>
                <th className="px-4 py-3 font-medium">対象テーブル</th>
                <th className="px-4 py-3 font-medium">対象ID</th>
                <th className="px-4 py-3 font-medium">IPアドレス</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {logs.length === 0 && <tr><td colSpan={6} className="px-4 py-10 text-center text-gray-400">ログがありません</td></tr>}
              {logs.map((log) => (
                <tr key={log.id} className="hover:bg-gray-50">
                  <td className="px-4 py-3 text-xs text-gray-500">{log.created_at?.substring(0, 19).replace("T", " ")}</td>
                  <td className="px-4 py-3 text-gray-700">{log.user_name || "-"}</td>
                  <td className="px-4 py-3">
                    <span className="px-2 py-1 bg-blue-50 text-blue-700 rounded text-xs font-mono">{log.action}</span>
                  </td>
                  <td className="px-4 py-3 text-gray-600 font-mono text-xs">{log.target_table}</td>
                  <td className="px-4 py-3 text-gray-500 text-xs">{log.target_id || "-"}</td>
                  <td className="px-4 py-3 text-gray-500 text-xs">{log.ip_address || "-"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>

      {lastPage > 1 && (
        <div className="flex justify-center gap-2 mt-4">
          <button onClick={() => setPage((p) => Math.max(1, p - 1))} disabled={page === 1} className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">前へ</button>
          <span className="px-3 py-1 text-sm text-gray-600">{page} / {lastPage}</span>
          <button onClick={() => setPage((p) => p + 1)} disabled={page >= lastPage} className="px-3 py-1 border rounded-lg text-sm disabled:opacity-50">次へ</button>
        </div>
      )}
    </div>
  );
}
