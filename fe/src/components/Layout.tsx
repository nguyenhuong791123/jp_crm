import React, { useState } from "react";
import { Outlet, NavLink, useNavigate } from "react-router-dom";
import { useAuth } from "../contexts/AuthContext";

interface NavItem {
  to: string;
  label: string;
  icon: string;
  roles?: string[];
}

interface NavGroup {
  group: string;
  items: NavItem[];
}

const NAV_GROUPS: NavGroup[] = [
  {
    group: "業務",
    items: [
      { to: "/", label: "ダッシュボード", icon: "🏠" },
      { to: "/students", label: "生徒管理", icon: "👨‍🎓" },
      { to: "/enrollments", label: "受講契約", icon: "📝" },
      { to: "/inquiries", label: "問い合わせ", icon: "💬" },
      { to: "/attendances", label: "出欠管理", icon: "✅" },
      { to: "/billings", label: "月謝請求", icon: "💴" },
    ],
  },
  {
    group: "マスタ",
    items: [
      { to: "/instructors", label: "講師管理", icon: "👩‍🏫" },
      { to: "/classrooms", label: "校舎管理", icon: "🏫" },
    ],
  },
  {
    group: "管理",
    items: [
      { to: "/users", label: "ユーザー管理", icon: "👤", roles: ["system_admin", "hq_admin"] },
      { to: "/audit-logs", label: "監査ログ", icon: "📋", roles: ["system_admin", "hq_admin"] },
      { to: "/maintenance", label: "メンテナンス", icon: "⚙️", roles: ["system_admin"] },
    ],
  },
];

export default function Layout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [collapsed, setCollapsed] = useState(false);

  const handleLogout = async () => {
    logout();
    navigate("/login");
  };

  const canSee = (item: NavItem) => {
    if (!item.roles) return true;
    return item.roles.includes(user?.role ?? "");
  };

  return (
    <div className="flex h-screen bg-gray-50">
      {/* サイドバー */}
      <aside
        className={`${
          collapsed ? "w-16" : "w-60"
        } bg-blue-900 text-white flex flex-col transition-all duration-200 flex-shrink-0`}
      >
        <div className="p-4 border-b border-blue-800 flex items-center justify-between">
          {!collapsed && (
            <div>
              <h1 className="text-lg font-bold leading-tight">J PREP CRM</h1>
              <p className="text-blue-300 text-xs mt-0.5">顧客管理システム</p>
            </div>
          )}
          <button
            onClick={() => setCollapsed((c) => !c)}
            className="text-blue-300 hover:text-white p-1 rounded"
            title={collapsed ? "展開" : "折りたたむ"}
          >
            {collapsed ? "▶" : "◀"}
          </button>
        </div>

        <nav className="flex-1 py-2 overflow-y-auto">
          {NAV_GROUPS.map((group) => {
            const visibleItems = group.items.filter(canSee);
            if (visibleItems.length === 0) return null;
            return (
              <div key={group.group} className="mb-2">
                {!collapsed && (
                  <p className="px-4 py-1 text-xs text-blue-400 uppercase tracking-wider">
                    {group.group}
                  </p>
                )}
                {visibleItems.map((item) => (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    end={item.to === "/"}
                    title={collapsed ? item.label : undefined}
                    className={({ isActive }) =>
                      `flex items-center gap-3 px-4 py-2.5 text-sm transition-colors ${
                        isActive
                          ? "bg-blue-700 text-white"
                          : "text-blue-200 hover:bg-blue-800 hover:text-white"
                      }`
                    }
                  >
                    <span className="text-base flex-shrink-0">{item.icon}</span>
                    {!collapsed && <span>{item.label}</span>}
                  </NavLink>
                ))}
              </div>
            );
          })}
        </nav>

        <div className="p-4 border-t border-blue-800">
          {!collapsed && (
            <div className="text-xs text-blue-300 mb-2">
              <div className="font-medium text-white truncate">{user?.name}</div>
              <div className="truncate">{user?.role}</div>
            </div>
          )}
          <button
            onClick={handleLogout}
            className="w-full text-left text-xs text-blue-300 hover:text-white transition-colors"
            title="ログアウト"
          >
            {collapsed ? "🚪" : "ログアウト →"}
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
