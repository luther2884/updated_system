// Simple auth JS: password toggle, basic client validation and subtle animations

document.addEventListener('DOMContentLoaded', function(){
    // Toggle password visibility
    window.togglePassword = function(id, icon){
        var el = document.getElementById(id);
        if(!el) return;
        if(el.type === 'password'){
            el.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            el.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    // Remove strict client-side admin key check; rely on backend validation
    var form = document.querySelector('.auth-form');
    if(form){
        form.addEventListener('submit', function(e){
            // No client-side blocking; backend does full validation
        });
    }

    function showTemporaryError(msg){
        var div = document.createElement('div');
        div.className = 'error-box';
        div.textContent = msg;
        var left = document.querySelector('.left');
        if(left){
            left.insertBefore(div, left.querySelector('.auth-form'));
            setTimeout(function(){ div.remove(); }, 3500);
        }
    }

    // Provide visual feedback for copy buttons if present
    var copyBtn = document.getElementById('copyKeyBtn');
    if(copyBtn){
        copyBtn.addEventListener('click', function(e){
            var keyEl = document.getElementById('generatedKey');
            if(!keyEl) return;
            var text = keyEl.textContent.trim();
            navigator.clipboard.writeText(text).then(function(){
                copyBtn.textContent = 'Copied';
                setTimeout(function(){ copyBtn.textContent = 'Copy'; }, 1400);
            }).catch(function(){
                copyBtn.textContent = 'Copy Failed';
                setTimeout(function(){ copyBtn.textContent = 'Copy'; }, 1400);
            });
        });
    }
});
