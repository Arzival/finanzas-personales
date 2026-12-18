import { useState, type FormEvent } from "react";
import { api, money, type Bucket, type Category, type Summary } from "../api";
import { Icon } from "../components/Icons";
import { Empty, Modal, STATE_LABEL, STATE_PILL, useConfirm, useToast } from "../components/ui";

/** Las bolsas: un tope mensual por bolsa, agrupando categorías pero mostrando el detalle al desplegar. */
function Bolsas({ buckets }: { buckets: Bucket[] }) {
  const [open, setOpen] = useState<string | null>(null);
  if (!buckets?.length) return null;
  return (
    <div className="bolsas">
      <h2 className="section-title">Bolsas del mes</h2>
      <div className="list">
        {buckets.map((b) => {
          const color = b.state === "excedido" ? "var(--red)" : b.state === "adelantado" ? "var(--yellow)" : "var(--green)";
          const isOpen = open === b.key;
          return (
            <div className="item" key={b.key} style={{ ["--acc" as string]: color }}>
              <div className="item-head">{b.name}<span className={`pill ${STATE_PILL[b.state]}`}>{STATE_LABEL[b.state]}</span>
                <div className="right"><button className="btn ghost sm" onClick={() => setOpen(isOpen ? null : b.key)}>{isOpen ? "Ocultar detalle" : "Ver detalle"}</button></div>
              </div>
              <div className="big">{money(b.spent)} <span className="hint">/ {money(b.amount)}</span></div>
              <div className="bar"><i style={{ width: `${Math.min(100, b.pct ?? 0)}%` }} /></div>
              <div className="meta"><span>{b.pct ?? 0}% usado</span><span>{b.remaining >= 0 ? `Quedan ${money(b.remaining)}` : `Te pasaste ${money(-b.remaining)}`}</span></div>
              {b.nota && <p className="hint" style={{ marginTop: 6 }}>{b.nota}</p>}
              {isOpen && (
                <div className="bolsa-detalle">
                  {b.detalle.length === 0 ? <p className="hint">Nada gastado aquí este mes.</p> :
                    b.detalle.map((d) => (
                      <div className="detalle-row" key={d.category_id}>
                        <span><i className="dot" style={{ background: d.color }} />{d.name}</span>
                        <span>{money(d.total)} <span className="hint">· {d.count}</span></span>
                      </div>
                    ))}
                </div>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
}

interface Props { summary: Summary; categories: Category[]; onChange: () => void }

export function Presupuestos({ summary, categories, onChange }: Props) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [editing, setEditing] = useState<{ id?: number; category_id: number; amount: string } | null>(null);
  const [error, setError] = useState<string | null>(null);
  const used = new Set(summary.budgets.map((b) => b.category_id));
  const free = categories.filter((c) => c.kind === "gasto" && !c.archived && !used.has(c.id));
  const total = summary.budgets.reduce((a, b) => a + b.amount, 0);
  const spent = summary.budgets.reduce((a, b) => a + b.spent, 0);

  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (!editing) return;
    setError(null);
    try {
      if (editing.id) await api.updateBudget(editing.id, { amount: Number(editing.amount) });
      else await api.createBudget({ category_id: editing.category_id, amount: Number(editing.amount) });
      toast("Presupuesto guardado"); setEditing(null); onChange();
    } catch (err) { setError((err as Error).message); }
  };

  return (
    <>
      <div className="page-head">
        <div><h1>Presupuestos</h1><p>Límite mensual {money(total)} · gastado {money(spent)} · sin presupuesto {money(Math.max(0, summary.month_totals.gastos - spent))}</p></div>
        <div className="right"><button className="btn primary" disabled={free.length === 0} onClick={() => setEditing({ category_id: free[0]?.id ?? 0, amount: "" })}><Icon.plus />Nuevo presupuesto</button></div>
      </div>
      <Bolsas buckets={summary.buckets} />
      <h2 className="section-title">Por categoría</h2>
      {summary.budgets.length === 0 ? <div className="card"><Empty title="Sin presupuestos" text="Ponle un límite mensual a las categorías donde más se te va el dinero." /></div> : (
        <div className="list">
          {summary.budgets.map((b) => {
            const color = b.state === "excedido" ? "var(--red)" : b.state === "adelantado" ? "var(--yellow)" : "var(--green)";
            return (
              <div className="item" key={b.id} style={{ ["--acc" as string]: color }}>
                <div className="item-head">{b.category}<span className={`pill ${STATE_PILL[b.state]}`}>{STATE_LABEL[b.state]}</span>
                  <div className="right">
                    <button className="icon-btn" onClick={() => setEditing({ id: b.id, category_id: b.category_id, amount: String(b.amount) })} aria-label="Editar"><Icon.edit /></button>
                    <button className="icon-btn" onClick={async () => { if (await confirm(`¿Quitar el presupuesto de ${b.category}?`)) { await api.deleteBudget(b.id); onChange(); } }} aria-label="Borrar"><Icon.trash /></button>
                  </div>
                </div>
                <div className="big">{money(b.spent)} <span className="hint">/ {money(b.amount)}</span></div>
                <div className="bar"><i style={{ width: `${Math.min(100, b.pct ?? 0)}%` }} /></div>
                <div className="meta"><span>{b.pct ?? 0}% usado</span><span>{b.remaining >= 0 ? `Quedan ${money(b.remaining)}` : `Te pasaste ${money(-b.remaining)}`}</span></div>
              </div>
            );
          })}
        </div>
      )}
      {editing && (
        <Modal title={editing.id ? "Editar presupuesto" : "Nuevo presupuesto"} onClose={() => setEditing(null)}>
          <form onSubmit={save}>
            <div className="form-grid">
              <div className="field"><label>Categoría</label>
                <select disabled={!!editing.id} value={editing.category_id} onChange={(e) => setEditing({ ...editing, category_id: Number(e.target.value) })}>
                  {(editing.id ? categories.filter((c) => c.id === editing.category_id) : free).map((c) => (<option key={c.id} value={c.id}>{c.icon} {c.name}</option>))}
                </select>
              </div>
              <div className="field"><label>Límite mensual</label><input type="number" min="0" step="0.01" required autoFocus value={editing.amount} onChange={(e) => setEditing({ ...editing, amount: e.target.value })} /></div>
            </div>
            {error && <p className="error">{error}</p>}
            <div className="form-actions"><button type="button" className="btn" onClick={() => setEditing(null)}>Cancelar</button><button className="btn primary">Guardar</button></div>
          </form>
        </Modal>
      )}
      {element}
    </>
  );
}
