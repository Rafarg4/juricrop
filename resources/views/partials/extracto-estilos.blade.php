    <style>
        :root {
            --ink: #0f172a; --ink-2: #475569; --muted: #94a3b8; --line: #e2e8f0; --soft: #f8fafc;
            --primary: #4f46e5; --accent: #7c3aed; --primary-50: #eef2ff;
            --green: #047857; --green-50: #ecfdf5; --red: #be123c; --red-50: #fff1f2; --amber: #b45309; --amber-50: #fffbeb;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9ecf2; color: var(--ink); font-family: "Inter", ui-sans-serif, system-ui, "Segoe UI", Roboto, sans-serif; font-size: 11.5px; line-height: 1.45; -webkit-font-smoothing: antialiased; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 24px; background: rgba(255,255,255,.9); backdrop-filter: blur(8px); border-bottom: 1px solid var(--line); }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; gap: 8px; height: 36px; padding: 0 16px; border-radius: 9px; font: inherit; font-size: 13.5px; font-weight: 500; text-decoration: none; cursor: pointer; border: 1px solid #d5d9e2; background: #fff; color: var(--ink); }
        .toolbar button { border-color: transparent; color: #fff; background: linear-gradient(180deg, #5b52f0, var(--primary)); }
        .toolbar .hint { color: var(--ink-2); font-size: 12.5px; }

        .sheet { width: 210mm; min-height: 297mm; margin: 24px auto; padding: 16mm 15mm 14mm; background: #fff; box-shadow: 0 10px 40px -12px rgba(15,23,42,.25); }

        /* Encabezado */
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 14px; }
        .brand { display: flex; gap: 12px; align-items: center; }
        .logo { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; color: #fff; font-size: 20px; font-weight: 700; background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .brand .name { font-size: 18px; font-weight: 700; letter-spacing: -.01em; }
        .brand .meta { color: var(--ink-2); font-size: 10.5px; line-height: 1.5; }
        .doc { text-align: right; }
        .doc .t { font-size: 10px; letter-spacing: .14em; text-transform: uppercase; color: var(--primary); font-weight: 700; }
        .doc .n { font-size: 20px; font-weight: 700; letter-spacing: -.01em; margin: 2px 0; }
        .doc .d { color: var(--ink-2); font-size: 10.5px; }
        .rule { height: 3px; border-radius: 3px; background: linear-gradient(90deg, var(--primary), var(--accent)); margin-bottom: 16px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        /* Bloques de datos */
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
        .box { border: 1px solid var(--line); border-radius: 10px; padding: 11px 14px; }
        .box h3 { margin: 0 0 8px; font-size: 9.5px; letter-spacing: .12em; text-transform: uppercase; color: var(--muted); font-weight: 700; }
        .kv { display: grid; grid-template-columns: 112px 1fr; gap: 3px 10px; }
        .kv dt { color: var(--ink-2); }
        .kv dd { margin: 0; font-weight: 600; }
        .cond { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px 16px; }
        .cond .k { color: var(--ink-2); font-size: 10px; }
        .cond .v { font-weight: 600; font-size: 12px; }
        .cond .v.big { color: var(--primary); }

        /* Resumen */
        .summary { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid var(--line); border-radius: 10px; overflow: hidden; margin: 12px 0 6px; }
        .summary > div { padding: 10px 14px; border-right: 1px solid var(--line); }
        .summary > div:last-child { border-right: 0; }
        .summary .k { font-size: 9.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); font-weight: 700; }
        .summary .v { font-size: 15px; font-weight: 700; margin-top: 2px; letter-spacing: -.01em; white-space: nowrap; }
        .summary .s { color: var(--ink-2); font-size: 10px; }
        .summary .ok { background: var(--green-50); } .summary .ok .v { color: var(--green); }
        .summary .bad { background: var(--red-50); } .summary .bad .v { color: var(--red); }
        .summary .ok, .summary .bad { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .progress { display: flex; align-items: center; gap: 10px; margin: 8px 0 16px; color: var(--ink-2); font-size: 10.5px; }
        .bar { flex: 1; height: 7px; border-radius: 999px; background: #edf0f5; overflow: hidden; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .bar > div { height: 100%; background: linear-gradient(90deg, var(--primary), var(--accent)); border-radius: inherit; }
        .pill { display: inline-block; padding: 1px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .pill.al_dia { color: var(--primary); background: var(--primary-50); }
        .pill.atrasada { color: var(--red); background: var(--red-50); }
        .pill.finalizada { color: var(--green); background: var(--green-50); }
        .pill.anulada { color: var(--ink-2); background: #f1f5f9; }

        /* Tablas */
        h2 { display: flex; align-items: baseline; justify-content: space-between; margin: 18px 0 6px; font-size: 12.5px; font-weight: 700; }
        h2 small { font-weight: 500; color: var(--muted); font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        th { text-align: left; font-size: 9px; letter-spacing: .08em; text-transform: uppercase; color: var(--ink-2); font-weight: 700; padding: 6px 7px; background: var(--soft); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        td { padding: 4.5px 7px; border-bottom: 1px solid #f1f4f8; vertical-align: top; }
        .r { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .c { text-align: center; }
        tbody tr:nth-child(even) td { background: #fcfdfe; }
        tfoot td { font-weight: 700; border-top: 1.5px solid var(--ink); border-bottom: 0; padding-top: 6px; }
        .st { font-size: 9.5px; font-weight: 600; white-space: nowrap; }
        .st.pagada { color: var(--green); } .st.vencida { color: var(--red); } .st.parcial { color: var(--amber); } .st.pendiente { color: var(--muted); }
        tr.vencida td { background: #fff8f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .muted { color: var(--muted); }
        .empty { padding: 14px; text-align: center; color: var(--muted); border: 1px dashed var(--line); border-radius: 8px; }

        .obs { margin-top: 14px; padding: 9px 12px; background: var(--soft); border-radius: 8px; color: var(--ink-2); white-space: pre-line; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        @page { size: A4; margin: 12mm 12mm 14mm; @bottom-right { content: "Página " counter(page) " de " counter(pages); font: 9px Inter, sans-serif; color: #94a3b8; } }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
        @media screen and (max-width: 860px) {
            .sheet { width: auto; margin: 0; padding: 20px; }
            .cols, .cond, .summary { grid-template-columns: 1fr 1fr; }
        }
    </style>
