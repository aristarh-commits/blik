/**
 * БЛИК+ — скрипты темы. Без библиотек, подключается с defer.
 * Класс .js на <html> ставит маленький скрипт в <head> (inc/assets.php),
 * чтобы раскладка «с JS» была видна сразу, без мигания.
 *
 * 1. Шапка: прячется при прокрутке вниз и возвращается при прокрутке вверх,
 *    линия прочитанного у верхнего края экрана.
 * 2. Меню: мега-меню с 1280 px (наведение, клик, клавиатура, Esc, затемнение),
 *    меню на весь экран по «бургеру» на любой ширине.
 * 3. Модальные окна: [data-modal-open="id"] открывает <dialog id="modal-id">.
 * 4. Формы заявок: проверка полей, отправка фоном, ответ сервера,
 *    Яндекс SmartCaptcha (если заданы ключи).
 * 5. Аккордеон (<details name>): работает без JS; скрипт только
 *    возвращает открытый пункт в поле зрения, когда закрылся пункт над ним.
 * 6. Плашка про cookie: выбор посетителя и событие blikplus:consent.
 * 7. Яндекс Метрика: только после согласия на cookie; цели — заявки,
 *    нажатия на телефон и почту.
 * 8. Схема «Полный цикл» на главной: наведение на вид работ подсвечивает
 *    его участок; пока схема на экране и мышь не над списком — обход по очереди.
 * 9. Появление блоков при прокрутке ([data-reveal]).
 * 10. Знак на первом экране: живой ландшафт, наклон и отсвет за курсором.
 * 11. «География»: регион в списке подсвечивает свою точку на схеме.
 * 12. Цифры: число набирается от нуля при появлении.
 * 13. Знак в подвале: сцену со светом (footer-mark.js) грузим, когда подвал близко.
 */
