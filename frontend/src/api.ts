// Cliente del backend de Finanzas. El token lo inyecta el proxy de Vite; aquí solo viajan rutas relativas.

export type Kind = "ingreso" | "gasto" | "transferencia";
export type AccountType = "efectivo" | "debito" | "credito" | "ahorro" | "inversion";

export interface Account {
  id: number;
  name: string;
  type: AccountType;
  currency: string;
  initial_balance: string | number;
  target_amount: string | number | null;
  credit_limit: string | number | null;
  color: string;
  include_in_total: boolean;
  archived: boolean;
  position: number;
  balance?: number;
}

export interface Category {
  id: number;
  name: string;
  kind: "ingreso" | "gasto";
  icon: string | null;
  color: string;
  keywords: string[] | null;
  archived: boolean;
}

export interface Transaction {
  id: number;
  kind: Kind;
  amount: string | number;
  account_id: number;
  to_account_id: number | null;
  category_id: number | null;
  occurred_on: string;
  description: string | null;
  notes: string | null;
  tags: string[] | null;
  source: "manual" | "telegram" | "recurrente" | "importado";
  account?: { id: number; name: string; color?: string; type?: AccountType } | null;
  to_account?: { id: number; name: string } | null;
  category?: { id: number; name: string; color?: string; icon?: string | null } | null;
}

export interface Budget {
  id: number;
  category_id: number;
  category: string | null;
  color: string | null;
  period: "mensual" | "semanal";
  amount: number;
  spent: number;
  remaining: number;
  pct: number | null;
  state: "bien" | "adelantado" | "excedido" | "sin-limite";
}

// Bolsas: topes mensuales que agrupan categorías, pero guardan el detalle de cada una (se configuran en el backend).
export interface Bucket {
  key: string;
  name: string;
  nota: string | null;
  amount: number;
  spent: number;
  remaining: number;
  pct: number | null;
  state: "bien" | "adelantado" | "excedido" | "sin-limite";
  detalle: { category_id: number; name: string; color: string; total: number; count: number }[];
}

export interface RecurringRule {
  id: number;
  name: string;
  kind: Kind;
  amount: string | number;
  account_id: number;
  to_account_id: number | null;
  category_id: number | null;
  frequency: "semanal" | "quincenal" | "mensual" | "anual";
  day_of_month: number | null;
  next_on: string;
  ends_on: string | null;
  mode: "auto" | "recordatorio";
  active: boolean;
  last_run_at: string | null;
  account?: { id: number; name: string } | null;
  category?: { id: number; name: string; color?: string } | null;
}

export interface CashflowMonth {
  month: string;
  ingresos: number;
  gastos: number;
  balance: number;
}

export interface Summary {
  month: string;
  from: string;
  to: string;
  currency: string;
  available: number;
  savings: number;
  debt: number;
  net_worth: number;
  month_totals: { ingresos: number; gastos: number; balance: number };
  savings_month: number;
  debt_month: number;
  cashflow: CashflowMonth[];
  by_category: { category_id: number | null; name: string; color: string; total: number; count: number }[];
  budgets: Budget[];
  buckets: Bucket[];
  daily_expenses: { day: string; total: number }[];
  accounts: {
    id: number;
    name: string;
    type: AccountType;
    color: string;
    balance: number;
    target_amount: number | null;
    credit_limit: number | null;
    include_in_total: boolean;
  }[];
  upcoming: { id: number; name: string; kind: Kind; amount: string | number; next_on: string; mode: string }[];
  recent: Transaction[];
}

export interface QuickParsed {
  ok: boolean;
  kind: Kind;
  amount: number;
  account_id: number | null;
  account: string | null;
  to_account_id?: number | null;
  to_account?: string | null;
  category_id: number | null;
  category: string | null;
  description: string | null;
  occurred_on: string | null;
  guessed: string[];
  original: string;
  error?: string;
}

