import { useState, type FormEvent } from "react";
import { api, type Category } from "../api";
import { Icon } from "../components/Icons";
import { Modal, useConfirm, useToast } from "../components/ui";

interface Props { categories: Category[]; onChange: () => void }
type Draft = { id?: number; name: string; kind: "gasto" | "ingreso"; icon: string; color: string; keywords: string };

export function Categorias({ categories, onChange }: Props) {
  const toast = useToast();
  const { confirm, element } = useConfirm();
  const [draft, setDraft] = useState<Draft | null>(null);
  const [error, setError] = useState<string | null>(null);

  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (!draft) return;
    setError(null);
    const data = { name: draft.name, kind: draft.kind, icon: draft.icon || null, color: draft.color, keywords: draft.keywords.split(",").map((k) => k.trim().toLowerCase()).filter(Boolean) };
    try {
      if (draft.id) await api.updateCategory(draft.id, data); else await api.createCategory(data);
      toast("Categoría guardada"); setDraft(null); onChange();
    } catch (err) { setError((err as Error).message); }
  };

  const group = (kind: "gasto" | "ingreso") => (
    <div className="card">
      <div className="card-head"><h3>{kind === "gasto" ? "Gastos" : "Ingresos"}</h3><div className="right"><button className="btn sm" onClick={() => setDraft({ name: "", kind, icon: "", color: kind === "gasto" ? "#ff2bd6" : "#39ff8a", keywords: "" })}><Icon.plus />Agregar</button></div></div>
      <div className="list">
        {categories.filter((c) => c.kind === kind && !c.archived).map((c) => (
          <div className="item" key={c.id}>
            <div className="item-head"><span className="tx-icon">{c.icon ?? "•"}</span>{c.name}
              <div className="right">
                <button className="icon-btn" onClick={() => setDraft({ id: c.id, name: c.name, kind: c.kind, icon: c.icon ?? "", color: c.color, keywords: (c.keywords ?? []).join(", ") })} aria-label="Editar"><Icon.edit /></button>
                <button className="icon-btn" onClick={async () => { if (await confirm(`¿Archivar ${c.name}? Sus movimientos se conservan.`)) { await api.deleteCategory(c.id); onChange(); } }} aria-label="Archivar"><Icon.trash /></button>
              </div>
            </div>
            <div className="meta"><span>{(c.keywords ?? []).slice(0, 6).join(" · ") || "sin palabras clave"}</span></div>
          </div>
        ))}
      </div>
    </div>
  );

  return (
    <>
      <div className="page-head"><div><h1>Categorías</h1><p>Las palabras clave le dicen al parser de Telegram y de la captura rápida dónde va cada movimiento.</p></div></div>
      {group("gasto")}
      {group("ingreso")}
      {draft && (
        <Modal title={draft.id ? "Editar categoría" : "Nueva categoría"} onClose={() => setDraft(null)}>
          <form onSubmit={save}>
            <div className="form-grid">
              <div className="field"><label>Nombre</label><input required autoFocus value={draft.name} onChange={(e) => setDraft({ ...draft, name: e.target.value })} /></div>
              <div className="field"><label>Icono (emoji)</label><input value={draft.icon} maxLength={8} onChange={(e) => setDraft({ ...draft, icon: e.target.value })} /></div>
              <div className="field"><label>Color</label><input type="color" value={draft.color} onChange={(e) => setDraft({ ...draft, color: e.target.value })} style={{ height: 40, padding: 4 }} /></div>
              <div className="field wide"><label>Palabras clave (separadas por coma)</label><input value={draft.keywords} onChange={(e) => setDraft({ ...draft, keywords: e.target.value })} placeholder="uber, didi, gasolina" /></div>
            </div>
            {error && <p className="error">{error}</p>}
            <div className="form-actions"><button type="button" className="btn" onClick={() => setDraft(null)}>Cancelar</button><button className="btn primary">Guardar</button></div>
          </form>
        </Modal>
      )}
      {element}
    </>
  );
}
