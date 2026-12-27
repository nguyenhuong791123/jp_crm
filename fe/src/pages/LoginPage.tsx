import React, { useState } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../contexts/AuthContext";

const DEMO_ROLES = [
  { role: "system_admin", label: "システム管理者", color: "bg-red-600 hover:bg-red-700" },
  { role: "hq_admin", label: "本部管理者", color: "bg-purple-600 hover:bg-purple-700" },
  { role: "campus_admin", label: "校舎管理者", color: "bg-blue-600 hover:bg-blue-700" },
  { role: "staff", label: "スタッフ", color: "bg-green-600 hover:bg-green-700" },
];

export default function LoginPage() {
  const { login, demoLogin } = useAuth();
  const navigate = useNavigate();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const [demoLoading, setDemoLoading] = useState<string | null>(null);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError("");
    setLoading(true);
    try {
      await login(email, password);
      navigate("/");
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { error?: string } } })?.response?.data?.error ??
        "ログインに失敗しました";
      setError(msg);
    } finally {
      setLoading(false);
    }
  };

  const handleDemoLogin = async (role: string) => {
    setError("");
    setDemoLoading(role);
    try {
      await demoLogin(role);
      navigate("/");
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { error?: string } } })?.response?.data?.error ??
        "デモログインに失敗しました";
      setError(msg);
    } finally {
      setDemoLoading(null);
    }
  };

  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-900 to-blue-700 flex items-center justify-center p-4">
      <div className="w-full max-w-md">
        {/* ロゴ */}
        <div className="text-center mb-8">
          <h1 className="text-3xl font-bold text-white">J PREP CRM</h1>
          <p className="text-blue-200 mt-2">顧客関係管理システム</p>
        </div>

        <div className="bg-white rounded-2xl shadow-2xl p-8">
          <h2 className="text-xl font-semibold text-gray-800 mb-6">ログイン</h2>

          {error && (
            <div className="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm">
              {error}
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                メールアドレス
              </label>
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder="mail@example.com"
                required
                autoComplete="username"
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">
                パスワード
              </label>
              <input
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                placeholder="パスワードを入力"
                required
                autoComplete="current-password"
              />
            </div>
            <button
              type="submit"
              disabled={loading}
              className="w-full bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-medium py-2.5 rounded-lg transition-colors"
            >
              {loading ? "ログイン中..." : "ログイン"}
            </button>
          </form>

          {/* デモアカウント */}
          <div className="mt-6 pt-6 border-t border-gray-100">
            <p className="text-xs text-gray-500 text-center mb-3">
              デモアカウント（ワンクリックログイン）
            </p>
            <div className="grid grid-cols-2 gap-2">
              {DEMO_ROLES.map(({ role, label, color }) => (
                <button
                  key={role}
                  onClick={() => handleDemoLogin(role)}
                  disabled={demoLoading !== null}
                  className={`${color} disabled:opacity-50 text-white text-xs font-medium py-2 px-3 rounded-lg transition-colors`}
                >
                  {demoLoading === role ? "接続中..." : label}
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
