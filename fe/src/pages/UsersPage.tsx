import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { User } from "../types";
import { useAuth } from "../contexts/AuthContext";

const ROLE_LABELS: Record<string, { label: string; color: string }> = {
  system_admin: { label: "システム管理者", color: "bg-red-100 text-red-700" },
  hq_admin: { label: "本部管理者", color: "bg-purple-100 text-purple-700" },
  campus_admin: { label: "校舎管理者", color: "bg-blue-100 text-blue-700" },
  staff: { label: "スタッフ", color: "bg-green-100 text-green-700" },
};

export default function UsersPage() {
  const { user: currentUser } = useAuth();
  const [users, setUsers] = useState<User[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  const fetchUsers = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      const res = await client.get<{ status: string; data: User[] }>("/users");
      setUsers(res.data.data);
    } catch {
      setError("ユーザー一覧の取得に失敗しました");
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    fetchUsers();
  }, [fetchUsers]);

  if (!["system_admin", "hq_admin"].includes(currentUser?.role ?? "")) {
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
        <h1 className="text-2xl font-bold text-gray-900">ユーザー管理</h1>
        <span className="text-sm text-gray-500">全 {users.length} 件</span>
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
                <th className="text-left px-4 py-3 font-medium text-gray-600">氏名</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">メールアドレス</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">ロール</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">所属校舎</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">状態</th>
                <th className="text-left px-4 py-3 font-medium text-gray-600">登録日</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-50">
              {users.length === 0 ? (
                <tr>
                  <td colSpan={6} className="text-center py-12 text-gray-400">
                    ユーザーが見つかりません
                  </td>
                </tr>
              ) : (
                users.map((u) => {
                  const rl = ROLE_LABELS[u.role] ?? { label: u.role, color: "bg-gray-100 text-gray-600" };
                  return (
                    <tr key={u.id} className="hover:bg-gray-50 transition-colors">
                      <td className="px-4 py-3 font-medium text-gray-900">{u.name}</td>
                      <td className="px-4 py-3 text-gray-600 text-xs">{u.email}</td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${rl.color}`}>
                          {rl.label}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-600 text-xs">{u.campus ?? "-"}</td>
                      <td className="px-4 py-3">
                        <span className={`text-xs px-2 py-0.5 rounded-full font-medium ${u.is_active ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-500"}`}>
                          {u.is_active ? "有効" : "無効"}
                        </span>
                      </td>
                      <td className="px-4 py-3 text-gray-500 text-xs">
                        {u.created_at ? new Date(u.created_at).toLocaleDateString("ja-JP") : "-"}
                      </td>
                    </tr>
                  );
                })
              )}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
