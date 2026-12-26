import React from "react";
import { Outlet, NavLink, useNavigate } from "react-router-dom";
import { useAuth } from "../contexts/AuthContext";

const navItems = [
  { to: "/", label: "ダッシュボード", icon: "🏠", exact: true },
  { to: "/customers", label: "顧客管理", icon: "🏢" },
  { to: "/deals", label: "商談管理", icon: "💼" },
  { to: "/activities", label: "活動履歴", icon: "📋" },
  { to: "/emails", label: "メール送信", icon: "✉️" },
];

export default function Layout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = () => {
    logout();
    navigate("/login");
  };

  return (
    <div className="flex h-screen bg-gray-50">
      {/* サイドバー */}
      <aside className="w-64 bg-blue-900 text-white flex flex-col">
        <div className="p-6 border-b border-blue-800">
          <h1 className="text-xl font-bold">J PREP CRM</h1>
          <p className="text-blue-300 text-sm mt-1">顧客関係管理</p>
        </div>
        <nav className="flex-1 py-4">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.exact}
              className={({ isActive }) =>
                `flex items-center gap-3 px-6 py-3 text-sm transition-colors ${
                  isActive
                    ? "bg-blue-700 text-white"
                    : "text-blue-200 hover:bg-blue-800 hover:text-white"
                }`
              }
            >
              <span>{item.icon}</span>
              <span>{item.label}</span>
            </NavLink>
          ))}
          {user?.role === "admin" && (
            <NavLink
              to="/users"
              className={({ isActive }) =>
                `flex items-center gap-3 px-6 py-3 text-sm transition-colors ${
                  isActive
                    ? "bg-blue-700 text-white"
                    : "text-blue-200 hover:bg-blue-800 hover:text-white"
                }`
              }
            >
              <span>👥</span>
              <span>ユーザー管理</span>
            </NavLink>
          )}
        </nav>
        <div className="p-4 border-t border-blue-800">
          <div className="text-sm text-blue-300 mb-2">
            <div className="font-medium text-white">{user?.name}</div>
            <div>{user?.role === "admin" ? "管理者" : "メンバー"}</div>
          </div>
          <button
            onClick={handleLogout}
            className="w-full text-left text-sm text-blue-300 hover:text-white transition-colors"
          >
            ログアウト →
          </button>
        </div>
      </aside>

      {/* メインコンテンツ */}
      <main className="flex-1 overflow-auto">
        <Outlet />
      </main>
    </div>
  );
}
