import React, { useEffect, useState } from "react";
import client from "../api/client";
import { useAuth } from "../contexts/AuthContext";

type Tab = "options" | "workflows" | "business-flows" | "server-settings";

interface OptionGroup {
  id: number;
  code: string;
  name: string;
  is_active: boolean;
  items?: { id: number; code: string; label: string; sort_order: number; is_active: boolean }[];
}

interface Workflow {
  id: number;
  code: string;
  name: string;
  module: string;
  is_active: boolean;
  states?: { id: number; code: string; label: string; tone: string; kind: string; sort_order: number }[];
}

interface BusinessFlow {
  id: number;
  code: string;
  name: string;
  description: string | null;
  is_active: boolean;
}

interface ServerSetting {
  id: number;
  kind: string;
  name: string;
  host: string;
  port: number;
  protocol: string;
  username: string | null;
  from_address: string | null;
  is_default: boolean;
  is_active: boolean;
}

export default function MaintenancePage() {
  const { user: me } = useAuth();
  const [tab, setTab] = useState<Tab>("options");

  if (me?.role !== "system_admin") {
    return <div className="p-8 text-red-600">この画面はシステム管理者のみアクセスできます。</div>;
  }

  return (
    <div className="p-6">
      <h2 className="text-2xl font-bold text-gray-800 mb-5">メンテナンス</h2>

      <div className="flex gap-2 mb-6 border-b">
        {([
          ["options", "選択肢管理"],
          ["workflows", "ワークフロー"],
          ["business-flows", "業務フロー"],
          ["server-settings", "サーバー設定"],
        ] as [Tab, string][]).map(([t, label]) => (
          <button key={t} onClick={() => setTab(t)}
            className={`px-4 py-2 text-sm font-medium border-b-2 transition-colors ${
              tab === t ? "border-blue-700 text-blue-700" : "border-transparent text-gray-500 hover:text-gray-700"
            }`}>
            {label}
          </button>
        ))}
      </div>

      {tab === "options" && <OptionsTab />}
      {tab === "workflows" && <WorkflowsTab />}
      {tab === "business-flows" && <BusinessFlowsTab />}
      {tab === "server-settings" && <ServerSettingsTab />}
    </div>
  );
}

