/* ForgeHub Header & Footer Scripts — Admin JS */
(function () {
	'use strict';

	var templates = {
		ga4:
			'<!-- Google Analytics 4 -->\n' +
			'<script async src="https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX"></script>\n' +
			'<script>\n' +
			'  window.dataLayer = window.dataLayer || [];\n' +
			'  function gtag(){dataLayer.push(arguments);}\n' +
			'  gtag("js", new Date());\n' +
			'  gtag("config", "G-XXXXXXXXXX");\n' +
			'</script>',
		gtm_head:
			'<!-- Google Tag Manager -->\n' +
			'<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({"gtm.start":\n' +
			'new Date().getTime(),event:"gtm.js"});var f=d.getElementsByTagName(s)[0],\n' +
			'j=d.createElement(s),dl=l!="dataLayer"?"&l="+l:"";j.async=true;j.src=\n' +
			'"https://www.googletagmanager.com/gtm.js?id="+i+dl;f.parentNode.insertBefore(j,f);\n' +
			'})(window,document,"script","dataLayer","GTM-XXXXXXX");</script>',
		gtm_body:
			'<!-- Google Tag Manager (noscript) -->\n' +
			'<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-XXXXXXX" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>',
		meta_verify:
			'<meta name="google-site-verification" content="YOUR_VERIFICATION_TOKEN" />'
	};

	document.addEventListener('DOMContentLoaded', function () {
		var buttons = document.querySelectorAll('.wpfh-ci-tpl-btn');
		buttons.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetId = btn.getAttribute('data-target');
				var tplKey = btn.getAttribute('data-template');
				var textarea = document.getElementById(targetId);
				if (!textarea || !templates[tplKey]) {
					return;
				}
				var current = textarea.value.trim();
				textarea.value = current ? current + '\n\n' + templates[tplKey] : templates[tplKey];
				textarea.focus();
			});
		});

		var pageRule = document.getElementById('wpfh_ci_snip_page_rule');
		var pageTargetWrap = document.getElementById('wpfh-ci-page-target-wrap');
		if (pageRule && pageTargetWrap) {
			var syncPageTarget = function () {
				var val = pageRule.value;
				pageTargetWrap.style.display = (val === 'specific_ids' || val === 'url_contains') ? 'block' : 'none';
			};
			pageRule.addEventListener('change', syncPageTarget);
			syncPageTarget();
		}

		var userRule = document.getElementById('wpfh_ci_snip_user');
		var rolesWrap = document.getElementById('wpfh-ci-roles-wrap');
		if (userRule && rolesWrap) {
			var syncRoles = function () {
				rolesWrap.style.display = (userRule.value === 'specific_roles') ? 'block' : 'none';
			};
			userRule.addEventListener('change', syncRoles);
			syncRoles();
		}
	});
})();
