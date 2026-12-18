import { dateLabel, money, SOURCES, type Transaction } from "../api";
import { Icon } from "./Icons";
import { KIND_PILL, SOURCE_PILL } from "./ui";

interface Props {
  rows: Transaction[];
  onEdit?: (tx: Transaction) => void;
  onDelete?: (tx: Transaction) => void;
  showActions?: boolean;
}

export function TxTable({ rows, onEdit, onDelete, showActions = true }: Props) {
  return (
    <div className="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Movimiento</th><th>Cuenta</th><th>Fecha</th><th>Categoría</th><th className="num">Monto</th><th>Origen</th>{showActions && <th />}
          </tr>
        </thead>
        <tbody>
          {rows.map((tx) => {
            const amt = Number(tx.amount);
            const cls = tx.kind === "ingreso" ? "amt-in" : tx.kind === "transferencia" ? "amt-tr" : "amt-out";
            const sign = tx.kind === "ingreso" ? "+" : tx.kind === "gasto" ? "−" : "⇄";
            return (
              <tr key={tx.id}>
                <td>
                  <div className="tx-desc">
                    <span className="tx-icon">{tx.category?.icon ?? (tx.kind === "transferencia" ? "🔁" : tx.kind === "ingreso" ? "💰" : "💸")}</span>
                    <div><b>{tx.description || (tx.kind === "transferencia" ? `Transferencia a ${tx.to_account?.name ?? "?"}` : tx.category?.name ?? "Sin descripción")}</b>{tx.notes && <small>{tx.notes.slice(0, 60)}</small>}</div>
                  </div>
                </td>
                <td>{tx.account?.name ?? "?"}{tx.kind === "transferencia" && tx.to_account ? ` → ${tx.to_account.name}` : ""}</td>
                <td className="mono" style={{ color: "var(--muted)", fontSize: 13 }}>{dateLabel(tx.occurred_on)}</td>
                <td>{tx.kind === "transferencia" ? <span className="pill violet">transferencia</span> : tx.category ? <span className={`pill ${KIND_PILL[tx.kind]}`}>{tx.category.name}</span> : <span className="pill gray">sin categoría</span>}</td>
                <td className={`num ${cls}`}>{sign} {money(amt)}</td>
                <td><span className={`pill ${SOURCE_PILL[tx.source]}`}>{SOURCES[tx.source]}</span></td>
                {showActions && (
                  <td>
                    <div className="row-actions">
                      {onEdit && <button className="icon-btn" onClick={() => onEdit(tx)} aria-label="Editar"><Icon.edit /></button>}
                      {onDelete && <button className="icon-btn" onClick={() => onDelete(tx)} aria-label="Borrar"><Icon.trash /></button>}
                    </div>
                  </td>
                )}
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}
