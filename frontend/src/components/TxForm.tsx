import { useState, type FormEvent } from "react";
import { api, KINDS, todayIso, type Account, type Category, type Kind, type Transaction } from "../api";
import { useToast } from "./ui";

interface Props {
  accounts: Account[];
  categories: Category[];
  initial?: Transaction | null;
  initialKind?: Kind;
  onSaved: (tx: Transaction) => void;
  onCancel: () => void;
}

export function TxForm({ accounts, categories, initial, initialKind, onSaved, onCancel }: Props) {
  const toast = useToast();
  const [kind, setKind] = useState<Kind>(initial?.kind ?? initialKind ?? "gasto");
  const [amount, setAmount] = useState(initial ? String(initial.amount) : "");
  // El dinero es una sola bolsa: si solo hay una cuenta de gasto, no se pregunta cuenta.
  const spending = accounts.filter((a) => ["efectivo", "debito", "credito"].includes(a.type));
  const singleAccount = spending.length === 1;
  const [accountId, setAccountId] = useState(initial?.account_id ?? spending[0]?.id ?? accounts[0]?.id ?? 0);
  const [toAccountId, setToAccountId] = useState(initial?.to_account_id ?? accounts.find((a) => a.type === "ahorro")?.id ?? accounts[1]?.id ?? 0);
  const [categoryId, setCategoryId] = useState<number | "">(initial?.category_id ?? "");
  const [date, setDate] = useState(initial?.occurred_on?.slice(0, 10) ?? todayIso());
  const [description, setDescription] = useState(initial?.description ?? "");
  const [notes, setNotes] = useState(initial?.notes ?? "");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const cats = categories.filter((c) => !c.archived && c.kind === (kind === "ingreso" ? "ingreso" : "gasto"));

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    setBusy(true); setError(null);
    const data: Partial<Transaction> = {
      kind, amount: Number(amount), account_id: Number(accountId), occurred_on: date, description: description || null, notes: notes || null,
      to_account_id: kind === "transferencia" ? Number(toAccountId) : null, category_id: kind === "transferencia" || categoryId === "" ? null : Number(categoryId),
    };
    try {
      const res = initial ? await api.updateTransaction(initial.id, data) : await api.createTransaction(data);
      toast(initial ? "Movimiento actualizado" : "Movimiento registrado");
      onSaved(res.transaction);
    } catch (err) {
      setError((err as Error).message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <form onSubmit={submit}>
      <div className="form-grid">
        <div className="field wide">
          <label>Tipo</label>
          <div className="segmented" style={{ alignSelf: "flex-start" }}>
            {(Object.keys(KINDS) as Kind[]).map((k) => (<button type="button" key={k} className={kind === k ? "active" : ""} onClick={() => setKind(k)}>{KINDS[k]}</button>))}
          </div>
        </div>
        <div className="field"><label>Monto (MXN)</label><input type="number" step="0.01" min="0.01" required value={amount} onChange={(e) => setAmount(e.target.value)} autoFocus /></div>
        <div className="field"><label>Fecha</label><input type="date" required value={date} onChange={(e) => setDate(e.target.value)} /></div>
        {(kind === "transferencia" || !singleAccount) && (
          <div className="field">
            <label>{kind === "transferencia" ? "Desde" : "Cuenta"}</label>
            <select value={accountId} onChange={(e) => setAccountId(Number(e.target.value))}>{accounts.map((a) => (<option key={a.id} value={a.id}>{a.name}</option>))}</select>
          </div>
        )}
        {kind === "transferencia" ? (
          <div className="field"><label>Hacia <button type="button" className="btn sm ghost" style={{ padding: "0 6px" }} onClick={() => { const a = accountId; setAccountId(Number(toAccountId)); setToAccountId(a); }} title="Invertir: por ejemplo, sacar del ahorro">⇄ invertir</button></label><select value={toAccountId} onChange={(e) => setToAccountId(Number(e.target.value))}>{accounts.filter((a) => a.id !== Number(accountId)).map((a) => (<option key={a.id} value={a.id}>{a.name}</option>))}</select></div>
        ) : (
          <div className="field"><label>Categoría</label><select value={categoryId} onChange={(e) => setCategoryId(e.target.value === "" ? "" : Number(e.target.value))}><option value="">Sin categoría</option>{cats.map((c) => (<option key={c.id} value={c.id}>{c.icon ? `${c.icon} ` : ""}{c.name}</option>))}</select></div>
        )}
        <div className="field wide"><label>Descripción</label><input value={description} onChange={(e) => setDescription(e.target.value)} placeholder="Tacos con los compas" maxLength={160} /></div>
        <div className="field wide"><label>Notas</label><textarea rows={2} value={notes} onChange={(e) => setNotes(e.target.value)} /></div>
      </div>
      {error && <p className="error">{error}</p>}
      <div className="form-actions">
        <button type="button" className="btn" onClick={onCancel}>Cancelar</button>
        <button type="submit" className="btn primary" disabled={busy}>{initial ? "Guardar cambios" : "Registrar"}</button>
      </div>
    </form>
  );
}