export type AnalysisStatus = "queued" | "running" | "done" | "failed";
export type HealthState = "critico" | "ajustado" | "estable" | "sano";

export interface AnalysisListItem {
  id: number;
  period: string;
  trigger: "manual" | "auto";
  status: AnalysisStatus;
  notify: boolean;
  error: string | null;
  estado: HealthState | null;
  calificacion: number | null;
  resumen: string | null;
  recommendations_count: number;
  pending_count: number;
  created_at: string;
  started_at: string | null;
  finished_at: string | null;
  notified_at: string | null;
}

export interface AnalysisResult {
  resumen: string;
  estado: HealthState;
  calificacion: number;
  datos_suficientes: boolean;
  comparacion_anterior: string;
  hallazgos: { titulo: string; detalle: string; evidencia: string; tipo: "positivo" | "alerta" | "riesgo" | "neutral" }[];
  riesgos: string[];
  recomendaciones: { titulo: string; detalle: string; monto_estimado: number | null; plazo: string; prioridad: "alta" | "media" | "baja" }[];
  seguimiento: { recomendacion_id: number; cumplida: "si" | "parcial" | "no" | "sin_datos"; comentario: string }[];
  preguntas: string[];
  informe_telegram: string;
}

export interface Recommendation {
  id: number;
  analysis_id: number;
  position: number;
  title: string;
  detail: string | null;
  amount: string | number | null;
  deadline: string | null;
  priority: "alta" | "media" | "baja";
  status: "pendiente" | "hecha" | "ignorada";
  status_note: string | null;
  analysis?: { id: number; period: string };
}

export interface AnalysisDetail {
  id: number;
  period: string;
  trigger: "manual" | "auto";
  status: AnalysisStatus;
  notify: boolean;
  model: string | null;
  result: AnalysisResult | null;
  error: string | null;
  started_at: string | null;
  finished_at: string | null;
  notified_at: string | null;
  recommendations: Recommendation[];
}

export interface Paginated<T> {
  data: T[];
  total: number;
  current_page: number;
  last_page: number;
}

export class ApiError extends Error {
  status: number;
  constructor(status: number, message: string) {
    super(message);
    this.status = status;
  }
}

// Datos de ejemplo (para grabar videos): el back usa una base aparte cuando llega X-Finanzas-Demo: 1.
// Se activa con el interruptor de la barra lateral o abriendo la app con ?demo=1 (y ?demo=0 para salir).
const DEMO_KEY = "finanzas-demo";
const readDemo = () => { try { return localStorage.getItem(DEMO_KEY) === "1"; } catch { return false; } };
(() => {
  const param = new URLSearchParams(window.location.search).get("demo");
  if (param === null) return;
  try { localStorage.setItem(DEMO_KEY, param === "1" ? "1" : "0"); } catch { /* sin almacenamiento */ }
  const url = new URL(window.location.href);
  url.searchParams.delete("demo");
  window.history.replaceState(null, "", url.toString());
})();
export const demoMode = {
  active: readDemo(),
  set(on: boolean) {
    try { localStorage.setItem(DEMO_KEY, on ? "1" : "0"); } catch { /* sin almacenamiento */ }
    window.location.reload();
  },
};

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const res = await fetch(`/api/v1${path}`, {
    ...init,
    headers: { Accept: "application/json", "Content-Type": "application/json", ...(demoMode.active ? { "X-Finanzas-Demo": "1" } : {}), ...init.headers },
  });
  if (res.status === 204) return undefined as T;
  const body = await res.json().catch(() => ({}));
  if (!res.ok) {
    const errors = body?.errors ? Object.values(body.errors as Record<string, string[]>).flat().join(" ") : null;
    throw new ApiError(res.status, errors || body?.error || body?.message || `Error ${res.status}`);
  }
  return body as T;
}

const qs = (params: Record<string, string | number | undefined | null>) => {
  const u = new URLSearchParams();
  for (const [k, v] of Object.entries(params)) if (v !== undefined && v !== null && v !== "") u.set(k, String(v));
  const s = u.toString();
  return s ? `?${s}` : "";
};

