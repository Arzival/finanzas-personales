import { useEffect, useRef, useState } from "react";
import { api, dateLabel, money, type QuickParsed } from "../api";
import { Icon } from "./Icons";
import { useToast } from "./ui";

/** Captura rápida con el mismo parser que Telegram: "café 45", "ayer uber 120 con crédito", "ingreso 15000 nómina". */
export function QuickCapture({ onSaved, compact = false }: { onSaved: () => void; compact?: boolean }) {
  const toast = useToast();
  const [text, setText] = useState("");
  const [preview, setPreview] = useState<QuickParsed | null>(null);
  const [busy, setBusy] = useState(false);
  const timer = useRef<number | null>(null);

  useEffect(() => {
    if (timer.current) window.clearTimeout(timer.current);
    if (text.trim().length < 3) { setPreview(null); return; }
    timer.current = window.setTimeout(async () => {
      try {
        const p = (await api.quick(text, false)) as QuickParsed;
        setPreview(p);
      } catch (err) {
        setPreview({ ok: false, error: (err as Error).message } as QuickParsed);
      }
    }, 350);
  }, [text]);

  const save = async () => {
    if (!text.trim()) return;
    setBusy(true);
    try {
      const res = (await api.quick(text, true)) as { transaction: { id: number }; parsed: QuickParsed };
      toast(`${res.parsed.kind === "ingreso" ? "💰" : res.parsed.kind === "transferencia" ? "🔁" : "💸"} ${money(res.parsed.amount)} · ${res.parsed.category ?? res.parsed.to_account ?? "sin categoría"} · ${res.parsed.account}`);
      setText(""); setPreview(null); onSaved();
    } catch (err) {
      toast((err as Error).message, "err");
    } finally {
      setBusy(false);
    }
  };

  const input = (
    <input value={text} onChange={(e) => setText(e.target.value)} onKeyDown={(e) => e.key === "Enter" && save()} placeholder="$ café 45" disabled={busy} />
  );

  if (compact) {
    return (
      <div className="promo">
        <h4>Captura rápida</h4>
        <p>Escribe como en Telegram: <code className="mono" style={{ color: "var(--cyan)" }}>ayer uber 120</code></p>
        <div className="quick-row">{input}<button className="btn magenta sm" onClick={save} disabled={busy || !text.trim()} aria-label="Registrar"><Icon.bolt /></button></div>
        {preview && (
          <p style={{ marginTop: 8 }}>
            {preview.ok ? <>{preview.kind} · <b style={{ color: "var(--text)" }}>{money(preview.amount)}</b> · {preview.category ?? preview.to_account ?? "s/cat"} · {preview.account}{preview.occurred_on ? ` · ${dateLabel(preview.occurred_on)}` : ""}</> : <span className="error">{preview.error ?? "No entendí"}</span>}
          </p>
        )}
      </div>
    );
  }

  return (
    <div className="card">
      <div className="card-head"><h3>Captura rápida</h3><span className="sub">mismo parser que Telegram</span></div>
      <div className="toolbar">
        <div className="search" style={{ flex: 1 }}><Icon.bolt style={{ width: 16 }} />{input}</div>
        <button className="btn magenta" onClick={save} disabled={busy || !text.trim()}>Registrar</button>
      </div>
      {preview && (
        <div className="quick-preview" style={{ marginTop: 10 }}>
          {preview.ok ? (
            <>
              <span>Entendí:</span>
              <span className={`pill ${preview.kind === "ingreso" ? "green" : preview.kind === "transferencia" ? "violet" : "magenta"}`}>{preview.kind}</span>
              <b>{money(preview.amount)}</b>
              <span>{preview.category ?? (preview.to_account ? `→ ${preview.to_account}` : "sin categoría")}</span>
              <span>· {preview.account}</span>
              <span>· {preview.occurred_on ? dateLabel(preview.occurred_on) : "hoy"}</span>
              {preview.description && <span>· “{preview.description}”</span>}
              {preview.guessed?.length > 0 && <span className="tag">adiviné: {preview.guessed.join(", ")}</span>}
            </>
          ) : (<span className="error">{preview.error ?? "No entendí el movimiento."}</span>)}
        </div>
      )}
    </div>
  );
}
