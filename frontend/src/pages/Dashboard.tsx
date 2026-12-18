import { money, monthLabel, type Kind, type Summary } from "../api";
import { AiCard } from "../components/AiCard";
import { CashFlow } from "../components/CashFlow";
import { Donut } from "../components/Donut";
import { Icon } from "../components/Icons";
import { MoneyBag } from "../components/MoneyBag";
import { QuickCapture } from "../components/QuickCapture";
import { TxList } from "../components/TxList";
import { Delta, Empty, STATE_LABEL, STATE_PILL } from "../components/ui";
import type { Page } from "../App";

interface Props { summary: Summary; go: (p: Page) => void; reload: () => void; newTx: (kind: Kind) => void }

export function Dashboard({ summary: s, go, reload, newTx }: Props) {
  const libre = s.available;
  const actions: { label: string; icon: React.ReactNode; acc: string; onClick: () => void }[] = [
    { label: "Gasto", icon: <Icon.up />, acc: "#ff2bd6", onClick: () => newTx("gasto") },
    { label: "Ingreso", icon: <Icon.down />, acc: "#3dff9a", onClick: () => newTx("ingreso") },
    { label: "Apartar", icon: <Icon.piggy />, acc: "#e8ff3a", onClick: () => newTx("transferencia") },
    { label: "Análisis IA", icon: <Icon.bolt />, acc: "#00f0ff", onClick: () => go("analisis") },
  ];
  return (
    <>
      <div className="hero-grid">
        <section className="hero">
          <div className="hero-tools">
            <button className="icon-btn" onClick={() => go("movimientos")} aria-label="Movimientos"><Icon.list /></button>
            <button className="icon-btn" onClick={() => go("presupuestos")} aria-label="Presupuestos"><Icon.pie /></button>
          </div>
          <span className="hero-label">Mi dinero</span>
          <div className="hero-value">{money(s.net_worth)}</div>
          <div><Delta value={s.month_totals.balance} suffix={`en ${monthLabel(s.month, true).split(" ")[0]}`} /></div>
          <div className="hero-art"><MoneyBag /></div>
          <div className="hero-foot">
            <div className="hero-chips">
              <div className="hero-chip"><span>Libre</span><b>{money(libre)}</b></div>
              <div className="hero-chip"><span>Apartado</span><b style={{ color: "var(--acid)" }}>{money(s.savings)}</b></div>
              {s.debt > 0 && <div className="hero-chip"><span>Deuda</span><b style={{ color: "var(--red)" }}>{money(s.debt)}</b></div>}
            </div>
          </div>
        </section>

        <section className="card actions-card">
          <div className="actions">
            {actions.map((a) => (
              <button key={a.label} className="action" style={{ ["--acc" as string]: a.acc }} onClick={a.onClick}><span className="ico">{a.icon}</span>{a.label}</button>
            ))}
          </div>
          <div className="mini-stat">
            <div><span>Gastado este mes</span><b>{money(s.month_totals.gastos)}</b></div>
            <div style={{ textAlign: "right" }}><span>Entró</span><b style={{ fontSize: 20, color: "var(--green)" }}>{money(s.month_totals.ingresos)}</b></div>
          </div>
        </section>
      </div>

      <div className="row-2">
        <section className="card">
          <div className="card-head"><h3>¿En qué se va?</h3><div className="right"><button className="icon-btn" onClick={() => go("categorias")} aria-label="Categorías"><Icon.more /></button></div></div>
          {s.by_category.length === 0 ? <Empty title="Sin gastos" text="Aún no hay gastos este mes." /> : <Donut slices={s.by_category} total={s.month_totals.gastos} label="gastado" />}
        </section>
        <CashFlow cashflow={s.cashflow} daily={s.daily_expenses} month={s.month} />
      </div>

      <QuickCapture onSaved={reload} />

      <div className="row-2">
        <AiCard onOpen={() => go("analisis")} />
        <section className="card">
          <div className="card-head"><h3>Próximos y presupuestos</h3><div className="right"><button className="btn sm ghost" onClick={() => go("recurrentes")}>Ver <Icon.arrow /></button></div></div>
          <div className="cat-list">
            {s.upcoming.slice(0, 4).map((u) => (
              <div className="cat-row" key={`u${u.id}`}>
                <span className="tx-icon">⟳</span>
                <div>{u.name}<div className="hint">{u.next_on.slice(0, 10)} · {u.mode === "auto" ? "se registra solo" : "recordatorio"}</div></div>
                <span className="amt">{money(u.amount)}</span>
              </div>
            ))}
            {s.budgets.slice(0, 4).map((b) => (
              <div className="cat-row" key={b.id} style={{ ["--acc" as string]: b.state === "excedido" ? "var(--red)" : b.state === "adelantado" ? "var(--yellow)" : "var(--green)" }}>
                <span className="tx-icon">◎</span>
                <div>{b.category} <span className={`pill ${STATE_PILL[b.state]}`} style={{ marginLeft: 6 }}>{STATE_LABEL[b.state]}</span><div className="bar"><i style={{ width: `${Math.min(100, b.pct ?? 0)}%` }} /></div></div>
                <span className="amt">{money(b.spent)} / {money(b.amount)}</span>
              </div>
            ))}
            {s.budgets.length === 0 && s.upcoming.length === 0 && <Empty title="Nada programado" text="Agrega presupuestos o recurrentes." />}
          </div>
        </section>
      </div>

      <section className="card">
        <div className="card-head"><h3>Movimientos</h3><div className="right"><button className="icon-btn" onClick={() => newTx("gasto")} aria-label="Nuevo"><Icon.plus /></button><button className="btn sm" onClick={() => go("movimientos")}>Ver todo <Icon.arrow /></button></div></div>
        {s.recent.length === 0 ? <Empty title="Sin movimientos" text="Registra el primero arriba o con $ en Telegram." /> : <TxList rows={s.recent} />}
      </section>
    </>
  );
}
