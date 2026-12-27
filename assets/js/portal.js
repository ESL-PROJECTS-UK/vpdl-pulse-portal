(function() {
	var authCard = document.getElementById('vpdlAuthCard');
	var tabs = document.querySelectorAll('.vpdl-auth-tab');
	var panels = document.querySelectorAll('.vpdl-auth-form');

	function activateTab(target, shouldScroll) {
		if (!tabs.length || !panels.length || !target) return;
		tabs.forEach(function(t) {
			var active = t.getAttribute('data-tab') === target;
			t.classList.toggle('is-active', active);
			t.setAttribute('aria-selected', active ? 'true' : 'false');
		});
		panels.forEach(function(panel) {
			panel.classList.toggle('is-active', panel.getAttribute('data-panel') === target);
		});
		if (shouldScroll && authCard) {
			authCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
			var firstInput = authCard.querySelector('.vpdl-auth-form.is-active input:not([type="hidden"])');
			if (firstInput) firstInput.focus();
		}
	}

	tabs.forEach(function(tab) {
		tab.addEventListener('click', function() {
			activateTab(this.getAttribute('data-tab'), false);
		});
	});

	document.querySelectorAll('[data-switch-tab]').forEach(function(btn) {
		btn.addEventListener('click', function() {
			activateTab(this.getAttribute('data-switch-tab'), true);
		});
	});

	if (authCard) {
		var initialTab = authCard.getAttribute('data-initial-tab');
		if (initialTab === 'login' || initialTab === 'register') {
			activateTab(initialTab, false);
		}
	}

	document.querySelectorAll('.vpdl-pass-toggle').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var targetId = this.getAttribute('data-target');
			var input = targetId ? document.getElementById(targetId) : null;
			if (!input) return;
			var isPassword = input.type === 'password';
			input.type = isPassword ? 'text' : 'password';
			this.textContent = isPassword ? 'Hide' : 'Show';
		});
	});
})();