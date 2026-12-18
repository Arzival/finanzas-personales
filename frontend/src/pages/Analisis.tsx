import { useCallback, useEffect, useState } from "react";
import { api, demoMode, dateLabel, HEALTH, lastMonths, money, monthLabel, type AnalysisDetail, type AnalysisListItem, type Recommendation } from "../api";
import { Icon } from "../components/Icons";
import { Empty, useConfirm, useToast } from "../components/ui";

const FINDING_COLOR = { positivo: "var(--green)", alerta: "var(--yellow)", riesgo: "var(--red)", neutral: "var(--cyan)" } as const;
const PRIORITY_PILL = { alta: "red", media: "yellow", baja: "gray" } as const;
const FOLLOW = { si: ["green", "Cumplida"], parcial: ["yellow", "Parcial"], no: ["red", "No cumplida"], sin_datos: ["gray", "Sin datos"] } as const;
const STATUS_TEXT = { queued: "En cola", running: "Analizando", done: "Listo", failed: "Falló" } as const;

function Score({ value, color }: { value: number; color: string }) {
  const r = 52, c = 2 * Math.PI * r;
  return (
    <div className="score">
      <svg viewBox="0 0 120 120">
        <circle cx="60" cy="60" r={r} fill="none" stroke="rgba(120,140,255,.12)" strokeWidth="9" />
        <circle cx="60" cy="60" r={r} fill="none" stroke={color} strokeWidth="9" strokeLinecap="round" strokeDasharray={`${(c * value) / 100} ${c}`} style={{ filter: `drop-shadow(0 0 6px ${color})` }} />
      </svg>
      <div className="num" style={{ color }}><div>{value}<small>/ 100</small></div></div>
    </div>
  );
}

function RecCard({ rec, onChange }: { rec: Recommendation; onChange: (r: Recommendation) => void }) {
  const toast = useToast();
  const [note, setNote] = useState(rec.status_note ?? "");
  const set = async (status: Recommendation["status"]) => {
    try {
      const res = await api.updateRecommendation(rec.id, status, note || null);
      onChange(res.recommendation);
    } catch (err) { toast((err as Error).message, "err"); }
  };
  return (
    <div className={`rec ${rec.status}`}>
      <div className="rec-head"><span className={`pill ${PRIORITY_PILL[rec.priority]}`}>{rec.priority}</span>{rec.title}</div>
      {rec.detail && <p>{rec.detail}</p>}
      <div className="rec-meta">{rec.amount !== null && <span>Monto: {money(rec.amount)}</span>}{rec.deadline && <span>Plazo: {rec.deadline}</span>}</div>
      <div className="rec-actions">
        <div className="segmented">
          {(["pendiente", "hecha", "ignorada"] as const).map((s) => (<button key={s} className={rec.status === s ? `active ${s}` : ""} onClick={() => set(s)}>{s}</button>))}
        </div>
        <div className="search" style={{ flex: 1, minWidth: 180, padding: "6px 10px" }}>
          <input value={note} onChange={(e) => setNote(e.target.value)} onBlur={() => note !== (rec.status_note ?? "") && set(rec.status)} placeholder="Nota para el próximo análisis (opcional)" maxLength={250} />
        </div>
      </div>
    </div>
  );
}

