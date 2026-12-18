import { money } from "../api";

export const NEON = ["#00f0ff", "#ff2bd6", "#e8ff3a", "#3dff9a", "#9b6bff", "#ff8a3d"];

interface Slice { name: string; total: number }

/** Dona del gasto por categoría con burbujas de monto, al estilo "portfolio statistic". */
export function Donut({ slices, total, label }: { slices: Slice[]; total: number; label: string }) {
  const top = slices.slice(0, 5);
  const rest = slices.slice(5).reduce((a, s) => a + s.total, 0);
  const data = rest > 0 ? [...top, { name: "Otros", total: rest }] : top;
  const sum = data.reduce((a, s) => a + s.total, 0);
  const C = 150, R = 100, W = 34, gap = data.length > 1 ? 0.035 : 0;
  let angle = -Math.PI / 2;
  const arcs = data.map((s, i) => {
    const sweep = sum > 0 ? (s.total / sum) * Math.PI * 2 : 0;
    const a0 = angle + gap / 2, a1 = angle + sweep - gap / 2;
    const mid = angle + sweep / 2;
    angle += sweep;
    const large = a1 - a0 > Math.PI ? 1 : 0;
    const p = (a: number) => `${C + R * Math.cos(a)} ${C + R * Math.sin(a)}`;
    const d = sweep >= Math.PI * 2 - 0.001 ? `M ${C} ${C - R} A ${R} ${R} 0 1 1 ${C - 0.01} ${C - R}` : `M ${p(a0)} A ${R} ${R} 0 ${large} 1 ${p(a1)}`;
    return { ...s, d, mid, color: NEON[i % NEON.length], pct: sum > 0 ? s.total / sum : 0 };
  });
  return (
    <>
      <div className="donut-wrap">
        <svg viewBox="0 0 300 300">
          <circle cx={C} cy={C} r={R} fill="none" stroke="rgba(255,255,255,.05)" strokeWidth={W} />
          {arcs.map((a) => (
            <path key={a.name} d={a.d} fill="none" stroke={a.color} strokeWidth={W} strokeLinecap="round" style={{ filter: `drop-shadow(0 0 8px ${a.color}88)` }} />
          ))}
          <circle cx={C} cy={C} r={R - W / 2 - 14} fill="rgba(0,0,0,.35)" stroke="rgba(255,255,255,.06)" />
        </svg>
        <div className="donut-center"><div><b>{money(total)}</b><span>{label}</span></div></div>
        {arcs.filter((a) => a.pct >= 0.08).slice(0, 3).map((a) => (
          <div key={a.name} className="bubble" style={{ left: `${((C + (R + 18) * Math.cos(a.mid)) / 300) * 100}%`, top: `${((C + (R + 18) * Math.sin(a.mid)) / 300) * 100}%`, boxShadow: `0 0 18px ${a.color}33` }}>
            {money(a.total)}<small>{a.name}</small>
          </div>
        ))}
      </div>
      <div className="legend-list">
        {arcs.map((a) => (<span key={a.name}><i style={{ background: a.color, color: a.color }} />{a.name} {Math.round(a.pct * 100)}%</span>))}
      </div>
    </>
  );
}