function OptionsTab() {
  const [groups, setGroups] = useState<OptionGroup[]>([]);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState<OptionGroup | null>(null);

  useEffect(() => {
    client.get("/options").then((res) => {
      setGroups(res.data.data ?? []);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, []);

  if (loading) return <div className="text-gray-400 py-8 text-center">読み込み中...</div>;

  return (
    <div className="flex gap-4">
      <div className="w-64 bg-white rounded-xl shadow p-3 flex-shrink-0">
        <p className="text-xs font-semibold text-gray-500 uppercase mb-2 px-2">選択肢グループ</p>
        {groups.map((g) => (
          <button key={g.id} onClick={() => setSelected(g)}
            className={`w-full text-left px-3 py-2 rounded-lg text-sm transition-colors ${
              selected?.id === g.id ? "bg-blue-700 text-white" : "hover:bg-gray-100 text-gray-700"
            }`}>
            {g.name}
            <span className="text-xs ml-1 opacity-70">({g.code})</span>
          </button>
        ))}
      </div>
      <div className="flex-1 bg-white rounded-xl shadow p-4">
        {!selected ? (
          <p className="text-gray-400 text-center py-10">左のグループを選択してください</p>
        ) : (
          <>
            <h3 className="text-lg font-semibold text-gray-800 mb-3">{selected.name} の選択肢</h3>
            <table className="w-full text-sm">
              <thead className="bg-gray-50 text-gray-600 text-left">
                <tr>
                  <th className="px-3 py-2 font-medium">コード</th>
                  <th className="px-3 py-2 font-medium">ラベル</th>
                  <th className="px-3 py-2 font-medium">表示順</th>
                  <th className="px-3 py-2 font-medium">状態</th>
                </tr>
              </thead>
              <tbody className="divide-y">
                {(selected.items || []).map((item) => (
                  <tr key={item.id} className="hover:bg-gray-50">
                    <td className="px-3 py-2 font-mono text-xs text-gray-500">{item.code}</td>
                    <td className="px-3 py-2 text-gray-800">{item.label}</td>
                    <td className="px-3 py-2 text-gray-500">{item.sort_order}</td>
                    <td className="px-3 py-2">
                      <span className={`px-2 py-0.5 rounded-full text-xs ${item.is_active ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-400"}`}>
                        {item.is_active ? "有効" : "無効"}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </>
        )}
      </div>
    </div>
  );
}

function WorkflowsTab() {
  const [workflows, setWorkflows] = useState<Workflow[]>([]);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState<Workflow | null>(null);

  useEffect(() => {
    client.get("/workflows").then((res) => {
      setWorkflows(res.data.data ?? []);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, []);

  if (loading) return <div className="text-gray-400 py-8 text-center">読み込み中...</div>;

  return (
    <div className="flex gap-4">
      <div className="w-64 bg-white rounded-xl shadow p-3 flex-shrink-0">
        <p className="text-xs font-semibold text-gray-500 uppercase mb-2 px-2">ワークフロー</p>
        {workflows.map((wf) => (
          <button key={wf.id} onClick={() => setSelected(wf)}
            className={`w-full text-left px-3 py-2 rounded-lg text-sm transition-colors ${
              selected?.id === wf.id ? "bg-blue-700 text-white" : "hover:bg-gray-100 text-gray-700"
            }`}>
            {wf.name}
          </button>
        ))}
      </div>
      <div className="flex-1 bg-white rounded-xl shadow p-4">
        {!selected ? (
          <p className="text-gray-400 text-center py-10">左のワークフローを選択してください</p>
        ) : (
          <>
            <h3 className="text-lg font-semibold text-gray-800 mb-1">{selected.name}</h3>
            <p className="text-xs text-gray-400 mb-4">モジュール: {selected.module}</p>
            <h4 className="text-sm font-semibold text-gray-700 mb-2">ステータス一覧</h4>
            <div className="flex flex-wrap gap-2 mb-4">
              {(selected.states || []).map((s) => (
                <span key={s.id} className="px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200">
                  {s.label} ({s.kind})
                </span>
              ))}
            </div>
          </>
        )}
      </div>
    </div>
  );
}

function BusinessFlowsTab() {
  const [flows, setFlows] = useState<BusinessFlow[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    client.get("/business-flows").then((res) => {
      setFlows(res.data.data ?? []);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, []);

  if (loading) return <div className="text-gray-400 py-8 text-center">読み込み中...</div>;

  return (
    <div className="bg-white rounded-xl shadow overflow-hidden">
      <table className="w-full text-sm">
        <thead className="bg-gray-50 text-gray-600 text-left">
          <tr>
            <th className="px-4 py-3 font-medium">コード</th>
            <th className="px-4 py-3 font-medium">名称</th>
            <th className="px-4 py-3 font-medium">説明</th>
            <th className="px-4 py-3 font-medium">状態</th>
          </tr>
        </thead>
        <tbody className="divide-y">
          {flows.length === 0 && <tr><td colSpan={4} className="px-4 py-10 text-center text-gray-400">業務フローがありません</td></tr>}
          {flows.map((f) => (
            <tr key={f.id} className="hover:bg-gray-50">
              <td className="px-4 py-3 font-mono text-xs text-gray-500">{f.code}</td>
              <td className="px-4 py-3 font-medium text-gray-800">{f.name}</td>
              <td className="px-4 py-3 text-gray-600 text-xs">{f.description || "-"}</td>
              <td className="px-4 py-3">
                <span className={`px-2 py-1 rounded-full text-xs ${f.is_active ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-400"}`}>
                  {f.is_active ? "有効" : "無効"}
                </span>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function ServerSettingsTab() {
  const [settings, setSettings] = useState<ServerSetting[]>([]);
  const [loading, setLoading] = useState(true);
  const [testResult, setTestResult] = useState<Record<number, string>>({});

  useEffect(() => {
    client.get("/server-settings").then((res) => {
      setSettings(res.data.data ?? []);
      setLoading(false);
    }).catch(() => setLoading(false));
  }, []);

  const handleTest = async (id: number) => {
    setTestResult((prev) => ({ ...prev, [id]: "テスト中..." }));
    try {
      await client.post(`/server-settings/${id}/test`, {});
      setTestResult((prev) => ({ ...prev, [id]: "✅ 接続成功" }));
    } catch {
      setTestResult((prev) => ({ ...prev, [id]: "❌ 接続失敗" }));
    }
  };

  if (loading) return <div className="text-gray-400 py-8 text-center">読み込み中...</div>;

  return (
    <div className="bg-white rounded-xl shadow overflow-hidden">
      <table className="w-full text-sm">
        <thead className="bg-gray-50 text-gray-600 text-left">
          <tr>
            <th className="px-4 py-3 font-medium">種別</th>
            <th className="px-4 py-3 font-medium">名称</th>
            <th className="px-4 py-3 font-medium">ホスト</th>
            <th className="px-4 py-3 font-medium">ポート</th>
            <th className="px-4 py-3 font-medium">差出人</th>
            <th className="px-4 py-3 font-medium">状態</th>
            <th className="px-4 py-3 font-medium">操作</th>
          </tr>
        </thead>
        <tbody className="divide-y">
          {settings.length === 0 && <tr><td colSpan={7} className="px-4 py-10 text-center text-gray-400">設定がありません</td></tr>}
          {settings.map((s) => (
            <tr key={s.id} className="hover:bg-gray-50">
              <td className="px-4 py-3">
                <span className="px-2 py-1 bg-blue-50 text-blue-700 rounded text-xs font-medium">{s.kind}</span>
              </td>
              <td className="px-4 py-3 font-medium text-gray-800">{s.name}</td>
              <td className="px-4 py-3 text-gray-600 font-mono text-xs">{s.host}</td>
              <td className="px-4 py-3 text-gray-600">{s.port}</td>
              <td className="px-4 py-3 text-gray-600 text-xs">{s.from_address || "-"}</td>
              <td className="px-4 py-3">
                <span className={`px-2 py-1 rounded-full text-xs ${s.is_active ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-400"}`}>
                  {s.is_active ? "有効" : "無効"}
                </span>
                {s.is_default && <span className="ml-1 px-1.5 py-0.5 bg-yellow-100 text-yellow-700 rounded text-xs">デフォルト</span>}
              </td>
              <td className="px-4 py-3">
                <button onClick={() => handleTest(s.id)}
                  className="px-3 py-1 border border-blue-300 text-blue-700 rounded-lg text-xs hover:bg-blue-50">
                  接続テスト
                </button>
                {testResult[s.id] && <span className="ml-2 text-xs">{testResult[s.id]}</span>}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
