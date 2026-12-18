import { useCallback, useEffect, useState } from "react";
import { api, KINDS, lastMonths, money, monthLabel, type Account, type Category, type Kind, type Transaction } from "../api";
import { Icon } from "../components/Icons";
import { TxForm } from "../components/TxForm";
import { TxTable } from "../components/TxTable";
import { Empty, Modal, useConfirm, useToast } from "../components/ui";

interface Props { month: string; accounts: Account[]; categories: Category[]; onChange: () => void; search: string }

export function Movimientos({ month: initialMonth, accounts, categories, onChange, search }: Props) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [month, setMonth] = useState(initialMonth);
  const [kind, setKind] = useState<Kind | "">("");
  const [accountId, setAccountId] = useState<number | "">("");
  const [categoryId, setCategoryId] = useState<number | "">("");
  const [q, setQ] = useState(search);
  const [rows, setRows] = useState<Transaction[] | null>(null);
  const [editing, setEditing] = useState<Transaction | null | "new">(null);

  useEffect(() => setQ(search), [search]);

  const load = useCallback(async () => {
    const res = await api.transactions({ month: month || undefined, kind: kind || undefined, account_id: accountId || undefined, category_id: categoryId || undefined, q: q || undefined, per_page: 500 });
    setRows(res.data);
  }, [month, kind, accountId, categoryId, q]);

  useEffect(() => { const t = setTimeout(() => { load().catch((e) => toast((e as Error).message, "err")); }, 200); return () => clearTimeout(t); }, [load, toast]);

  const ins = (rows ?? []).filter((r) => r.kind === "ingreso").reduce((a, r) => a + Number(r.amount), 0);
  const outs = (rows ?? []).filter((r) => r.kind === "gasto").reduce((a, r) => a + Number(r.amount), 0);

  const remove = async (tx: Transaction) => {
    if (!(await confirm(`¿Borrar “${tx.description ?? tx.category?.name ?? "movimiento"}” de ${money(tx.amount)}?`))) return;
    await api.deleteTransaction(tx.id);
    toast("Movimiento borrado");
    load(); onChange();
  };

  return (
    <>
      <div className="page-head">
        <div><h1>Movimientos</h1><p>Ingresos <b className="amt-in">{money(ins)}</b> · Gastos <b>{money(outs)}</b> · Balance <b>{money(ins - outs)}</b></p></div>
        <div className="right"><button className="btn primary" onClick={() => setEditing("new")}><Icon.plus />Nuevo movimiento</button></div>
      </div>
      <div className="card">
        <div className="card-head" style={{ flexWrap: "wrap" }}>
          <div className="toolbar">
            <div className="search"><Icon.search style={{ width: 15 }} /><input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Buscar descripción o nota" /></div>
            <select className="select" value={month} onChange={(e) => setMonth(e.target.value)}>
              <option value="">Todos los meses</option>
              {lastMonths(18).map((m) => (<option key={m} value={m}>{monthLabel(m, true)}</option>))}
            </select>
            <select className="select" value={kind} onChange={(e) => setKind(e.target.value as Kind | "")}>
              <option value="">Todos los tipos</option>
              {(Object.keys(KINDS) as Kind[]).map((k) => (<option key={k} value={k}>{KINDS[k]}</option>))}
            </select>
            <select className="select" value={accountId} onChange={(e) => setAccountId(e.target.value ? Number(e.target.value) : "")}>
              <option value="">Todas las cuentas</option>
              {accounts.map((a) => (<option key={a.id} value={a.id}>{a.name}</option>))}
            </select>
            <select className="select" value={categoryId} onChange={(e) => setCategoryId(e.target.value ? Number(e.target.value) : "")}>
              <option value="">Todas las categorías</option>
              {categories.filter((c) => !c.archived).map((c) => (<option key={c.id} value={c.id}>{c.icon} {c.name}</option>))}
            </select>
          </div>
          <div className="right"><span className="hint">{rows?.length ?? 0} movimientos</span></div>
        </div>
        {rows === null ? <div className="loading">Cargando</div> : rows.length === 0 ? <Empty title="Sin resultados" text="No hay movimientos con esos filtros." /> : <TxTable rows={rows} onEdit={(tx) => setEditing(tx)} onDelete={remove} />}
      </div>
      {editing && (
        <Modal title={editing === "new" ? "Nuevo movimiento" : "Editar movimiento"} onClose={() => setEditing(null)}>
          <TxForm accounts={accounts.filter((a) => !a.archived)} categories={categories} initial={editing === "new" ? null : editing} onCancel={() => setEditing(null)} onSaved={() => { setEditing(null); load(); onChange(); }} />
        </Modal>
      )}
      {element}
    </>
  );
}