export const api = {
  summary: (month?: string) => request<Summary>(`/summary${qs({ month })}`),
  quick: (text: string, confirm: boolean, occurred_on?: string) =>
    request<QuickParsed | { transaction: Transaction; parsed: QuickParsed }>("/quick", { method: "POST", body: JSON.stringify({ text, confirm, source: "manual", occurred_on }) }),

  transactions: (params: Record<string, string | number | undefined | null>) => request<Paginated<Transaction>>(`/transactions${qs(params)}`),
  createTransaction: (data: Partial<Transaction>) => request<{ transaction: Transaction }>("/transactions", { method: "POST", body: JSON.stringify(data) }),
  updateTransaction: (id: number, data: Partial<Transaction>) => request<{ transaction: Transaction }>(`/transactions/${id}`, { method: "PUT", body: JSON.stringify(data) }),
  deleteTransaction: (id: number) => request<{ deleted: boolean }>(`/transactions/${id}`, { method: "DELETE" }),

  accounts: () => request<{ accounts: Account[] }>("/accounts"),
  createAccount: (data: Partial<Account>) => request<{ account: Account }>("/accounts", { method: "POST", body: JSON.stringify(data) }),
  updateAccount: (id: number, data: Partial<Account>) => request<{ account: Account }>(`/accounts/${id}`, { method: "PUT", body: JSON.stringify(data) }),
  deleteAccount: (id: number) => request<{ deleted: boolean }>(`/accounts/${id}`, { method: "DELETE" }),

  categories: () => request<{ categories: Category[] }>("/categories"),
  createCategory: (data: Partial<Category>) => request<{ category: Category }>("/categories", { method: "POST", body: JSON.stringify(data) }),
  updateCategory: (id: number, data: Partial<Category>) => request<{ category: Category }>(`/categories/${id}`, { method: "PUT", body: JSON.stringify(data) }),
  deleteCategory: (id: number) => request<{ archived: boolean }>(`/categories/${id}`, { method: "DELETE" }),

  budgets: (month?: string) => request<{ budgets: Budget[] }>(`/budgets${qs({ month })}`),
  createBudget: (data: { category_id: number; amount: number; period?: string }) => request<{ budget: unknown }>("/budgets", { method: "POST", body: JSON.stringify(data) }),
  updateBudget: (id: number, data: { amount?: number; active?: boolean }) => request<{ budget: unknown }>(`/budgets/${id}`, { method: "PUT", body: JSON.stringify(data) }),
  deleteBudget: (id: number) => request<{ deleted: boolean }>(`/budgets/${id}`, { method: "DELETE" }),

  recurring: () => request<{ rules: RecurringRule[] }>("/recurring"),
  createRule: (data: Partial<RecurringRule>) => request<{ rule: RecurringRule }>("/recurring", { method: "POST", body: JSON.stringify(data) }),
  updateRule: (id: number, data: Partial<RecurringRule>) => request<{ rule: RecurringRule }>(`/recurring/${id}`, { method: "PUT", body: JSON.stringify(data) }),
  deleteRule: (id: number) => request<{ deleted: boolean }>(`/recurring/${id}`, { method: "DELETE" }),
  analyses: () => request<{ analyses: AnalysisListItem[]; goals: string | null; default_period: string }>("/analyses"),
  analysis: (id: number) => request<{ analysis: AnalysisDetail; previous_recommendations: Recommendation[] }>(`/analyses/${id}`),
  startAnalysis: (month: string, notify: boolean) => request<{ analysis: AnalysisDetail }>("/analyses", { method: "POST", body: JSON.stringify({ month, notify }) }),
  deleteAnalysis: (id: number) => request<{ deleted: boolean }>(`/analyses/${id}`, { method: "DELETE" }),
  updateRecommendation: (id: number, status: Recommendation["status"], status_note?: string | null) =>
    request<{ recommendation: Recommendation }>(`/analysis-recommendations/${id}`, { method: "PUT", body: JSON.stringify({ status, status_note }) }),
  saveGoals: (goals: string) => request<{ goals: string | null }>("/goals", { method: "PUT", body: JSON.stringify({ goals }) }),
  resetDemo: () => request<{ demo: { transactions: number; from: string; to: string } }>("/demo/reset", { method: "POST", body: "{}" }),
  runRecurring: () => request<{ created: number; reminders: { rule: string; amount: number; on: string }[] }>("/recurring/run", { method: "POST", body: "{}" }),
};

