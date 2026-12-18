import { dateLabel, money, SOURCES, type Transaction } from "../api";
import { NEON } from "./Donut";

/** Lista de movimientos con íconos redondos (panel y teléfono). */
export function TxList({ rows }: { rows: Transaction[] }) {
  return (
    <div className="tx-list">
      {rows.map((tx, i) => {
        const acc = tx.kind === "ingreso" ? "#3dff9a" : tx.kind === "transferencia" ? "#9b6bff" : NEON[(tx.category_id ?? i) % NEON.length];
        const sign = tx.kind === "ingreso" ? "+" : tx.kind === "gasto" ? "−" : "";
        const name = tx.description || (tx.kind === "transferencia" ? `A ${tx.to_account?.name ?? "?"}` : tx.category?.name ?? "Movimiento");
        return (
          <div className="tx-row" key={tx.id} style={{ ["--acc" as string]: acc }}>
            <span className="circle">{tx.category?.icon ?? (tx.kind === "transferencia" ? "🔁" : tx.kind === "ingreso" ? "💰" : "💸")}</span>
            <div className="what"><b>{name}</b><span>{tx.kind === "transferencia" ? "Apartado" : tx.category?.name ?? "Sin categoría"} · {SOURCES[tx.source]}</span></div>
            <div className={`amount ${tx.kind === "ingreso" ? "amt-in" : tx.kind === "transferencia" ? "amt-tr" : ""}`}>{sign}{money(tx.amount)}<small>{dateLabel(tx.occurred_on)}</small></div>
          </div>
        );
      })}
    </div>
  );
}
