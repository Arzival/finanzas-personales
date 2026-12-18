import { useCallback, useEffect, useState, type FormEvent } from "react";
import { api, dateLabel, FREQUENCIES, KINDS, money, todayIso, type Account, type Category, type Kind, type RecurringRule } from "../api";
import { Icon } from "../components/Icons";
import { Empty, KIND_PILL, Modal, useConfirm, useToast } from "../components/ui";

interface Props { accounts: Account[]; categories: Category[]; onChange: () => void }
type Draft = { id?: number; name: string; kind: Kind; amount: string; account_id: number; to_account_id: number | ""; category_id: number | ""; frequency: RecurringRule["frequency"]; day_of_month: string; next_on: string; ends_on: string; mode: RecurringRule["mode"]; active: boolean };

export function Recurrentes({ accounts, categories, onChange }: Props) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [rules, setRules] = useState<RecurringRule[] | null>(null);
  const [draft, setDraft] = useState<Draft | null>(null);
  const [error, setError] = useState<string | null>(null);
  const load = useCallback(async () => setRules((await api.recurring()).rules), []);
  useEffect(() => { load().catch((e) => toast((e as Error).message, "err")); }, [load, toast]);

  const open = (r?: RecurringRule) => setDraft(r ? {
    id: r.id, name: r.name, kind: r.kind, amount: String(r.amount), account_id: r.account_id, to_account_id: r.to_account_id ?? "", category_id: r.category_id ?? "", frequency: r.frequency,
    day_of_month: r.day_of_month ? String(r.day_of_month) : "", next_on: r.next_on.slice(0, 10), ends_on: r.ends_on?.slice(0, 10) ?? "", mode: r.mode, active: r.active,
  } : { name: "", kind: "gasto", amount: "", account_id: accounts[0]?.id ?? 0, to_account_id: "", category_id: "", frequency: "mensual", day_of_month: "", next_on: todayIso(), ends_on: "", mode: "auto", active: true });

  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (!draft) return;
    setError(null);
    const data = { name: draft.name, kind: draft.kind, amount: Number(draft.amount), account_id: draft.account_id, to_account_id: draft.kind === "transferencia" && draft.to_account_id !== "" ? draft.to_account_id : null,
      category_id: draft.kind !== "transferencia" && draft.category_id !== "" ? draft.category_id : null, frequency: draft.frequency, day_of_month: draft.day_of_month ? Number(draft.day_of_month) : null,
      next_on: draft.next_on, ends_on: draft.ends_on || null, mode: draft.mode, active: draft.active } as unknown as Partial<RecurringRule>;
    try {
      if (draft.id) await api.updateRule(draft.id, data); else await api.createRule(data);
      toast("Recurrente guardado"); setDraft(null); load(); onChange();
    } catch (err) { setError((err as Error).message); }
  };

  const runNow = async () => {
    const r = await api.runRecurring();
    toast(`Generados ${r.created} movimientos${r.reminders.length ? ` · ${r.reminders.length} recordatorios` : ""}`);
    load(); onChange();
  };

  const cats = categories.filter((c) => !c.archived && c.kind === (draft?.kind === "ingreso" ? "ingreso" : "gasto"));
  const monthly = (rules ?? []).filter((r) => r.active).reduce((acc, r) => {
    const factor = r.frequency === "semanal" ? 4.33 : r.frequency === "quincenal" ? 2 : r.frequency === "anual" ? 1 / 12 : 1;
    if (r.kind === "gasto") acc.out += Number(r.amount) * factor; else if (r.kind === "ingreso") acc.in += Number(r.amount) * factor;
    return acc;
  }, { in: 0, out: 0 });

  return (
    <>
      <div className="page-head">
        <div><h1>Recurrentes</h1><p>Por mes: entran ~{money(monthly.in)} · salen ~{money(monthly.out)}. Se generan cada día a las 06:00.</p></div>
        <div className="right"><button className="btn" onClick={runNow}><Icon.play />Generar vencidos</button><button className="btn primary" onClick={() => open()}><Icon.plus />Nuevo recurrente</button></div>
      </div>
      <div className="card">
        {rules === null ? <div className="loading">Cargando</div> : rules.length === 0 ? <Empty title="Sin recurrentes" text="Agrega tu nómina, la renta, suscripciones o tu ahorro automático." /> : (
          <div className="table-wrap">
            <table>
              <thead><tr><th>Nombre</th><th>Tipo</th><th>Frecuencia</th><th>Próxima</th><th>Cuenta</th><th>Modo</th><th className="num">Monto</th><th /></tr></thead>
              <tbody>
                {rules.map((r) => (
                  <tr key={r.id} style={{ opacity: r.active ? 1 : 0.45 }}>
                    <td><b>{r.name}</b>{r.category && <div className="hint">{r.category.name}</div>}</td>
                    <td><span className={`pill ${KIND_PILL[r.kind]}`}>{KINDS[r.kind]}</span></td>
                    <td>{FREQUENCIES[r.frequency]}{r.day_of_month ? ` · día ${r.day_of_month}` : ""}</td>
                    <td className="mono">{dateLabel(r.next_on)}</td>
                    <td>{r.account?.name}</td>
                    <td><span className={`pill ${r.mode === "auto" ? "cyan" : "yellow"}`}>{r.mode === "auto" ? "automático" : "recordatorio"}</span></td>
                    <td className="num">{money(r.amount)}</td>
                    <td><div className="row-actions">
                      <button className="icon-btn" onClick={() => open(r)} aria-label="Editar"><Icon.edit /></button>
                      <button className="icon-btn" onClick={async () => { if (await confirm(`¿Borrar el recurrente ${r.name}? Los movimientos ya generados se quedan.`)) { await api.deleteRule(r.id); load(); } }} aria-label="Borrar"><Icon.trash /></button>
                    </div></td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
      {draft && (
        <Modal title={draft.id ? "Editar recurrente" : "Nuevo recurrente"} onClose={() => setDraft(null)}>
          <form onSubmit={save}>
            <div className="form-grid">
              <div className="field wide"><label>Tipo</label><div className="segmented" style={{ alignSelf: "flex-start" }}>{(Object.keys(KINDS) as Kind[]).map((k) => (<button type="button" key={k} className={draft.kind === k ? "active" : ""} onClick={() => setDraft({ ...draft, kind: k })}>{KINDS[k]}</button>))}</div></div>
              <div className="field"><label>Nombre</label><input required autoFocus value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} placeholder="Netflix" /></div>
              <div className="field"><label>Monto</label><input type="number" step="0.01" min="0.01" required value={draft.amount} onChange={(e) => setDraft({ ...draft, amount: e.target.value })} /></div>
              <div className="field"><label>{draft.kind === "transferencia" ? "Desde" : "Cuenta"}</label><select value={draft.account_id} onChange={(e) => setDraft({ ...draft, account_id: Number(e.target.value) })}>{accounts.map((a) => (<option key={a.id} value={a.id}>{a.name}</option>))}</select></div>
              {draft.kind === "transferencia"
                ? <div className="field"><label>Hacia</label><select required value={draft.to_account_id} onChange={(e) => setDraft({ ...draft, to_account_id: Number(e.target.value) })}><option value="">Elige</option>{accounts.filter((a) => a.id !== draft.account_id).map((a) => (<option key={a.id} value={a.id}>{a.name}</option>))}</select></div>
                : <div className="field"><label>Categoría</label><select value={draft.category_id} onChange={(e) => setDraft({ ...draft, category_id: e.target.value ? Number(e.target.value) : "" })}><option value="">Sin categoría</option>{cats.map((c) => (<option key={c.id} value={c.id}>{c.icon} {c.name}</option>))}</select></div>}
              <div className="field"><label>Frecuencia</label><select value={draft.frequency} onChange={(e) => setDraft({ ...draft, frequency: e.target.value as Draft["frequency"] })}>{Object.entries(FREQUENCIES).map(([k, v]) => (<option key={k} value={k}>{v}</option>))}</select></div>
              {draft.frequency === "mensual" && <div className="field"><label>Día del mes</label><input type="number" min="1" max="31" value={draft.day_of_month} onChange={(e) => setDraft({ ...draft, day_of_month: e.target.value })} placeholder="15" /></div>}
              <div className="field"><label>Próxima fecha</label><input type="date" required value={draft.next_on} onChange={(e) => setDraft({ ...draft, next_on: e.target.value })} /></div>
              <div className="field"><label>Termina (opcional)</label><input type="date" value={draft.ends_on} onChange={(e) => setDraft({ ...draft, ends_on: e.target.value })} /></div>
              <div className="field"><label>Modo</label><select value={draft.mode} onChange={(e) => setDraft({ ...draft, mode: e.target.value as Draft["mode"] })}><option value="auto">Automático (registra solo)</option><option value="recordatorio">Recordatorio (solo avisa)</option></select></div>
              <div className="field" style={{ justifyContent: "flex-end" }}><label className="check"><input type="checkbox" checked={draft.active} onChange={(e) => setDraft({ ...draft, active: e.target.checked })} />Activo</label></div>
            </div>
            {error && <p className="error">{error}</p>}
            <div className="form-actions"><button type="button" className="btn" onClick={() => setDraft(null)}>Cancelar</button><button className="btn primary">Guardar</button></div>
          </form>
        </Modal>
      )}
      {element}
    </>
  );
}