// Utilidades de formato (MXN, zona de México).
const mxn = new Intl.NumberFormat("es-MX", { style: "currency", currency: "MXN", minimumFractionDigits: 2, maximumFractionDigits: 2 });
export const money = (v: string | number | null | undefined) => mxn.format(Number(v ?? 0));
export const moneyShort = (v: number) => {
  const abs = Math.abs(v);
  const sign = v < 0 ? "-" : "";
  if (abs >= 1_000_000) return `${sign}$${(abs / 1_000_000).toFixed(1)}M`;
  if (abs >= 1_000) return `${sign}$${(abs / 1_000).toFixed(abs >= 10_000 ? 0 : 1)}k`;
  return `${sign}$${abs.toFixed(0)}`;
};
export const signed = (v: number) => `${v > 0 ? "+" : v < 0 ? "−" : ""}${money(Math.abs(v))}`;

const MONTHS = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];
const MONTHS_LONG = ["enero", "febrero", "marzo", "abril", "mayo", "junio", "julio", "agosto", "septiembre", "octubre", "noviembre", "diciembre"];
export const monthLabel = (ym: string, long = false) => {
  const [y, m] = ym.split("-").map(Number);
  return `${(long ? MONTHS_LONG : MONTHS)[m - 1]} ${y}`;
};
export const dateLabel = (iso: string) => {
  const d = iso.slice(0, 10);
  const [y, m, day] = d.split("-").map(Number);
  return `${day} ${MONTHS[m - 1]} ${y}`;
};
export const todayIso = () => {
  const p = new Intl.DateTimeFormat("en-CA", { timeZone: "America/Mexico_City", year: "numeric", month: "2-digit", day: "2-digit" }).formatToParts(new Date());
  const get = (t: string) => p.find((x) => x.type === t)?.value ?? "";
  return `${get("year")}-${get("month")}-${get("day")}`;
};
export const currentMonth = () => todayIso().slice(0, 7);
export const lastMonths = (n: number) => {
  const [y, m] = currentMonth().split("-").map(Number);
  return Array.from({ length: n }, (_, i) => {
    const d = new Date(Date.UTC(y, m - 1 - i, 1));
    return `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, "0")}`;
  });
};

export const ACCOUNT_TYPES: Record<AccountType, string> = { efectivo: "Efectivo", debito: "Débito", credito: "Crédito", ahorro: "Ahorro", inversion: "Inversión" };
export const KINDS: Record<Kind, string> = { gasto: "Gasto", ingreso: "Ingreso", transferencia: "Transferencia" };
export const SOURCES: Record<Transaction["source"], string> = { manual: "Manual", telegram: "Telegram", recurrente: "Recurrente", importado: "Importado" };
export const FREQUENCIES = { semanal: "Semanal", quincenal: "Quincenal", mensual: "Mensual", anual: "Anual" } as const;

export const HEALTH: Record<HealthState, { label: string; pill: string; color: string }> = {
  critico: { label: "Crítico", pill: "red", color: "var(--red)" },
  ajustado: { label: "Ajustado", pill: "yellow", color: "var(--yellow)" },
  estable: { label: "Estable", pill: "cyan", color: "var(--cyan)" },
  sano: { label: "Sano", pill: "green", color: "var(--green)" },
};
