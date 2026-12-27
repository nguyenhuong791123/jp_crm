import React, { useEffect, useState } from "react";
import client from "../api/client";
import { useAuth } from "../contexts/AuthContext";

interface WorkflowState {
  code: string;
  label: string;
  tone: string;
  kind: string;
  sort_order: number;
}

interface WorkflowTransition {
  from_state: string;
  to_state: string;
  action: string;
  actor_role: string | null;
}

interface Workflow {
  id: number;
  code: string;
  name: string;
  module: string;
  is_active: boolean;
  states: WorkflowState[];
  transitions: WorkflowTransition[];
}

interface BusinessFlow {
  id: number;
  code: string;
  name: string;
  description: string | null;
  is_active: boolean;
}

type Tab = "workflows" | "business_flows" | "options" | "server_settings";

const TONE_STYLES: Record<string, string> = {
  success: "bg-green-100 text-green-700",
  danger: "bg-red-100 text-red-700",
  warning: "bg-yellow-100 text-yellow-700",
  primary: "bg-blue-100 text-blue-700",
  neutral: "bg-gray-100 text-gray-700",
};

export default function MaintenancePage() {
  const { user } = useAuth();
  const [tab, setTab] = useState<Tab>("workflows");
  const [workflows, setWorkflows] = useState<Workflow[]>([]);
  const [businessFlows, setBusinessFlows] = useState<BusinessFlow[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    if (tab === "workflows") {
      setLoading(true);
      client
        .get<{ data: Workflow[] }>("/workflows")
        .then((r) => setWorkflows(r.data.data))
        .catch(() => setError("ワークフローの取得に失敗しました"))
        .finally(() => setLoading(false));
    } else if (tab === "business_flows") {
      setLoading(true);
      client
        .get<{ data: BusinessFlow[] }>("/business-flows")
        .then((r) => setBusinessFlows(r.data.data))
        .catch(() => setError("業務フローの取得に失敗しました"))
        .finally(() => setLoading(false));
    }
  }, [tab]);

  const TAB_ITEMS: { key: Tab; label: string; roles?: string[] }[] = [
    { key: "workflows", label: "ワークフロー" },
    { key: "business_flows", label: "業務フロー" },
    { key: "options", label: "選択肢マスタ" },
    { key: "server_settings", label: "サーバー設定", roles: ["system_admin"] },
  ];

  const visibleTabs = TAB_ITEMS.filter(
    (t) => !t.roles || t.roles.includes(user?.role ?? "")
  );

  return (
    <div className="p-6">
      <h1 className="text-2xl font-bold text-gray-900 mb-6">メンテナンス</h1>

      {/* タブ */}
      <div className="border-b border-gray-200 mb-6">
        <div className="flex gap-1">
          {visibleTabs.map((t) => (
            <button
              key={t.key}
              onClick={() => { setTab(t.key); setError(""); }}
              className={`px-4 py-2 text-sm font-medium border-b-2 transition-colors ${
                tab === t.key
                  ? "border-blue-500 text-blue-600"
                  : "border-transparent text-gray-500 hover:text-gray-700"
              }`}
            >
              {t.label}
            </button>
          ))}
        </div>
      </div>

      {error && (
        <div className="bg-red-50 border border-red-200 text-red-700 rounded-lg p-3 mb-4 text-sm">{error}</div>
      )}

      {loading && (
        <div className="text-center py-12 text-gray-400">読み込み中...</div>
      )}

      {/* ワークフロー */}
      {!loading && tab === "workflows" && (
        <div className="space-y-6">
          {workflows.map((wf) => (
            <div key={wf.id} className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
              <div className="flex items-center gap-3 mb-4">
                <h2 className="text-base font-semibold text-gray-800">{wf.name}</h2>
                <span className="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded">{wf.module}</span>
                {!wf.is_active && (
                  <span className="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded">無効</span>
                )}
              </div>
              {/* ステート */}
              <div className="flex flex-wrap gap-2 mb-3">
                {wf.states
                  .sort((a, b) => a.sort_order - b.sort_order)
                  .map((s) => (
                    <span
                      key={s.code}
                      className={`text-xs px-2 py-1 rounded-full font-medium ${TONE_STYLES[s.tone] ?? TONE_STYLES.neutral}`}
                    >
                      {s.label}
                    </span>
                  ))}
              </div>
              {/* トランジション */}
              <div className="text-xs text-gray-500 space-y-1">
                {wf.transitions.map((t, i) => (
                  <div key={i} className="flex items-center gap-1">
                    <span className="font-medium">{t.from_state}</span>
                    <span>→</span>
                    <span className="font-medium">{t.to_state}</span>
                    <span className="text-gray-400">({t.action})</span>
                    {t.actor_role && (
                      <span className="bg-gray-100 px-1 rounded">{t.actor_role}</span>
                    )}
                  </div>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}

      {/* 業務フロー */}
      {!loading && tab === "business_flows" && (
        <div className="space-y-4">
          {businessFlows.map((bf) => (
            <div key={bf.id} className="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
              <div className="flex items-center gap-3">
                <h2 className="text-base font-semibold text-gray-800">{bf.name}</h2>
                <span className="text-xs font-mono text-gray-400">{bf.code}</span>
                {!bf.is_active && (
                  <span className="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded">無効</span>
                )}
              </div>
              {bf.description && (
                <p className="text-sm text-gray-500 mt-2">{bf.description}</p>
              )}
            </div>
          ))}
        </div>
      )}

      {/* 選択肢マスタ */}
      {!loading && tab === "options" && (
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center text-gray-500">
          選択肢マスタの表示・編集機能は管理画面で提供されます。
        </div>
      )}

      {/* サーバー設定 */}
      {!loading && tab === "server_settings" && (
        <div className="bg-white rounded-xl shadow-sm border border-gray-100 p-6 text-center text-gray-500">
          サーバー設定はシステム管理者のみアクセスできます。
        </div>
      )}
    </div>
  );
}
