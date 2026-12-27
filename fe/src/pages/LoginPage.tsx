import React, { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../contexts/AuthContext";

const DEMO_ROLES = [
  { role: "system_admin", label: "👑 システム管理者でログイン" },
  { role: "hq_admin", label: "🏢 本部管理者でログイン" },
  { role: "campus_admin", label: "🏫 校舎管理者でログイン" },
  { role: "staff", label: "👤 スタッフでログイン" },
] as const;

export default function LoginPage() {
  const { login, demoLogin, user } = useAuth();
  const navigate = useNavigate();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);

  if (user) {
    navigate("/", { replace: true });
    return null;
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError("");
    setLoading(true);
    try {
      await login(email, password);
      navigate("/");
    } catch {
      setError("メールアドレスまたはパスワードが正しくありません");
    } finally {
      setLoading(false);
    }
  };

  const handleDemoLogin = async (role: string) => {
    setError("");
    setLoading(true);
    try {
      await demoLogin(role);
      navigate("/");
    } catch {
      setError("デモログインに失敗しました。しばらくしてから再試行してください。");
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-900 to-blue-700 flex items-center justify-center p-4">
      <div className="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div className="text-center mb-8">
          <h1 className="text-3xl font-bold text-blue-900">J PREP CRM</h1>
          <p className="text-gray-500 mt-2">学習塾顧客管理システム</p>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">メールアドレス</label>
            <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required
              className="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="例: admin@jprep.co.jp" />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">パスワード</label>
            <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required
              className="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="パスワードを入力" />
          </div>

          {error && <p className="text-red-600 text-sm bg-red-50 p-2 rounded">{error}</p>}

          <button type="submit" disabled={loading}
            className="w-full bg-blue-700 text-white py-2 rounded-lg font-medium hover:bg-blue-800 transition-colors disabled:opacity-50">
            {loading ? "ログイン中..." : "ログイン"}
          </button>
        </form>

        <div className="mt-6">
          <div className="flex items-center gap-3 mb-3">
            <div className="flex-1 border-t border-gray-200" />
            <p className="text-sm text-gray-400">デモアカウント（パスワード不要）</p>
            <div className="flex-1 border-t border-gray-200" />
          </div>
          <div className="space-y-2">
            {DEMO_ROLES.map(({ role, label }) => (
              <button key={role} onClick={() => handleDemoLogin(role)} disabled={loading}
                className="w-full border border-blue-300 text-blue-700 py-2 rounded-lg text-sm hover:bg-blue-50 transition-colors disabled:opacity-50">
                {label}
              </button>
            ))}
          </div>
          <div className="mt-4 text-xs text-gray-400 text-center">
            <p>管理者: admin@jprep.co.jp / Demo1234!</p>
          </div>
        </div>
      </div>
    </div>
  );
}
