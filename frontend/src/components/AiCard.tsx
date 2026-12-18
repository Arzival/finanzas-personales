import { useEffect, useState } from "react";
import { api, HEALTH, monthLabel, type AnalysisListItem } from "../api";
import { Icon } from "./Icons";

export function AiCard({ onOpen }: { onOpen: () => void }) {
  const [last, setLast] = useState<AnalysisListItem | null | undefined>(undefined);
  useEffect(() => { api.analyses().then((r) => setLast(r.analyses.find((a) => a.status === "done") ?? null)).catch(() => setLast(null)); }, []);
  if (last === undefined) return null;
  const h = last?.estado ? HEALTH[last.estado] : null;
  return (
    <div className="card ai-card">
      <div className="card-head">
        <h3>Análisis IA</h3>
        {last && h && <><span className={`pill ${h.pill}`}>{h.label}</span><span className="mono hint">{last.calificacion}/100 · {monthLabel(last.period, true)}</span></>}
        <div className="right"><button className="btn sm" onClick={onOpen}>{last ? "Ver análisis" : "Analizar"} <Icon.arrow /></button></div>
      </div>
      <p className={last ? "clamp" : "hint"}>{last ? last.resumen : "Todavía no hay análisis. El primero corre solo el 1 de noviembre con lo de octubre, o lánzalo cuando quieras."}</p>
      {last && last.pending_count > 0 && <p className="hint">{last.pending_count} recomendaciones pendientes.</p>}
    </div>
  );
}
