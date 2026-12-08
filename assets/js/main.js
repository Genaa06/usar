// =====================================================================
// منصة الأسر المنتجة - سكربتات عامة
// =====================================================================

document.addEventListener('DOMContentLoaded', function () {

    // ---- التحكم بالكمية في صفحة السلة (زر + / -) ----
    document.querySelectorAll('.qty-control').forEach(function (control) {
        const minus = control.querySelector('.qty-minus');
        const plus = control.querySelector('.qty-plus');
        const input = control.querySelector('input[name="quantity"]');
        if (!input) return;

        if (plus) {
            plus.addEventListener('click', function () {
                input.value = parseInt(input.value || 1) + 1;
                input.form && input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
            });
        }
        if (minus) {
            minus.addEventListener('click', function () {
                const val = parseInt(input.value || 1) - 1;
                if (val >= 1) {
                    input.value = val;
                    input.form && input.form.requestSubmit ? input.form.requestSubmit() : input.form.submit();
                }
            });
        }
    });

    // ---- إخفاء تنبيهات الفلاش تلقائيًا ----
    document.querySelectorAll('.alert[data-autohide]').forEach(function (alertBox) {
        setTimeout(function () {
            alertBox.style.transition = 'opacity .5s';
            alertBox.style.opacity = '0';
            setTimeout(function () { alertBox.remove(); }, 500);
        }, 4000);
    });

    // ---- المساعد الذكي (Chat widget) ----
    const assistantForm = document.getElementById('assistant-form');
    if (assistantForm) {
        const chatBox = document.getElementById('assistant-chat');
        const input = document.getElementById('assistant-input');
        const aiBasePath = assistantForm.dataset.basepath || '';

        function appendMessage(text, who) {
            const div = document.createElement('div');
            div.className = 'msg ' + who;
            div.innerHTML = text;
            chatBox.appendChild(div);
            chatBox.scrollTop = chatBox.scrollHeight;
        }

        assistantForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const message = input.value.trim();
            if (!message) return;
            appendMessage(message, 'user');
            input.value = '';
            appendMessage('<i class="fa-solid fa-spinner fa-spin"></i> يفكر المساعد...', 'bot loading');

            fetch(aiBasePath + 'ai/assistant.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'message=' + encodeURIComponent(message)
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                const loadingMsg = chatBox.querySelector('.msg.loading');
                if (loadingMsg) loadingMsg.remove();
                appendMessage(data.reply, 'bot');
            })
            .catch(function () {
                const loadingMsg = chatBox.querySelector('.msg.loading');
                if (loadingMsg) loadingMsg.remove();
                appendMessage('حدث خطأ في الاتصال، حاول مرة أخرى.', 'bot');
            });
        });
    }
});
