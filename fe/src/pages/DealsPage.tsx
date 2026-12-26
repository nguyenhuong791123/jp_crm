import React, { useEffect, useState } from "react";
import client from "../api/client";
import type { Deal, Customer, User } from "../types";

const STAGES = [
  { value: "prospecting", label: "見込み" },
  { value: "qualification", label: "要件確認" },
  { value: "proposal", label: "提案" },
  { value: "negotiation", label: "交渉" },
  { value: "closed_won", label: "受注" },
  { value: "closed_lost", label: "失注" },
];

const STAGE_COLOR: Record<string, string> = {
  prospecting: "bg-gray-100 text-gray-600",
  qualification: "bg-blue-100 text-blue-700",
  proposal: "bg-purple-100 text-purple-700",
  negotiation: "bg-orange-100 text-orange-700",
  closed_won: "bg-green-100 text-green-700",
  closed_lost: "bg-red-100 text-red-700",
};

export default function DealsPage() {
  const [deals, setDeals] = useState<Deal[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [users, setUsers] = useState<User[]>([]);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState<Deal | null>(null);
  const [form, setForm] = useState<Partial<Deal>>({});
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");

  const load = async () => {
    setLoading(true);
    const [d, c, u] = await Promise.all([
      client.get<Deal[]>("/deals"),
      client.get<Customer[]>("/customers"),
      client.get<User[]>("/users"),
    ]);
    setDeals(d.data);
    setCustomers(c.data);
    setUsers(u.data);
    setLoading(false);
  };

  useEffect(() => {
    load();
  }, []);

  const openCreate = () => {
    setEditing(null);
    setForm({ stage: "prospecting", probability: 50 });
    setError("");
    setShowForm(true);
  };

  const openEdit = (d: Deal) => {
    setEditing(d);
    setForm({ ...d });
    setError("");
    setShowForm(true);
  };

  const save = async () => {
    setSaving(true);
    setError("");
    try {
      const payload = {
        title: form.title,
        customer_id: form.customer_id,
        assigned_to: form.assigned_to || null,
        stage: form.stage,
        amount: form.amount ? Number(form.amount) : null,
        expected_close_date: form.expected_close_date || null,
        probability: form.probability ? Number(form.probability) : null,
        description: form.description || null,
      };
      if (editing) {
        await client.put(`/deals/${editing.id}`, payload);
      } else {
        await client.post("/deals", payload);
      }
      setShowForm(false);
      await load();
    } catch (e: unknown) {
      const msg = (e as { response?: { data?: { detail?: string } } })?.response?.data?.detail;
      setError(msg || "保存に失敗しました");
    } finally {
      setSaving(false);
    }
  };

  const deleteDeal = async (id: number) => {
    if (!confirm("この商談を削除しますか？")) return;
    await client.delete(`/deals/${id}`);
    await load();
  };

  if (loading) return <div className="p-8 text-gray-500">読み込み中...</div>;

  return (
    <div className="p-8">
      <div className="flex items-center justify-between mb-6">
        <h2 className="text-2xl font-bold text-gray-800">商談管理</h2>
        <button
          onClick={openCreate}
          className="bg-blue-700 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition-colors"
        >
          + 新規商談
        </button>
      </div>

      <div className="bg-white rounded-xl shadow overflow-hidden">
        <table className="w-full text-sm">
          <thead className="bg-gray-50 text-gray-600">
            <tr>
              <th className="text-left px-4 py-3">タイトル</th>
              <th className="text-left px-4 py-3">顧客</th>
              <th className="text-left px-4 py-3">担当者</th>
              <th className="text-left px-4 py-3">ステージ</th>
              <th className="text-left px-4 py-3">金額</th>
              <th className="text-left px-4 py-3">確度</th>
              <th className="px-4 py-3"></th>
            </tr>
          </thead>
          <tbody className="divide-y">
            {deals.map((d) => (
              <tr key={d.id} className="hover:bg-gray-50">
                <td className="px-4 py-3 font-medium text-gray-800">{d.title}</td>
                <td className="px-4 py-3 text-gray-600">{d.customer?.company_name || "-"}</td>
                <td className="px-4 py-3 text-gray-600">{d.assignee?.name || "-"}</td>
                <td className="px-4 py-3">
                  <span
                    className={`px-2 py-1 rounded-full text-xs font-medium ${
                      STAGE_COLOR[d.stage] || "bg-gray-100 text-gray-600"
                    }`}
                  >
                    {STAGES.find((s) => s.value === d.stage)?.label || d.stage}
                  </span>
                </td>
                <td className="px-4 py-3 text-gray-700">
                  {d.amount ? `¥${Number(d.amount).toLocaleString()}` : "-"}
                </td>
                <td className="px-4 py-3 text-gray-600">
                  {d.probability != null ? `${d.probability}%` : "-"}
                </td>
                <td className="px-4 py-3 flex gap-2 justify-end">
                  <button
                    onClick={() => openEdit(d)}
                    className="text-blue-600 hover:underline text-xs"
                  >
                    編集
                  </button>
                  <button
                    onClick={() => deleteDeal(d.id)}
                    className="text-red-500 hover:underline text-xs"
                  >
                    削除
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {showForm && (
        <div className="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
            <div className="flex items-center justify-between p-6 border-b">
              <h3 className="text-lg font-semibold">{editing ? "商談を編集" : "新規商談"}</h3>
              <button onClick={() => setShowForm(false)} className="text-gray-400 text-xl">✕</button>
            </div>
            <div className="p-6 space-y-3">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">タイトル *</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  value={form.title || ""}
                  onChange={(e) => setForm({ ...form, title: e.target.value })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">顧客 *</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  value={form.customer_id || ""}
                  onChange={(e) => setForm({ ...form, customer_id: Number(e.target.value) })}
                >
                  <option value="">選択してください</option>
                  {customers.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.company_name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">担当者</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  value={form.assigned_to || ""}
                  onChange={(e) =>
                    setForm({ ...form, assigned_to: e.target.value ? Number(e.target.value) : null })
                  }
                >
                  <option value="">未割り当て</option>
                  {users.map((u) => (
                    <option key={u.id} value={u.id}>
                      {u.name}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">ステージ</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  value={form.stage || "prospecting"}
                  onChange={(e) => setForm({ ...form, stage: e.target.value })}
                >
                  {STAGES.map((s) => (
                    <option key={s.value} value={s.value}>
                      {s.label}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">金額 (円)</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  type="number"
                  value={form.amount || ""}
                  onChange={(e) => setForm({ ...form, amount: e.target.value ? Number(e.target.value) : undefined })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">受注予定日</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  type="date"
                  value={form.expected_close_date || ""}
                  onChange={(e) => setForm({ ...form, expected_close_date: e.target.value || null })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">確度 (%)</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  type="number"
                  min={0}
                  max={100}
                  value={form.probability ?? ""}
                  onChange={(e) => setForm({ ...form, probability: e.target.value ? Number(e.target.value) : undefined })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">説明</label>
                <textarea
                  className="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                  rows={3}
                  value={form.description || ""}
                  onChange={(e) => setForm({ ...form, description: e.target.value })}
                />
              </div>
              {error && <p className="text-red-600 text-sm">{error}</p>}
              <div className="flex gap-2 justify-end pt-2">
                <button
                  onClick={() => setShowForm(false)}
                  className="px-4 py-2 border rounded-lg text-sm"
                >
                  キャンセル
                </button>
                <button
                  onClick={save}
                  disabled={saving}
                  className="px-4 py-2 bg-blue-700 text-white rounded-lg text-sm hover:bg-blue-800 disabled:opacity-50"
                >
                  {saving ? "保存中..." : "保存"}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
