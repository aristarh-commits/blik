/**
 * БЛИК+ — молнии и ток. Всё движение «под напряжением» на сайте. Без библиотек.
 *
 * 1. Разряд: как строится и рисуется молния.
 * 2. Слой: холст, который живёт, только пока на нём что-то горит.
 * 3. Гроза (Storm): облака с зарницами и удары молний — первый экран,
 *    шапки страниц, блок «Получите консультацию».
 * 4. Живой ландшафт (<blik-landscape>): загрузка и связь с грозой.
 * 5. Первый экран: удар включает знак, метки подлетают к объектам.
 * 6. Шапки страниц и блок консультации.
 * 7. Наведение: ток обегает кнопки и карточки; нажатие — разряд.
 * 8. Перескоки: виды работ → схема, регионы → карта, этапы, цифры, провода,
 *    линия с током у нижнего края экрана.
 *
 * Файл ничего не делает при «уменьшить движение»: страница остаётся такой же,
 * только неподвижной. Вспышки ограничены: не чаще одной в 0,9 с и не больше
 * двух пиков за раз (WCAG 2.3.1), вне экрана ничего не рисуется.
 */
(() => {
	'use strict';

	if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
		return;
	}

	const random = (from, to) => from + Math.random() * (to - from);
	const clamp = (value, from = 0, to = 1) => Math.max(from, Math.min(to, value));
	const mouse = window.matchMedia('(hover: hover) and (pointer: fine)');
	const wide = window.matchMedia('(min-width: 1024px)');

	/** Следит, виден ли элемент; отдаёт последнее состояние. */
	const watch = (element, change, options) => {
		const observer = new IntersectionObserver((entries) => change(entries.at(-1).isIntersecting, observer), options);
		observer.observe(element);
		return observer;
	};

	/* ---------- 1. Разряд ---------- */
	// Цвета: свечение, жила, сердцевина. На светлом фоне белая сердцевина не видна,
	// там разряд тёмно-зелёный.
	const TONES = {
		green: { glow: '124 203 79', vein: '176 255 120', core: '248 255 240', blend: 'lighter' },
		blue: { glow: '40 140 255', vein: '120 205 255', core: '240 250 255', blend: 'lighter' },
		light: { glow: '124 203 79', vein: '84 160 48', core: '43 104 16', blend: 'source-over' },
	};
	const toneOf = (element) =>
		element.closest('.theme-dark, .section--dark, .site-footer, [data-header], .placeholder') ? TONES.green : TONES.light;

	/** Ломаная между точками: каждый отрезок делится пополам со случайным сдвигом. */
	const crack = (from, to, sway = 0.13, detail = 9) => {
		let points = [from, to];
		let length = Math.hypot(to[0] - from[0], to[1] - from[1]);
		let offset = length * sway;
		while (length > detail && points.length < 260) {
			const next = [points[0]];
			for (let i = 1; i < points.length; i += 1) {
				const [ax, ay] = points[i - 1];
				const [bx, by] = points[i];
				const size = Math.hypot(bx - ax, by - ay) || 1;
				const push = random(-1, 1) * offset;
				next.push([(ax + bx) / 2 - ((by - ay) / size) * push, (ay + by) / 2 + ((bx - ax) / size) * push], [bx, by]);
			}
			points = next;
			length /= 2;
			offset *= 0.56;
		}
		return points;
	};

	/** Молния: ствол и ветви. since — с какой доли ствола ветвь отходит. */
	const lightning = (from, to, { sway = 0.13, forks = 5, detail = 9 } = {}) => {
		const trunk = crack(from, to, sway, detail);
		const paths = [{ points: trunk, width: 1, since: 0 }];
		const reach = Math.hypot(to[0] - from[0], to[1] - from[1]);
		const course = Math.atan2(to[1] - from[1], to[0] - from[0]);
		for (let i = 0; i < forks; i += 1) {
			const at = random(0.12, 0.82);
			const root = trunk[Math.floor(at * (trunk.length - 1))];
			const angle = course + random(0.25, 0.85) * (Math.random() < 0.5 ? -1 : 1);
			const size = reach * random(0.1, 0.3) * (1.1 - at * 0.5);
			const tip = [root[0] + Math.cos(angle) * size, root[1] + Math.sin(angle) * size];
			const branch = crack(root, tip, 0.16, detail);
			paths.push({ points: branch, width: random(0.35, 0.6), since: at });
			if (Math.random() < 0.5) {
				const knot = branch[Math.floor(branch.length * random(0.3, 0.7))];
				const turn = angle + random(0.3, 0.8) * (Math.random() < 0.5 ? -1 : 1);
				paths.push({
					points: crack(knot, [knot[0] + Math.cos(turn) * size * 0.45, knot[1] + Math.sin(turn) * size * 0.45], 0.16, detail),
					width: 0.28,
					since: Math.min(0.95, at + 0.1),
				});
			}
		}
		return paths;
	};

	/** Свет от линии набран четырьмя проходами: shadowBlur на телефонах слишком медленный. */
	const stroke = (ctx, points, tone, width, alpha, part = 1) => {
		const count = Math.max(2, Math.ceil(points.length * part));
		if (alpha <= 0.01 || points.length < 2) {
			return;
		}
		ctx.beginPath();
		ctx.moveTo(points[0][0], points[0][1]);
		for (let i = 1; i < Math.min(count, points.length); i += 1) {
			ctx.lineTo(points[i][0], points[i][1]);
		}
		[[10, tone.glow, 0.07], [4.6, tone.glow, 0.2], [2, tone.vein, 0.6], [0.9, tone.core, 1]].forEach(([scale, color, power]) => {
			ctx.lineWidth = Math.max(0.5, width * scale);
			ctx.strokeStyle = `rgb(${color} / ${(power * alpha).toFixed(3)})`;
			ctx.stroke();
		});
	};

	const flare = (ctx, x, y, radius, tone, alpha) => {
		const light = ctx.createRadialGradient(x, y, 0, x, y, radius);
		light.addColorStop(0, `rgb(${tone.core} / ${alpha})`);
		light.addColorStop(0.18, `rgb(${tone.vein} / ${alpha * 0.55})`);
		light.addColorStop(0.5, `rgb(${tone.glow} / ${alpha * 0.16})`);
		light.addColorStop(1, `rgb(${tone.glow} / 0)`);
		ctx.fillStyle = light;
		ctx.fillRect(x - radius, y - radius, radius * 2, radius * 2);
	};

	/* ---------- 2. Слой ---------- */
	class Layer {
		constructor(className, parent) {
			this.canvas = document.createElement('canvas');
			this.canvas.className = className;
			this.canvas.setAttribute('aria-hidden', 'true');
			this.canvas.hidden = true;
			this.ctx = this.canvas.getContext('2d');
			this.items = [];
			parent.append(this.canvas);
		}

		/** draw(ctx, возраст мс) → false, когда догорело. */
		add(draw, { tone = TONES.green, still = false } = {}) {
			if (this.items.length > 40) {
				return;
			}
			this.items.push({ draw, tone, still, from: 0, scroll: window.scrollY });
			if (!this.frame) {
				this.canvas.hidden = false;
				this.fit();
				this.frame = requestAnimationFrame(this.tick);
			}
		}

		fit() {
			const density = Math.min(window.devicePixelRatio || 1, 2);
			this.width = this.canvas.clientWidth;
			this.height = this.canvas.clientHeight;
			const w = Math.round(this.width * density);
			const h = Math.round(this.height * density);
			if (this.canvas.width !== w || this.canvas.height !== h) {
				this.canvas.width = w;
				this.canvas.height = h;
			}
			this.density = density;
		}

		tick = (now) => {
			const { ctx } = this;
			this.fit();
			ctx.setTransform(1, 0, 0, 1, 0, 0);
			ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
			ctx.lineJoin = 'round';
			ctx.lineCap = 'round';
			this.items = this.items.filter((item) => {
				item.from ||= now;
				// Общий слой закреплён на экране, а страница под ним едет.
				const shift = this.fixed && !item.still ? item.scroll - window.scrollY : 0;
				ctx.setTransform(this.density, 0, 0, this.density, 0, shift * this.density);
				ctx.globalCompositeOperation = item.tone.blend;
				return item.draw(ctx, now - item.from) !== false;
			});
			if (this.items.length) {
				this.frame = requestAnimationFrame(this.tick);
			} else {
				this.frame = 0;
				this.canvas.hidden = true;
			}
		};
	}

	const overlay = new Layer('sparks', document.body);
	overlay.fixed = true;

	/* ---------- 3. Гроза ---------- */
	const skyVertex = `#version 300 es
void main() {
	vec2 p = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
	gl_Position = vec4(p * 2.0 - 1.0, 0.0, 1.0);
}`;
	const skyFragment = `#version 300 es
precision highp float;
uniform vec2 size;
uniform float time;
uniform float mass;    // сколько облаков
uniform vec4 bolt;     // вспышка: x, y, сила, размах
uniform vec3 hue;
out vec4 color;
float hash(vec2 p) {
	p = fract(p * vec2(123.34, 456.21));
	p += dot(p, p + 45.32);
	return fract(p.x * p.y);
}
float noise(vec2 p) {
	vec2 i = floor(p), f = fract(p);
	f = f * f * (3.0 - 2.0 * f);
	return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
}
float clouds(vec2 p) {
	float sum = 0.0, amp = 0.5;
	for (int i = 0; i < 5; i += 1) {
		sum += amp * noise(p);
		p = mat2(1.62, 1.18, -1.18, 1.62) * p + 7.3;
		amp *= 0.5;
	}
	return sum;
}
void main() {
	vec2 uv = vec2(gl_FragCoord.x, size.y - gl_FragCoord.y) / size.y;
	float side = size.x / size.y;
	vec2 p = uv * vec2(1.5, 2.3);
	float drift = time * 0.022;
	vec2 warp = vec2(clouds(p * 1.1 + drift), clouds(p * 1.1 + 4.7 - drift * 0.6));
	float body = clouds(p + warp * 1.35 + vec2(drift * 1.4, 0.0));
	float puff = smoothstep(0.34, 0.78, body);
	float edge = smoothstep(0.30, 0.50, body) * smoothstep(0.74, 0.50, body);
	float high = smoothstep(1.0, 0.12, uv.y);
	vec3 light = vec3(0.105, 0.128, 0.122) * (puff * 0.9 + edge * 0.4) * high * mass;
	// Зарница: свет изнутри облака, ярче на его кромках.
	vec2 to = (uv - vec2(bolt.x * side, bolt.y)) / bolt.w;
	float near = exp(-dot(to, to));
	light += hue * bolt.z * near * (0.10 + 0.55 * puff * puff + 0.42 * edge) * (0.35 + 0.65 * high);
	light += (hash(gl_FragCoord.xy + time) - 0.5) / 255.0;
	light = max(light, 0.0);
	color = vec4(light, max(light.r, max(light.g, light.b)));
}`;

	let lastFlash = -1e4;

	class Storm {
		/**
		 * host — блок; aim() → цель { x, y, hue, hit } в его координатах или null
		 * (тогда бьёт вдали); every — пауза между ударами, с; mass — густота облаков;
		 * soft — бледнее на телефоне, где молния идёт под текстом.
		 */
		constructor(host, { aim = () => null, every = [6, 11], mass = 1, first = 1.2, far = [0.45, 0.98], soft = false, onflash } = {}) {
			Object.assign(this, { host, aim, every, mass, far, soft, onflash });
			this.flash = null;
			this.paused = false;
			this.wait = first;
			this.makeSky();
			this.layer = new Layer('storm__bolts', host);
			watch(host, (seen) => {
				this.seen = seen;
				this.wake();
			}, { rootMargin: '60px' });
			document.addEventListener('visibilitychange', () => this.wake());
		}

		makeSky() {
			const canvas = document.createElement('canvas');
			canvas.className = 'storm__sky';
			canvas.setAttribute('aria-hidden', 'true');
			const gl = canvas.getContext('webgl2', { alpha: true, antialias: false, depth: false, powerPreference: 'low-power' });
			if (!gl) {
				return;
			}
			const program = gl.createProgram();
			[[gl.VERTEX_SHADER, skyVertex], [gl.FRAGMENT_SHADER, skyFragment]].forEach(([type, source]) => {
				const shader = gl.createShader(type);
				gl.shaderSource(shader, source);
				gl.compileShader(shader);
				gl.attachShader(program, shader);
			});
			gl.linkProgram(program);
			if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
				return;
			}
			gl.useProgram(program);
			const at = Object.fromEntries(['size', 'time', 'mass', 'bolt', 'hue'].map((name) => [name, gl.getUniformLocation(program, name)]));
			canvas.addEventListener('webglcontextlost', () => {
				this.sky = null;
				canvas.remove();
			});
			this.host.prepend(canvas);
			this.sky = { canvas, gl, at };
			this.clock = random(0, 200);
		}

		paintSky() {
			if (!this.sky) {
				return;
			}
			const { canvas, gl, at } = this.sky;
			// Облака мягкие: хватает маленького холста, его растягивает браузер.
			const w = Math.min(440, Math.round(this.host.clientWidth / 3));
			const h = Math.max(1, Math.round((w * this.host.clientHeight) / Math.max(1, this.host.clientWidth)));
			if (canvas.width !== w || canvas.height !== h) {
				canvas.width = w;
				canvas.height = h;
				gl.viewport(0, 0, w, h);
			}
			const { x = 0, y = 0, power = 0, hue = [0.5, 0.8, 0.55], size = 0.6 } = this.flash || {};
			gl.uniform2f(at.size, w, h);
			gl.uniform1f(at.time, this.clock);
			gl.uniform1f(at.mass, this.mass);
			gl.uniform4f(at.bolt, x, y, power, size);
			gl.uniform3fv(at.hue, hue);
			gl.drawArrays(gl.TRIANGLES, 0, 3);
		}

		wake() {
			if (!this.frame && this.seen && !this.paused && !document.hidden) {
				this.last = 0;
				this.frame = requestAnimationFrame(this.tick);
			}
		}

		pause(value) {
			this.paused = value;
			this.wake();
		}

		tick = (now) => {
			this.frame = 0;
			if (!this.seen || this.paused || document.hidden) {
				return;
			}
			const passed = this.last ? now - this.last : 50;
			if (this.flash || passed >= 48) {
				const dt = Math.min(passed, 100) / 1000;
				this.last = now;
				this.clock += dt;
				if (this.flash) {
					const age = (now - this.flash.from) / 1000;
					const { force } = this.flash;
					this.flash.power = force * (age < 0.09 ? 1 - age * 7 : Math.max(0.37, 0.92 - Math.abs(age - 0.15) * 9) * Math.exp(-Math.max(0, age - 0.15) * 4.2));
					this.onflash?.(this.flash.power);
					if (age > 1.3) {
						this.flash = null;
						this.onflash?.(0);
					}
				}
				this.wait -= dt;
				if (this.wait <= 0) {
					this.wait = random(...this.every);
					this.strike(this.aim());
				}
				this.paintSky();
			}
			this.frame = requestAnimationFrame(this.tick);
		};

		light(x, y, force, hue) {
			const now = performance.now();
			if (now - lastFlash < 900) {
				return false;
			}
			lastFlash = now;
			this.flash = { x: x / this.host.clientWidth, y: y / this.host.clientHeight, force, hue, size: 0.62, power: 0, from: now };
			return true;
		}

		/** Удар: ступенчатый лидер сверху, вспышка в цели, второй разряд, затухание. */
		strike(target) {
			const { clientWidth: w, clientHeight: h } = this.host;
			const distant = !target;
			const goal = target || { x: random(this.far[0], this.far[1]) * w, y: random(0.4, 0.75) * h };
			const tone = goal.hue === 'blue' ? TONES.blue : TONES.green;
			const hue = goal.hue === 'blue' ? [0.5, 0.7, 0.92] : [0.6, 0.84, 0.62];
			const top = [clamp(goal.x + random(-0.2, 0.2) * Math.min(w, 1100), 8, w - 8), -12];
			const end = [goal.x, goal.y];
			let paths = lightning(top, end, { forks: distant ? 6 : 7, sway: 0.11 });
			const width = distant ? 0.75 : Math.min(2.1, 1.3 + h / 1400);
			const leader = distant ? 70 : 120;
			let hit = false;
			let again = false;
			this.layer.add((ctx, age) => {
				if (age < leader) {
					const grown = age / leader;
					paths.forEach((path) => stroke(ctx, path.points, tone, width * 0.4 * path.width, 0.5, clamp((grown - path.since) / (1 - path.since || 1))));
					return true;
				}
				if (!hit) {
					hit = true;
					this.light(goal.x * 0.75 + top[0] * 0.25, distant ? 0.12 * h : 0.2 * h, distant ? 0.42 : 0.68, hue);
					goal.hit?.(tone);
				}
				const time = age - leader;
				if (time > 130 && !again) {
					// Второй разряд идёт тем же каналом, но чуть иначе ветвится.
					again = true;
					paths = [paths[0], ...lightning(top, end, { forks: 4, sway: 0.11 }).slice(1)];
				}
				const bright = time < 110 ? 1 - time / 260 : Math.exp(-(time - 110) / 150);
				// На телефоне молния проходит под текстом — там она бледнее.
				const dim = distant ? 0.55 : this.soft && !wide.matches ? 0.5 : 1;
				paths.forEach((path) => stroke(ctx, path.points, tone, width * path.width, bright * dim));
				if (!distant) {
					flare(ctx, goal.x, goal.y, 90 + 60 * bright, tone, bright * 0.95);
				}
				return time < 620;
			}, { tone });
		}
	}

	/* ---------- 4. Живой ландшафт ---------- */
	// Крупные планы: x, y, приближение — в единицах знака. По числам wind и solar
	// вырезаны и неподвижные кадры assets/landscape/view-*.webp.
	const VIEWS = {
		all: [320, 305, 1],
		wind: [316, 118, 4.2],
		solar: [284, 362, 4.6],
		lines: [424, 391, 4.1],
		yard: [304, 494, 4.9],
		design: [404.5, 92.5, 8.6],
		transformers: [431, 283, 6.3],
		testing: [393.5, 428.5, 7.4],
	};
	// Чёткие картинки для крупных планов (near-*.webp): какой участок знака на них снят.
	const NEAR = {
		wind: [231, 40, 380, 200],
		solar: [199, 318, 348, 425],
		lines: [339, 300, 490, 462],
		yard: [224, 430, 362, 558],
		design: [352, 44, 452, 144],
		transformers: [379, 246, 483, 320],
	};
	// Испытательный пост стоит у опоры и снят вместе с ней.
	const pictureOf = (view) => (view === 'testing' ? 'lines' : view);
	const connection = navigator.connection;
	const lean =
		connection?.saveData ||
		/(^|-)2g$/.test(connection?.effectiveType || '') ||
		(navigator.deviceMemory || 8) < 4;
	const canDraw = () => {
		try {
			const probe = document.createElement('canvas').getContext('webgl2');
			probe?.getExtension('WEBGL_lose_context')?.loseContext();
			return Boolean(probe);
		} catch {
			return false;
		}
	};

	/** Ставит в host элемент <blik-landscape>; возвращает его или null. */
	const loadLandscape = (host, slot) => {
		if (!host || lean || !canDraw()) {
			return null;
		}
		const scene = document.createElement('blik-landscape');
		scene.setAttribute('aria-hidden', 'true');
		scene.setAttribute('camera', VIEWS[host.dataset.view || 'all'].join());
		scene.setAttribute('world', host.dataset.world);
		scene.setAttribute('world-small', host.dataset.worldSmall);
		host.append(scene);
		const place = () => {
			if (slot) {
				scene.slotBox = slot;
			}
			scene.details = Object.fromEntries(
				Object.entries(JSON.parse(host.dataset.near || '{}')).map(([view, [src, small]]) => [view, { src, small, box: NEAR[view] }])
			);
		};
		scene.addEventListener('live', () => {
			host.classList.add('is-live');
			slot?.classList.add('is-live');
			scene.prepare(pictureOf(host.dataset.view));
		});
		scene.addEventListener('fail', () => {
			host.classList.remove('is-live');
			slot?.classList.remove('is-live');
		});
		if (!customElements.get('blik-landscape') && !document.querySelector('script[data-landscape-script]')) {
			const script = document.createElement('script');
			script.src = host.dataset.landscape;
			script.async = true;
			script.dataset.landscapeScript = '';
			document.head.append(script);
		}
		customElements.whenDefined('blik-landscape').then(place);
		return scene;
	};

	const HUES = { green: [0.62, 1, 0.42], blue: [0.45, 0.78, 1] };

	/* ---------- 5. Первый экран ---------- */
	const hero = document.querySelector('[data-hero]');
	if (hero) {
		const host = hero.querySelector('[data-landscape]');
		const slot = hero.querySelector('[data-landscape-slot]');
		const pins = hero.querySelector('[data-hero-pins]');
		const scene = loadLandscape(host, slot);
		const live = () => host.classList.contains('is-live');
		let lit = false;

		// Куда бьёт молния: ветряки и опоры. Координаты — в единицах знака.
		const TARGETS = [
			[305.5, 101, 'green'], [362, 70, 'green'], [240, 177, 'green'], [324, 81, 'green'],
			[443.6, 339, 'blue'], [448.6, 270, 'blue'], [368.4, 414, 'blue'], [292, 483, 'blue'],
		];
		const onScreen = (x, y) => {
			if (live()) {
				return scene.toElement(x, y);
			}
			const area = hero.getBoundingClientRect();
			const box = slot.getBoundingClientRect();
			return [box.left - area.left + ((x - 37) / 566) * box.width, box.top - area.top + ((y - 22) / 566) * box.width];
		};
		const strikeMark = (x, y, hue) => {
			if (!lit) {
				lit = true;
				hero.classList.add('is-lit');
			}
			if (live()) {
				scene.strike(x, y, 1, HUES[hue]);
			} else {
				slot.classList.remove('is-struck');
				void slot.offsetWidth;
				slot.classList.add('is-struck');
			}
		};
		const aimAt = ([x, y, hue]) => {
			const [px, py] = onScreen(x, y);
			return { x: px, y: py, hue, hit: () => strikeMark(x, y, hue) };
		};
		let order = 0;
		const storm = new Storm(hero, {
			every: [5, 9],
			first: 0.9,
			far: [0.04, 0.5],
			onflash: (power) => hero.style.setProperty('--flash', power.toFixed(3)),
			aim: () => {
				order += 1;
				if (order === 1) {
					return aimAt(TARGETS[0]);
				}
				// Каждый третий удар — вдали; остальные по объектам, которые сейчас в кадре.
				if (order % 3 === 0 && wide.matches) {
					return null;
				}
				const { clientWidth: w, clientHeight: h } = hero;
				const seen = TARGETS.filter(([x, y]) => {
					const [px, py] = onScreen(x, y);
					return px > w * (wide.matches ? 0.42 : 0.05) && px < w * 0.97 && py > h * 0.06 && py < h * 0.9;
				});
				return seen.length ? aimAt(seen[Math.floor(Math.random() * seen.length)]) : null;
			},
		});

		if (scene) {
			scene.addEventListener('live', () => {
				hero.classList.add('is-live');
				if (!lit) {
					scene.energize(0, true);
				}
				// Метки и надпись едут вместе с камерой.
				scene.onframe = () => {
					const { slot: place } = scene.layout;
					const [x, y] = scene.toElement(320, 305);
					// На общем плане сдвига нет — и подписи стоят ровно по точкам экрана.
					const still = scene.camera[2] === 1 && Math.hypot(x - place.x, y - place.y) < 0.05;
					pins?.style.setProperty('transform', still ? 'none' : `translate(${(x - place.x).toFixed(1)}px, ${(y - place.y).toFixed(1)}px) scale(${scene.camera[2].toFixed(3)})`);
				};
			});
			scene.addEventListener('fail', () => {
				hero.classList.remove('is-live');
				look('all');
			});
		}

		const tour = hero.querySelector('[data-hero-tour]');
		const cards = [...hero.querySelectorAll('[data-hero-card]')];
		const stops = cards.map((card) => card.dataset.heroCard);
		const now = tour?.querySelector('[data-hero-now]');
		const near = () => stops.includes(hero.dataset.view);
		// way — куда листают: 1 вперёд, −1 назад, 0 — подлёт с общего плана.
		const look = (view, way = 0) => {
			hero.dataset.view = view;
			if (tour) {
				tour.hidden = !near();
				tour.style.setProperty('--way', way);
				cards.forEach((card) => card.classList.toggle('is-now', card.dataset.heroCard === view));
				if (near()) {
					const at = stops.indexOf(view);
					const number = tour.querySelector('[data-hero-number]');
					if (number) {
						number.textContent = at + 1;
					}
					// Дальше первого и последнего объекта стрелка не ведёт.
					tour.querySelectorAll('[data-hero-step]').forEach((button) => {
						button.setAttribute('aria-disabled', String(!stops[at + Number(button.dataset.heroStep)]));
					});
					now.textContent = `${cards[at].querySelector('.hero-card__title').textContent.trim()}, ${at + 1} из ${stops.length}`;
				}
			}
			if (live()) {
				scene.prepare(pictureOf(view));
				// Между соседними объектами — по прямой, время по расстоянию.
				scene.fly(VIEWS[view], way ? 0 : view === 'all' ? 1700 : 2300);
			}
		};
		const stopAt = (shift) => stops[stops.indexOf(hero.dataset.view) + shift];
		const prepareNext = (way) => {
			if (live() && near() && stopAt(way)) {
				scene.prepare(pictureOf(stopAt(way)));
			}
		};
		let ahead = 0;
		const step = (way) => {
			if (!near() || !stopAt(way)) {
				return;
			}
			look(stopAt(way), way);
			// Кто листает, скорее всего пойдёт дальше: следующая картинка грузится после подлёта.
			window.clearTimeout(ahead);
			ahead = window.setTimeout(() => prepareNext(way), 1700);
		};
		hero.querySelectorAll('[data-hero-step]').forEach((button) => {
			const way = Number(button.dataset.heroStep);
			['pointerenter', 'focus'].forEach((name) => button.addEventListener(name, () => prepareNext(way)));
			button.addEventListener('click', () => step(way));
		});
		hero.querySelectorAll('[data-hero-view]').forEach((pin) => {
			// Чёткая картинка начинает грузиться, как только посетитель нацелился на метку.
			['pointerenter', 'focus'].forEach((name) => pin.addEventListener(name, () => live() && scene.prepare(pictureOf(pin.dataset.heroView))));
			pin.addEventListener('click', () => {
				look(pin.dataset.heroView);
				(tour?.querySelector('[data-hero-step="1"][aria-disabled="false"]') || tour?.querySelector('[data-hero-step="-1"], [data-hero-back]'))?.focus({ preventScroll: true });
			});
		});
		const back = () => {
			const from = hero.dataset.view;
			look('all');
			hero.querySelector(`[data-hero-view="${from}"]`)?.focus({ preventScroll: true });
		};
		hero.querySelectorAll('[data-hero-back]').forEach((button) => button.addEventListener('click', back));
		// Клавиши работают, пока фокус на первом экране или нигде, а сам экран виден.
		document.addEventListener('keydown', (event) => {
			const idle = event.target === document.body || hero.contains(event.target);
			if (!near() || !storm.seen || !idle || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey || document.querySelector('dialog[open]')) {
				return;
			}
			if (event.key === 'Escape') {
				back();
			} else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
				event.preventDefault();
				step(event.key === 'ArrowRight' ? 1 : -1);
			}
		});
		// На телефоне вблизи объекты листают и пальцем.
		let touch = null;
		hero.addEventListener('pointerdown', (event) => {
			touch = event.pointerType === 'touch' && event.isPrimary && near() ? [event.clientX, event.clientY] : null;
		}, { passive: true });
		hero.addEventListener('pointercancel', () => {
			touch = null;
		});
		hero.addEventListener('pointerup', (event) => {
			const [dx, dy] = touch ? [event.clientX - touch[0], event.clientY - touch[1]] : [0, 0];
			touch = null;
			if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.6) {
				step(dx < 0 ? 1 : -1);
			}
		});

		const toggle = hero.querySelector('[data-hero-pause]');
		toggle?.addEventListener('click', () => {
			const paused = toggle.getAttribute('aria-pressed') !== 'true';
			toggle.setAttribute('aria-pressed', String(paused));
			storm.pause(paused);
			if (scene) {
				scene.paused = paused;
			}
		});

		// На общем плане знак под курсором лишь чуть светлее, вблизи курсор ведёт и камеру.
		// Нажатие по пустому месту — удар молнии туда.
		hero.addEventListener('pointermove', (event) => {
			if (event.pointerType !== 'mouse' || !live()) {
				return;
			}
			const area = hero.getBoundingClientRect();
			const x = event.clientX - area.left;
			const y = event.clientY - area.top;
			scene.pointer((x / area.width) * 2 - 1, (y / area.height) * 2 - 1, scene.toMark(x, y));
		}, { passive: true });
		hero.addEventListener('pointerleave', () => live() && scene.pointer(0, 0, null));
		let struck = 0;
		hero.addEventListener('click', (event) => {
			if (event.target.closest('a, button, .hero__text, .hero__aside, [data-hero-tour]') || event.timeStamp - struck < 1000) {
				return;
			}
			struck = event.timeStamp;
			const area = hero.getBoundingClientRect();
			const x = event.clientX - area.left;
			const y = event.clientY - area.top;
			const [ux, uy] = live() ? scene.toMark(x, y) : [0, 0];
			const hue = uy > 400 || (ux > 345 && uy > 230) ? 'blue' : 'green';
			storm.strike({ x, y, hue, hit: () => strikeMark(ux, uy, hue) });
		});
	}

	/* ---------- 6. Шапки страниц и блок консультации ---------- */
	// Удар приходится на рисунок в шапке или в опору ЛЭП и на миг его зажигает.
	const charge = (element, life = 1400) => {
		element.classList.add('is-charged');
		window.clearTimeout(element.chargeTimer);
		element.chargeTimer = window.setTimeout(() => element.classList.remove('is-charged'), life);
	};
	document.querySelectorAll('[data-storm]').forEach((host) => {
		const marks = [...host.querySelectorAll('[data-strike]')];
		const art = host.querySelector('.page-head__art');
		let turn = 0;
		host.storm = new Storm(host, {
			soft: true,
			mass: Number(host.dataset.storm) || 0.8,
			first: random(0.9, 1.6),
			every: [6, 11],
			// Фото в шапке «Фотохроники» видно при вспышках.
			onflash: host.querySelector('.page-head__photo') ? (power) => host.style.setProperty('--flash', power.toFixed(3)) : undefined,
			aim: () => {
				turn += 1;
				const area = host.getBoundingClientRect();
				// Чертёж под напряжением (holo.js) сам знает, где у него верх.
				const drawing = turn % 3 && host.querySelector('[data-holo]')?.holo?.aim();
				if (drawing) {
					return { x: drawing.x - area.left, y: drawing.y - area.top, hit: drawing.hit };
				}
				// На узком экране бьём в ближнюю опору у края, чтобы молния не шла через текст.
				const goal = marks.length ? marks[wide.matches ? Math.floor(Math.random() * marks.length) : marks.length - 1] : art;
				const box = goal?.getBoundingClientRect();
				if (!box?.width || turn % 4 === 0) {
					return null;
				}
				return {
					x: box.left - area.left + box.width / 2,
					y: box.top - area.top + (goal === art ? box.height * 0.06 : box.height / 2),
					hit: () => charge(goal === art ? art : goal.closest('svg')),
				};
			},
		});
	});
	// Проект без фото: на большом экране — живая сцена, на телефоне — неподвижный кадр.
	document.querySelectorAll('.project-media [data-landscape]').forEach((land) => {
		if (wide.matches) {
			loadLandscape(land);
		}
	});

	/* ---------- 7. Наведение и нажатие ---------- */
	// Контур элемента: прямоугольник, круг или срезанные углы (clip-path: polygon).
	const outline = (element) => {
		const box = element.getBoundingClientRect();
		const style = getComputedStyle(element);
		const size = (text, whole) => {
			const percent = /(-?[\d.]+)%/.exec(text);
			const pixels = /([-+]?)\s*([\d.]+)px/.exec(text);
			return (percent ? (Number(percent[1]) / 100) * whole : 0) + (pixels ? Number(pixels[2]) * (pixels[1] === '-' ? -1 : 1) : 0);
		};
		let points;
		if (style.clipPath.startsWith('polygon(')) {
			points = style.clipPath.slice(8, -1).split(/,\s*/).map((pair) => {
				const [x, y] = pair.match(/calc\([^)]*\)|\S+/g);
				return [size(x, box.width), size(y, box.height)];
			});
		} else if (style.borderTopLeftRadius === '50%' || parseFloat(style.borderTopLeftRadius) * 2 >= Math.min(box.width, box.height)) {
			points = Array.from({ length: 28 }, (_, i) => {
				const angle = (i / 28) * Math.PI * 2;
				return [box.width / 2 + (Math.cos(angle) * box.width) / 2, box.height / 2 + (Math.sin(angle) * box.height) / 2];
			});
		} else {
			points = [[0, 0], [box.width, 0], [box.width, box.height], [0, box.height]];
		}
		points = points.map(([x, y]) => [x + box.left, y + box.top]);
		const lengths = [0];
		points.forEach((point, i) => {
			const next = points[(i + 1) % points.length];
			lengths.push(lengths[i] + Math.hypot(next[0] - point[0], next[1] - point[1]));
		});
		const total = lengths[points.length];
		return {
			total,
			at(distance) {
				const run = ((distance % total) + total) % total;
				let i = 0;
				while (i < points.length - 1 && lengths[i + 1] < run) {
					i += 1;
				}
				const [ax, ay] = points[i];
				const [bx, by] = points[(i + 1) % points.length];
				const edge = lengths[i + 1] - lengths[i] || 1;
				const part = (run - lengths[i]) / edge;
				// Нормаль наружу: обход по часовой стрелке.
				return [ax + (bx - ax) * part, ay + (by - ay) * part, (by - ay) / edge, -(bx - ax) / edge];
			},
			near(x, y) {
				let best = [Infinity, 0];
				for (let i = 0; i < 48; i += 1) {
					const [px, py] = this.at((i / 48) * total);
					const gap = Math.hypot(px - x, py - y);
					if (gap < best[0]) {
						best = [gap, (i / 48) * total];
					}
				}
				return best[1];
			},
		};
	};

	/** Дрожащая дуга вдоль контура от from до to. */
	const along = (shape, from, to, swing) => {
		const steps = Math.max(3, Math.ceil(Math.abs(to - from) / 7));
		const points = [];
		for (let i = 0; i <= steps; i += 1) {
			const part = i / steps;
			const [x, y, nx, ny] = shape.at(from + (to - from) * part);
			const push = Math.sin(Math.PI * part) * random(-0.35, 1) * swing;
			points.push([x + nx * push, y + ny * push]);
		}
		return points;
	};

	const burst = (x, y, tone, { count = 7, radius = 44, still = false } = {}) => {
		const turn = random(0, Math.PI * 2);
		const rays = Array.from({ length: count }, (_, i) => {
			const angle = turn + (i / count) * Math.PI * 2 + random(-0.3, 0.3);
			const reach = radius * random(0.5, 1);
			return crack([x, y], [x + Math.cos(angle) * reach, y + Math.sin(angle) * reach], 0.2, 6);
		});
		overlay.add((ctx, age) => {
			const power = 1 - age / 280;
			rays.forEach((ray) => stroke(ctx, ray, tone, 0.9, power, clamp(age / 70, 0.2, 1)));
			if (tone !== TONES.light) {
				flare(ctx, x, y, radius * 0.8, tone, Math.max(0, power) * 0.7);
			}
			return age < 280;
		}, { tone, still });
	};

	// Ток расходится от места, где вошёл курсор, двумя дугами и смыкается напротив.
	const running = new WeakSet();
	const rim = (element, x, y) => {
		if (running.has(element) || element.closest('dialog')) {
			return;
		}
		running.add(element);
		const shape = outline(element);
		const tone = toneOf(element);
		const still = Boolean(element.closest('[data-header]'));
		const start = shape.near(x, y);
		const half = shape.total / 2;
		const life = clamp(half * 1.1, 260, 620);
		const trail = Math.min(half * 0.62, 260);
		const swing = shape.total < 160 ? 2.4 : 4.5;
		overlay.add((ctx, age) => {
			const part = age / life;
			const head = half * (1 - (1 - clamp(part)) ** 2);
			const tail = Math.max(0, Math.min(half, head - trail * (1 - clamp(part - 0.8) * 5)));
			const power = part < 1 ? 1 : 1 - (part - 1) * 5;
			[1, -1].forEach((way) => {
				stroke(ctx, along(shape, start + way * Math.min(tail, half - 6), start + way * head, swing), tone, 0.95, power);
			});
			if (part >= 1.2) {
				const [px, py] = shape.at(start + half);
				burst(px, py, tone, { count: 5, radius: shape.total < 160 ? 14 : 24, still });
				return false;
			}
			return true;
		}, { tone, still });
		// Пока курсор на элементе, по краю изредка потрескивает.
		const crackle = () => {
			if (!element.matches(':hover') || !element.isConnected) {
				running.delete(element);
				return;
			}
			const from = random(0, shape.total);
			const now = outline(element);
			const reach = Math.min(shape.total * 0.22, random(24, 70));
			overlay.add((ctx, age) => {
				stroke(ctx, along(now, from, from + reach, swing), tone, 0.75, 1 - age / 170);
				return age < 170;
			}, { tone, still });
			window.setTimeout(crackle, random(380, 1100));
		};
		window.setTimeout(crackle, life * 1.2 + random(300, 700));
	};

	const LIVE = '.btn, .card-service, .card-project, .card-news, .card-doc, .cycle__go, .accordion__icon, .service-nav__link, .partner-card';
	document.addEventListener('pointerover', (event) => {
		const element = event.pointerType === 'mouse' && event.target.closest?.(LIVE);
		if (element && !element.contains(event.relatedTarget)) {
			rim(element, event.clientX, event.clientY);
		}
	}, { passive: true });
	document.addEventListener('focusin', (event) => {
		const element = event.target.closest?.('.btn');
		if (element?.matches(':focus-visible')) {
			const box = element.getBoundingClientRect();
			rim(element, box.left, box.top + box.height / 2);
		}
	});
	document.addEventListener('pointerdown', (event) => {
		const element = event.target.closest?.(`${LIVE}, .accordion__summary, [data-hero-view], [data-hero-step][aria-disabled="false"]`);
		if (element && !event.target.closest('dialog')) {
			burst(event.clientX, event.clientY, toneOf(element), { still: Boolean(element.closest('[data-header]')) });
		}
	}, { passive: true });

	/* ---------- 8. Перескоки и провода ---------- */
	const visible = (box) => box.bottom > 0 && box.top < window.innerHeight && box.width > 0;
	const centre = (element) => {
		const box = element.getBoundingClientRect();
		return visible(box) ? [box.left + box.width / 2, box.top + box.height / 2] : null;
	};

	/** Разряд перескакивает из точки в точку. */
	const jump = (from, to, tone, { life = 420, width = 1.1, forks = 3, spark = 20 } = {}) => {
		if (!from || !to) {
			return;
		}
		let paths = lightning(from, to, { forks, sway: 0.1 });
		let turn = 0;
		overlay.add((ctx, age) => {
			// Канал дрожит: раз в 70 мс ломаная строится заново.
			if (Math.floor(age / 70) > turn) {
				turn = Math.floor(age / 70);
				paths = lightning(from, to, { forks: Math.max(0, forks - turn), sway: 0.08 });
			}
			const power = age < 90 ? 1 : 1 - (age - 90) / (life - 90);
			paths.forEach((path) => stroke(ctx, path.points, tone, width * path.width, power, clamp(age / 80, 0.1, 1)));
			return age < life;
		}, { tone });
		window.setTimeout(() => burst(to[0], to[1], tone, { count: 5, radius: spark }), 70);
	};

	// Виды работ: от строки в списке — к её участку на схеме.
	const ZONES = {
		design: [224, 104],
		'power-lines': [445, 36],
		substations: [445, 317],
		'electrical-installation': [365, 392],
		testing: [192, 357],
	};
	document.querySelectorAll('[data-cycle]').forEach((cycle) => {
		const scheme = cycle.querySelector('.scheme');
		if (!scheme) {
			return;
		}
		let seen = false;
		watch(cycle, (now) => {
			seen = now;
		});
		new MutationObserver(() => {
			const zone = cycle.dataset.active;
			const row = zone && cycle.querySelector(`li[data-zone="${zone}"] .cycle__go`);
			const matrix = scheme.getScreenCTM();
			if (!seen || !row || !ZONES[zone] || !matrix) {
				return;
			}
			const to = new DOMPoint(...ZONES[zone]).matrixTransform(matrix);
			if (to.y > 0 && to.y < window.innerHeight) {
				jump(centre(row), [to.x, to.y], TONES.green);
			}
		}).observe(cycle, { attributes: true, attributeFilter: ['data-active'] });
	});

	// География: от региона в списке — к его точке на карте.
	document.querySelectorAll('.geo__link[data-geo]').forEach((link) => {
		link.addEventListener('pointerenter', (event) => {
			const dot = link.closest('.geo__body')?.querySelector(`.geo-map__point[data-geo="${CSS.escape(link.dataset.geo)}"] .geo-map__dot`);
			const box = link.getBoundingClientRect();
			if (dot && event.pointerType === 'mouse') {
				jump([box.right, box.top + box.height / 2], centre(dot), toneOf(link));
			}
		});
	});

	/** Разряд бежит по прямой: провода, линии этапов и цифр. up — дуги только вверх. */
	const surge = (from, to, tone, { reach = 170, speed = 1.1, width = 1, swing = 6, up = false, layer = overlay } = {}) => {
		const length = Math.hypot(to[0] - from[0], to[1] - from[1]);
		const life = (length + reach) / speed;
		const place = (distance) => {
			const part = clamp(distance / length);
			return [from[0] + (to[0] - from[0]) * part, from[1] + (to[1] - from[1]) * part];
		};
		const [nx, ny] = up ? [0, -1] : [-(to[1] - from[1]) / length, (to[0] - from[0]) / length];
		layer.add((ctx, age) => {
			const head = Math.min(length, age * speed);
			const tail = Math.max(0, age * speed - reach);
			const steps = Math.max(2, Math.ceil((head - tail) / 8));
			const points = Array.from({ length: steps + 1 }, (_, i) => {
				const part = i / steps;
				const [x, y] = place(tail + (head - tail) * part);
				const push = Math.sin(Math.PI * part) * random(up ? 0 : -1, 1) * swing;
				return [x + nx * push, y + ny * push];
			});
			stroke(ctx, points, tone, width, 1);
			if (tone !== TONES.light) {
				flare(ctx, ...place(head), 22, tone, 0.8);
			}
			return age < life;
		}, { tone });
	};

	// Повторяет дело, пока элемент на экране: первый раз сразу, дальше с паузами.
	const whileSeen = (element, act, [from, to], options) => {
		let timer = 0;
		const loop = () => {
			if (!document.hidden) {
				act();
			}
			timer = window.setTimeout(loop, random(from, to) * 1000);
		};
		watch(element, (seen) => {
			window.clearTimeout(timer);
			timer = seen ? window.setTimeout(loop, 250) : 0;
		}, options);
	};

	document.querySelectorAll('.wire').forEach((wire) => {
		whileSeen(wire, () => {
			const box = wire.getBoundingClientRect();
			const span = random(0.25, 0.5) * box.width;
			const from = random(0, box.width - span);
			const line = [[box.left + from, box.top], [box.left + from + span, box.top]];
			surge(...(Math.random() < 0.5 ? line : line.reverse()), TONES.green, { reach: 200, speed: 1.4, width: 1.2, swing: 9 });
		}, [2.6, 5.5]);
	});

	// Линия у нижнего края экрана: разряды вспыхивают на ней, пока посетитель на сайте.
	// У неё свой маленький холст: общий, во весь экран, ради неё не перерисовываем.
	const siteWire = document.querySelector('[data-site-wire]');
	if (siteWire) {
		const layer = new Layer('site-wire__sparks', siteWire);
		whileSeen(siteWire, () => {
			if (siteWire.classList.contains('is-paused')) {
				return;
			}
			const { clientWidth: width, clientHeight: height } = siteWire;
			const span = Math.min(width, Math.max(180, random(0.25, 0.5) * width));
			const from = random(0, width - span);
			const line = [[from, height - 2], [from + span, height - 2]];
			const tone = siteWire.classList.contains('is-light') ? TONES.light : TONES.green;
			surge(...(Math.random() < 0.5 ? line : line.reverse()), tone, { reach: 200, speed: 1.4, width: 1.2, swing: width < 700 ? 11 : 16, up: true, layer });
		}, [2.6, 5.5]);
		// Кнопка паузы на первом экране или у чертежа останавливает и линию.
		document.addEventListener('click', (event) => {
			const button = event.target.closest('[data-hero-pause], [data-holo-pause]');
			if (button) {
				siteWire.classList.toggle('is-paused', button.getAttribute('aria-pressed') === 'true');
			}
		});
	}

	// Этапы, история, цифры: импульс проходит узел за узлом по каждому ряду.
	document.querySelectorAll('.steps, .timeline, .stats').forEach((chain) => {
		const run = () => {
			// История на узком экране — вертикальная линия слева.
			if (chain.matches('.timeline') && !wide.matches) {
				const box = chain.getBoundingClientRect();
				surge([box.left, box.top], [box.left, box.bottom], toneOf(chain), { reach: 130, speed: 0.9, swing: 5 });
				return;
			}
			const rows = new Map();
			[...chain.children].forEach((item) => {
				const box = item.getBoundingClientRect();
				const key = Math.round(box.top);
				rows.set(key, [...(rows.get(key) || []), { item, box }]);
			});
			let turn = 0;
			rows.forEach((row) => {
				const { box: first } = row[0];
				const { box: last } = row.at(-1);
				if (!visible(first)) {
					return;
				}
				window.setTimeout(() => {
					surge([first.left, first.top], [last.right, first.top], toneOf(chain), { reach: 130, speed: 1.15, swing: 5 });
					row.forEach(({ item, box }) => window.setTimeout(() => charge(item, 700), (box.left - first.left) / 1.15));
				}, turn * 260);
				turn += 1;
			});
		};
		whileSeen(chain, run, [6, 10], { threshold: 0.3 });
	});

	// Фотохроника: снимок проявляется из темноты, когда в него бьёт молния.
	// Вспышки идут по одной, не чаще двух с половиной в секунду.
	const film = [];
	let developing = 0;
	const develop = () => {
		const photo = film.shift();
		developing = photo ? window.setTimeout(develop, film.length > 6 ? 90 : 420) : 0;
		if (!photo) {
			return;
		}
		const box = photo.getBoundingClientRect();
		// Длинная очередь или снимок уже за экраном: проявляем без молнии.
		const quiet = film.length > 6 || !visible(box);
		photo.classList.add(quiet ? 'is-exposed' : 'is-struck');
		photo.classList.remove('is-dark');
		if (!quiet) {
			const to = [box.left + box.width * random(0.25, 0.75), box.top + box.height * random(0.35, 0.75)];
			jump([clamp(to[0] + random(-140, 140), 0, window.innerWidth), Math.max(0, box.top - 40)], to, TONES.green, { life: 520, width: 1.5, forks: 5, spark: 30 });
		}
	};
	document.querySelectorAll('.album .photo__link').forEach((photo) => {
		photo.classList.add('is-dark');
		watch(photo, (seen, observer) => {
			if (!seen) {
				return;
			}
			observer.disconnect();
			const show = () => {
				film.push(photo);
				developing ||= window.setTimeout(develop, 120);
			};
			const image = photo.querySelector('img');
			if (!image || image.complete) {
				show();
			} else {
				['load', 'error'].forEach((name) => image.addEventListener(name, show, { once: true }));
			}
		}, { threshold: 0.35 });
	});

	// Открыли отрасль — по её верхней границе проходит ток.
	document.querySelectorAll('.accordion__item').forEach((item) => {
		let ready = false;
		window.setTimeout(() => {
			ready = true;
		}, 600);
		item.addEventListener('toggle', () => {
			const box = item.getBoundingClientRect();
			if (ready && item.open && visible(box)) {
				surge([box.left, box.top], [box.right, box.top], toneOf(item), { reach: 320, speed: 2.1, swing: 6 });
			}
		});
	});

	// Для чертежей (holo.js) и страниц, где разряд рисует не этот файл.
	window.blikEnergy = { TONES, toneOf, lightning, stroke, flare, overlay, jump, surge, charge, burst, watch, whileSeen, visible, random, clamp, mouse, wide };
})();