(() => {
	'use strict';

	const root = document.documentElement;
	root.classList.add('js');

	const desktop = window.matchMedia('(min-width: 1280px)');
	const header = document.querySelector('[data-header]');
	const burger = header?.querySelector('[data-nav-toggle]');

	/* ---------- 1. Шапка ---------- */
	// Шапка плавает над страницей: при прокрутке вниз уходит вверх, при прокрутке
	// вверх возвращается. Пока открыто меню или в шапке фокус с клавиатуры — не прячется.
	// Линия у верхнего края экрана — доля прочитанной страницы (scaleX 0…1).
	const progress = document.querySelector('[data-progress]');
	const menu = document.querySelector('[data-menu]');
	const isMenuOpen = () => Boolean(header?.classList.contains('is-nav-open'));
	const isMegaOpen = () => root.classList.contains('is-mega-open');

	if (header) {
		let ticking = false;
		let lastY = window.scrollY;
		const updateScrolled = () => {
			const y = window.scrollY;
			header.classList.toggle('is-scrolled', y > 8);
			const busy = isMenuOpen() || isMegaOpen() || Boolean(header.querySelector(':focus-visible'));
			if (y <= header.offsetHeight || busy) {
				header.classList.remove('is-hidden');
				lastY = y;
			} else if (Math.abs(y - lastY) > 6) {
				header.classList.toggle('is-hidden', y > lastY);
				lastY = y;
			}
			if (progress) {
				const room = root.scrollHeight - window.innerHeight;
				const share = room > 0 ? Math.min(1, Math.max(0, y / room)) : 0;
				progress.style.transform = `scaleX(${share.toFixed(4)})`;
			}
			ticking = false;
		};
		window.addEventListener(
			'scroll',
			() => {
				if (!ticking) {
					window.requestAnimationFrame(updateScrolled);
					ticking = true;
				}
			},
			{ passive: true }
		);
		// Клавиатурой зашли в спрятанную шапку — показываем её.
		header.addEventListener('focusin', () => header.classList.remove('is-hidden'));
		updateScrolled();
	}

	/* ---------- 2. Меню ---------- */
	// «Бургер» без JS — якорь к меню в конце страницы; здесь он становится кнопкой.
	if (burger) {
		burger.setAttribute('role', 'button');
		burger.setAttribute('aria-expanded', 'false');
	}

	// Меню на весь экран закрывает собой страницу: всё, что под ним, недоступно
	// (inert) — ни Tab, ни экранный диктор туда не попадут. Шапка остаётся
	// (логотип, «Запросить расчёт», крестик); окна и плашка cookie не трогаются.
	const setNavOpen = (open) => {
		if (!header || !burger || !menu || open === isMenuOpen()) {
			return;
		}
		if (open) {
			// Круг раскрывается из центра «бургера».
			const button = burger.getBoundingClientRect();
			const box = menu.getBoundingClientRect();
			menu.style.setProperty('--menu-x', `${Math.round(button.left + button.width / 2 - box.left)}px`);
			menu.style.setProperty('--menu-y', `${Math.round(button.top + button.height / 2 - box.top)}px`);
			menu.scrollTop = 0;
		}
		header.classList.toggle('is-nav-open', open);
		menu.classList.toggle('is-open', open);
		burger.setAttribute('aria-expanded', String(open));
		root.classList.toggle('is-scroll-locked', open);
		document
			.querySelectorAll('body > :not(.site-header, .site-menu, dialog, script, template, [data-cookie-banner])')
			.forEach((el) => {
				el.inert = open;
			});
	};

	if (header) {
		const items = [...header.querySelectorAll('.site-nav__item.has-mega')];
		const toggleOf = (item) => item.querySelector('.site-nav__toggle');
		let hoverTimer = 0;

		// Затемнение под мега-меню — класс на <html>.
		const syncMega = () => {
			root.classList.toggle(
				'is-mega-open',
				items.some((item) => item.classList.contains('is-open'))
			);
		};

		const setOpen = (item, open) => {
			item.classList.toggle('is-open', open);
			toggleOf(item).setAttribute('aria-expanded', String(open));
			syncMega();
		};

		const closeAll = (except = null) => {
			items.forEach((item) => {
				if (item !== except) {
					setOpen(item, false);
				}
			});
		};

		items.forEach((item) => {
			toggleOf(item).addEventListener('click', () => {
				const open = !item.classList.contains('is-open');
				closeAll(item);
				setOpen(item, open);
			});

			// Наведение — только мышью; небольшая задержка не даёт панели мигать,
			// когда курсор проходит над пунктом или через щель до панели.
			item.addEventListener('pointerenter', (event) => {
				if (!desktop.matches || event.pointerType !== 'mouse') {
					return;
				}
				window.clearTimeout(hoverTimer);
				hoverTimer = window.setTimeout(() => {
					closeAll(item);
					setOpen(item, true);
				}, 80);
			});

			item.addEventListener('pointerleave', (event) => {
				if (!desktop.matches || event.pointerType !== 'mouse') {
					return;
				}
				window.clearTimeout(hoverTimer);
				hoverTimer = window.setTimeout(() => setOpen(item, false), 220);
			});

			// Фокус ушёл из пункта и его панели клавиатурой — закрываем.
			item.addEventListener('focusout', (event) => {
				if (event.relatedTarget && !item.contains(event.relatedTarget)) {
					setOpen(item, false);
				}
			});
		});

		burger?.addEventListener('click', (event) => {
			event.preventDefault();
			closeAll();
			setNavOpen(!isMenuOpen());
		});

		// Пробел у кнопки нажимает её (у ссылки сам по себе — нет).
		burger?.addEventListener('keydown', (event) => {
			if (event.key === ' ') {
				event.preventDefault();
				burger.click();
			}
		});

		// Tab в открытом меню ходит по кругу: шапка → пункты меню → шапка.
		document.addEventListener('keydown', (event) => {
			if (event.key !== 'Tab' || !isMenuOpen()) {
				return;
			}
			const focusables = [...header.querySelectorAll('a[href], button'), ...menu.querySelectorAll('a[href], button')].filter(
				(el) => el.getClientRects().length > 0 && window.getComputedStyle(el).visibility !== 'hidden'
			);
			const first = focusables[0];
			const last = focusables.at(-1);
			const active = document.activeElement;
			if (event.shiftKey && (active === first || !focusables.includes(active))) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && (active === last || !focusables.includes(active))) {
				event.preventDefault();
				first.focus();
			}
		});

		// Клик по ссылке в меню (в т. ч. якорной) закрывает меню.
		menu?.addEventListener('click', (event) => {
			if (event.target.closest('a[href]') && !event.target.closest('[data-modal-open]')) {
				setNavOpen(false);
			}
		});

		document.addEventListener('keydown', (event) => {
			if (event.key !== 'Escape') {
				return;
			}
			const open = items.find((item) => item.classList.contains('is-open'));
			if (open) {
				setOpen(open, false);
				toggleOf(open).focus();
			} else if (isMenuOpen()) {
				setNavOpen(false);
				burger?.focus();
			}
		});

		// Клик мимо шапки (в т. ч. по затемнению) закрывает мега-меню.
		document.addEventListener('click', (event) => {
			if (!header.contains(event.target)) {
				closeAll();
			}
		});

		// С 1280 px на узкую раскладку плашки меню нет — закрываем мега-меню.
		desktop.addEventListener('change', () => closeAll());
	}

	/* ---------- 3. Модальные окна ---------- */
	document.addEventListener('click', (event) => {
		const opener = event.target.closest('[data-modal-open]');
		if (opener) {
			const dialog = document.getElementById(`modal-${opener.dataset.modalOpen}`);
			if (dialog && typeof dialog.showModal === 'function') {
				event.preventDefault();
				event.stopPropagation();
				setNavOpen(false);
				dialog.showModal();
			}
			return;
		}

		if (event.target.closest('[data-modal-close]')) {
			event.target.closest('dialog')?.close();
			return;
		}

		// Клик по затемнённому фону закрывает окно. Сам <dialog> получает клик,
		// только если он пришёлся за пределы его содержимого.
		if (event.target instanceof HTMLDialogElement && event.target.classList.contains('modal')) {
			const rect = event.target.getBoundingClientRect();
			const inside =
				event.clientX >= rect.left &&
				event.clientX <= rect.right &&
				event.clientY >= rect.top &&
				event.clientY <= rect.bottom;
			if (!inside) {
				event.target.close();
			}
		}
	});

	/* ---------- 4. Формы заявок ---------- */
	// Отправка фоном (fetch): ответ сервера — под кнопкой, ошибки — под полями.
	// Без JavaScript форма уходит обычной отправкой, и поля проверяет браузер.
	const captchaScript = 'https://smartcaptcha.cloud.yandex.ru/captcha.js?render=onload&onload=blikplusCaptchaReady';
	const captchaWidgets = new WeakMap();
	let captchaLoading = null;

	// Текст ошибки — <p id="{id поля}-error"> под полем. Он связан с полем (aria-describedby),
	// только пока ошибка видна: иначе экранный диктор читал бы его как подсказку.
	const errorOf = (control) => (control.id ? document.getElementById(`${control.id}-error`) : null);

	const describedBy = (control, id, on) => {
		const ids = (control.getAttribute('aria-describedby') || '').split(' ').filter((part) => part && part !== id);
		if (on) {
			ids.push(id);
		}
		if (ids.length) {
			control.setAttribute('aria-describedby', ids.join(' '));
		} else {
			control.removeAttribute('aria-describedby');
		}
	};

	// Сообщение под полем: свой текст (от сервера или про файл) или подсказка из вёрстки.
	const showFieldError = (control, message) => {
		const field = control.closest('.field');
		const error = errorOf(control);
		if (error) {
			error.dataset.text ??= error.textContent;
			error.textContent = message || error.dataset.text;
			describedBy(control, error.id, true);
		}
		field?.classList.add('is-invalid');
		control.setAttribute('aria-invalid', 'true');
	};

	const clearFieldError = (control) => {
		control.closest('.field')?.classList.remove('is-invalid');
		control.removeAttribute('aria-invalid');
		const error = errorOf(control);
		if (error) {
			describedBy(control, error.id, false);
		}
	};

	// Файл: расширение из списка и размер не больше лимита — до отправки, а не после.
	const checkFile = (control) => {
		const file = control.files?.[0];
		let message = '';
		if (file) {
			const allowed = control.accept.split(',').map((ext) => ext.trim().toLowerCase());
			const ext = `.${file.name.split('.').pop().toLowerCase()}`;
			if (!allowed.includes(ext)) {
				message = errorOf(control)?.dataset.text || 'Такой файл не подходит';
			} else if (file.size > Number(control.dataset.maxSize || Infinity)) {
				message = `Файл слишком большой: можно до ${control.dataset.maxLabel}`;
			}
		}
		control.setCustomValidity(message);
		return message;
	};

	const validateField = (control) => {
		if (!control.closest('.field') || control.closest('.form__trap')) {
			return true;
		}
		const message = control.type === 'file' ? checkFile(control) : '';
		if (control.checkValidity()) {
			clearFieldError(control);
			return true;
		}
		showFieldError(control, message);
		return false;
	};

	const showStatus = (status, message, kind) => {
		status.hidden = !message;
		status.textContent = message;
		status.classList.toggle('notice--error', kind === 'error');
		status.classList.toggle('notice--progress', kind === 'progress');
	};

	// Яндекс SmartCaptcha (если в настройках есть ключи): скрипт грузим, только
	// когда человек начал заполнять форму, а не на каждой странице.
	const loadCaptcha = () => {
		if (window.smartCaptcha) {
			return Promise.resolve(window.smartCaptcha);
		}
		captchaLoading ??= new Promise((resolve, reject) => {
			window.blikplusCaptchaReady = () => resolve(window.smartCaptcha);
			const script = document.createElement('script');
			script.src = captchaScript;
			script.defer = true;
			script.addEventListener('error', () => {
				captchaLoading = null;
				script.remove();
				reject(new Error('captcha'));
			});
			document.head.append(script);
		});
		return captchaLoading;
	};

	// Задание капчи появляется поверх страницы, а модальный <dialog> делает всё
	// вокруг себя недоступным. На время задания окно становится обычным.
	const liftDialog = (form, lift) => {
		const dialog = form.closest('dialog');
		if (!dialog) {
			return;
		}
		if (lift && dialog.matches(':modal')) {
			dialog.dataset.lifted = '';
			dialog.close();
			dialog.show();
		} else if (!lift && 'lifted' in dialog.dataset) {
			delete dialog.dataset.lifted;
			dialog.close();
			dialog.showModal();
		}
	};

	const prepareCaptcha = (form) => {
		if (!form.dataset.captcha || captchaWidgets.has(form)) {
			return;
		}
		captchaWidgets.set(form, null);
		loadCaptcha()
			.then((api) => {
				const state = { id: null, pending: null };
				const settle = (token, error) => {
					if (state.pending) {
						if (error) {
							state.pending.reject(error);
						} else {
							state.pending.resolve(token);
						}
						state.pending = null;
					}
				};
				state.id = api.render(form.querySelector('[data-captcha-box]'), {
					sitekey: form.dataset.captcha,
					invisible: true,
					hideShield: true, // Уведомление об обработке данных — в тексте под формой.
					hl: 'ru',
					callback: (token) => settle(token),
				});
				api.subscribe(state.id, 'challenge-visible', () => liftDialog(form, true));
				api.subscribe(state.id, 'challenge-hidden', () => {
					liftDialog(form, false);
					// Окно задания закрыли, не решив его.
					window.setTimeout(() => settle('', new Error('captcha')), 300);
				});
				api.subscribe(state.id, 'javascript-error', () => settle('', new Error('captcha')));
				captchaWidgets.set(form, state);
			})
			.catch(() => captchaWidgets.delete(form));
	};

	const captchaToken = async (form) => {
		prepareCaptcha(form);
		const api = await loadCaptcha();
		const state = captchaWidgets.get(form);
		if (!state) {
			throw new Error('captcha');
		}
		return new Promise((resolve, reject) => {
			state.pending = { resolve, reject };
			api.execute(state.id);
		});
	};

	document.querySelectorAll('[data-request-form]').forEach((form) => {
		const controls = [...form.querySelectorAll('input, select, textarea')].filter(
			(control) => control.type !== 'hidden' && !control.closest('.form__trap')
		);
		const status = form.querySelector('[data-form-status]');
		const button = form.querySelector('[type="submit"]');
		const label = button?.querySelector('[data-submit-label]');
		const phone = form.dataset.phone ? ` или позвоните: ${form.dataset.phone}` : '';

		// Тексты ошибок из вёрстки — запоминаем: сервер может временно подставить свои.
		form.querySelectorAll('.field__error').forEach((error) => {
			error.dataset.text = error.textContent;
		});

		// Проверяем сами: так ошибки видны под полями, а не во всплывашках браузера.
		form.noValidate = true;

		controls.forEach((control) => {
			// Ошибку показываем, когда человек ушёл из поля, а не на каждой букве.
			control.addEventListener('blur', () => validateField(control));
			control.addEventListener('input', () => {
				if (control.closest('.field')?.classList.contains('is-invalid')) {
					validateField(control);
				}
			});
			control.addEventListener('change', () => validateField(control));
		});

		form.addEventListener('focusin', () => prepareCaptcha(form), { once: true });

		// Начали новую заявку — старое «Спасибо» больше не нужно.
		form.addEventListener('input', () => {
			if (status && !status.hidden && !status.classList.contains('notice--error') && !form.dataset.busy) {
				showStatus(status, '', '');
			}
		});

		const setBusy = (busy) => {
			if (busy) {
				form.dataset.busy = '';
				label.dataset.text ??= label.textContent;
				label.textContent = 'Отправляем…';
			} else {
				delete form.dataset.busy;
				label.textContent = label.dataset.text;
			}
			button.disabled = busy;
			form.setAttribute('aria-busy', String(busy));
		};

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			if ('busy' in form.dataset) {
				return;
			}

			const invalid = controls.filter((control) => !validateField(control));
			if (invalid.length) {
				showStatus(status, '', '');
				invalid[0].focus();
				return;
			}

			setBusy(true);
			showStatus(status, 'Отправляем заявку…', 'progress');

			try {
				const data = new FormData(form);
				if (form.dataset.captcha) {
					data.set('smart-token', await captchaToken(form));
				}

				const response = await fetch(form.action, {
					method: 'POST',
					body: data,
					headers: { Accept: 'application/json' },
					credentials: 'same-origin',
				});
				const result = await response.json().catch(() => null);
				if (!result) {
					throw new Error(response.status === 413 ? 'too-large' : 'network');
				}

				if (result.ok) {
					// Цель в Метрике (раздел 7): request-estimate или request-consult.
					form.dispatchEvent(
						new CustomEvent('blikplus:request-sent', { bubbles: true, detail: { form: data.get('form') } })
					);
					form.reset();
					controls.forEach(clearFieldError);
					showStatus(status, result.message, 'success');
				} else {
					const fields = Object.entries(result.errors || {})
						.map(([name, message]) => {
							const control = form.querySelector(`[name="${name}"]`);
							if (control) {
								showFieldError(control, message);
							}
							return control;
						})
						.filter(Boolean);
					showStatus(status, result.message, 'error');
					fields[0]?.focus();
				}
			} catch (error) {
				const messages = {
					captcha: `Не удалось пройти проверку от спама. Попробуйте ещё раз${phone}.`,
					'too-large': 'Файл слишком большой. Уменьшите его или пришлите после звонка инженера.',
					network: `Не удалось отправить заявку: проверьте интернет и попробуйте ещё раз${phone}.`,
				};
				showStatus(status, messages[error.message] || messages.network, 'error');
			} finally {
				setBusy(false);
				const state = captchaWidgets.get(form);
				if (state && window.smartCaptcha) {
					window.smartCaptcha.reset(state.id); // Токен одноразовый.
				}
				status.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
			}
		});
	});

	/* ---------- 5. Аккордеон ---------- */
	// В группе <details name> открытие одного пункта закрывает другой. Если закрылся
	// пункт выше, страница «съезжает» и заголовок нового уходит за верх экрана.
	document.addEventListener(
		'toggle',
		(event) => {
			const item = event.target;
			if (!(item instanceof HTMLDetailsElement) || !item.open || !item.name) {
				return;
			}
			const summary = item.querySelector('summary');
			const top = summary?.getBoundingClientRect().top ?? 0;
			if (summary && top < parseFloat(getComputedStyle(root).scrollPaddingTop || '0')) {
				summary.scrollIntoView({ block: 'start' });
			}
		},
		true
	);

	/* ---------- 6. Cookie ---------- */
	// Выбор «Принять» / «Отказаться» хранится в браузере 12 месяцев. Аналитика
	// (раздел 7) включается только с согласия: проверяет window.blikplusConsent.analytics()
	// при загрузке и слушает событие blikplus:consent на document.
	const consentKey = 'blikplus-cookie-consent';
	const consentTtl = 365 * 24 * 60 * 60 * 1000;
	const banner = document.querySelector('[data-cookie-banner]');

	const readConsent = () => {
		try {
			const saved = JSON.parse(window.localStorage.getItem(consentKey) || 'null');
			if (saved && typeof saved.analytics === 'boolean' && Date.now() - saved.time < consentTtl) {
				return saved;
			}
		} catch {
			// Хранилище недоступно (приватный режим) — спросим снова.
		}
		return null;
	};

	const announceConsent = (consent) => {
		document.dispatchEvent(new CustomEvent('blikplus:consent', { detail: { analytics: consent.analytics } }));
	};

	window.blikplusConsent = { analytics: () => readConsent()?.analytics === true };

	if (banner) {
		const saved = readConsent();
		if (saved) {
			announceConsent(saved);
		} else {
			banner.hidden = false;
		}

		banner.addEventListener('click', (event) => {
			const choice = event.target.closest('[data-cookie-choice]');
			if (!choice) {
				return;
			}
			const consent = { analytics: choice.dataset.cookieChoice === 'accept', time: Date.now() };
			try {
				window.localStorage.setItem(consentKey, JSON.stringify(consent));
			} catch {
				// Не сохранилось — выбор действует до конца визита.
			}
			if (!consent.analytics) {
				// Отказались после согласия — стираем cookie Метрики.
				const domain = window.location.hostname.replace(/^www\./, '');
				document.cookie
					.split(';')
					.map((pair) => pair.split('=')[0].trim())
					.filter((name) => name.startsWith('_ym'))
					.forEach((name) => {
						document.cookie = `${name}=; Max-Age=0; path=/`;
						document.cookie = `${name}=; Max-Age=0; path=/; domain=.${domain}`;
					});
			}
			banner.hidden = true;
			announceConsent(consent);
		});

		document.addEventListener('click', (event) => {
			if (event.target.closest('[data-cookie-settings]')) {
				banner.hidden = false;
				banner.querySelector('[data-cookie-choice]')?.focus();
			}
		});
	}

	/* ---------- 7. Яндекс Метрика ---------- */
	// Номер счётчика и признак «боевой сайт» — из inc/analytics.php. Счётчик
	// загружается только после «Принять» в плашке про cookie. Локально и для
	// вошедших в админку — только сообщения в консоли.
	// Цели (JavaScript-события в Метрике): request-estimate, request-consult,
	// phone-click, email-click.
	const metrika = window.blikplusMetrika;
	let metrikaStarted = false;

	const startMetrika = () => {
		if (metrikaStarted) {
			return;
		}
		metrikaStarted = true;
		if (!metrika.live) {
			console.info(`Метрика ${metrika.id}: на боевом сайте здесь загрузится счётчик.`);
			return;
		}
		// Стандартный код Метрики: очередь команд до загрузки tag.js.
		window.ym =
			window.ym ||
			function () {
				(window.ym.a = window.ym.a || []).push(arguments);
			};
		window.ym.l = Date.now();
		const script = document.createElement('script');
		script.async = true;
		script.src = 'https://mc.yandex.ru/metrika/tag.js';
		document.head.append(script);
		window.ym(metrika.id, 'init', {
			clickmap: true,
			trackLinks: true,
			accurateTrackBounce: true,
			webvisor: false,
		});
	};

	const reachGoal = (goal) => {
		if (!metrikaStarted) {
			return;
		}
		if (metrika.live) {
			window.ym(metrika.id, 'reachGoal', goal);
		} else {
			console.info(`Метрика: цель ${goal}`);
		}
	};

	if (metrika?.id) {
		if (window.blikplusConsent.analytics()) {
			startMetrika();
		}

		document.addEventListener('blikplus:consent', (event) => {
			if (event.detail.analytics) {
				startMetrika();
			} else if (metrikaStarted) {
				// Отказались после согласия: выгрузить счётчик можно только перезагрузкой.
				if (metrika.live) {
					window.location.reload();
				} else {
					metrikaStarted = false;
					console.info('Метрика: выключена.');
				}
			}
		});

		document.addEventListener('blikplus:request-sent', (event) => {
			reachGoal(`request-${event.detail.form}`);
		});

		document.addEventListener('click', (event) => {
			const link = event.target.closest('a[href^="tel:"], a[href^="mailto:"]');
			if (link) {
				reachGoal(link.protocol === 'tel:' ? 'phone-click' : 'email-click');
			}
		});
	}

	/* ---------- 8. Схема «Полный цикл» ---------- */
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	document.querySelectorAll('[data-cycle]').forEach((cycle) => {
		const rows = [...cycle.querySelectorAll('[data-zone]')].filter((row) => row.matches('li'));
		if (!rows.length) {
			return;
		}
		let index = -1;
		let timer = 0;
		let held = false;

		const activate = (row) => {
			rows.forEach((item) => item.classList.toggle('is-active', item === row));
			if (row) {
				cycle.dataset.active = row.dataset.zone;
			} else {
				delete cycle.dataset.active;
			}
		};

		const stop = () => {
			window.clearInterval(timer);
			timer = 0;
		};

		// Обход по очереди — только если движение не отключено в системе.
		const start = () => {
			if (timer || held || reduceMotion.matches) {
				return;
			}
			timer = window.setInterval(() => {
				index = (index + 1) % rows.length;
				activate(rows[index]);
			}, 2600);
		};

		rows.forEach((row, i) => {
			const hold = () => {
				held = true;
				stop();
				index = i;
				activate(row);
			};
			row.addEventListener('pointerenter', hold);
			row.addEventListener('focusin', hold);
		});

		const release = () => {
			held = false;
			activate(null);
			start();
		};
		cycle.querySelector('ol')?.addEventListener('pointerleave', release);
		cycle.addEventListener('focusout', (event) => {
			if (!cycle.contains(event.relatedTarget)) {
				release();
			}
		});

		if ('IntersectionObserver' in window) {
			new IntersectionObserver(
				([entry]) => (entry.isIntersecting ? start() : stop()),
				{ threshold: 0.35 }
			).observe(cycle);
		}
	});

	/* ---------- 9. Появление при прокрутке ---------- */
	// Блок с [data-reveal] получает .is-revealed, когда входит в экран.
	// Без JS, без IntersectionObserver и при отключённом движении всё видно сразу
	// (правила в main.css срабатывают только при html.reveal-on).
	// У data-reveal="stagger" и "line" следим за каждым пунктом отдельно: что
	// вошло в экран одновременно, появляется по очереди (--reveal-index).
	const revealItems = [...document.querySelectorAll('[data-reveal]')].flatMap((item) =>
		item.dataset.reveal ? [...item.children] : [item]
	);
	if (revealItems.length && 'IntersectionObserver' in window && !reduceMotion.matches) {
		const reveal = new IntersectionObserver(
			(entries) => {
				let order = 0;
				entries.forEach((entry) => {
					if (entry.isIntersecting) {
						entry.target.style.setProperty('--reveal-index', String(Math.min(order, 8)));
						order += 1;
						entry.target.classList.add('is-revealed');
						reveal.unobserve(entry.target);
					}
				});
			},
			{ rootMargin: '0px 0px -8% 0px' }
		);
		// Что уже на экране при загрузке — показываем сразу, без анимации.
		const fold = window.innerHeight;
		revealItems.forEach((item) => {
			if (item.getBoundingClientRect().top < fold) {
				item.classList.add('is-revealed');
			} else {
				reveal.observe(item);
			}
		});
		root.classList.add('reveal-on');
	}

	/* ---------- 10. Знак на первом экране ---------- */
	// Живой «Энергетический ландшафт» <blik-landscape> идёт сразу, без сборки.
	// Скрипт подключаем, как только разобрана страница, но только если движение
	// разрешено, трафик не экономят, устройство не слабое и WebGL 2 работает;
	// иначе остаётся тот же кадр картинкой. Знак наклоняется за курсором,
	// по силуэту скользит отсвет (--rx/--ry, --sx/--sy).
	const heroLogo = document.querySelector('[data-hero-logo]');
	const heroMark = heroLogo?.querySelector('[data-landscape]');
	if (heroLogo && heroMark) {
		const live = heroMark.querySelector('blik-landscape');
		const connection = navigator.connection;
		const lean =
			connection?.saveData ||
			/(^|-)2g$/.test(connection?.effectiveType || '') ||
			(navigator.deviceMemory || 8) < 4;
		// Без WebGL 2 компонент всё равно покажет неподвижный кадр — тогда
		// и 2,4 МБ скрипта качать незачем. Пробный контекст сразу освобождаем.
		const canDraw = () => {
			try {
				const probe = document.createElement('canvas').getContext('webgl2');
				probe?.getExtension('WEBGL_lose_context')?.loseContext();
				return Boolean(probe);
			} catch {
				return false;
			}
		};
		if (live && !reduceMotion.matches && !lean && 'WebGL2RenderingContext' in window && canDraw()) {
			// Картинка уходит, только когда компонент уже рисует сам (statechange
			// без static-image): первый кадр WebGL встаёт в тот же миг и совпадает
			// с картинкой. Если WebGL отвалился, снова показываем картинку.
			live.addEventListener('statechange', () => {
				heroMark.classList.toggle('is-live', !live.hasAttribute('static-image'));
			});
			const script = document.createElement('script');
			script.src = heroMark.dataset.landscape;
			script.async = true;
			document.head.append(script);
		}

		const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
		if (finePointer.matches && !reduceMotion.matches) {
			const area = heroLogo.closest('.hero') || heroLogo;
			let frame = 0;
			let pointer = null;

			const follow = () => {
				frame = 0;
				const box = heroLogo.getBoundingClientRect();
				const space = area.getBoundingClientRect();
				const clamp = (value) => Math.max(-1, Math.min(1, value));
				// −1…1: насколько курсор левее/правее и выше/ниже знака,
				// в долях первого экрана — наклон плавный, без рывков у самого знака.
				const x = clamp((pointer.clientX - box.left - box.width / 2) / (space.width / 2));
				const y = clamp((pointer.clientY - box.top - box.height / 2) / (space.height / 2));
				heroLogo.style.setProperty('--ry', `${(x * 16).toFixed(2)}deg`);
				heroLogo.style.setProperty('--rx', `${(-y * 10).toFixed(2)}deg`);

				// Отсвет — в долях кадра знака, чтобы он лёг ровно под курсор.
				const mark = heroMark.getBoundingClientRect();
				heroMark.style.setProperty('--sx', `${(((pointer.clientX - mark.left) / mark.width) * 100).toFixed(1)}%`);
				heroMark.style.setProperty('--sy', `${(((pointer.clientY - mark.top) / mark.height) * 100).toFixed(1)}%`);
			};

			area.addEventListener('pointermove', (event) => {
				if (event.pointerType !== 'mouse') {
					return;
				}
				pointer = event;
				heroLogo.classList.add('is-tilting');
				heroMark.classList.add('is-lit');
				if (!frame) {
					frame = requestAnimationFrame(follow);
				}
			});

			area.addEventListener('pointerleave', () => {
				cancelAnimationFrame(frame);
				frame = 0;
				heroLogo.classList.remove('is-tilting');
				heroMark.classList.remove('is-lit');
				heroLogo.style.removeProperty('--rx');
				heroLogo.style.removeProperty('--ry');
			});
		}
	}

	/* ---------- 11. География ---------- */
	// Наведение или фокус на регионе в списке — его точка на схеме крупнее,
	// остальные приглушены. Схема — иллюстрация, без неё список работает так же.
	document.querySelectorAll('.geo__body').forEach((body) => {
		const map = body.querySelector('.geo-map');
		if (!map) {
			return;
		}
		const show = (key) => {
			map.classList.toggle('is-focused', Boolean(key));
			map.querySelectorAll('.geo-map__point').forEach((point) => {
				point.classList.toggle('is-active', point.dataset.geo === key);
			});
		};
		body.querySelectorAll('.geo__link[data-geo]').forEach((link) => {
			link.addEventListener('pointerenter', () => show(link.dataset.geo));
			link.addEventListener('pointerleave', () => show(''));
			link.addEventListener('focus', () => show(link.dataset.geo));
			link.addEventListener('blur', () => show(''));
		});
	});

	/* ---------- 12. Цифры: счёт при появлении ---------- */
	// Число [data-count] набирается от нуля, когда цифры входят в экран
	// (stats.php отмечает только подходящие: от 10, не годы). Ширина числа
	// закреплена заранее, чтобы подпись рядом не дёргалась. Что видно сразу
	// при загрузке, не считаем — как и с появлением блоков.
	const counters = [...document.querySelectorAll('[data-count]')];
	if (counters.length && 'IntersectionObserver' in window && !reduceMotion.matches) {
		const count = (element) => {
			const target = Number(element.textContent.trim());
			if (!Number.isInteger(target)) {
				return;
			}
			element.style.display = 'inline-block';
			element.style.minWidth = `${element.getBoundingClientRect().width}px`;
			const start = performance.now();
			const step = (now) => {
				const progress = Math.min(1, (now - start) / 1400);
				element.textContent = String(Math.round(target * (1 - (1 - progress) ** 4)));
				if (progress < 1) {
					requestAnimationFrame(step);
				}
			};
			element.textContent = '0';
			requestAnimationFrame(step);
		};
		const watch = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (entry.isIntersecting) {
						watch.unobserve(entry.target);
						count(entry.target);
					}
				});
			},
			{ threshold: 0.6 }
		);
		counters.forEach((element) => {
			if (element.getBoundingClientRect().top > window.innerHeight) {
				watch.observe(element);
			}
		});
	}

	/* ---------- 13. Знак в подвале ---------- */
	// Скрипт сцены подключаем заранее, за полтора экрана до знака. Пока он
	// грузится, SVG скрыт — иначе он мелькнёт перед включением; если сцена
	// не запустилась (нет WebGL 2, сбой загрузки), SVG возвращается.
	const footerMark = document.querySelector('[data-footer-mark]');
	if (footerMark && 'IntersectionObserver' in window && 'WebGL2RenderingContext' in window) {
		const near = new IntersectionObserver(
			(entries) => {
				// Записей может прийти несколько сразу: «далеко», а следом «близко».
				if (!entries.some((entry) => entry.isIntersecting)) {
					return;
				}
				near.disconnect();
				footerMark.classList.add('is-loading');
				const script = document.createElement('script');
				script.src = footerMark.dataset.footerMark;
				['load', 'error'].forEach((type) => {
					script.addEventListener(type, () => footerMark.classList.remove('is-loading'));
				});
				document.head.append(script);
			},
			{ rootMargin: '150% 0px' }
		);
		near.observe(footerMark);
	}
})();
