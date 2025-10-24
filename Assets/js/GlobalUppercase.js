// GlobalUppercase.js
// Reusable behavior to force uppercase for relevant text inputs and textareas in real-time
// and ensure submitted values are uppercase.

(function () {
	function injectVisualUppercaseCSS() {
		try {
			var style = document.createElement('style');
			style.setAttribute('data-uppercase-style', 'true');
			style.type = 'text/css';
			// Visual-only transform for instant feedback; JS still normalizes the value
			style.textContent = 'input[type="text"]:not([data-no-uppercase]), input[type="search"]:not([data-no-uppercase]), input[type="tel"]:not([data-no-uppercase]), input[type="email"]:not([data-no-uppercase]), input[type="url"]:not([data-no-uppercase]), input[type="password"]:not([data-no-uppercase]), textarea:not([data-no-uppercase]){ text-transform: uppercase; }';
			document.head && document.head.appendChild(style);
		} catch (e) {
			// no-op
		}
	}
	function isTextualField(element) {
		if (!element) return false;
		if (element.disabled || element.readOnly) return false;
		const tag = element.tagName;
		if (tag !== 'INPUT' && tag !== 'TEXTAREA') return false;
		if (tag === 'INPUT') {
			const type = (element.getAttribute('type') || 'text').toLowerCase();
			// Only transform types that accept free text
			if (['text', 'search', 'tel', 'email', 'url', 'password'].indexOf(type) === -1) return false;
		}
		// Skip fields that explicitly opt out
		if (element.hasAttribute('data-no-uppercase')) return false;
		return true;
	}

	function toUpperPreserveCaret(element) {
		const original = element.value;
		const upper = original.toUpperCase();
		if (upper === original) return; // no change, avoid disrupting IME/caret
		const start = element.selectionStart;
		const end = element.selectionEnd;
		// Update value then restore caret positions best-effort
		element.value = upper;
		try {
			if (typeof start === 'number' && typeof end === 'number') {
				element.setSelectionRange(start, end);
			}
		} catch (e) {
			// Non-text inputs may throw; ignore.
		}
	}

	function handleInputEvent(e) {
		const target = e.target;
		if (!isTextualField(target)) return;
		toUpperPreserveCaret(target);
	}

	function handleChangeEvent(e) {
		const target = e.target;
		if (!isTextualField(target)) return;
		// Ensure value is uppercase even if input events were missed
		target.value = (target.value || '').toUpperCase();
	}

	function handleFormSubmit(e) {
		const form = e.target;
		if (!(form instanceof HTMLFormElement)) return;
		const fields = form.querySelectorAll('input[type="text"], input[type="search"], input[type="tel"], input[type="email"], input[type="url"], input[type="password"], textarea');
		fields.forEach(function (el) {
			if (!isTextualField(el)) return;
			if (!el.value) return;
			el.value = el.value.toUpperCase();
		});
	}

	function applyInitialUppercase(container) {
		const scope = container || document;
		const fields = scope.querySelectorAll('input[type="text"], input[type="search"], input[type="tel"], input[type="email"], input[type="url"], input[type="password"], textarea');
		fields.forEach(function (el) {
			if (!isTextualField(el)) return;
			if (!el.value) return;
			el.value = el.value.toUpperCase();
		});
	}

	function observeDynamicFields() {
		const observer = new MutationObserver(function (mutations) {
			mutations.forEach(function (m) {
				m.addedNodes.forEach(function (node) {
					if (!(node instanceof Element)) return;
					if (node.matches('input, textarea')) {
						applyInitialUppercase(node.parentElement || node);
					} else {
						const inputs = node.querySelectorAll && node.querySelectorAll('input, textarea');
						if (inputs && inputs.length) applyInitialUppercase(node);
					}
				});
			});
		});
		observer.observe(document.documentElement, { childList: true, subtree: true });
	}

	function init() {
		// Visual CSS to ensure immediate uppercase rendering
		injectVisualUppercaseCSS();
		// Real-time enforcement
		document.addEventListener('input', handleInputEvent, true);
		document.addEventListener('keyup', handleInputEvent, true);
		document.addEventListener('change', handleChangeEvent, true);
		// Submit-time guarantee
		document.addEventListener('submit', handleFormSubmit, true);
		// Normalize any prefilled values on load
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', function () { applyInitialUppercase(document); });
		} else {
			applyInitialUppercase(document);
		}
		// Handle dynamically injected fields (e.g., modals)
		observeDynamicFields();
	}

	// Auto-init
	try { init(); } catch (err) { /* swallow to avoid breaking pages */ }
})();


