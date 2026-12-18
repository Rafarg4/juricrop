{{--
    Modal para anular un pago. Se activa con cualquier formulario que tenga data-anular:
    <form method="POST" action="..." data-anular data-recibo="000012" data-monto="US$ 570,00" data-cliente="López, Ana">
        @csrf <input type="hidden" name="motivo"> <button type="submit">…</button>
    </form>
    Estilos propios (prefijo jc-) para que funcione también en el recibo, que no usa admin.css.
--}}
<div class="jc-modal" id="jc-modal-anular" hidden>
    <div class="jc-modal-backdrop" data-cerrar></div>
    <div class="jc-modal-card" role="dialog" aria-modal="true" aria-labelledby="jc-anular-titulo">
        <div class="jc-modal-head">
            <span class="jc-modal-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
            </span>
            <div>
                <h3 id="jc-anular-titulo">Anular pago N° <span data-campo="recibo"></span></h3>
                <p>El monto vuelve al saldo de la venta y las cuotas se recalculan. Esta acción queda registrada.</p>
            </div>
            <button type="button" class="jc-modal-x" data-cerrar aria-label="Cerrar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <div class="jc-modal-body">
            <div class="jc-modal-resumen">
                <div><span>Cliente</span><strong data-campo="cliente"></strong></div>
                <div><span>Monto del pago</span><strong data-campo="monto" class="jc-rojo"></strong></div>
            </div>

            <label for="jc-anular-motivo">Motivo de la anulación</label>
            <textarea id="jc-anular-motivo" rows="2" maxlength="255" placeholder="Describe por qué se anula el pago…"></textarea>
            <div class="jc-modal-sugerencias">
                <button type="button">Depósito rechazado</button>
                <button type="button">Cheque sin fondos</button>
                <button type="button">Error de carga</button>
                <button type="button">Pago duplicado</button>
            </div>
            <div class="jc-modal-error" hidden>Escribe el motivo de la anulación.</div>
        </div>

        <div class="jc-modal-foot">
            <button type="button" class="jc-btn" data-cerrar>Cancelar</button>
            <button type="button" class="jc-btn jc-btn-danger" data-confirmar>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                Anular pago
            </button>
        </div>
    </div>
</div>

