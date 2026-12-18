import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import { Icon } from "./Icons";

/* ---------- Toasts ---------- */
interface Toast { id: number; text: string; kind: "ok" | "err" }
const ToastCtx = createContext<(text: string, kind?: Toast["kind"]) => void>(() => {});
export const useToast = () => useContext(ToastCtx);

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([]);
  const push = useCallback((text: string, kind: Toast["kind"] = "ok") => {
    const id = Date.now() + Math.random();
    setToasts((t) => [...t, { id, text, kind }]);
    setTimeout(() => setToasts((t) => t.filter((x) => x.id !== id)), kind === "err" ? 6000 : 3500);
  }, []);
  return (
    <ToastCtx.Provider value={push}>
      {children}
      <div className="toasts">
        {toasts.map((t) => (<div key={t.id} className={`toast ${t.kind === "err" ? "err" : ""}`}>{t.text}</div>))}
      </div>
    </ToastCtx.Provider>
  );
}

/* ---------- Modal ---------- */
export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && onClose();
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [onClose]);
  return (
    <div className="modal-back" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div className="modal" role="dialog" aria-modal="true">
        <div style={{ display: "flex", alignItems: "center" }}>
          <h2 style={{ flex: 1 }}>{title}</h2>
          <button className="icon-btn" onClick={onClose} aria-label="Cerrar"><Icon.x /></button>
        </div>
        {children}
      </div>
    </div>
  );
}

/* ---------- Confirm ---------- */
export function useConfirm() {
  const [state, setState] = useState<{ text: string; resolve: (v: boolean) => void } | null>(null);
  const confirm = useCallback((text: string) => new Promise<boolean>((resolve) => setState({ text, resolve })), []);
  const element = useMemo(() => state ? (
    <Modal title="Confirmar" onClose={() => { state.resolve(false); setState(null); }}>
      <p style={{ margin: "0 0 16px", color: "var(--muted)" }}>{state.text}</p>
      <div className="form-actions">
        <button className="btn" onClick={() => { state.resolve(false); setState(null); }}>Cancelar</button>
        <button className="btn danger" onClick={() => { state.resolve(true); setState(null); }}>Sí, borrar</button>
      </div>
    </Modal>
  ) : null, [state]);
  return { confirm, element };
}

/* ---------- Small bits ---------- */
export function Delta({ value, suffix = "este mes" }: { value: number; suffix?: string }) {
  const cls = value > 0 ? "" : value < 0 ? "neg" : "zero";
  const fmt = new Intl.NumberFormat("es-MX", { style: "currency", currency: "MXN", maximumFractionDigits: 0 });
  return <span className={`delta ${cls}`}>{value > 0 ? "▲" : value < 0 ? "▼" : "•"} {fmt.format(Math.abs(value))} {suffix}</span>;
}

export function Empty({ title, text }: { title: string; text: string }) {
  return (<div className="empty"><b>{title}</b>{text}</div>);
}

export const KIND_PILL: Record<string, string> = { ingreso: "green", gasto: "magenta", transferencia: "violet" };
export const SOURCE_PILL: Record<string, string> = { manual: "cyan", telegram: "yellow", recurrente: "violet", importado: "gray" };
export const STATE_PILL: Record<string, string> = { bien: "green", adelantado: "yellow", excedido: "red", "sin-limite": "gray" };
export const STATE_LABEL: Record<string, string> = { bien: "En rango", adelantado: "Adelantado", excedido: "Excedido", "sin-limite": "Sin límite" };
