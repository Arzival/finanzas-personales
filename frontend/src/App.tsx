import { useCallback, useEffect, useState, type ReactNode } from "react";
import { api, demoMode, currentMonth, lastMonths, monthLabel, type Account, type Category, type Kind, type Summary } from "./api";
import { Icon } from "./components/Icons";
import { QuickCapture } from "./components/QuickCapture";
import { TxForm } from "./components/TxForm";
import { Modal } from "./components/ui";
import { useToast } from "./components/ui";
import { Analisis } from "./pages/Analisis";
import { Categorias } from "./pages/Categorias";
import { Cuentas } from "./pages/Cuentas";
import { Dashboard } from "./pages/Dashboard";
import { Movimientos } from "./pages/Movimientos";
import { Presupuestos } from "./pages/Presupuestos";
import { Recurrentes } from "./pages/Recurrentes";
import { Telegram } from "./pages/Telegram";

export type Page = "dashboard" | "analisis" | "movimientos" | "presupuestos" | "cuentas" | "recurrentes" | "categorias" | "telegram";
const TITLES: Record<Page, string> = { dashboard: "Panel", analisis: "Análisis IA", movimientos: "Movimientos", presupuestos: "Presupuestos", cuentas: "Cuentas", recurrentes: "Recurrentes", categorias: "Categorías", telegram: "Telegram" };

const pageFromHash = (): Page => {
  const h = window.location.hash.replace("#/", "") as Page;
  return h in TITLES ? h : "dashboard";
};

