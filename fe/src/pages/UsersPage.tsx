import React, { useEffect, useState, useCallback } from "react";
import client from "../api/client";
import type { User } from "../types";
import { useAuth } from "../contexts/AuthContext";

const ROLE_LABEL: Record<string, string> = {
  system_admin: "システム管理者",
  hq_admin: "本部管理者",
  campus_admin: "校舎管理者",
  staff: "スタッフ",
};
const ROLE_COLOR: Record<string, string> = {
  system_admin: "bg-red-100 text-red-700",
  hq_admin: "bg-purple-100 text-purple-700",
  campus_admin: "bg-blue-100 text-blue-700",
  staff: "bg-gray-100 text-gray-600",
};

export default function UsersPage() {
  const { user: me } = useAuth();
  const [users, setUsers] = useState<User[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");

  const load = useCallback(async () => {
    if (!["system_admin", "hq_admin"].includes(me?.role ?? "")) {
      setError("この画面を閲覧する権限がありません");
      setLoading(false);
      return;
    }
    try {
      const res = await client.get("/users");
      setUsers(res.data.data ?? []);
    } catch { setError("ユーザー一覧の取得に失敗しました"); } finally { setLoading(false); }
  }, [me]);

  useEffect(() => { load(); }, [load]);

  if (error) return <div className="p-8 text-red-600">{error}</div>;

  return (
    <div className="p-6">
      <div className="flex items-center justify-between mb-5">
        <h2 className="text-2xl font-bold text-gray-800">ユーザー管理</h2>
        <span className="text-sm text-gray-500">{users.length} 件</span>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        {loading ? <div className="p-8 text-center text-gray-400">読み込み中...</div> : (
          <table className="w-full text-sm">
            <thead className="bg-gray-50 text-gray-600 text-left">
              <tr>
                <th className="px-4 py-3 font-medium">名前</th>
                <th className="px-4 py-3 font-medium">メールアドレス</th>
                <th className="px-4 py-3 font-medium">ロール</th>
                <th className="px-4 py-3 font-medium">担当校舎</th>
                <th className="px-4 py-3 font-medium">状態</th>
                <th className="px-4 py-3 font-medium">作成日</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {users.length === 0 && <tr><td colSpan={6} className="px-4 py-10 text-center text-gray-400">ユーザーがいません</td></tr>}
              {users.map((u) => (
                <tr key={u.id} className="hover:bg-gray-50">
                  <td className="px-4 py-3 font-medium text-gray-800">{u.name}</td>
                  <td className="px-4 py-3 text-gray-600">{u.email}</td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${ROLE_COLOR[u.role] || "bg-gray-100 text-gray-500"}`}>
                      {ROLE_LABEL[u.role] || u.role}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-gray-600">{u.campus || "-"}</td>
                  <td className="px-4 py-3">
                    <span className={`px-2 py-1 rounded-full text-xs font-medium ${u.is_active ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-500"}`}>
                      {u.is_active ? "有効" : "無効"}
                    </span>
                  </td>
                  <td className="px-4 py-3 text-gray-500 text-xs">{u.created_at ? u.created_at.substring(0, 10) : "-"}</td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
