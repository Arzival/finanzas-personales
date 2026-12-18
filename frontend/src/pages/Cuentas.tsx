import { useState, type FormEvent } from "react";
import { ACCOUNT_TYPES, api, money, type Account, type AccountType } from "../api";
import { Icon } from "../components/Icons";
import { Empty, Modal, useConfirm, useToast } from "../components/ui";

interface Props { accounts: Account[]; onChange: () => void }
type Draft = { id?: number; name: string; type: AccountType; initial_balance: string; target_amount: string; credit_limit: string; color: string; include_in_total: boolean; archived: boolean };
const blank: Draft = { name: "", type: "debito", initial_balance: "0", target_amount: "", credit_limit: "", color: "#00f0ff", include_in_total: true, archived: false };

export function Cuentas({ accounts, onChange }: Props) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [draft, setDraft] = useState<Draft | null>(null);
  const [error, setError] = useState<string | null>(null);

  const open = (a?: Account) => setDraft(a ? { id: a.id, name: a.name, type: a.type, initial_balance: String(a.initial_balance ?? 0), target_amount: a.target_amount ? String(a.target_amount) : "", credit_limit: a.credit_limit ? String(a.credit_limit) : "", color: a.color, include_in_total: a.include_in_total, archived: a.archived } : { ...blank });

  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (!draft) return;
    setError(null);
    const data = { name: draft.name, type: draft.type, initial_balance: Number(draft.initial_balance || 0), target_amount: draft.target_amount ? Number(draft.target_amount) : null, credit_limit: draft.credit_limit ? Number(draft.credit_limit) : null, color: draft.color, include_in_total: draft.include_in_total, archived: draft.archived } as unknown as Partial<Account>;
    try {
      if (draft.id) await api.updateAccount(draft.id, data); else await api.createAccount(data);
      toast("Cuenta guardada"); setDraft(null); onChange();
    } catch (err) { setError((err as Error).message); }
  };

  return (
    <>
      <div className="page-head">
        <div><h1>Cuentas</h1><p>El saldo se calcula con el saldo inicial más todos los movimientos.</p></div>
        <div className="right"><button className="btn primary" onClick={() => open()}><Icon.plus />Nueva cuenta</button></div>
      </div>
      {accounts.length === 0 ? <div className="card"><Empty title="Sin cuentas" text="Crea tu primera cuenta." /></div> : (
        <div className="list">
          {accounts.map((a) => (
            <div className="item" key={a.id} style={{ ["--acc" as string]: a.color, opacity: a.archived ? 0.5 : 1 }}>
              <div className="item-head"><span className="tx-icon" style={{ background: a.color, boxShadow: `0 0 12px ${a.color}`, width: 14, height: 14, borderRadius: 99 }} />{a.name}<span className="tag">{ACCOUNT_TYPES[a.type]}</span>
                <div className="right">
                  <button className="icon-btn" onClick={() => open(a)} aria-label="Editar"><Icon.edit /></button>
                  <button className="icon-btn" onClick={async () => { if (await confirm(`¿Borrar la cuenta ${a.name}? Si tiene movimientos se archivará.`)) { try { await api.deleteAccount(a.id); onChange(); } catch (err) { toast((err as Error).message, "err"); } } }} aria-label="Borrar"><Icon.trash /></button>
                </div>
              </div>
              <div className={`big ${Number(a.balance) < 0 ? "amt-tr" : ""}`}>{money(a.balance)}</div>
              <div className="meta"><span>Inicial {money(a.initial_balance)}</span><span>{a.type === "credito" ? (a.credit_limit ? `Límite ${money(a.credit_limit)}` : "Sin límite") : a.target_amount ? `Meta ${money(a.target_amount)}` : a.include_in_total ? "En el total" : "Fuera del total"}</span></div>
              {a.archived && <span className="pill gray">archivada</span>}
            </div>
          ))}
        </div>
      )}
      {draft && (
        <Modal title={draft.id ? "Editar cuenta" : "Nueva cuenta"} onClose={() => setDraft(null)}>
          <form onSubmit={save}>
            <div className="form-grid">
              <div className="field"><label>Nombre</label><input required autoFocus value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} /></div>
              <div className="field"><label>Tipo</label><select value={draft.type} onChange={(e) => setDraft({ ...draft, type: e.target.value as AccountType })}>{(Object.keys(ACCOUNT_TYPES) as AccountType[]).map((t) => (<option key={t} value={t}>{ACCOUNT_TYPES[t]}</option>))}</select></div>
              <div className="field"><label>Saldo inicial</label><input type="number" step="0.01" value={draft.initial_balance} onChange={(e) => setDraft({ ...draft, initial_balance: e.target.value })} /></div>
              {draft.type === "credito"
                ? <div className="field"><label>Límite de crédito</label><input type="number" step="0.01" min="0" value={draft.credit_limit} onChange={(e) => setDraft({ ...draft, credit_limit: e.target.value })} /></div>
                : <div className="field"><label>Meta (opcional)</label><input type="number" step="0.01" min="0" value={draft.target_amount} onChange={(e) => setDraft({ ...draft, target_amount: e.target.value })} /></div>}
              <div className="field"><label>Color</label><input type="color" value={draft.color} onChange={(e) => setDraft({ ...draft, color: e.target.value })} style={{ height: 40, padding: 4 }} /></div>
              <div className="field" style={{ justifyContent: "flex-end", gap: 8 }}>
                <label className="check"><input type="checkbox" checked={draft.include_in_total} onChange={(e) => setDraft({ ...draft, include_in_total: e.target.checked })} />Cuenta en el total</label>
                {draft.id && <label className="check"><input type="checkbox" checked={draft.archived} onChange={(e) => setDraft({ ...draft, archived: e.target.checked })} />Archivada</label>}
              </div>
            </div>
            <p className="hint">Para tarjetas de crédito el saldo inicial va en negativo si ya debes algo (por ejemplo −3500).</p>
            {error && <p className="error">{error}</p>}
            <div className="form-actions"><button type="button" className="btn" onClick={() => setDraft(null)}>Cancelar</button><button className="btn primary">Guardar</button></div>
          </form>
        </Modal>
      )}
      {element}
    </>
  );
}
