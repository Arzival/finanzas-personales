#!/usr/bin/env bash
# CLI falsa de Claude para las pruebas: guarda el prompt y devuelve un análisis fijo.
cat > prompt.txt
cat <<'JSON'
{"type":"result","is_error":false,"structured_output":{"resumen":"Mes ajustado por deudas.","estado":"ajustado","calificacion":58,"datos_suficientes":true,"comparacion_anterior":"Sin análisis anteriores.","hallazgos":[{"titulo":"Deudas pesan","detalle":"Las deudas se comen el ingreso.","evidencia":"7,800.00 de 12,000.00","tipo":"riesgo"}],"riesgos":["Poco colchón"],"recomendaciones":[{"titulo":"Apartar 1,500 por quincena","detalle":"Al cobrar.","monto_estimado":1500,"plazo":"Cada quincena","prioridad":"alta"},{"titulo":"Revisar suscripciones","detalle":"Cancelar una.","monto_estimado":null,"plazo":"Este mes","prioridad":"baja"}],"seguimiento":[],"preguntas":["¿Cuánto debes en total?"],"informe_telegram":"📉 Mes ajustado."}}
JSON
