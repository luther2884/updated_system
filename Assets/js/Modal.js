// Simple modal and spinner utility shared across pages
(function(){
    if (window.AppModal) return;
    const root = document.createElement('div');
    root.id = 'app-modal-root';
    root.innerHTML = `
        <style>
            #app-modal-root .am-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.45); display: none; align-items: center; justify-content: center; z-index: 10000; }
            #app-modal-root .am-modal { background: white; padding: 18px; border-radius: 8px; width: 92%; max-width: 480px; box-shadow: 0 8px 24px rgba(0,0,0,0.2); }
            #app-modal-root .am-actions { display:flex; gap:10px; justify-content:flex-end; margin-top:14px; }
            #app-modal-root .am-spinner { display:none; position: fixed; inset:0; z-index:10001; align-items:center; justify-content:center; background: rgba(255,255,255,0.6); }
            #app-modal-root .am-spinner.show{display:flex}
            #app-modal-root .am-spinner .dot{width:44px;height:44px;border-radius:50%;border:6px solid #eee;border-top-color:#667eea;animation:am-spin 1s linear infinite}
            @keyframes am-spin{to{transform:rotate(360deg)}}
        </style>
        <div class="am-spinner" id="am-spinner"><div class="dot"></div></div>
        <div class="am-overlay" id="am-modal" role="dialog" aria-modal="true">
            <div class="am-modal">
                <h3 id="am-title">Confirm</h3>
                <div id="am-body" style="margin-top:8px">Are you sure?</div>
                <div class="am-actions">
                    <button id="am-cancel" class="btn-secondary">Cancel</button>
                    <button id="am-ok" class="btn-primary">OK</button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(root);

    const overlay = document.getElementById('am-modal');
    const btnOk = document.getElementById('am-ok');
    const btnCancel = document.getElementById('am-cancel');
    const titleEl = document.getElementById('am-title');
    const bodyEl = document.getElementById('am-body');
    const spinner = document.getElementById('am-spinner');

    function showSpinner(show){ if (!spinner) return; if (show) spinner.classList.add('show'); else spinner.classList.remove('show'); }

    function showModal(title, body){
        titleEl.textContent = title || 'Confirm';
        bodyEl.textContent = body || '';
        overlay.style.display = 'flex';
    }

    function hideModal(){ overlay.style.display = 'none'; }

    window.AppModal = {
        showSpinner,
        showAlert(message, title){
            return new Promise(resolve => {
                showModal(title || 'Notice', message || '');
                btnOk.textContent = 'OK';
                btnCancel.style.display = 'none';
                const onOk = ()=>{ btnOk.removeEventListener('click', onOk); btnCancel.style.display='inline-block'; hideModal(); resolve(true); };
                btnOk.addEventListener('click', onOk);
            });
        },
        showConfirm(title, message){
            return new Promise(resolve => {
                showModal(title||'Confirm', message||'');
                btnOk.textContent = 'Yes';
                btnCancel.style.display = 'inline-block';
                const onOk = ()=>{ cleanup(); resolve(true); };
                const onCancel = ()=>{ cleanup(); resolve(false); };
                function cleanup(){ btnOk.removeEventListener('click', onOk); btnCancel.removeEventListener('click', onCancel); hideModal(); }
                btnOk.addEventListener('click', onOk);
                btnCancel.addEventListener('click', onCancel);
            });
        }
    };
})();