export function Analisis({ onChange }: { onChange: () => void }) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [list, setList] = useState<AnalysisListItem[] | null>(null);
  const [selected, setSelected] = useState<number | null>(null);
  const [detail, setDetail] = useState<AnalysisDetail | null>(null);
  const [previous, setPrevious] = useState<Recommendation[]>([]);
  const [month, setMonth] = useState("");
  const [notify, setNotify] = useState(true);
  const [goals, setGoals] = useState("");
  const [savedGoals, setSavedGoals] = useState("");

  const loadList = useCallback(async () => {
    const res = await api.analyses();
    setList(res.analyses);
    setMonth((m) => m || res.default_period);
    setGoals((g) => (g === "" && savedGoals === "" ? res.goals ?? "" : g));
    setSavedGoals(res.goals ?? "");
    setSelected((s) => s ?? res.analyses.find((a) => a.status === "done")?.id ?? res.analyses[0]?.id ?? null);
    return res.analyses;
  }, [savedGoals]);

  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => { loadList().catch((e) => toast((e as Error).message, "err")); }, []);

  useEffect(() => {
    if (selected === null) { setDetail(null); return; }
    api.analysis(selected).then((r) => { setDetail(r.analysis); setPrevious(r.previous_recommendations); }).catch((e) => toast((e as Error).message, "err"));
  }, [selected, toast]);

  const busy = list?.some((a) => a.status === "queued" || a.status === "running") ?? false;
  useEffect(() => {
    if (!busy) return;
    const t = window.setInterval(async () => {
      const items = await loadList();
      const current = items.find((a) => a.id === selected);
      if (current && current.status !== detail?.status) {
        const r = await api.analysis(current.id);
        setDetail(r.analysis); setPrevious(r.previous_recommendations);
        if (current.status === "done") { toast("Análisis listo"); onChange(); }
        if (current.status === "failed") toast(current.error ?? "El análisis falló", "err");
      }
    }, 5000);
    return () => window.clearInterval(t);
  }, [busy, selected, detail?.status, loadList, toast, onChange]);

  const start = async () => {
    try {
      const res = await api.startAnalysis(month, notify);
      toast(`Analizando ${monthLabel(month, true)}… tarda unos minutos.`);
      setSelected(res.analysis.id);
      await loadList();
    } catch (err) { toast((err as Error).message, "err"); }
  };

  const saveGoals = async () => {
    try { const r = await api.saveGoals(goals); setSavedGoals(r.goals ?? ""); toast("Metas guardadas"); } catch (err) { toast((err as Error).message, "err"); }
  };

  const remove = async (a: AnalysisListItem) => {
    if (!(await confirm(`¿Borrar el análisis de ${monthLabel(a.period, true)}? Dejará de contar como memoria para los siguientes.`))) return;
    await api.deleteAnalysis(a.id);
    if (selected === a.id) setSelected(null);
    loadList();
  };

  const r = detail?.result;
  const health = r ? HEALTH[r.estado] : null;

  return (
    <>
      <div className="page-head">
        <div><h1>Análisis IA</h1><p>Claude Opus revisa un mes completo y recuerda los análisis anteriores. Corre solo el día 1 de cada mes y te manda el informe por Telegram.</p></div>
        <div className="right">
          <select className="select" value={month} onChange={(e) => setMonth(e.target.value)}>{lastMonths(13).map((m) => (<option key={m} value={m}>{monthLabel(m, true)}</option>))}</select>
          <label className="check"><input type="checkbox" checked={notify} onChange={(e) => setNotify(e.target.checked)} />Telegram</label>
          <button className="btn primary" onClick={start} disabled={busy || !month || demoMode.active} title={demoMode.active ? "Con datos de ejemplo no se lanzan análisis reales" : undefined}><Icon.bolt />{busy ? "Analizando…" : "Analizar"}</button>
        </div>
      </div>

      <div className="analysis-layout">
        <div className="stack">
          {list === null ? <div className="card"><div className="loading">Cargando</div></div>
            : !detail ? <div className="card"><Empty title="Sin análisis" text="Lanza el primero con el botón Analizar, o espera al día 1." /></div>
            : detail.status !== "done" ? (
              <div className={`card ${detail.status === "running" || detail.status === "queued" ? "scan" : ""}`}>
                <div className="card-head"><h3>{monthLabel(detail.period, true)}</h3><span className={`pill ${detail.status === "failed" ? "red" : "cyan"}`}>{STATUS_TEXT[detail.status]}</span></div>
                <p className="hint">{detail.status === "failed" ? detail.error : "Claude está leyendo tus movimientos y tus análisis anteriores. Suele tardar entre 1 y 5 minutos."}</p>
              </div>
            ) : r && health && (
              <>
                <div className="card">
                  <div className="card-head">
                    <h3>{monthLabel(detail.period, true)}</h3>
                    <span className={`pill ${health.pill}`}>{health.label}</span>
                    {!r.datos_suficientes && <span className="pill gray">pocos datos</span>}
                    <div className="right hint">{detail.trigger === "auto" ? "automático" : "manual"} · {detail.finished_at ? dateLabel(detail.finished_at) : ""}{detail.notified_at ? " · enviado a Telegram" : ""}</div>
                  </div>
                  <div className="analysis-hero">
                    <Score value={r.calificacion} color={health.color} />
                    <div style={{ flex: 1, minWidth: 220 }}>
                      <p>{r.resumen}</p>
                      <p className="hint" style={{ fontSize: 14 }}>{r.comparacion_anterior}</p>
                    </div>
                  </div>
                </div>

                <div className="card">
                  <div className="card-head"><h3>Hallazgos</h3></div>
                  <div className="stack">
                    {r.hallazgos.map((h, i) => (
                      <div className="finding" key={i} style={{ ["--acc" as string]: FINDING_COLOR[h.tipo] }}>
                        <b>{h.titulo}</b><p>{h.detalle}</p><span className="ev">{h.evidencia}</span>
                      </div>
                    ))}
                  </div>
                  {r.riesgos.length > 0 && (<>
                    <div className="card-head" style={{ marginTop: 16 }}><h3>Riesgos</h3></div>
                    <div className="stack">{r.riesgos.map((x, i) => (<div className="finding" key={i} style={{ ["--acc" as string]: "var(--red)" }}><p>{x}</p></div>))}</div>
                  </>)}
                </div>

                <div className="card">
                  <div className="card-head"><h3>Recomendaciones</h3><span className="sub">lo que marques aquí lo lee el siguiente análisis</span></div>
                  <div className="stack">
                    {detail.recommendations.map((rec) => (
                      <RecCard key={rec.id} rec={rec} onChange={(n) => { setDetail({ ...detail, recommendations: detail.recommendations.map((x) => (x.id === n.id ? { ...x, ...n } : x)) }); loadList(); }} />
                    ))}
                  </div>
                </div>

                {r.seguimiento.length > 0 && (
                  <div className="card">
                    <div className="card-head"><h3>Seguimiento de lo anterior</h3></div>
                    <div className="stack">
                      {r.seguimiento.map((f) => {
                        const prev = previous.find((p) => p.id === f.recomendacion_id);
                        const [pill, label] = FOLLOW[f.cumplida];
                        return (
                          <div className="finding" key={f.recomendacion_id} style={{ ["--acc" as string]: `var(--${pill === "gray" ? "muted" : pill})` }}>
                            <b>{prev?.title ?? `Recomendación #${f.recomendacion_id}`} <span className={`pill ${pill}`} style={{ marginLeft: 6 }}>{label}</span></b>
                            <p>{f.comentario}</p>
                            {prev?.analysis && <span className="ev">de {monthLabel(prev.analysis.period, true)}</span>}
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}

                {r.preguntas.length > 0 && (
                  <div className="card">
                    <div className="card-head"><h3>Preguntas para ti</h3><span className="sub">respóndelas en tus metas o registrando lo que falte</span></div>
                    <ul style={{ margin: 0, paddingLeft: 18, color: "var(--muted)", lineHeight: 1.6 }}>{r.preguntas.map((q, i) => (<li key={i}>{q}</li>))}</ul>
                  </div>
                )}
              </>
            )}
        </div>

        <div className="stack">
          <div className="card">
            <div className="card-head"><h3>Tus metas</h3></div>
            <div className="field">
              <textarea rows={5} value={goals} onChange={(e) => setGoals(e.target.value)} placeholder="Ej.: liquidar la deuda antes de diciembre; apartar 1,500 por quincena; contexto que la IA deba saber." maxLength={2000} />
            </div>
            <div className="form-actions"><button className="btn sm" onClick={saveGoals} disabled={goals === savedGoals}>Guardar metas</button></div>
          </div>
          <div className="card">
            <div className="card-head"><h3>Historial</h3><span className="sub">memoria de la IA</span></div>
            <div className="stack">
              {(list ?? []).length === 0 && <p className="hint">Aún no hay análisis.</p>}
              {(list ?? []).map((a) => (
                <button key={a.id} className={`history-item ${selected === a.id ? "active" : ""}`} onClick={() => setSelected(a.id)}>
                  <div className="top">
                    {monthLabel(a.period, true)}
                    {a.estado ? <span className={`pill ${HEALTH[a.estado].pill}`}>{HEALTH[a.estado].label}</span> : <span className={`pill ${a.status === "failed" ? "red" : "cyan"}`}>{STATUS_TEXT[a.status]}</span>}
                    <span className="mono">{a.calificacion ?? ""}</span>
                  </div>
                  <span className="hint">{a.trigger === "auto" ? "Automático" : "Manual"}{a.pending_count ? ` · ${a.pending_count} pendientes` : ""}</span>
                  {selected === a.id && a.status !== "running" && <span className="hint" style={{ color: "var(--red)" }} onClick={(e) => { e.stopPropagation(); remove(a); }}>Borrar</span>}
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
      {element}
    </>
  );
}