<style>
    .jc-modal { position: fixed; inset: 0; z-index: 1000; display: flex; align-items: center; justify-content: center; padding: 16px; font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif; color: #0f172a; }
    .jc-modal[hidden] { display: none; }
    .jc-modal-backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, .45); backdrop-filter: blur(3px); animation: jc-fade .15s ease-out; }
    .jc-modal-card { position: relative; width: 100%; max-width: 460px; background: #fff; border-radius: 16px; box-shadow: 0 24px 60px -12px rgba(15, 23, 42, .35); animation: jc-pop .18s ease-out; font-size: 13.5px; }
    .jc-modal-head { display: flex; gap: 12px; align-items: flex-start; padding: 18px 18px 6px; }
    .jc-modal-head h3 { margin: 1px 0 3px; font-size: 16px; font-weight: 700; letter-spacing: -.01em; }
    .jc-modal-head p { margin: 0; color: #64748b; font-size: 13px; line-height: 1.45; }
    .jc-modal-icon { flex-shrink: 0; width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; color: #e11d48; background: #fff1f2; }
    .jc-modal-x { margin-left: auto; flex-shrink: 0; width: 30px; height: 30px; border: 0; border-radius: 8px; background: none; color: #94a3b8; cursor: pointer; display: grid; place-items: center; }
    .jc-modal-x:hover { background: #f1f5f9; color: #0f172a; }
    .jc-modal-body { padding: 12px 18px 4px; }
    .jc-modal-resumen { display: grid; grid-template-columns: 1fr auto; gap: 12px; padding: 10px 12px; margin-bottom: 14px; border: 1px solid #e5e7eb; border-radius: 12px; background: #f9fafb; }
    .jc-modal-resumen span { display: block; font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; }
    .jc-modal-resumen strong { font-size: 14px; }
    .jc-modal-resumen div:last-child { text-align: right; }
    .jc-rojo { color: #e11d48; }
    .jc-modal-body label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 5px; }
    .jc-modal-body textarea { width: 100%; box-sizing: border-box; min-height: 64px; padding: 9px 12px; font: inherit; color: inherit; border: 1px solid #e5e7eb; border-radius: 12px; resize: vertical; outline: none; }
    .jc-modal-body textarea:focus { border-color: #4f46e5; box-shadow: 0 0 0 4px rgba(79, 70, 229, .15); }
    .jc-modal-body textarea.jc-invalido { border-color: #e11d48; box-shadow: 0 0 0 4px rgba(225, 29, 72, .12); }
    .jc-modal-sugerencias { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .jc-modal-sugerencias button { font: inherit; font-size: 12px; padding: 3px 10px; border-radius: 999px; border: 1px solid #e5e7eb; background: #fff; color: #475569; cursor: pointer; }
    .jc-modal-sugerencias button:hover { border-color: #4f46e5; color: #4f46e5; background: #eef2ff; }
    .jc-modal-error { margin-top: 6px; font-size: 12.5px; color: #e11d48; }
    .jc-modal-error[hidden] { display: none; }
    .jc-modal-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 18px 16px; }
    .jc-btn { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 14px; font: inherit; font-size: 13.5px; font-weight: 500; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff; color: #0f172a; cursor: pointer; }
    .jc-btn:hover { background: #f9fafb; }
    .jc-btn-danger { border-color: transparent; color: #fff; background: linear-gradient(180deg, #f43f5e, #e11d48); box-shadow: 0 6px 14px -6px rgba(225, 29, 72, .55); }
    .jc-btn-danger:hover { background: linear-gradient(180deg, #e11d48, #be123c); }
    .jc-btn-danger:disabled { opacity: .7; cursor: wait; }
    @keyframes jc-fade { from { opacity: 0; } }
    @keyframes jc-pop { from { opacity: 0; transform: translateY(8px) scale(.98); } }
    @media print { .jc-modal { display: none !important; } }
</style>

<script>
    (function () {
        var modal = document.getElementById('jc-modal-anular');
        if (!modal) return;
        var motivo = document.getElementById('jc-anular-motivo');
        var error = modal.querySelector('.jc-modal-error');
        var confirmar = modal.querySelector('[data-confirmar]');
        var formActual = null;

        function abrir(form) {
            formActual = form;
            ['recibo', 'cliente', 'monto'].forEach(function (k) {
                modal.querySelector('[data-campo="' + k + '"]').textContent = form.dataset[k] || '—';
            });
            motivo.value = '';
            motivo.classList.remove('jc-invalido');
            error.hidden = true;
            confirmar.disabled = false;
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            setTimeout(function () { motivo.focus(); }, 30);
        }

        function cerrar() {
            modal.hidden = true;
            document.body.style.overflow = '';
            formActual = null;
        }

        function enviar() {
            var texto = motivo.value.trim();
            if (!texto) {
                motivo.classList.add('jc-invalido');
                error.hidden = false;
                motivo.focus();
                return;
            }
            confirmar.disabled = true;
            formActual.querySelector('[name="motivo"]').value = texto;
            formActual.submit();
        }

        document.addEventListener('submit', function (e) {
            if (e.target.matches('form[data-anular]')) {
                e.preventDefault();
                abrir(e.target);
            }
        });
        modal.querySelectorAll('[data-cerrar]').forEach(function (el) { el.addEventListener('click', cerrar); });
        confirmar.addEventListener('click', enviar);
        modal.querySelectorAll('.jc-modal-sugerencias button').forEach(function (b) {
            b.addEventListener('click', function () {
                motivo.value = b.textContent;
                motivo.classList.remove('jc-invalido');
                error.hidden = true;
                motivo.focus();
            });
        });
        motivo.addEventListener('input', function () {
            if (motivo.value.trim()) { motivo.classList.remove('jc-invalido'); error.hidden = true; }
        });
        document.addEventListener('keydown', function (e) {
            if (modal.hidden) return;
            if (e.key === 'Escape') cerrar();
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) enviar();
        });
    })();
</script>
