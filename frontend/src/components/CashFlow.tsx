import { useMemo, useState } from "react";
import { money, moneyShort, monthLabel, type CashflowMonth } from "../api";

type Mode = "mensual" | "diario";

interface Props {
  cashflow: CashflowMonth[];
  daily: { day: string; total: number }[];
  month: string;
}

interface Column { key: string; label: string; ins: number; outs: number; title: string }

export function CashFlow({ cashflow, daily, month }: Props) {
  const [mode, setMode] = useState<Mode>("mensual");
  const [hover, setHover] = useState<number | null>(null);

  const columns = useMemo<Column[]>(() => {
    if (mode === "mensual") {
      return cashflow.map((c) => ({ key: c.month, label: monthLabel(c.month).split(" ")[0], ins: c.ingresos, outs: c.gastos, title: monthLabel(c.month, true) }));
    }
    const [y, m] = month.split("-").map(Number);
    const days = new Date(Date.UTC(y, m, 0)).getUTCDate();
    const map = new Map(daily.map((d) => [d.day.slice(0, 10), d.total]));
    return Array.from({ length: days }, (_, i) => {
      const iso = `${month}-${String(i + 1).padStart(2, "0")}`;
      return { key: iso, label: (i + 1) % 5 === 0 || i === 0 ? String(i + 1) : "", ins: 0, outs: map.get(iso) ?? 0, title: `${i + 1} de ${monthLabel(month, true)}` };
    });
  }, [mode, cashflow, daily, month]);

  const total = mode === "mensual" ? cashflow.reduce((a, c) => a + c.balance, 0) : daily.reduce((a, d) => a + d.total, 0);
  const max = Math.max(1, ...columns.flatMap((c) => [c.ins, c.outs]));
  const W = 640, H = 230, padL = 44, padB = 24, padT = 10;
  const innerW = W - padL - 8, innerH = H - padB - padT;
  const colW = innerW / columns.length;
  const barW = Math.min(mode === "mensual" ? 22 : 8, colW * 0.36);
  const y = (v: number) => padT + innerH - (v / max) * innerH;
  const ticks = [0, 0.25, 0.5, 0.75, 1].map((t) => t * max);
  const hovered = hover !== null ? columns[hover] : null;

  return (
    <div className="card">
      <div className="card-head">
        <div>
          <div className="sub">Flujo de efectivo</div>
          <div className="chart-value">{money(total)}<small>{mode === "mensual" ? "balance de 7 meses" : "gastado en el mes"}</small></div>
        </div>
        <div className="right">
          <div className="segmented">
            <button className={mode === "mensual" ? "active" : ""} onClick={() => setMode("mensual")}>Mensual</button>
            <button className={mode === "diario" ? "active" : ""} onClick={() => setMode("diario")}>Diario</button>
          </div>
        </div>
      </div>
      <div className="chart" onMouseLeave={() => setHover(null)}>
        <svg viewBox={`0 0 ${W} ${H}`} preserveAspectRatio="none">
          <defs>
            <linearGradient id="gIn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stopColor="#39ff8a" /><stop offset="1" stopColor="#0d4a2b" /></linearGradient>
            <linearGradient id="gOut" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stopColor="#ff2bd6" /><stop offset="1" stopColor="#3c0a33" /></linearGradient>
          </defs>
          {ticks.map((t) => (
            <g key={t}>
              <line className="grid-line" x1={padL} x2={W - 8} y1={y(t)} y2={y(t)} />
              <text className="axis" x={padL - 8} y={y(t) + 3} textAnchor="end">{moneyShort(t)}</text>
            </g>
          ))}
          {columns.map((c, i) => {
            const cx = padL + colW * i + colW / 2;
            const active = hover === i;
            return (
              <g key={c.key} className={`col ${active ? "active" : ""}`} onMouseEnter={() => setHover(i)} onTouchStart={() => setHover(i)}>
                <rect className="bar-base" x={padL + colW * i + 2} y={padT} width={Math.max(0, colW - 4)} height={innerH} rx="6" />
                {mode === "mensual" && (<rect className="bar-in" x={cx - barW - 1.5} y={y(c.ins)} width={barW} height={Math.max(0, innerH + padT - y(c.ins))} rx="4" />)}
                <rect className="bar-out" x={mode === "mensual" ? cx + 1.5 : cx - barW / 2} y={y(c.outs)} width={barW} height={Math.max(0, innerH + padT - y(c.outs))} rx="4" />
                {c.label && (<text className="axis" x={cx} y={H - 6} textAnchor="middle">{c.label}</text>)}
              </g>
            );
          })}
        </svg>
        {hovered && hover !== null && (
          <div className="tooltip" style={{ left: `${((padL + colW * hover + colW / 2) / W) * 100}%`, top: `${(Math.min(y(hovered.ins), y(hovered.outs)) / H) * 100}%`, marginTop: -8 }}>
            <b>{hovered.title}</b>
            {mode === "mensual" && (<div><span>Ingresos</span><span>{money(hovered.ins)}</span></div>)}
            <div><span>Gastos</span><span>{money(hovered.outs)}</span></div>
            {mode === "mensual" && (<div><span>Balance</span><span>{money(hovered.ins - hovered.outs)}</span></div>)}
          </div>
        )}
      </div>
      <div className="legend" style={{ marginTop: 8 }}>
        {mode === "mensual" && (<span><i style={{ background: "var(--green)" }} />Ingresos</span>)}
        <span><i style={{ background: "var(--magenta)" }} />Gastos</span>
      </div>
    </div>
  );
}
