{{--
    Confirmación propia (reemplaza al confirm() del navegador). Se activa con cualquier formulario que tenga data-confirm:
    <form method="POST" action="..." data-confirm="¿Eliminar esta venta?"
          data-confirm-titulo="Eliminar venta" data-confirm-boton="Eliminar" data-confirm-tipo="peligro|primario">
    Al confirmar se envía el formulario (con sus validaciones) y se muestra el aviso de carga.
--}}
<div class="jc-modal" id="jc-modal-confirmar" hidden>
    <div class="jc-modal-backdrop" data-cerrar></div>
    <div class="jc-modal-card" role="alertdialog" aria-modal="true" aria-labelledby="jc-confirmar-titulo" aria-describedby="jc-confirmar-texto">
        <div class="jc-modal-head">
            <span class="jc-modal-icon" data-icono>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><line x1="12" x2="12" y1="9" y2="13"/><line x1="12" x2="12.01" y1="17" y2="17"/></svg>
            </span>
            <div>
                <h3 id="jc-confirmar-titulo">¿Confirmar?</h3>
                <p id="jc-confirmar-texto"></p>
            </div>
            <button type="button" class="jc-modal-x" data-cerrar aria-label="Cerrar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <div class="jc-modal-foot">
            <button type="button" class="jc-btn" data-cerrar>Cancelar</button>
            <button type="button" class="jc-btn jc-btn-danger" data-confirmar>Confirmar</button>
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
    .jc-modal-head p { margin: 0; color: #64748b; font-size: 13px; line-height: 1.5; }
    .jc-modal-icon { flex-shrink: 0; width: 38px; height: 38px; border-radius: 11px; display: grid; place-items: center; color: #e11d48; background: #fff1f2; }
    .jc-modal-icon.primario { color: #4f46e5; background: #eef2ff; }
    .jc-modal-x { margin-left: auto; flex-shrink: 0; width: 30px; height: 30px; border: 0; border-radius: 8px; background: none; color: #94a3b8; cursor: pointer; display: grid; place-items: center; }
    .jc-modal-x:hover { background: #f1f5f9; color: #0f172a; }
    .jc-modal-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 18px 16px; }
    .jc-btn { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 14px; font: inherit; font-size: 13.5px; font-weight: 500; border-radius: 10px; border: 1px solid #e5e7eb; background: #fff; color: #0f172a; cursor: pointer; }
    .jc-btn:hover { background: #f9fafb; }
    .jc-btn-danger { border-color: transparent; color: #fff; background: linear-gradient(180deg, #f43f5e, #e11d48); box-shadow: 0 6px 14px -6px rgba(225, 29, 72, .55); }
    .jc-btn-danger:hover { background: linear-gradient(180deg, #e11d48, #be123c); }
    .jc-btn-primario { border-color: transparent; color: #fff; background: linear-gradient(180deg, #6366f1, #4f46e5); box-shadow: 0 6px 14px -6px rgba(79, 70, 229, .55); }
    .jc-btn-primario:hover { background: linear-gradient(180deg, #4f46e5, #4338ca); }
    @keyframes jc-fade { from { opacity: 0; } }
    @keyframes jc-pop { from { opacity: 0; transform: translateY(8px) scale(.98); } }
    @media print { .jc-modal { display: none !important; } }
</style>

<script>
    (function () {
        var modal = document.getElementById('jc-modal-confirmar');
        var titulo = document.getElementById('jc-confirmar-titulo');
        var texto = document.getElementById('jc-confirmar-texto');
        var icono = modal.querySelector('[data-icono]');
        var boton = modal.querySelector('[data-confirmar]');
        var formActual = null;

        function abrir(form) {
            var primario = form.getAttribute('data-confirm-tipo') === 'primario';
            formActual = form;
            titulo.textContent = form.getAttribute('data-confirm-titulo') || (primario ? 'Confirmar' : '¿Estás seguro?');
            texto.textContent = form.getAttribute('data-confirm');
            boton.textContent = form.getAttribute('data-confirm-boton') || (primario ? 'Confirmar' : 'Sí, continuar');
            boton.className = 'jc-btn ' + (primario ? 'jc-btn-primario' : 'jc-btn-danger');
            icono.classList.toggle('primario', primario);
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            setTimeout(function () { boton.focus(); }, 30);
        }

        function cerrar() {
            modal.hidden = true;
            document.body.style.overflow = '';
            formActual = null;
        }

        // En captura: se frena el envío antes que cualquier otro manejador del formulario.
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.matches('form[data-confirm]')) return;
            if (form.dataset.confirmado === '1') { delete form.dataset.confirmado; return; }
            e.preventDefault();
            e.stopImmediatePropagation();
            abrir(form);
        }, true);

        boton.addEventListener('click', function () {
            var form = formActual;
            cerrar();
            if (!form) return;
            form.dataset.confirmado = '1';
            if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
        });
        modal.querySelectorAll('[data-cerrar]').forEach(function (el) { el.addEventListener('click', cerrar); });
        document.addEventListener('keydown', function (e) {
            if (!modal.hidden && e.key === 'Escape') cerrar();
        });
    })();
</script>
