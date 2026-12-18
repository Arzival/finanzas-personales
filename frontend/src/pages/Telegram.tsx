export function Telegram() {
  return (
    <>
      <div className="page-head"><div><h1>Telegram</h1><p>Mándale al bot del hub un mensaje que empiece con <b className="mono">$</b> y se registra aquí.</p></div></div>
      <div className="card">
        <div className="help-grid">
          <div><h4>Gastos</h4><ul><li><code>$ café 45</code></li><li><code>$ uber 120</code></li><li><code>$ súper 1.2k</code></li></ul></div>
          <div><h4>Ingresos</h4><ul><li><code>$ ingreso 15000 nómina</code></li><li><code>$ me pagaron 3000 freelance</code></li><li><code>$ cobré 800 tiktok</code></li></ul></div>
          <div><h4>Transferencias</h4><ul><li><code>$ aparté 2000</code> (va al Fondo de ahorro)</li><li><code>$ saqué 500 del ahorro</code> (regresa a Mi dinero)</li><li><code>$ saqué 500 del ahorro para la renta</code></li></ul></div>
          <div><h4>Fechas</h4><ul><li><code>$ ayer gasolina 600</code></li><li><code>$ antier tacos 90</code></li><li><code>$ cena 300 el martes</code></li><li><code>$ renta 6000 el 1</code> · <code>el 28/09</code> · <code>el 2026-09-28</code></li></ul></div>
          <div><h4>Corregir</h4><ul><li><code>$ deshacer</code> borra el último registrado desde Telegram.</li><li>Si adivinó mal la categoría, edítalo en Movimientos.</li></ul></div>
          <div><h4>Cómo adivina</h4><ul><li>Cuenta: todo va a “Mi dinero”; no hace falta decirla.</li><li>Categoría: por las palabras clave de cada categoría.</li></ul></div>
        </div>
      </div>
    </>
  );
}
