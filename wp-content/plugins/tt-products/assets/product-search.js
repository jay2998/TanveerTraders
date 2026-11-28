/**
 * TT Products — live product search.
 * Vanilla JS, debounced, fetch() against the WordPress REST API.
 * Limited to the "product" post type with an optional product_cat filter.
 */
(function () {
	'use strict';

	if (typeof TTSearch === 'undefined') {
		return;
	}

	var DEBOUNCE = TTSearch.debounce || 300;
	var MIN_CHARS = 1;

	function debounce(fn, wait) {
		var timer;
		return function () {
			var args = arguments;
			var ctx = this;
			clearTimeout(timer);
			timer = setTimeout(function () {
				fn.apply(ctx, args);
			}, wait);
		};
	}

	function init(root) {
		var form = root.querySelector('form');
		var input = form ? form.querySelector('input[type="search"], input[name="s"]') : null;
		var panel = root.querySelector('.tt-live__panel');
		var list = root.querySelector('.tt-live__list');
		var status = root.querySelector('.tt-live__status');
		var cat = root.querySelector('[data-tt-live-cat]');

		if (!form || !input || !panel || !list || !status) {
			return;
		}

		var requestSeq = 0;
		var lastQuery = '';

		// Some hosts (free hosting especially) block scripted REST requests
		// with a protection page. When that happens we fall back to the normal
		// search.php results page (the form already carries post_type=product).
		function resultsUrl(query) {
			var base = form.getAttribute('action') || '/';
			return base + '?s=' + encodeURIComponent(query) + '&post_type=product';
		}

		function nativeSubmit() {
			// form.submit() does not fire the submit event -> no loop.
			form.submit();
		}

		function showFallback(query) {
			list.innerHTML = '';
			status.textContent = TTSearch.error || '';

			var link = document.createElement('a');
			link.className = 'tt-live__fallback';
			link.href = resultsUrl(query);
			link.textContent = TTSearch.fallback || '';
			status.appendChild(document.createTextNode(' '));
			status.appendChild(link);
		}

		function showPanel() {
			panel.hidden = false;
		}

		function hidePanel() {
			panel.hidden = true;
		}

		function buildUrl(query, category) {
			var url = TTSearch.rest + 'product?per_page=' + parseInt(TTSearch.perPage, 10) +
				'&_fields=id,link,title,tt_stock_label';
			if (query) {
				url += '&search=' + encodeURIComponent(query);
			}
			if (category) {
				url += '&product_cat=' + encodeURIComponent(category);
			}
			return url;
		}

		function render(items) {
			list.innerHTML = '';

			if (!items.length) {
				status.textContent = TTSearch.none;
				return;
			}

			status.textContent = '';

			items.forEach(function (item) {
				var li = document.createElement('li');
				var a = document.createElement('a');
				var title = document.createElement('span');

				a.className = 'tt-live__item';
				a.href = item.link;

				title.className = 'tt-live__item-title';
				// title.rendered may contain entities (e.g. &amp;) — decode safely.
				title.textContent = (item.title && item.title.rendered)
					? item.title.rendered.replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/&#8217;/g, '\u2019')
					: '';

				a.appendChild(title);
				li.appendChild(a);
				list.appendChild(li);
			});

			var all = document.createElement('a');
			all.className = 'tt-live__all';
			all.href = TTSearch.shopUrl || '/products/';
			all.textContent = TTSearch.viewAll;
			list.appendChild(all);
		}

		function search(fromSubmit) {
			var query = input.value.trim();
			var category = cat ? cat.value : '';

			if (query.length < MIN_CHARS && !category) {
				hidePanel();
				return;
			}

			// No fetch at all (very old browser): go straight to search.php.
			if (typeof fetch !== 'function') {
				if (fromSubmit) {
					nativeSubmit();
				} else {
					showFallback(query);
				}
				return;
			}

			lastQuery = query;
			var seq = ++requestSeq;

			status.textContent = TTSearch.loading;
			showPanel();

			fetch(buildUrl(query, category), { credentials: 'same-origin' })
				.then(function (res) {
					if (!res.ok) {
						throw new Error('bad status');
					}
					return res.json();
				})
				.then(function (data) {
					if (seq !== requestSeq) {
						return; // A newer request has taken over.
					}
					render(Array.isArray(data) ? data : []);
				})
				.catch(function () {
					if (seq !== requestSeq) {
						return;
					}
					// REST blocked or broken: submit-triggered searches land on
					// the normal results page; typing shows an error + link.
					if (fromSubmit) {
						nativeSubmit();
						return;
					}
					showFallback(query);
				});
		}

		var run = debounce(function () {
			search(false);
		}, DEBOUNCE);

		input.addEventListener('input', run);

		input.addEventListener('focus', function () {
			if (input.value.trim().length >= MIN_CHARS) {
				showPanel();
			}
		});

		if (cat) {
			cat.addEventListener('change', function () {
				search(false);
			});
		}

		form.addEventListener('submit', function (event) {
			if (typeof fetch !== 'function') {
				return; // Let the browser submit to search.php normally.
			}
			// Keep the visitor on the page: show live results instead of a full reload.
			event.preventDefault();
			search(true);
		});

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				hidePanel();
			}
		});

		document.addEventListener('click', function (event) {
			if (!root.contains(event.target)) {
				hidePanel();
			}
		});
	}

	function boot() {
		var roots = document.querySelectorAll('.tt-live');
		for (var i = 0; i < roots.length; i++) {
			init(roots[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
