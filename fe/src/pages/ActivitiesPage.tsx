import React, { useEffect, useState } from "react";
import client from "../api/client";
import type { Activity, Customer, Deal } from "../types";

const TYPES = [
  { value: "call", label: "電話", icon: "📞" },
  { value: "meeting", label: "訪問・会議", icon: "🤝" },
  { value: "email", label: "メール", icon: "✉️" },
  { value: "note", label: "メモ", icon: "📝" },
];

export default function ActivitiesPage() {
  const [activities, setActivities] = useState<Activity[]>([]);
  const [customers, setCustomers] = useState<Customer[]>([]);
  const [deals, setDeals] = useState<Deal[]>([]);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState<Partial<Activity>>({});
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");

  const load = async () => {
    setLoading(true);
    const [a, c, d] = await Promise.all([
      client.get<Activity[]>("/activities"),
      client.get<Customer[]>("/customers"),
      client.get<Deal[]>("/deals"),
    ]);
    setActivities(a.data);
    setCustomers(c.data);
    setDeals(d.data);
    setLoading(false);
  };

  useEffect(() => {
    load();
  }, []);

  const save = async () => {
    setSaving(true);
    setError("");
    try {
      await client.post("/activities", {
        type: form.type || "note",
        subject: form.subject,
        body: form.body || null,
        deal_id: form.deal_id || null,
        customer_id: form.customer_id || null,
        scheduled_at: form.scheduled_at || null,
      });
      setShowForm(false);
      await load();
    } catch (e: unknown) {
      const msg = (e as { response?: { data?: { detail?: string } } })?.response?.data?.detail;
      setError(msg || "保存に失敗しました");
    } finally {
      setSaving(false);
    }
  };

  const deleteActivity = async (id: number) => {
    if (!confirm("この活動を削除しますか？")) return;
    await client.delete(`/activities/${id}`);
    await load();
  };

  if (loading) return <div className="p-8 text-gray-500">読み込み中...</div>;

  return (
    <div className="p-8">
      <div className="flex items-center justify-between mb-6">
        <h2 className="text-2xl font-bold text-gray-800">活動履歴</h2>
        <button
          onClick={() => { setForm({ type: "call" }); setError(""); setShowForm(true); }}
          className="bg-blue-700 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition-colors"
        >
          + 活動を記録
        </button>
      </div>

      <div className="bg-white rounded-xl shadow divide-y">
        {activities.length === 0 && (
          <p className="p-6 text-gray-400">活動履歴がありません</p>
        )}
        {activities.map((a) => {
          const typeInfo = TYPES.find((t) => t.value === a.type);
          const customer = customers.find((c) => c.id === a.customer_id);
          const deal = deals.find((d) => d.id === a.deal_id);
          return (
            <div key={a.id} className="p-4 hover:bg-gray-50 flex items-start gap-4">
              <span className="text-2xl">{typeInfo?.icon || "📋"}</span>
              <div className="flex-1">
                <p className="font-medium text-gray-800">{a.subject}</p>
                <p className="text-sm text-gray-500 mt-1">
                  {typeInfo?.label}
                  {customer && ` · ${customer.company_name}`}
                  {deal && ` · ${deal.title}`}
                </p>
                {a.body && <p className="text-sm text-gray-600 mt-1">{a.body}</p>}
                <p className="text-xs text-gray-400 mt-1">
                  {new Date(a.created_at).toLocaleDateString("ja-JP")}
                </p>
              </div>
              <button
                onClick={() => deleteActivity(a.id)}
                className="text-red-400 hover:text-red-600 text-xs"
              >
                削除
              </button>
            </div>
          );
        })}
      </div>

      {showForm && (
        <div className="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
          <div className="bg-white rounded-xl shadow-xl w-full max-w-lg">
            <div className="flex items-center justify-between p-6 border-b">
              <h3 className="text-lg font-semibold">活動を記録</h3>
              <button onClick={() => setShowForm(false)} className="text-gray-400 text-xl">✕</button>
            </div>
            <div className="p-6 space-y-3">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">種別</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  value={form.type || "call"}
                  onChange={(e) => setForm({ ...form, type: e.target.value })}
                >
                  {TYPES.map((t) => (
                    <option key={t.value} value={t.value}>
                      {t.icon} {t.label}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">件名 *</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  value={form.subject || ""}
                  onChange={(e) => setForm({ ...form, subject: e.target.value })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">顧客</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  value={form.customer_id || ""}
                  onChange={(e) => setForm({ ...form, customer_id: e.target.value ? Number(e.target.value) : undefined })}
                >
                  <option value="">選択なし</option>
                  {customers.map((c) => (
                    <option key={c.id} value={c.id}>{c.company_name}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">商談</label>
                <select
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  value={form.deal_id || ""}
                  onChange={(e) => setForm({ ...form, deal_id: e.target.value ? Number(e.target.value) : undefined })}
                >
                  <option value="">選択なし</option>
                  {deals.map((d) => (
                    <option key={d.id} value={d.id}>{d.title}</option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">内容</label>
                <textarea
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  rows={3}
                  value={form.body || ""}
                  onChange={(e) => setForm({ ...form, body: e.target.value })}
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">予定日時</label>
                <input
                  className="w-full border rounded-lg px-3 py-2 text-sm"
                  type="datetime-local"
                  value={form.scheduled_at || ""}
                  onChange={(e) => setForm({ ...form, scheduled_at: e.target.value || undefined })}
                />
              </div>
              {error && <p className="text-red-600 text-sm">{error}</p>}
              <div className="flex gap-2 justify-end pt-2">
                <button onClick={() => setShowForm(false)} className="px-4 py-2 border rounded-lg text-sm">
                  キャンセル
                </button>
                <button
                  onClick={save}
                  disabled={saving}
                  className="px-4 py-2 bg-blue-700 text-white rounded-lg text-sm hover:bg-blue-800 disabled:opacity-50"
                >
                  {saving ? "保存中..." : "記録する"}
                </button>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