export default function App() {
  const toast = useToast();
  const [page, setPage] = useState<Page>(pageFromHash);
  // Con datos de ejemplo se abre en el mes anterior, que está completo y se ve mejor en video.
  const [month, setMonth] = useState(demoMode.active ? lastMonths(2)[1] : currentMonth());
  const [summary, setSummary] = useState<Summary | null>(null);
  const [accounts, setAccounts] = useState<Account[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [online, setOnline] = useState(true);
  const [menu, setMenu] = useState(false);
  const [search, setSearch] = useState("");
  const [newKind, setNewKind] = useState<Kind | null>(null);

  const reload = useCallback(async () => {
    try {
      const [s, a, c] = await Promise.all([api.summary(month), api.accounts(), api.categories()]);
      setSummary(s); setAccounts(a.accounts); setCategories(c.categories); setOnline(true);
    } catch (err) {
      setOnline(false);
      toast(`No pude hablar con el backend: ${(err as Error).message}`, "err");
    }
  }, [month, toast]);

  useEffect(() => { reload(); }, [reload]);
  useEffect(() => {
    const onHash = () => setPage(pageFromHash());
    window.addEventListener("hashchange", onHash);
    const t = window.setInterval(() => { if (document.visibilityState === "visible") reload(); }, 60_000);
    return () => { window.removeEventListener("hashchange", onHash); window.clearInterval(t); };
  }, [reload]);

  const go = (p: Page) => { window.location.hash = `/${p}`; setPage(p); setMenu(false); window.scrollTo({ top: 0 }); };
  const active = accounts.filter((a) => !a.archived);

  const nav = (p: Page, label: string, icon: ReactNode, badge?: number) => (
    <button className={`nav-item ${page === p ? "active" : ""}`} onClick={() => go(p)}><span className="nav-ico">{icon}</span>{label}{badge ? <span className="nav-badge">{badge}</span> : null}</button>
  );

  return (
    <div className="shell">
      {menu && <div className="sidebar-back" onClick={() => setMenu(false)} />}
      <aside className={`sidebar ${menu ? "open" : ""}`}>
        <div className="brand"><span className="brand-mark">F</span><div className="brand-name">Finanzas<small>NÚCLEO // MXN</small></div></div>
        <label className="search">
          <Icon.search style={{ width: 15 }} />
          <input placeholder="Buscar" value={search} onChange={(e) => setSearch(e.target.value)} onKeyDown={(e) => e.key === "Enter" && go("movimientos")} />
          <kbd>↵</kbd>
        </label>
        <div className="nav-group">
          <div className="nav-title">Menú principal</div>
          {nav("dashboard", "Panel", <Icon.home />)}
          {nav("movimientos", "Movimientos", <Icon.list />)}
          {nav("presupuestos", "Presupuestos", <Icon.target />, summary?.budgets.filter((b) => b.state === "excedido" || b.state === "adelantado").length)}
          {nav("cuentas", "Cuentas", <Icon.wallet />, active.length)}
          {nav("analisis", "Análisis IA", <Icon.bolt />)}
        </div>
        <div className="nav-group">
          <div className="nav-title">Automatización</div>
          {nav("recurrentes", "Recurrentes", <Icon.repeat />, summary?.upcoming.length)}
          {nav("categorias", "Categorías", <Icon.tag />)}
          {nav("telegram", "Telegram", <Icon.send />)}
        </div>
        <div className="sidebar-foot">
          <div className={`demo-switch ${demoMode.active ? "on" : ""}`}>
            <label className="check" style={{ color: "var(--text)" }}>
              <input type="checkbox" checked={demoMode.active} onChange={(e) => demoMode.set(e.target.checked)} />Datos de ejemplo
            </label>
            {demoMode.active
              ? <button className="icon-btn" style={{ width: 32, height: 32 }} title="Regenerar datos de ejemplo" aria-label="Regenerar datos de ejemplo" onClick={async () => { await api.resetDemo(); toast("Datos de ejemplo regenerados"); reload(); }}><Icon.refresh /></button>
              : <span className="hint">para grabar</span>}
          </div>
          <QuickCapture compact onSaved={reload} />
        </div>
      </aside>

      <div className="main">
        <header className="topbar">
          <button className="icon-btn menu-btn" onClick={() => setMenu(true)} aria-label="Menú"><Icon.menu /></button>
          <div className="crumbs"><span className="hide-sm">Finanzas</span><span className="sep hide-sm">›</span><b>{TITLES[page]}</b></div>
          <div className="topbar-right">
            <span className={`status-dot ${online ? "" : "off"}`}>{online ? "En línea" : "Sin conexión"}</span>
            <button className="icon-btn" onClick={reload} aria-label="Recargar"><Icon.refresh /></button>
            <button className="icon-btn" onClick={() => go("recurrentes")} aria-label="Próximos"><Icon.bell />{summary && summary.upcoming.length > 0 && <span className="dot" />}</button>
            <div className="avatar"><span>AR</span></div>
          </div>
        </header>
        <main className="content">
          {page === "dashboard" && (
            <div className="page-head">
              <div><h1>Hola{import.meta.env.VITE_OWNER_NAME ? `, ${import.meta.env.VITE_OWNER_NAME}` : ""}</h1><p>Así va {monthLabel(month, true)}</p></div>
              <div className="right">
                <select className="select" value={month} onChange={(e) => setMonth(e.target.value)}>{lastMonths(18).map((m) => (<option key={m} value={m}>{monthLabel(m, true)}</option>))}</select>
                <button className="btn" onClick={() => setMonth(currentMonth())}><Icon.refresh />Mes actual</button>
              </div>
            </div>
          )}
          {!summary ? <div className="loading">Conectando con el núcleo</div> : (
            <>
              {page === "dashboard" && <Dashboard summary={summary} go={go} reload={reload} newTx={setNewKind} />}
              {page === "movimientos" && <Movimientos month={month} accounts={accounts} categories={categories} onChange={reload} search={search} />}
              {page === "presupuestos" && <Presupuestos summary={summary} categories={categories} onChange={reload} />}
              {page === "cuentas" && <Cuentas accounts={accounts} onChange={reload} />}
              {page === "recurrentes" && <Recurrentes accounts={active} categories={categories} onChange={reload} />}
              {page === "categorias" && <Categorias categories={categories} onChange={reload} />}
              {page === "telegram" && <Telegram />}
              {page === "analisis" && <Analisis onChange={reload} />}
            </>
          )}
        </main>
      </div>
      <nav className="bottom-nav">
        <button className={page === "dashboard" ? "active" : ""} onClick={() => go("dashboard")} aria-label="Panel"><Icon.home /></button>
        <button className={page === "movimientos" ? "active" : ""} onClick={() => go("movimientos")} aria-label="Movimientos"><Icon.list /></button>
        <button className="add" onClick={() => setNewKind("gasto")} aria-label="Nuevo movimiento"><Icon.plus /></button>
        <button className={page === "analisis" ? "active" : ""} onClick={() => go("analisis")} aria-label="Análisis IA"><Icon.bolt /></button>
        <button className={!["dashboard", "movimientos", "analisis"].includes(page) ? "active" : ""} onClick={() => setMenu(true)} aria-label="Más"><Icon.more /></button>
      </nav>
      {newKind && (
        <Modal title="Nuevo movimiento" onClose={() => setNewKind(null)}>
          <TxForm accounts={active} categories={categories} initialKind={newKind} onCancel={() => setNewKind(null)} onSaved={() => { setNewKind(null); reload(); }} />
        </Modal>
      )}
    </div>
  );
}
