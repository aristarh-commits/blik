/**
 * Чертежи под напряжением: объёмные рисунки из светящихся линий в шапках страниц
 * и на схемах. Линии взяты из 3D-модели знака и лежат в assets/holo/*.js, разметку
 * собирает inc/holo.php. Молнии и ток — из energy.js.
 *
 * Без WebGL2 и при «уменьшить движение» остаётся неподвижный кадр.
 */
(() => {
	'use strict';

	const energy = window.blikEnergy;
	const freeze = (host) => {
		host.classList.add('is-still');
		const image = host.querySelector('img.holo__still');
		if (image && host.dataset.still) {
			image.src = host.dataset.still;
		}
	};
	if (!energy) {
		// «Уменьшить движение»: кадр уже выбрал <picture>.
		return;
	}
	const { TONES, lightning, stroke, flare, watch, random, clamp, mouse, wide } = energy;
	const mix = (a, b, t) => a + (b - a) * t;
	const ease = (t) => {
		const x = clamp(t);
		return x * x * (3 - 2 * x);
	};
	const FONT = '"Manrope", system-ui, sans-serif';

	/* ---------- 1. Модели ---------- */
	const bytes = (text) => Uint8Array.from(atob(text), (letter) => letter.charCodeAt(0));
	const FLOATS = 12; // точка a, точка b, порядок · вид · вес, сдвиг детали
	const ready = new Map();

	/**
	 * Рёбра модели одним массивом. Вид линии: 0 — конструкция, 1 — разметка,
	 * 2 — провод (по нему бежит ток), 3 — огонь, 4 — выноска к отодвинутой детали.
	 */
	const model = (name) => {
		if (ready.has(name)) {
			return ready.get(name);
		}
		const raw = window.blikModels?.[name];
		if (!raw) {
			return null;
		}
		const points = new Int16Array(bytes(raw.points).buffer);
		const edges = new Uint16Array(bytes(raw.edges).buffer);
		const [order, kind, part] = ['order', 'kind', 'part'].map((key) => raw[key] && bytes(raw[key]));
		const total = points.length / 3;
		const count = edges.length / 2;
		const unit = raw.unit / 32767;
		const rows = [];
		const at = (i) => [points[i] * unit, points[total + i] * unit, points[2 * total + i] * unit];
		const middles = (raw.parts || []).map(() => [0, 0, 0, 0]);
		for (let i = 0; i < count; i += 1) {
			const a = at(edges[i]);
			const b = at(edges[count + i]);
			const move = part ? raw.parts[part[i]] : [0, 0, 0];
			rows.push(...a, ...b, order[i] / 255, kind[i], 1, ...move);
			if (part) {
				const middle = middles[part[i]];
				middle.forEach((_, axis) => {
					middle[axis] += axis < 3 ? (a[axis] + b[axis]) / 2 : 1;
				});
			}
		}
		// Выноски: пунктир от места детали до неё самой. Рёбрам радиатора они не нужны.
		(raw.parts || []).forEach((move, i) => {
			const [x, y, z, n] = middles[i];
			if (n > 20 && Math.hypot(...move) > 0.05) {
				rows.push(x / n, y / n, z / n, x / n, y / n, z / n, 0.5, 4, 1, ...move);
			}
		});
		const built = { data: new Float32Array(rows), count: rows.length / FLOATS, marks: raw.marks || {} };
		ready.set(name, built);
		return built;
	};

	// Оси и отметки высоты для листа с размерами, в единицах модели. Без чисел: это
	// иллюстрация, выдумывать размеры нельзя. У модели plan разметка уже внутри.
	const SHEETS = {
		substation: { axes: [-0.386, -0.205, 0, 0.205, 0.386], levels: [0.261, 0.545] },
		pylon: { axes: [0], levels: [0.51, 0.682, 0.826], spans: [-0.254, 0, 0.254] },
		cabinet: { axes: [-0.314, -0.157, 0, 0.157, 0.314], levels: [0.357] },
		gap: { axes: [-0.356, -0.167, 0.023], levels: [0.326, 0.423] },
	};

	/** Модель с листа: к рёбрам добавлены размерные линии и оси в плоскости перед ней. */
	const sheetOf = (name, shape) => {
		const plan = SHEETS[name];
		if (!plan) {
			return shape;
		}
		const [[x0, y0, z0], [x1, y1, z1]] = shape.marks.fit;
		const s = Math.max(x1 - x0, y1 - y0) / 16;
		const z = z1 + s * 0.2;
		const rows = [];
		const line = (ax, ay, bx, by, order) => rows.push(ax, ay, z, bx, by, z, order, 1, 1, 0, 0, 0);
		const some = () => 0.55 + 0.3 * Math.random();
		// Размер: линия с засечками на концах.
		const size = (from, to, at, upright) => {
			const order = some();
			const put = (a, b) => (upright ? [at + b, a] : [a, at + b]);
			line(...put(from, 0), ...put(to, 0), order);
			[from, to].forEach((end) => line(...put(end - s * 0.35, -s * 0.35), ...put(end + s * 0.35, s * 0.35), order));
		};
		const chain = (stops, at, upright) => stops.slice(1).forEach((stop, i) => size(stops[i], stop, at, upright));
		size(x0, x1, y0 - s * 2.6);
		chain(plan.spans || plan.axes, y0 - s * 1.4);
		[x0, x1].forEach((x) => line(x, y0 - s * 0.2, x, y0 - s * 3.1, some()));
		size(y0, y1, x1 + s * 2.8, true);
		chain([y0, ...plan.levels], x1 + s * 1.6, true);
		[y0, ...plan.levels, y1].forEach((y, i, all) => line(x1 + s * 0.3, y, x1 + s * (i && i < all.length - 1 ? 2.1 : 3.3), y, some()));
		plan.axes.forEach((x) => {
			// Ось: штрих, точка и кружок сверху.
			const order = 0.2 + 0.3 * Math.random();
			const top = y1 + s * 2.2;
			for (let y = y0 - s * 3.4; y < top; y += s * 2.4) {
				line(x, y, x, Math.min(y + s * 1.5, top), order);
				if (y + s * 2.05 < top) {
					line(x, y + s * 1.85, x, y + s * 2.05, order);
				}
			}
			for (let i = 0; i < 20; i += 1) {
				const [a, b] = [(i / 10) * Math.PI, ((i + 1) / 10) * Math.PI];
				line(x + Math.cos(a) * s * 0.9, top + s * (0.9 + Math.sin(a) * 0.9), x + Math.cos(b) * s * 0.9, top + s * (0.9 + Math.sin(b) * 0.9), order);
			}
		});
		const data = new Float32Array(shape.data.length + rows.length);
		data.set(shape.data);
		data.set(rows, shape.data.length);
		const fit = [[x0 - s * 0.6, y0 - s * 3.4, z0], [x1 + s * 3.8, y1 + s * 4, z]];
		return { data, count: data.length / FLOATS, marks: { ...shape.marks, fit } };
	};

	/* ---------- 2. Линии на WebGL ---------- */
	const vertex = `#version 300 es
	precision highp float;
	layout(location=0) in vec3 a1; layout(location=1) in vec3 b1; layout(location=2) in vec3 i1; layout(location=3) in vec3 move;
	layout(location=4) in vec3 a2; layout(location=5) in vec3 b2; layout(location=6) in vec3 i2;
	uniform mat3 turn; uniform vec4 centre; uniform vec4 view; uniform vec2 size; uniform float density;
	uniform float morph, grown, ghost, burst, deep, time, flow, guide; uniform vec4 hit; uniform vec3 wave; uniform vec2 scan, fog; uniform vec4 lamp;
	out vec3 at; out vec4 paint; out vec3 tip;
	float hash(float n) { return fract(sin(n * 12.9898) * 43758.5453); }
	vec3 place(vec3 p) { p.z = mix(centre.w, p.z, deep); return turn * (p - centre.xyz); }
	void main() {
		float id = float(gl_InstanceID);
		float m = smoothstep(0., 1., clamp(morph * 1.7 - hash(id) * .7, 0., 1.));
		vec3 info = mix(i1, i2, m); float kind = m < .5 ? i1.y : i2.y;
		float late = fract(dot(move, vec3(3.1, 5.3, 7.7))) * .35;
		float e = smoothstep(0., 1., clamp(burst * 1.35 - late, 0., 1.));
		vec3 A = mix(a1 + (kind > 3.5 ? vec3(0) : move * e), a2, m), B = mix(b1 + move * e, b2, m);
		vec3 mid = (A + B) * .5;
		float far = distance(mid, hit.xyz) / hit.w;
		float key = mix(info.x, clamp(far / 1.5, 0., 1.), wave.z);
		float t = clamp((grown * 1.12 - key) / .12, 0., 1.);
		if (ghost <= 0.) { B = mix(A, B, t); }
		vec3 p = place(A), q = place(B);
		float wp = view.x - p.z, wq = view.x - q.z, near = .06 * view.x;
		if (wp < near && wq < near || info.z <= 0.) { gl_Position = vec4(2., 2., 2., 1.); return; }
		if (wp < near) { p = mix(q, p, (wq - near) / (wq - wp)); wp = near; }
		if (wq < near) { q = mix(p, q, (wp - near) / (wp - wq)); wq = near; }
		vec2 P = p.xy / wp * view.y + view.zw, Q = q.xy / wq * view.y + view.zw;
		vec2 along = Q - P; float len = max(length(along), .001); along /= len;
		vec2 side = vec2(-along.y, along.x);
		float ex = gl_VertexID % 2 == 0 ? -1. : 1., ey = gl_VertexID < 2 ? -1. : 1.;
		float reach = 7. * density;
		vec2 px = (ex < 0. ? P : Q) + along * ex * reach + side * ey * reach;
		gl_Position = vec4(px / size * 2. - 1., 0., 1.);
		at = vec3(ex < 0. ? -reach : len + reach, ey * reach, len);

		float depth = (wp + wq) * .5;
		float power = (kind > .5 && kind < 1.5 ? .34 * guide : kind > 1.5 && kind < 2.5 ? .55 : kind > 3.5 ? .3 * e : .62) * info.z;
		vec3 tone = kind > .5 && kind < 1.5 ? vec3(.45, .66, .5) : vec3(.42, .8, .27);
		power *= mix(1., fog.y, smoothstep(view.x - fog.x * .6, view.x + fog.x, depth));
		// Мелкий рисунок: линии теснее, поэтому каждая бледнее.
		power *= mix(.6, 1., smoothstep(500., 1900., view.y / density));
		float hot = 0.;
		if (kind > 1.5 && kind < 2.5) { hot += pow(fract(info.x * 4. - time * .42), 7.) * 1.7 * flow; }
		if (kind > 2.5 && kind < 3.5) { power = .9 * info.z; hot += pow(fract(-info.x * 2.5 + time * .5), 6.) * 1.6; }
		hot += exp(-pow((info.x - scan.x) * 11., 2.)) * scan.y;
		hot += exp(-pow((far - wave.x) * 5., 2.)) * wave.y + wave.y * .14;
		hot += exp(-dot(mid - lamp.xyz, mid - lamp.xyz) * 26.) * lamp.w;
		paint = vec4(tone * power, hot * (kind > .5 && kind < 1.5 ? .5 : 1.) * mix(1., .4, smoothstep(view.x, view.x + fog.x, depth)));
		tip = vec3(t, ghost, 0.);
	}`;
	const fragment = `#version 300 es
	precision highp float;
	uniform float density; in vec3 at; in vec4 paint; in vec3 tip; out vec4 color;
	void main() {
		float x = max(max(-at.x, at.x - at.z), 0.), d = length(vec2(x, at.y)) / density;
		float core = smoothstep(1.05, .35, d), glow = exp(-d * d * .16);
		float edge = tip.x * at.z, lit = tip.y > 0. ? mix(tip.y, 1., step(at.x, edge) * step(.001, tip.x)) : step(.001, tip.x);
		float spark = tip.x > 0. && tip.x < 1. ? .3 + 1.4 * exp(-abs(at.x - edge) / (9. * density)) : 0.;
		float hot = paint.w * lit + spark * lit;
		vec3 rgb = paint.rgb * lit * (core + glow * .2) + mix(vec3(.5, .95, .32), vec3(.95, 1., .9), core) * hot * (core * .75 + glow * .3);
		rgb = min(rgb, vec3(1.)); color = vec4(rgb, max(rgb.r, max(rgb.g, rgb.b)));
	}`;

	class Sheet {
		constructor(canvas) {
			const gl = canvas.getContext('webgl2', { alpha: true, antialias: false, depth: false, powerPreference: 'low-power' });
			if (!gl) {
				return;
			}
			const program = gl.createProgram();
			[[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]].forEach(([type, source]) => {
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
			gl.enable(gl.BLEND);
			gl.blendFuncSeparate(gl.ONE, gl.ONE_MINUS_SRC_COLOR, gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
			this.places = new Map();
			this.buffers = [gl.createBuffer(), gl.createBuffer()];
			Object.assign(this, { gl, program, canvas });
		}

		/** Одна модель или две, между которыми линии перетекают: у меньшей рёбра повторяются с нулевым весом. */
		load(first, second = first) {
			const { gl } = this;
			this.count = Math.max(first.count, second.count);
			[first, second].forEach((source, turn) => {
				let { data } = source;
				if (source.count < this.count) {
					data = new Float32Array(this.count * FLOATS);
					for (let i = 0; i < this.count; i += 1) {
						const from = (i % source.count) * FLOATS;
						data.set(source.data.subarray(from, from + FLOATS), i * FLOATS);
						if (i >= source.count) {
							data[i * FLOATS + 8] = 0;
						}
					}
				}
				gl.bindBuffer(gl.ARRAY_BUFFER, this.buffers[turn]);
				gl.bufferData(gl.ARRAY_BUFFER, data, gl.DYNAMIC_DRAW);
				(turn ? [4, 5, 6] : [0, 1, 2, 3]).forEach((slot, i) => {
					gl.enableVertexAttribArray(slot);
					gl.vertexAttribPointer(slot, 3, gl.FLOAT, false, FLOATS * 4, i * 12);
					gl.vertexAttribDivisor(slot, 1);
				});
			});
		}

		/** Линии одной модели двигаются сами: переписываем буфер, место в нём занято load(). */
		refresh(data, count) {
			const { gl } = this;
			this.count = count;
			gl.bindBuffer(gl.ARRAY_BUFFER, this.buffers[0]);
			gl.bufferSubData(gl.ARRAY_BUFFER, 0, data, 0, count * FLOATS);
		}

		set(name, ...values) {
			const { gl, places } = this;
			if (!places.has(name)) {
				places.set(name, gl.getUniformLocation(this.program, name));
			}
			gl[`uniform${values.length}f`](places.get(name), ...values);
		}

		draw(turn) {
			const { gl, canvas } = this;
			gl.viewport(0, 0, canvas.width, canvas.height);
			gl.clear(gl.COLOR_BUFFER_BIT);
			if (!this.place) {
				this.place = gl.getUniformLocation(this.program, 'turn');
			}
			gl.uniformMatrix3fv(this.place, false, turn);
			gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, this.count);
		}
	}

	/* ---------- 3. Чертёж ---------- */
	// Как стоит модель: поворот, наклон, расстояние до камеры, размах качания. У сцен
	// (ряд опор, путь, полоса) камера внутри, поэтому центр и масштаб заданы прямо.
	const STANDS = {
		pylon: { yaw: 0.6, pitch: 0.1, far: 3.4, swing: 0.4 },
		build: { yaw: 0.6, pitch: 0.24, far: 3.6, swing: 0.3 },
		transformer: { yaw: 0.62, pitch: 0.34, far: 3.2, swing: 0.35 },
		plan: { yaw: 0.62, pitch: 0.3, far: 3.2, swing: 0.3 },
		substation: { yaw: 0.66, pitch: 0.36, far: 3.2, swing: 0.3 },
		cabinet: { yaw: 0.5, pitch: 0.26, far: 3, swing: 0.3 },
		gap: { yaw: 0.36, pitch: 0.16, far: 3, swing: 0.22 },
		broken: { yaw: 0.3, pitch: 0.12, far: 5, swing: 0.12 },
		map: { yaw: 0.52, pitch: 0.62, far: 3, swing: 0.1 },
		papers: { yaw: -0.4, pitch: 0.1, far: 3.6, swing: 0.14 },
		line: { yaw: 0.6, pitch: 0.1, far: 4.4, swing: 0.04, centre: [0.05, 0.47, -1.7], row: true, fog: [8, 0.3] },
		railway: { yaw: 0.16, pitch: 0.12, far: 4, swing: 0.05, centre: [0, 0.42, -1.4], zoom: 1.9, fog: [11, 0.08] },
		airfield: { yaw: 0.2, pitch: 0.17, far: 3, swing: 0.05, centre: [0.25, 0.2, -1], zoom: 1.9, fog: [8, 0.1] },
	};

	class Holo {
		constructor(host) {
			this.host = host;
			host.holo = this;
			this.mode = MODES[host.dataset.holo] || {};
			this.names = (host.dataset.models || '').split(' ').filter(Boolean);
			this.stage = host.closest('.page-head') || host;
			this.canvas = document.createElement('canvas');
			this.canvas.className = 'holo__lines';
			this.sheet = new Sheet(this.canvas);
			this.shape = this.mode.shape ? this.mode.shape(this) : model(this.names[0]);
			if (!this.sheet.gl || !this.shape) {
				host.holo = null;
				freeze(host);
				return;
			}
			this.ink = document.createElement('canvas');
			this.ink.className = 'holo__ink';
			this.ctx = this.ink.getContext('2d');
			host.append(this.canvas, this.ink);
			this.name = this.mode.stand || this.names[0];
			this.sheet.load(this.shape);
			Object.assign(this, {
				time: random(0, 60), age: 0, grown: 0, ghost: 0.1, burst: 0, deep: 1, flow: 1, guide: 1, morph: 0,
				scan: [0, 0], lamp: [0, 0, 0, 0], hit: [0, 1, 0], wave: 0, charge: 0, seeded: 0, zoomed: 1,
				lean: [0, 0], aimed: [0, 0], growing: false, density: 0, slow: 0,
			});
			this.mode.setup?.(this);
			this.canvas.addEventListener('webglcontextlost', () => this.stop());

			if (mouse.matches) {
				this.stage.addEventListener('pointermove', (event) => {
					const box = this.host.getBoundingClientRect();
					this.cursor = [event.clientX - box.left, event.clientY - box.top];
					this.aimed = [clamp((this.cursor[0] / box.width) * 2 - 1, -1.6, 1), clamp((this.cursor[1] / box.height) * 2 - 1, -1, 1)];
				}, { passive: true });
				this.stage.addEventListener('pointerleave', () => {
					this.cursor = null;
					this.aimed = [0, 0];
				});
			}
			watch(host, (seen) => {
				this.seen = seen;
				this.wake();
			}, { rootMargin: '80px' });
			document.addEventListener('visibilitychange', () => this.wake());
		}

		stop() {
			this.dead = true;
			this.host.classList.remove('is-live');
			[this.canvas, this.ink].forEach((canvas) => canvas.remove());
			this.host.holo = null;
			freeze(this.host);
		}

		pause(value) {
			this.paused = value;
			this.wake();
		}

		wake() {
			if (!this.frame && this.seen && !this.paused && !this.dead && !document.hidden) {
				this.last = 0;
				this.frame = requestAnimationFrame(this.tick);
			}
		}

		fit() {
			const top = Math.min(window.devicePixelRatio || 1, 2);
			this.density ||= top;
			const { clientWidth: w, clientHeight: h } = this.host;
			this.width = w;
			this.height = h;
			[this.canvas, this.ink].forEach((canvas) => {
				const size = [Math.round(w * this.density), Math.round(h * this.density)];
				if (canvas.width !== size[0] || canvas.height !== size[1]) {
					[canvas.width, canvas.height] = size;
					this.framed = null;
				}
			});
		}

		/** Поворот камеры: девять чисел по столбцам, как их ждёт WebGL. */
		turnOf(yaw, pitch) {
			const [s, c, sp, cp] = [Math.sin(yaw), Math.cos(yaw), Math.sin(pitch), Math.cos(pitch)];
			return [c, sp * s, -cp * s, 0, cp, sp, s, -sp * c, cp * c];
		}

		/** Масштаб и сдвиг, при которых модель целиком стоит в рамке при любом повороте. */
		frameOf(name, shape, box) {
			const stand = STANDS[name];
			const { width: w, height: h } = this;
			if (stand.row) {
				// Ряд опор: в рамку вписаны ближняя и дальняя.
				const { tops } = shape.marks;
				const turn = this.turnOf(stand.yaw, stand.pitch);
				const spots = [tops[0], tops.at(-1)].flatMap(([x, y, z]) => [[x, y, z], [x, 0, z]]).map((point) => {
					const [px, py, pz] = this.rotate(turn, point.map((value, i) => value - stand.centre[i]));
					return [px / (stand.far - pz), py / (stand.far - pz)];
				});
				const [xs, ys] = [0, 1].map((i) => spots.map((spot) => spot[i]));
				const [left, right, top, bottom] = wide.matches ? [0.17, 0.87, 142 / h, 0.9] : [0.12, 0.86, 0.2, 0.92];
				const zoom = Math.min(((right - left) * w) / (Math.max(...xs) - Math.min(...xs)), ((bottom - top) * h) / (Math.max(...ys) - Math.min(...ys)));
				return { centre: stand.centre, far: stand.far, zoom, x: right * w - Math.max(...xs) * zoom, y: top * h + Math.max(...ys) * zoom };
			}
			if (stand.centre) {
				const zoom = stand.zoom * Math.max(h, Math.min(w * 0.62, h * 1.3));
				return { centre: stand.centre, far: stand.far, zoom, x: w * (this.mode.middle ?? 0.5), y: h * 0.5 };
			}
			const [[x0, y0, z0], [x1, y1, z1]] = box || shape.marks.fit;
			const centre = [(x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2];
			const span = [1e9, -1e9, 1e9, -1e9];
			[-stand.swing, 0, stand.swing].forEach((swing) => {
				const turn = this.turnOf(stand.yaw + swing, stand.pitch);
				[x0, x1].forEach((x) => [y0, y1].forEach((y) => [z0, z1].forEach((z) => {
					const [px, py, pz] = this.rotate(turn, [x - centre[0], y - centre[1], z - centre[2]]);
					const [sx, sy] = [px / (stand.far - pz), py / (stand.far - pz)];
					span[0] = Math.min(span[0], sx);
					span[1] = Math.max(span[1], sx);
					span[2] = Math.min(span[2], sy);
					span[3] = Math.max(span[3], sy);
				})));
			});
			let [left, right, top, bottom] = this.mode.frame?.(this) || (wide.matches ? [0.2, 0.96, 0.1, 0.95] : [0.06, 0.94, 0.04, 0.96]);
			if (wide.matches && this.host.closest('.page-head')) {
				// Верх шапки закрывает меню.
				top = Math.max(top, 104 / h);
			}
			const zoom = Math.min(((right - left) * w) / (span[1] - span[0]), ((bottom - top) * h) / (span[3] - span[2]));
			return {
				centre,
				far: stand.far,
				zoom,
				x: ((left + right) / 2) * w - ((span[0] + span[1]) / 2) * zoom,
				y: ((top + bottom) / 2) * h + ((span[2] + span[3]) / 2) * zoom,
			};
		}

		rotate(m, [x, y, z]) {
			return [m[0] * x + m[3] * y + m[6] * z, m[1] * x + m[4] * y + m[7] * z, m[2] * x + m[5] * y + m[8] * z];
		}

		/** Точка модели → место на блоке, px. */
		project([x, y, z]) {
			const { centre, far, zoom, x: left, y: top } = this.camera;
			const [px, py, pz] = this.rotate(this.turn, [x - centre[0], y - centre[1], mix(this.front || 0, z, this.deep) - centre[2]]);
			const w = Math.max(0.05, far - pz);
			return [left + (px / w) * zoom, top - (py / w) * zoom, w];
		}

		/** Куда бить молнии из облаков: верх модели на странице и что при этом загорается. */
		aim() {
			if (!this.camera || this.dead || this.paused || !this.seen) {
				return null;
			}
			const tops = this.mode.tops?.(this) || this.shape.marks.tops;
			const box = this.host.getBoundingClientRect();
			const spots = tops.map((top) => ({ top, at: this.project(top) })).filter(({ at }) => at[0] > 0 && at[0] < box.width && at[1] > 0 && at[1] < box.height);
			if (!spots.length) {
				return null;
			}
			const { top, at } = spots[Math.floor(Math.random() * spots.length)];
			return { x: box.left + at[0], y: box.top + at[1], hit: () => this.strike(top) };
		}

		/** Разряд попал в чертёж: первый его зажигает линию за линией, следующие гонят волну. */
		strike(point) {
			this.hit = point;
			this.wave = 0;
			this.charge = 1;
			if (!this.growing && !this.mode.scrolled) {
				this.growing = true;
				this.seeded = this.mode.ordered ? 0 : 1;
			}
			this.mode.struck?.(this, point);
		}

		/** Линии перетекают в другую модель. */
		become(name) {
			if (name === this.next || (name === this.name && !this.next)) {
				return;
			}
			if (this.next) {
				// Перетекание на середине: быстро доводим и берём следующее.
				this.queued = name;
				return;
			}
			this.next = name;
			this.goal = model(name);
			this.sheet.load(this.shape, this.goal);
			this.morph = 0;
		}

		tick = (now) => {
			this.frame = 0;
			if (!this.seen || this.paused || this.dead || document.hidden) {
				return;
			}
			const gap = this.last ? now - this.last : 16;
			this.last = now;
			const dt = Math.min(gap, 60) / 1000;
			this.time += dt;
			this.age += dt;
			this.fit();
			if (!this.width || !this.height) {
				return;
			}
			this.pace(gap);
			this.step(dt);
			this.draw();
			if (!this.shown) {
				this.shown = true;
				this.host.classList.add('is-live');
				this.mode.shown?.(this);
			}
			this.frame = requestAnimationFrame(this.tick);
		};

		/** На слабом устройстве снижаем чёткость. */
		pace(gap) {
			this.slow = mix(this.slow, gap > 26 ? 1 : 0, 0.03);
			if (this.slow > 0.72 && this.density > 1) {
				this.density = Math.max(1, this.density * 0.75);
				this.slow = 0;
			}
		}

		step(dt) {
			if (!this.growing && !this.mode.scrolled && this.age > (this.stage.dataset.storm ? 2.6 : 0.5)) {
				this.growing = true;
			}
			if (this.growing && this.grown < 1) {
				this.grown = Math.min(1, this.grown + dt / (this.mode.build || 1.9));
			}
			if (this.charge > 0) {
				this.wave += dt * 1.5;
				this.charge = Math.max(0, this.charge - dt * 0.75);
			}
			if (this.next) {
				this.morph = Math.min(1, this.morph + dt * (this.queued ? 2.6 : 0.95));
				if (this.morph === 1) {
					this.name = this.next;
					this.shape = this.goal;
					this.next = null;
					this.morph = 0;
					this.framed = null;
					this.sheet.load(this.shape);
					const { queued } = this;
					this.queued = null;
					if (queued) {
						this.become(queued);
					}
				}
			}
			this.lean = this.lean.map((value, i) => mix(value, this.aimed[i], 1 - Math.exp(-dt * 3.2)));
			this.mode.step?.(this, dt);
		}

		draw() {
			const { sheet, density } = this;
			const pose = (name, shape, box) => ({ ...this.frameOf(name, shape, box), ...STANDS[name], ...this.frameOf(name, shape, box) });
			this.framed ||= { now: pose(this.name, this.shape), wide: this.shape.marks.wide && pose(this.name, this.shape, this.shape.marks.wide) };
			let stand = this.framed.now;
			const blend = (a, b, t) => {
				const swap = ['far', 'zoom', 'x', 'y', 'yaw', 'pitch', 'swing'].map((key) => [key, mix(a[key], b[key], t)]);
				return { ...a, ...Object.fromEntries(swap), centre: a.centre.map((value, i) => mix(value, b.centre[i], t)) };
			};
			if (this.burst > 0 && this.framed.wide) {
				stand = blend(stand, this.framed.wide, ease(this.burst));
			}
			if (this.next) {
				this.framed.next ||= pose(this.next, this.goal);
				stand = blend(stand, this.framed.next, ease(this.morph));
			}
			stand = this.mode.pose?.(this, stand) || stand;
			this.camera = stand;
			const yaw = stand.yaw + (this.still ? 0 : Math.sin(this.time * 0.19) * stand.swing * 0.62) + this.lean[0] * stand.swing * 0.75;
			this.turn = this.turnOf(yaw, stand.pitch + this.lean[1] * 0.05);

			const [reach, floor] = stand.fog || [0.9, 0.3];
			sheet.set('size', this.canvas.width, this.canvas.height);
			sheet.set('density', density);
			sheet.set('centre', ...stand.centre, this.front || 0);
			sheet.set('view', stand.far, stand.zoom * density, stand.x * density, (this.height - stand.y) * density);
			sheet.set('fog', reach, floor);
			sheet.set('time', this.time);
			['morph', 'grown', 'ghost', 'burst', 'deep', 'flow', 'guide'].forEach((name) => sheet.set(name, this[name]));
			sheet.set('hit', ...this.hit, this.mode.scale || 1);
			sheet.set('wave', this.wave, this.charge * this.charge, this.seeded);
			sheet.set('scan', ...this.scan);
			sheet.set('lamp', ...this.lamp);
			sheet.draw(this.turn);

			const { ctx } = this;
			ctx.setTransform(1, 0, 0, 1, 0, 0);
			ctx.clearRect(0, 0, this.ink.width, this.ink.height);
			if (this.mode.paint) {
				ctx.setTransform(density, 0, 0, density, 0, 0);
				ctx.lineJoin = 'round';
				ctx.lineCap = 'round';
				ctx.globalCompositeOperation = 'lighter';
				this.mode.paint(this, ctx);
			}
		}
	}

	/** Дуга между точками: канал дрожит и заново ветвится примерно двадцать раз в секунду. */
	const arc = (holo, ctx, slot, from, to, { width = 1.2, power = 1, forks = 2, sway = 0.12, ends = 20 } = {}) => {
		holo.arcs ||= {};
		const kept = holo.arcs[slot];
		if (!kept || holo.time - kept.at > 0.05) {
			holo.arcs[slot] = { at: holo.time, paths: lightning(from.slice(0, 2), to.slice(0, 2), { forks, sway, detail: 7 }) };
		}
		holo.arcs[slot].paths.forEach((path) => stroke(ctx, path.points, TONES.green, width * path.width, power * random(0.8, 1)));
		if (ends) {
			[from, to].forEach(([x, y]) => flare(ctx, x, y, ends, TONES.green, 0.8 * power));
		}
	};

	/** Осциллограмма внизу рисунка: ровная синусоида, при разряде — выброс и затухание. */
	const trace = (holo, ctx, { left, right, y, height }) => {
		const cells = 44;
		const step = (right - left) / cells;
		holo.trail ||= 0;
		const points = [];
		for (let i = 0; i <= cells * 3; i += 1) {
			const part = i / (cells * 3);
			const phase = part * 26 + holo.time * 3.4;
			const kick = holo.trail * Math.exp(-(((part - holo.kick) * 9) ** 2));
			points.push([left + step * (i / 3), y - Math.sin(phase) * height * 0.34 - Math.sin(phase * 7.3 + holo.time * 31) * height * 0.62 * kick]);
		}
		ctx.lineWidth = 1;
		ctx.strokeStyle = 'rgb(255 255 255 / 0.07)';
		ctx.beginPath();
		ctx.moveTo(left, y);
		ctx.lineTo(right, y);
		ctx.stroke();
		// К краям линия гаснет: рисуем её кусками с разной яркостью.
		const pieces = 11;
		const size = Math.floor(points.length / pieces);
		for (let i = 0; i < pieces; i += 1) {
			stroke(ctx, points.slice(i * size, (i + 1) * size + 1), TONES.green, 0.8, 0.85 * Math.sin(((i + 0.6) / pieces) * Math.PI) ** 0.7);
		}
	};

	/** Подпись к точке чертежа. */
	const label = (ctx, text, x, y, alpha, { size = 13, align = 'center', weight = 600 } = {}) => {
		if (alpha <= 0.02) {
			return;
		}
		ctx.save();
		ctx.globalCompositeOperation = 'source-over';
		ctx.font = `${weight} ${size}px ${FONT}`;
		ctx.textAlign = align;
		ctx.lineWidth = 4;
		ctx.strokeStyle = `rgb(13 16 15 / ${(0.75 * alpha).toFixed(2)})`;
		ctx.strokeText(text, x, y);
		ctx.fillStyle = `rgb(255 255 255 / ${alpha.toFixed(2)})`;
		ctx.fillText(text, x, y);
		ctx.restore();
	};

	/* ---------- 4. Листы для страницы документов ---------- */
	// Бланки нарисованы условно: ни строк, ни номеров, ни чужих печатей на них нет.
	// Размер листа — 1 × 1,414, начало координат в середине. У текста и подписи
	// at — когда до отрезка доходит «перо», 0…1.
	const SEAL = { at: [0.235, -0.425], size: 0.155 };
	// Знак «БЛИК+» на печати: контуры двух лент-стрелок из inc/logo.php, упрощённые
	// под её размер, и середина каждой ленты — от хвоста к острию, по ней бежит ток.
	const SIGN = [
		{
			edge: [[-10, -43], [-11, -33], [-48, -29], [-64, -20], [-70, -7], [-67, 18], [-41, 58], [-8, 97], [1, 100], [51, 100], [51, 97], [-31, 36], [-52, 17], [-62, 3], [-53, -4], [-34, -8], [-12, -9], [-8, -1], [26, -20], [27, -23], [24, -25]],
			middle: [[34, 98], [4, 75], [-32, 48], [-51, 27], [-65, 4], [-43, -19], [-9, -21], [28, -22]],
			weight: 0.8,
		},
		{
			edge: [[-43, -100], [37, -32], [62, -2], [48, 6], [11, 7], [7, -3], [-29, 20], [7, 41], [9, 40], [8, 32], [11, 30], [51, 27], [65, 22], [69, 14], [70, 0], [65, -23], [50, -47], [15, -91], [2, -100]],
			middle: [[-16, -97], [14, -67], [46, -37], [66, -8], [60, 14], [38, 18], [9, 20], [-28, 20]],
			weight: 2.7,
		},
	];
	const paper = (kind, seed) => {
		let state = seed * 7919 + 13;
		const rand = (from, to) => {
			state = (state * 16807) % 2147483647;
			return from + (to - from) * (state / 2147483647);
		};
		const base = [];
		const text = [];
		const line = (list, a, b, order = 0.3, tone = 0) => list.push({ a, b, order, kind: tone });
		const chain = (list, points, closed, tone = 0) => {
			const all = closed ? [...points, points[0]] : points;
			all.slice(1).forEach((point, i) => line(list, all[i], point, 0.05 + (0.6 * i) / all.length, tone));
		};
		const box = (x0, y0, x1, y1, list = base) => chain(list, [[x0, y0], [x1, y0], [x1, y1], [x0, y1]], true);
		const ring = (x, y, r, count = 28, list = base, tone = 0) => chain(list, Array.from({ length: count }, (_, i) => [x + Math.cos((i / count) * 2 * Math.PI) * r, y + Math.sin((i / count) * 2 * Math.PI) * r]), true, tone);
		const bolt = (x, y, s, list = base, tone = 0) => chain(list, [[0.18, 1], [-0.52, -0.14], [-0.06, -0.14], [-0.2, -1], [0.52, 0.22], [0.06, 0.22]].map(([px, py]) => [x + px * s, y + py * s]), true, tone);
		// Строка: слова разной длины, как в наборе.
		const words = (x0, x1, y) => {
			for (let x = x0; x < x1 - 0.02;) {
				const end = Math.min(x1, x + rand(0.03, 0.115));
				line(text, [x, y], [end, y]);
				x = end + 0.02;
			}
		};
		const lines = (count, y, { left = -0.36, right = 0.36, gap = 0.05, indent = 0.06, last = 0.45, centred = false } = {}) => {
			for (let i = 0; i < count; i += 1) {
				const cut = i === count - 1 ? (right - left) * (1 - last) : centred ? rand(0, 0.16) : 0;
				words(left + (i || centred ? 0 : indent) + (centred ? cut / 2 : 0), right - (centred ? cut / 2 : cut), y - i * gap);
			}
		};
		const title = (y, width, height = 0.034) => box(-width / 2, y - height / 2, width / 2, y + height / 2);

		box(-0.5, -0.707, 0.5, 0.707);
		if (kind === 'award') {
			// Гильоширная рамка: две волны навстречу друг другу.
			const side = (from, to, waves, turn) => {
				const [nx, ny] = [(to[1] - from[1]) / Math.hypot(to[0] - from[0], to[1] - from[1]), (from[0] - to[0]) / Math.hypot(to[0] - from[0], to[1] - from[1])];
				chain(base, Array.from({ length: waves * 6 + 1 }, (_, i) => {
					const push = Math.sin((i / 6) * 2 * Math.PI + turn) * 0.018;
					return [mix(from[0], to[0], i / (waves * 6)) + nx * push, mix(from[1], to[1], i / (waves * 6)) + ny * push];
				}));
			};
			const corners = [[-0.445, -0.652], [0.445, -0.652], [0.445, 0.652], [-0.445, 0.652]];
			corners.forEach((corner, i) => [0, Math.PI].forEach((turn) => side(corner, corners[(i + 1) % 4], i % 2 ? 13 : 9, turn)));
			box(-0.4, -0.607, 0.4, 0.607);
			chain(base, Array.from({ length: 10 }, (_, i) => {
				const [r, a] = [i % 2 ? 0.034 : 0.082, (i / 10) * 2 * Math.PI + Math.PI / 2];
				return [Math.cos(a) * r, 0.44 + Math.sin(a) * r];
			}), true);
			// Лавровая ветвь по обе стороны звезды.
			[-1, 1].forEach((way) => {
				for (let i = 0; i < 6; i += 1) {
					const a = -1.25 + i * 0.36;
					const [x, y] = [way * Math.cos(a) * 0.135, 0.44 + Math.sin(a) * 0.135];
					const b = a + 1.1;
					chain(base, [[x, y], [x + way * Math.cos(b - 0.5) * 0.024, y + Math.sin(b - 0.5) * 0.024], [x + way * Math.cos(b) * 0.05, y + Math.sin(b) * 0.05], [x + way * Math.cos(b + 0.5) * 0.024, y + Math.sin(b + 0.5) * 0.024]], true);
				}
			});
			title(0.24, 0.52, 0.056);
			title(0.165, 0.3, 0.022);
			lines(6, 0.08, { left: -0.31, right: 0.31, gap: 0.056, centred: true, last: 0.5 });
		} else if (kind === 'letter') {
			chain(base, Array.from({ length: 6 }, (_, i) => [-0.32 + Math.cos((i * Math.PI) / 3 + 0.52) * 0.06, 0.565 + Math.sin((i * Math.PI) / 3 + 0.52) * 0.06]), true);
			ring(-0.32, 0.565, 0.026, 14);
			[0.6, 0.565, 0.53].forEach((y, i) => line(base, [i * 0.04, y], [0.38, y], 0.4));
			line(base, [-0.38, 0.47], [0.38, 0.47], 0.45, 0);
			line(base, [-0.38, 0.41], [-0.2, 0.41], 0.5);
			title(0.31, 0.36, 0.026);
			lines(5, 0.22);
			lines(4, -0.06, { last: 0.7 });
		} else if (kind === 'factory') {
			chain(base, Array.from({ length: 32 }, (_, i) => {
				const [r, a] = [i % 4 < 2 ? 0.064 : 0.05, (i / 32) * 2 * Math.PI];
				return [-0.32 + Math.cos(a) * r, 0.565 + Math.sin(a) * r];
			}), true);
			ring(-0.32, 0.565, 0.024, 14);
			[0.6, 0.565, 0.53].forEach((y, i) => line(base, [i * 0.04, y], [0.38, y], 0.4));
			line(base, [-0.38, 0.47], [0.38, 0.47], 0.45);
			title(0.4, 0.44, 0.03);
			lines(3, 0.32);
			// Таблица оборудования.
			const cols = [-0.38, -0.3, 0.06, 0.22, 0.38];
			const rows = [0.15, 0.09, 0.03, -0.03, -0.09, -0.15, -0.21];
			rows.forEach((y) => line(base, [cols[0], y], [cols[4], y], 0.55));
			cols.forEach((x) => line(base, [x, rows[0]], [x, rows.at(-1)], 0.55));
			rows.slice(0, -1).forEach((y) => cols.slice(0, -1).forEach((x, i) => {
				const room = cols[i + 1] - x;
				words(x + 0.018, x + 0.018 + (room - 0.036) * (i === 1 ? rand(0.55, 1) : 0.8), y - 0.03);
			}));
		} else {
			box(-0.455, -0.662, 0.455, 0.662);
			box(-0.435, -0.642, 0.435, 0.642);
			[[-1, -1], [1, -1], [1, 1], [-1, 1]].forEach(([x, y]) => box(x * 0.435, y * 0.642, x * 0.375, y * 0.582));
			// Щит с молнией вместо герба.
			chain(base, [[-0.075, 0.55], [0, 0.575], [0.075, 0.55], [0.07, 0.46], [0.04, 0.415], [0, 0.39], [-0.04, 0.415], [-0.07, 0.46]], true);
			bolt(0, 0.485, 0.06);
			title(0.31, 0.56, 0.05);
			line(base, [-0.14, 0.25], [0.14, 0.25], 0.5);
			lines(4, 0.17);
			lines(4, -0.06, { last: 0.6 });
		}

		// Подпись: росчерк над строкой.
		const sign = [];
		line(base, [-0.36, -0.5], [-0.04, -0.5], 0.6);
		chain(sign, Array.from({ length: 46 }, (_, i) => {
			const t = i / 45;
			return [-0.35 + t * 0.27 + Math.sin(t * 21 + seed) * 0.026 * (1 - t * 0.5), -0.47 + Math.sin(t * 27 + seed * 2) * 0.048 * (1 - t * 0.75) + 0.02 * Math.sin(t * 5)];
		}));

		// Печать: огонь бежит по кольцам, поэтому order у неё — угол.
		const seal = [];
		const [sx, sy] = SEAL.at;
		const spin = (r, from, to, part) => line(seal, [sx + Math.cos(from) * r, sy + Math.sin(from) * r], [sx + Math.cos(to) * r, sy + Math.sin(to) * r], part, 3);
		[[1, 44], [0.93, 44], [0.77, 36]].forEach(([r, count]) => {
			for (let i = 0; i < count; i += 1) {
				spin(SEAL.size * r, (i / count) * 2 * Math.PI, ((i + 1) / count) * 2 * Math.PI, i / count);
			}
		});
		for (let i = 0; i < 36; i += 1) {
			const [x, y] = [Math.cos((i / 36) * 2 * Math.PI) * SEAL.size, Math.sin((i / 36) * 2 * Math.PI) * SEAL.size];
			line(seal, [sx + x * 0.82, sy + y * 0.82], [sx + x * 0.88, sy + y * 0.88], i / 36, 3);
		}
		SIGN.forEach(({ edge, middle, weight }) => {
			const scale = (SEAL.size * 0.6) / 100;
			// Место вдоль ленты, 0…1: ближайшая точка середины.
			const along = (x, y) => {
				let best = [1e9, 0];
				middle.slice(1).forEach(([bx, by], i) => {
					const [ax, ay] = middle[i];
					const part = clamp(((x - ax) * (bx - ax) + (y - ay) * (by - ay)) / ((bx - ax) ** 2 + (by - ay) ** 2));
					const far = Math.hypot(x - mix(ax, bx, part), y - mix(ay, by, part));
					best = far < best[0] ? [far, (i + part) / (middle.length - 1)] : best;
				});
				return best[1];
			};
			const put = ([ax, ay], [bx, by], power) => seal.push({ a: [sx + ax * scale, sy + ay * scale], b: [sx + bx * scale, sy + by * scale], order: along((ax + bx) / 2, (ay + by) / 2), kind: 3, weight: power * weight });
			edge.forEach((point, i) => put(point, edge[(i + 1) % edge.length], 0.85));
			// Ленты сплошные: штрихи поперёк, от края до края.
			for (let level = -190; level < 190; level += 7) {
				const cuts = [];
				edge.forEach(([ax, ay], i) => {
					const [bx, by] = edge[(i + 1) % edge.length];
					const [da, db] = [ax - ay - level, bx - by - level];
					if (da < 0 !== db < 0) {
						cuts.push(mix(ax, bx, da / (da - db)));
					}
				});
				cuts.sort((a, b) => a - b);
				for (let i = 0; i + 1 < cuts.length; i += 2) {
					put([cuts[i], cuts[i] - level], [cuts[i + 1], cuts[i + 1] - level], 0.42);
				}
			}
		});
		[text, sign].forEach((list) => {
			const size = ({ a, b }) => Math.hypot(b[0] - a[0], b[1] - a[1]);
			const total = list.reduce((sum, item) => sum + size(item), 0);
			let run = 0;
			list.forEach((item) => {
				item.at = run / total;
				run += size(item);
				item.till = run / total;
			});
		});
		return { base, text, sign, seal, wrote: 0, signed: 0, sealed: 0 };
	};

	/** Место листа в стопке: 0 — впереди, дальше вглубь; меньше нуля — уходит к зрителю. */
	const placeOf = (slot) => (slot >= 0 ? [0.27 * slot, 0.05 * slot, -0.4 * slot] : [0.72 * slot, 0.05 * slot, -0.34 * slot]);

	/* ---------- 5. Что делает чертёж на каждой странице ---------- */
	/** Высоковольтные испытания: дуга между двумя точками модели, рядом осциллограмма. */
	const testing = (pair) => ({
		frame: () => (wide.matches ? [0.24, 0.95, 0.07, 0.8] : [0.08, 0.92, 0.02, 0.8]),
		setup(holo) {
			holo.kick = 0.5;
			holo.off = 1.2;
		},
		step(holo, dt) {
			if (holo.grown < 1) {
				return;
			}
			holo.off -= dt;
			if (holo.off <= 0) {
				holo.on = holo.on ? 0 : 1;
				holo.off = holo.on ? random(1.4, 2.6) : random(0.8, 1.7);
				if (holo.on) {
					holo.pick = pair(holo);
				}
			}
			holo.power = mix(holo.power || 0, holo.on ? 1 : 0, 1 - Math.exp(-dt * (holo.on ? 22 : 9)));
			holo.trail = mix(holo.trail || 0, holo.on ? 1 : 0, 1 - Math.exp(-dt * (holo.on ? 14 : 2.6)));
			holo.kick = holo.on ? mix(holo.kick, 0.5 + Math.sin(holo.time * 0.9) * 0.28, 0.06) : holo.kick;
		},
		paint(holo, ctx) {
			const { width: w, height: h } = holo;
			trace(holo, ctx, { left: w * (wide.matches ? 0.3 : 0.04), right: w - (wide.matches ? 92 : 58), y: h * 0.9, height: Math.min(56, h * 0.13) });
			if (!holo.pick || holo.power < 0.03) {
				holo.lamp[3] = 0;
				return;
			}
			const [from, to] = holo.pick.map((point) => holo.project(point));
			const middle = [(from[0] + to[0]) / 2, (from[1] + to[1]) / 2];
			const span = Math.hypot(to[0] - from[0], to[1] - from[1]);
			holo.lamp = [...holo.pick[0].map((value, i) => (value + holo.pick[1][i]) / 2), 1.1 * holo.power];
			const { cursor } = holo;
			const reach = Math.min(w, h) * 0.62;
			if (cursor && Math.hypot(cursor[0] - middle[0], cursor[1] - middle[1]) < reach) {
				// Дуга тянется к курсору.
				arc(holo, ctx, 'a', from, cursor, { power: holo.power, forks: 3 });
				arc(holo, ctx, 'b', to, cursor, { power: holo.power, forks: 3 });
				return;
			}
			// Горячая дуга выгибается вверх.
			const peak = [middle[0] + Math.sin(holo.time * 5) * 4, middle[1] - span * (0.18 + 0.16 * Math.abs(Math.sin(holo.time * 1.7)))];
			arc(holo, ctx, 'a', from, peak, { power: holo.power, forks: 1, sway: 0.1 });
			arc(holo, ctx, 'b', to, peak, { power: holo.power, forks: 1, sway: 0.1, ends: 0 });
		},
	});

	const MODES = {
		stand: {},

		// Проекты без фото: сцена объекта.
		scene: { middle: 0.56, ordered: true, build: 2.6 },

		gap: testing((holo) => holo.shape.marks.tops),

		// Виды работ: лист с размерами, который поднимается в объём и складывается обратно.
		plan: {
			ordered: true,
			build: 2.4,
			setup(holo) {
				holo.shape = sheetOf(holo.name, holo.shape);
				holo.sheet.load(holo.shape);
				holo.deep = 0.0001;
				holo.front = holo.shape.marks.fit[1][2];
				holo.lift = 0;
				holo.clock = 0;
			},
			step(holo, dt) {
				if (holo.grown < 1) {
					return;
				}
				holo.clock += dt;
				const beat = holo.clock % 22;
				const goal = beat > 1 && beat < 18.5 ? 1 : 0;
				holo.lift = clamp(holo.lift + (goal ? dt / 2.4 : -dt / 1.7));
				holo.deep = Math.max(0.0001, ease(holo.lift));
				holo.guide = mix(1.9, 1, holo.deep);
				holo.scan = [beat < 3.4 ? beat / 2.4 - 0.2 : 2, 0.9];
			},
			pose(holo, stand) {
				// Плоский лист — вид строго спереди и без перспективы.
				const part = holo.deep;
				const far = mix(40, stand.far, part ** 0.35);
				return { ...stand, yaw: stand.yaw * part, pitch: stand.pitch * part, swing: stand.swing * part, far, zoom: stand.zoom * (far / stand.far) * mix(0.93, 1, part), fog: [mix(60, 0.9, part), 0.3] };
			},
		},

		// Виды работ: чертёж перестраивается в то, на что навели.
		works: {
			setup(holo) {
				holo.wait = 6;
				holo.names.forEach(model);
				const cards = [...document.querySelectorAll('.card-service')];
				cards.slice(0, holo.names.length).forEach((card, i) => {
					const show = (event) => {
						if (event.type === 'pointerenter' && event.pointerType !== 'mouse') {
							return;
						}
						holo.wait = 9;
						if (holo.name === holo.names[i] && !holo.next) {
							return;
						}
						holo.become(holo.names[i]);
						const box = card.getBoundingClientRect();
						const frame = holo.host.getBoundingClientRect();
						// Разряд — не чаще раза в секунду, даже если водить мышью по карточкам.
						if (event.type === 'pointerenter' && holo.camera && frame.bottom > 120 && holo.time - (holo.lit ?? -9) > 1) {
							holo.lit = holo.time;
							energy.jump([box.left + box.width / 2, box.top], [frame.left + holo.camera.x, Math.max(90, frame.top + frame.height * 0.62)], TONES.green, { forks: 5, width: 1.3 });
							holo.charge = 0.8;
							holo.wave = 0;
							holo.hit = [0, 0, 0];
						}
					};
					card.addEventListener('pointerenter', show);
					card.addEventListener('focusin', show);
				});
			},
			step(holo, dt) {
				holo.wait -= holo.grown < 1 ? 0 : dt;
				if (holo.wait <= 0) {
					holo.wait = 6.5;
					const at = holo.names.indexOf(holo.next || holo.name);
					holo.become(holo.names[(at + 1) % holo.names.length]);
				}
			},
		},

		// Как мы работаем: опору строит прокрутка, этап за этапом.
		build: {
			scrolled: true,
			frame: () => (wide.matches ? [0.04, 0.96, 0.05, 0.96] : [0.05, 0.95, 0.03, 0.97]),
			setup(holo) {
				holo.ghost = 0.045;
				holo.items = [...(holo.host.closest('[data-build]')?.querySelectorAll('.step') || [])];
				holo.stage = holo.host;
			},
			step(holo, dt) {
				const { items } = holo;
				const line = window.innerHeight * (wide.matches ? 0.62 : 0.8);
				let place = 0;
				items.forEach((item, i) => {
					const box = item.getBoundingClientRect();
					const part = clamp((line - box.top) / Math.max(1, box.height));
					place = Math.max(place, part > 0 ? i + part : 0);
				});
				const stage = (place / Math.max(1, items.length)) * 8;
				holo.place = mix(holo.place ?? 0, stage, 1 - Math.exp(-dt * 5));
				const active = Math.min(items.length - 1, Math.floor(place));
				if (active !== holo.active) {
					items.forEach((item, i) => {
						item.classList.toggle('is-now', place > 0 && i === active);
						item.classList.toggle('is-done', i < active);
					});
					holo.active = active;
				}
				const p = holo.place;
				holo.grown = p > 0.01 ? clamp((p + 0.3) / 5.6) : 0;
				// Разметка нужна, пока строят; дальше уступает опоре.
				holo.guide = mix(1.5, 0.55, ease((p - 3) / 1.6));
				holo.flow = ease((p - 7) / 0.4) * 1.3;
				// Наладка: проверочный сигнал ходит по опоре вверх и вниз.
				const check = ease((p - 5) / 0.3) * (1 - ease((p - 6) / 0.3));
				holo.scan = [mix(0.62, 1, 0.5 + 0.5 * Math.sin(holo.time * 2.2)), check * 1.2];
				holo.test = ease((p - 6) / 0.25) * (1 - ease((p - 7) / 0.25));
				holo.lamp[3] = holo.test * 0.9;
				if (p > 7.15 && !holo.done) {
					// Объект под напряжением.
					holo.done = true;
					holo.strike(holo.shape.marks.tops[0]);
				} else if (p < 6.8) {
					holo.done = false;
				}
			},
			paint(holo, ctx) {
				if (!(holo.test > 0.03)) {
					return;
				}
				const { hooks } = holo.shape.marks;
				if (!holo.probe || holo.time - holo.probe.at > 0.7) {
					holo.probe = { at: holo.time, hook: hooks[Math.floor(Math.random() * hooks.length)] };
				}
				const [x, y, z] = holo.probe.hook;
				holo.lamp = [x, y, z, holo.test];
				arc(holo, ctx, 'a', holo.project([x, y + 0.075, z]), holo.project([x, y, z]), { power: holo.test, forks: 3, width: 1.1, ends: 16 });
			},
		},

		// О компании: ряд опор, по нему ток идёт от первого года к сегодняшнему.
		line: {
			ordered: true,
			build: 3.6,
			middle: 0.5,
			setup(holo) {
				// Ближняя опора — сегодня, у горизонта — год основания: ток идёт оттуда к нам.
				holo.years = JSON.parse(holo.host.dataset.years || '[]').reverse();
				holo.run = 0;
				const { data, count, marks } = holo.shape;
				const steps = marks.tops.length;
				const used = Math.max(2, Math.min(steps, holo.years.length || steps));
				const end = marks.tops[used - 1][2] - 0.2;
				const rows = [];
				for (let i = 0; i < count; i += 1) {
					const row = data.slice(i * FLOATS, (i + 1) * FLOATS);
					const grid = row[7] === 1;
					if (grid || (row[2] + row[5]) / 2 > end) {
						row[6] = clamp(1 - (row[6] * steps) / used);
						rows.push(...row);
					}
				}
				holo.shape = { data: new Float32Array(rows), count: rows.length / FLOATS, marks: { ...marks, tops: marks.tops.slice(0, used) } };
				holo.sheet.load(holo.shape);
			},
			step(holo, dt) {
				if (holo.grown < 1) {
					holo.scan = [holo.grown, 1.1];
					return;
				}
				holo.run = (holo.run + dt) % 9;
				holo.scan = [holo.run / 4.2 - 0.1, 1.2];
			},
			paint(holo, ctx) {
				const { tops } = holo.shape.marks;
				const { years } = holo;
				const placed = [];
				const marks = years.slice(0, tops.length).map((year, i) => ({ year, i }));
				// Дальние опоры стоят тесно. Сначала крайние годы, остальные — куда поместятся.
				[...marks.slice(0, 1), ...marks.slice(1).reverse()].forEach(({ year, i }) => {
					const [x, y, w] = holo.project(tops[i]);
					const size = clamp(74 / w, 12, wide.matches ? 22 : 16);
					ctx.font = `600 ${size}px ${FONT}`;
					const half = ctx.measureText(year).width / 2 + 5;
					if (x < half || x > holo.width - half || placed.some(([from, to]) => x - half < to && x + half > from)) {
						return;
					}
					placed.push([x - half, x + half]);
					const place = 1 - (i + 0.4) / tops.length;
					const passed = holo.grown >= 1 ? 1 : ease((holo.grown * 1.12 - place) * 9);
					const now = Math.exp(-(((holo.scan[0] - place) * 9) ** 2));
					label(ctx, year, x, y - size * 0.9, passed * mix(0.62, 1, now), { size });
					flare(ctx, x, y, 10 + 22 * now, TONES.green, passed * mix(0.35, 0.9, now));
				});
			},
		},

		// Техника: трансформатор разбирается на детали и собирается обратно.
		parts: {
			setup(holo) {
				holo.clock = 0;
			},
			step(holo, dt) {
				if (holo.grown < 1) {
					return;
				}
				holo.clock = (holo.clock + dt) % 13;
				const open = holo.clock > 1.2 && holo.clock < 8.4 ? 1 : 0;
				const before = holo.burst;
				holo.burst = clamp(holo.burst + (open ? dt / 2.1 : -dt / 1.3));
				if (before > 0 && holo.burst === 0) {
					// Собрался — ток пробегает по корпусу.
					holo.wave = 0;
					holo.charge = 1;
					holo.hit = [0, 0.4, 0];
				}
			},
		},

		// Проекты: карта юга, над регионами с объектами стоят столбы света.
		map: {
			stand: 'map',
			frame: () => (wide.matches ? [0.16, 0.97, 0.12, 0.95] : [0.04, 0.96, 0.08, 0.97]),
			shape(holo) {
				const { regions, river } = JSON.parse(holo.host.dataset.map || '{}');
				if (!regions?.length) {
					return null;
				}
				const lats = regions.map((region) => region.at[0]);
				const lons = regions.map((region) => region.at[1]);
				const [north, south] = [Math.max(...lats) + 0.9, Math.min(...lats) - 0.9];
				const middle = (north + south) / 2;
				const shrink = Math.cos((middle * Math.PI) / 180);
				const [east, west] = [Math.max(...lons) + 1.4, Math.min(...lons) - 1.4];
				const unit = 1 / Math.max((east - west) * shrink, north - south);
				const put = ([lat, lon], y = 0) => [(lon - (east + west) / 2) * shrink * unit, y, (middle - lat) * unit];
				const rows = [];
				const add = (a, b, order, kind, weight = 1) => rows.push(...a, ...b, order, kind, weight, 0, 0, 0);
				const line = (list, order, kind) => list.slice(1).forEach((point, i) => add(list[i], point, order(i / list.length), kind));
				const range = (from, to, step) => Array.from({ length: Math.floor((to - from) / step + 1e-6) + 1 }, (_, i) => from + i * step);
				line(river.filter(([lat]) => lat < north && lat > south).map((point) => put(point, 0.002)), (t) => 0.2 + t * 0.6, 2);
				holo.regions = regions.map((region) => {
					const [x, , z] = put(region.at);
					const tall = 0.1 + 0.075 * Math.sqrt(region.count);
					const from = rows.length / FLOATS;
					const ring = (radius, y, order) => line(range(0, 28, 1).map((i) => [x + Math.cos((i * Math.PI) / 14) * radius, y, z + Math.sin((i * Math.PI) / 14) * radius]), () => order, 0);
					ring(0.05, 0.001, 0.6);
					ring(0.03, 0.001, 0.62);
					[0.25, 0.5, 0.75, 1].forEach((part) => ring(0.011, tall * part, 0.62 + part * 0.34));
					range(0, 5, 1).forEach((i) => {
						const [dx, dz] = [Math.cos((i * Math.PI) / 3) * 0.011, Math.sin((i * Math.PI) / 3) * 0.011];
						range(0, 4, 1).forEach((j) => add([x + dx, (tall * j) / 5, z + dz], [x + dx, (tall * (j + 1)) / 5, z + dz], 0.64 + j * 0.07, 0));
					});
					return { ...region, top: [x, tall, z], from, to: rows.length / FLOATS, power: region.on ? 1 : 0.22 };
				});
				const data = new Float32Array(rows);
				const [corner, other] = [put([north, west]), put([south, east])];
				return { data, count: rows.length / FLOATS, marks: { tops: [], fit: [[corner[0], 0, corner[2]], [other[0], 0.16, other[2]]] } };
			},
			tops: (holo) => holo.regions.filter((region) => region.goal ?? region.on).map((region) => region.top),
			setup(holo) {
				// Навели на условие фильтра — на карте загораются его регионы.
				document.querySelectorAll('[data-regions]').forEach((chip) => {
					const keys = chip.dataset.regions.split(' ');
					const show = (on) => () => {
						holo.regions.forEach((region) => {
							region.goal = on ? keys.includes(region.key) : undefined;
						});
						if (on && holo.camera && mouse.matches) {
							const box = chip.getBoundingClientRect();
							const frame = holo.host.getBoundingClientRect();
							const hits = holo.regions.filter((region) => region.goal && !region.on);
							hits.slice(0, 2).forEach((region) => {
								const [x, y] = holo.project(region.top);
								energy.jump([box.left + box.width / 2, box.top], [frame.left + x, frame.top + y], TONES.green, { forks: 2, spark: 14 });
							});
						}
					};
					chip.addEventListener('pointerenter', show(true));
					chip.addEventListener('pointerleave', show(false));
					chip.addEventListener('focus', show(true));
					chip.addEventListener('blur', show(false));
				});
			},
			step(holo, dt) {
				let changed = false;
				holo.regions.forEach((region) => {
					const goal = region.goal ?? region.on ? 1 : 0.22;
					const power = mix(region.power, goal, 1 - Math.exp(-dt * 8));
					if (Math.abs(power - region.power) > 0.002 || !region.set) {
						region.power = power;
						region.set = true;
						for (let i = region.from; i < region.to; i += 1) {
							holo.shape.data[i * FLOATS + 8] = power;
						}
						changed = true;
					}
				});
				if (changed) {
					holo.sheet.load(holo.shape);
				}
			},
			paint(holo, ctx) {
				const shown = ease((holo.grown - 0.75) * 5);
				holo.regions.forEach((region, i) => {
					const [x, y] = holo.project(region.top);
					const beat = 0.75 + 0.25 * Math.sin(holo.time * 2.1 + i * 1.7);
					flare(ctx, x, y, 26 * region.power, TONES.green, shown * region.power * beat);
					const size = wide.matches ? 13 : 11.5;
					label(ctx, region.name, x, y - 12, shown * mix(0.4, 1, (region.power - 0.22) / 0.78), { size });
				});
			},
		},

		// Документы: ток пишет строки и подпись, молния выжигает печать, лист уходит, выходит следующий.
		papers: {
			stand: 'papers',
			ordered: true,
			build: 1.7,
			frame: () => (wide.matches ? [0.24, 0.97, 0.08, 0.9] : [0.08, 0.94, 0.05, 0.87]),
			shape(holo) {
				const groups = JSON.parse(holo.host.dataset.papers || '[]');
				if (!groups.length) {
					return null;
				}
				// Видно три листа, четвёртый ждёт сзади. Разделов меньше — повторяем по кругу.
				const count = Math.max(4, groups.length);
				holo.papers = Array.from({ length: count }, (_, i) => ({ ...paper(groups[i % groups.length].kind, i + 1), title: groups[i % groups.length].title }));
				holo.lead = 0;
				holo.turned = 0;
				holo.clock = 0;
				holo.press = 9;
				const room = 3 * holo.papers.reduce((sum, { base, text, sign, seal }) => sum + base.length + text.length + sign.length + seal.length, 0);
				return { data: new Float32Array(room * FLOATS), count: room, marks: { tops: [], fit: [[-0.5, -0.707, -0.3], [1.04, 0.72, 0]] } };
			},
			// Первый удар зажигает стопку, дальше молния бьёт только в печать.
			tops: (holo) => (holo.growing ? [] : [[0.5, 0.707, 0]]),
			step(holo, dt) {
				const { papers } = holo;
				const front = papers[holo.lead];
				holo.press += dt;
				if (holo.grown >= 1) {
					holo.clock += dt;
					front.wrote = clamp((holo.clock - 0.1) / 2.3);
					front.signed = clamp((holo.clock - 2.5) / 0.75);
					if (holo.clock > 3.4 && !holo.called) {
						holo.called = true;
						const stamp = () => {
							if (holo.press > 1 && holo.called) {
								holo.press = 0;
								holo.strike([...SEAL.at, 0]);
							}
						};
						const { storm } = holo.stage;
						const [x, y] = holo.project([...SEAL.at, 0]);
						const [box, area] = [holo.host, holo.stage].map((element) => element.getBoundingClientRect());
						if (storm && !storm.paused) {
							storm.strike({ x: box.left - area.left + x, y: box.top - area.top + y, hue: 'green', hit: stamp });
							storm.wait = Math.max(storm.wait, 4);
						} else {
							stamp();
						}
					}
					if (holo.called) {
						front.sealed = clamp(holo.press / 0.4);
					}
					if (holo.clock > 7.4) {
						holo.turned = Math.min(1, holo.turned + dt / 1.15);
						if (holo.turned === 1) {
							Object.assign(front, { wrote: 0, signed: 0, sealed: 0 });
							holo.lead = (holo.lead + 1) % papers.length;
							Object.assign(holo, { turned: 0, clock: 0, called: false, press: 9 });
						}
					}
				}
				holo.stack();
			},
			setup(holo) {
				const { data } = holo.shape;
				/** Собирает линии всех листов: где лист закрыт передним, линия гаснет. */
				holo.stack = () => {
					if (!holo.camera) {
						return;
					}
					const { papers, camera, turn } = holo;
					const last = Math.min(papers.length - 1, 3);
					const go = ease(holo.turned);
					// Глаз в координатах модели: по нему видно, что чем закрыто.
					const eye = [0, 1, 2].map((i) => camera.centre[i] + turn[i * 3 + 2] * camera.far);
					const push = Math.exp(-holo.press * 7) * Math.sin(Math.min(1, holo.press * 9) * Math.PI) * -0.09;
					const order = papers.map((_, i) => (i - holo.lead + papers.length) % papers.length);
					const sheets = papers.map((item, i) => {
						const slot = order[i] - go;
						const place = placeOf(slot);
						if (order[i] === 0) {
							place[2] += push;
						}
						const seen = slot < 0 ? clamp((1 + slot) * 1.5) : slot <= last - 1 ? 1 - 0.2 * slot : Math.max(0, last - slot) * (1 - 0.2 * (last - 1));
						return { item, slot, place, seen, solid: slot < 0 ? seen : Math.min(1, seen * 3) };
					}).filter(({ seen }) => seen > 0.01).sort((a, b) => a.slot - b.slot);
					let count = 0;
					const put = (a, b, z, info, kind, weight) => {
						if (weight > 0.012 && count * FLOATS < data.length) {
							data.set([a[0], a[1], z, b[0], b[1], z, info, kind, weight], count * FLOATS);
							count += 1;
						}
					};
					sheets.forEach(({ item, place: [px, py, z], seen, slot }, depth) => {
						// Передние листы, перенесённые взглядом на плоскость этого.
						const covers = sheets.slice(0, depth).map(({ place, solid }) => {
							const k = (z - eye[2]) / (place[2] - eye[2]);
							const at = (x, y) => [eye[0] + (x - eye[0]) * k, eye[1] + (y - eye[1]) * k];
							return { low: at(place[0] - 0.5, place[1] - 0.707), high: at(place[0] + 0.5, place[1] + 0.707), solid };
						});
						const add = (a, b, info, kind, weight) => {
							let parts = [[0, 1, weight]];
							covers.forEach(({ low, high, solid }) => {
								// Отрезок внутри прямоугольника — от t0 до t1.
								let [t0, t1] = [0, 1];
								[0, 1].forEach((axis) => {
									const step = b[axis] - a[axis];
									if (Math.abs(step) < 1e-7) {
										if (a[axis] < low[axis] || a[axis] > high[axis]) {
											t1 = -1;
										}
										return;
									}
									const [u, v] = [(low[axis] - a[axis]) / step, (high[axis] - a[axis]) / step];
									t0 = Math.max(t0, Math.min(u, v));
									t1 = Math.min(t1, Math.max(u, v));
								});
								if (t1 <= t0) {
									return;
								}
								parts = parts.flatMap(([from, to, power]) => {
									const [l, r] = [clamp(t0, from, to), clamp(t1, from, to)];
									return [[from, l, power], [l, r, power * (1 - solid)], [r, to, power]].filter(([s, e]) => e - s > 1e-4);
								});
							});
							parts.forEach(([from, to, power]) => put([mix(a[0], b[0], from), mix(a[1], b[1], from)], [mix(a[0], b[0], to), mix(a[1], b[1], to)], z, info, kind, power));
						};
						const shift = ([x, y]) => [x + px, y + py];
						item.base.forEach(({ a, b, order: info, kind }) => add(shift(a), shift(b), clamp(info + slot * 0.12), kind, seen * 1.35));
						[[item.text, item.wrote, 1], [item.sign, item.signed, 1.7]].forEach(([list, done, power]) => {
							list.forEach(({ a, b, at, till }) => {
								if (at >= done) {
									return;
								}
								const part = clamp((done - at) / (till - at));
								// Свежая строка ещё горит.
								const fresh = done < 1 ? Math.exp((at - done) * 9) * 1.5 : 0;
								add(shift(a), shift([mix(a[0], b[0], part), mix(a[1], b[1], part)]), 0, 0, seen * (power + fresh));
							});
						});
						if (item.sealed > 0) {
							const fire = order[papers.indexOf(item)] === 0 ? Math.exp(-holo.press * 2.2) * 1.6 : 0;
							item.seal.forEach(({ a, b, order: info, kind, weight = 1 }) => add(shift(a), shift(b), info, kind, seen * item.sealed * weight * (0.85 + fire)));
						}
					});
					holo.sheet.refresh(data, count);
				};
			},
			paint(holo, ctx) {
				if (holo.grown < 1) {
					return;
				}
				const front = holo.papers[holo.lead];
				const next = holo.papers[(holo.lead + 1) % holo.papers.length];
				// Стекло листа: едва заметная заливка.
				const corners = [[-0.5, -0.707, 0], [0.5, -0.707, 0], [0.5, 0.707, 0], [-0.5, 0.707, 0]].map((point) => holo.project(point));
				const veil = ctx.createLinearGradient(corners[3][0], corners[3][1], corners[1][0], corners[1][1]);
				const calm = 1 - ease(holo.turned * 1.6);
				veil.addColorStop(0, `rgb(124 203 79 / ${(0.075 * calm).toFixed(3)})`);
				veil.addColorStop(1, 'rgb(124 203 79 / 0)');
				ctx.fillStyle = veil;
				ctx.beginPath();
				corners.forEach(([x, y], i) => ctx[i ? 'lineTo' : 'moveTo'](x, y));
				ctx.fill();
				// Название раздела, к которому относится лист.
				const lx = corners[0][0];
				const ly = Math.max(corners[0][1], corners[1][1]);
				const size = wide.matches ? 16 : 13;
				[[front, calm], [next, ease(holo.turned * 1.6 - 0.6)]].forEach(([item, alpha]) => label(ctx, item.title, lx, ly + size * 1.4, alpha * ease(holo.age - 1), { size, align: 'left' }));
				// Перо: искра там, где пишется строка.
				const pen = front.wrote > 0 && front.wrote < 1 ? [front.text, front.wrote] : front.signed > 0 && front.signed < 1 ? [front.sign, front.signed] : null;
				if (pen) {
					const { a, b, at, till } = pen[0].find((item) => item.till >= pen[1]) || pen[0].at(-1);
					const part = clamp((pen[1] - at) / (till - at));
					const [x, y] = holo.project([mix(a[0], b[0], part), mix(a[1], b[1], part), 0]);
					flare(ctx, x, y, 20, TONES.green, 0.85);
					const turn = random(0, Math.PI * 2);
					arc(holo, ctx, 'pen', [x, y], [x + Math.cos(turn) * 13, y + Math.sin(turn) * 13], { width: 0.6, forks: 1, ends: 0, sway: 0.2 });
				}
				// Печать: вспышка и разряды от краёв.
				if (holo.press < 0.7) {
					const [x, y] = holo.project([...SEAL.at, 0]);
					const power = 1 - holo.press / 0.7;
					flare(ctx, x, y, 110, TONES.green, 0.8 * power);
					for (let i = 0; i < 6; i += 1) {
						const turn = (i / 6) * Math.PI * 2 + 0.4;
						const [from, to] = [SEAL.size, SEAL.size * mix(1.5, 2.3, (i * 0.618) % 1)].map((r) => holo.project([SEAL.at[0] + Math.cos(turn) * r, SEAL.at[1] + Math.sin(turn) * r, 0]));
						arc(holo, ctx, `seal${i}`, from, to, { power, width: 0.9, forks: 1, ends: 0 });
					}
				}
			},
		},

		// Контакты: опора, от которой провод идёт к телефону.
		wire: {
			setup(holo) {
				holo.still = true;
				holo.stage = holo.host;
				holo.aimed = [0, 0];
			},
			shown: (holo) => ringing(holo),
		},

		// 404: провод оборван, пока его не замкнут.
		broken: {
			frame: () => (wide.matches ? [0.1, 0.98, 0.1, 0.92] : [0.02, 0.98, 0.06, 0.94]),
			setup(holo) {
				holo.flow = 0;
				holo.limit = 0.88;
				mend(holo);
			},
			step(holo, dt) {
				if (holo.closed) {
					holo.grown = Math.min(1, holo.grown + dt * 1.5);
					holo.flow = Math.min(1.4, holo.flow + dt * 1.4);
				} else {
					holo.grown = Math.min(holo.grown, holo.limit);
				}
			},
			paint(holo, ctx) {
				const [from, to] = holo.shape.marks.gap.map((point) => holo.project(point));
				if (holo.closed || holo.grown < holo.limit) {
					holo.lamp[3] = Math.max(0, holo.lamp[3] - 0.03);
					return;
				}
				const middle = [(from[0] + to[0]) / 2, (from[1] + to[1]) / 2];
				const span = Math.hypot(to[0] - from[0], to[1] - from[1]);
				holo.lamp = [...holo.shape.marks.gap[0].map((value, i) => (value + holo.shape.marks.gap[1][i]) / 2), 0.5];
				const near = holo.cursor ? 1 - clamp(Math.hypot(holo.cursor[0] - middle[0], holo.cursor[1] - middle[1]) / Math.max(150, span * 4)) : 0;
				// Концы искрят; чем ближе курсор, тем дальше тянется дуга.
				[from, to].forEach((end, i) => {
					const goal = near > 0 ? holo.cursor : middle;
					const part = near > 0 ? mix(0.25, 1, near) : random(0.15, 0.5);
					const tip = [mix(end[0], goal[0], part), mix(end[1], goal[1], part)];
					if (near > 0 || Math.sin(holo.time * (7 + i) + i * 2) > 0.2) {
						arc(holo, ctx, i, end, tip, { power: mix(0.55, 1, near), forks: 2, width: mix(0.7, 1.4, near), ends: 14 });
					}
				});
				if (near > 0.72) {
					holo.reconnect?.();
				}
			},
		},
	};
	// Высоковольтные испытания: тот же лист, но в объёме между шарами разрядника бьёт дуга.
	const spark = testing((holo) => holo.shape.marks.tops);
	MODES.probe = {
		...MODES.plan,
		frame: spark.frame,
		paint: spark.paint,
		setup(holo) {
			MODES.plan.setup(holo);
			spark.setup(holo);
		},
		step(holo, dt) {
			MODES.plan.step(holo, dt);
			if (holo.lift < 1) {
				holo.on = 0;
				holo.off = 0.4;
			}
			spark.step(holo, holo.lift < 1 ? 0 : dt);
			if (holo.lift < 1) {
				holo.power = Math.max(0, holo.power - dt * 6);
				holo.trail = Math.max(0, holo.trail - dt * 3);
			}
		},
	};


	/* ---------- 6. Контакты: провод к телефону ---------- */
	const ringing = (holo) => {
		const page = document.querySelector('.site-main');
		const numbers = [...document.querySelectorAll('.contacts__big')];
		if (!page || !numbers.length) {
			return;
		}
		const NS = 'http://www.w3.org/2000/svg';
		const svg = document.createElementNS(NS, 'svg');
		svg.setAttribute('class', 'phone-wire');
		svg.setAttribute('aria-hidden', 'true');
		const path = document.createElementNS(NS, 'path');
		// На тёмной шапке провод светлый, на белом разделе — тёмно-зелёный.
		svg.innerHTML = '<defs><linearGradient id="phone-wire" gradientUnits="userSpaceOnUse" x1="0" x2="0" y1="0"><stop stop-color="#7ccb4f" stop-opacity="0.55"/><stop stop-color="#7ccb4f" stop-opacity="0.55"/><stop stop-color="#3f7a22" stop-opacity="0.6"/></linearGradient></defs>';
		path.setAttribute('stroke', 'url(#phone-wire)');
		svg.append(path);
		page.append(svg);
		const head = holo.host.closest('.page-head');
		let route = [];
		const lay = () => {
			if (!holo.camera) {
				return;
			}
			const base = page.getBoundingClientRect();
			const frame = holo.host.getBoundingClientRect();
			const goal = numbers[0].getBoundingClientRect();
			// Нижний ближний подвес: провод спускается от него.
			const hook = holo.shape.marks.hooks.map((point) => holo.project(point)).reduce((best, point) => (point[1] - point[0] * 0.4 > best[1] - best[0] * 0.4 ? point : best));
			const from = [frame.left - base.left + hook[0], frame.top - base.top + hook[1]];
			const to = [goal.right - base.left + 4, goal.bottom - base.top + 5];
			const start = goal.left - base.left;
			const edge = head.getBoundingClientRect().bottom - base.top;
			svg.setAttribute('viewBox', `0 0 ${base.width} ${base.height}`);
			svg.style.height = `${base.height}px`;
			const side = base.width - 12;
			const run = clamp((from[0] - to[0]) * 0.75, 20, 190);
			path.setAttribute('d', wide.matches
				? `M${from[0]} ${from[1]}C${from[0] - 0.15 * run} ${mix(from[1], to[1], 0.75)} ${to[0] + run} ${to[1]} ${to[0]} ${to[1]}L${start} ${to[1]}`
				: `M${from[0]} ${from[1]}C${from[0] + 20} ${edge - 10} ${side} ${edge - 40} ${side} ${edge + 40}L${side} ${to[1] - 14}Q${side} ${to[1]} ${side - 14} ${to[1]}L${start} ${to[1]}`);
			const length = path.getTotalLength();
			route = Array.from({ length: Math.ceil(length / 7) + 1 }, (_, i) => {
				const { x, y } = path.getPointAtLength(Math.min(length, i * 7));
				return [x, y, y < edge];
			});
			svg.querySelector('linearGradient').setAttribute('y2', base.height);
			svg.querySelectorAll('stop').forEach((stop, i) => stop.setAttribute('offset', i ? edge / base.height : 0));
		};
		const send = () => {
			lay();
			const base = page.getBoundingClientRect();
			if (!route.length || base.bottom < 0) {
				return;
			}
			const speed = Math.max(0.75, (route.length * 7) / 1500);
			const reach = 170;
			const total = route.length * 7;
			let rang = false;
			energy.overlay.add((ctx, age) => {
				const front = Math.min(route.length - 1, Math.floor((age * speed) / 7));
				const back = Math.max(0, Math.floor((age * speed - reach) / 7));
				const place = page.getBoundingClientRect();
				const shift = window.scrollY - scrolled;
				const part = route.slice(back, front + 1).map(([x, y, dark], i, all) => {
					const push = Math.sin((Math.PI * i) / Math.max(1, all.length - 1)) * random(-3.5, 3.5);
					return [place.left + x + push, place.top + shift + y + push, dark];
				});
				[true, false].forEach((dark) => {
					const points = part.filter((point) => point[2] === dark);
					ctx.globalCompositeOperation = dark ? 'lighter' : 'source-over';
					stroke(ctx, points, dark ? TONES.green : TONES.light, 1.2, 1);
				});
				const tip = part.at(-1);
				if (tip && front < route.length - 1) {
					flare(ctx, tip[0], tip[1], 24, tip[2] ? TONES.green : TONES.light, tip[2] ? 0.9 : 0.35);
				}
				if (!rang && age * speed > total - numbers[0].offsetWidth) {
					rang = true;
					numbers.forEach((number, i) => window.setTimeout(() => energy.charge(number, 1100), i * 260));
				}
				return age * speed < total + reach;
			});
			const scrolled = window.scrollY;
		};
		new ResizeObserver(() => {
			holo.framed = null;
			window.requestAnimationFrame(() => window.requestAnimationFrame(lay));
		}).observe(page);
		holo.send = send;
		let timer = 0;
		const loop = () => {
			if (!holo.paused && !document.hidden) {
				send();
			}
			timer = window.setTimeout(loop, random(6500, 9500));
		};
		window.setTimeout(loop, 2300);
		numbers[0].addEventListener('pointerenter', (event) => {
			if (event.pointerType === 'mouse') {
				window.clearTimeout(timer);
				timer = window.setTimeout(loop, 7000);
				send();
			}
		});
	};

	/* ---------- 7. 404: замкнуть линию ---------- */
	const mend = (holo) => {
		const head = holo.host.closest('.page-head');
		const button = document.querySelector('[data-mend]');
		document.documentElement.classList.add('is-cut');
		holo.reconnect = () => {
			if (holo.closed) {
				return;
			}
			holo.closed = true;
			document.documentElement.classList.remove('is-cut');
			head.classList.add('is-powered');
			const [a, b] = holo.shape.marks.gap;
			holo.strike(a.map((value, i) => (value + b[i]) / 2));
			if (button) {
				button.hidden = true;
				const status = document.querySelector('[data-mend-status]');
				if (status) {
					status.textContent = status.dataset.mendStatus;
				}
			}
			// Напряжение доходит до ссылок на разделы.
			const box = holo.host.getBoundingClientRect();
			const [x, y] = holo.project(a);
			document.querySelectorAll('.link-list--grid .link-list__link').forEach((link, i) => {
				window.setTimeout(() => {
					const goal = link.getBoundingClientRect();
					if (i < 3 && goal.top < window.innerHeight) {
						energy.jump([box.left + x, box.top + y], [goal.left + 20, goal.top + goal.height / 2], TONES.green, { forks: 3, width: 1 });
					}
					energy.charge(link, 900);
				}, 350 + i * 130);
			});
		};
		if (button) {
			button.hidden = false;
			button.addEventListener('click', () => holo.reconnect());
		}
		// На телефоне — касанием самого рисунка.
		holo.host.addEventListener('click', () => holo.reconnect());
	};

	/* ---------- 8. Запуск ---------- */
	document.querySelectorAll('[data-holo]').forEach((host) => new Holo(host));

	// Пауза: движение дольше пяти секунд посетитель может остановить (WCAG 2.2.2).
	document.querySelectorAll('[data-holo-pause]').forEach((button) => {
		const zone = button.closest('.page-head, [data-build], .project-media');
		const holos = [...zone.querySelectorAll('[data-holo]')].map((host) => host.holo).filter(Boolean);
		if (!holos.length) {
			return;
		}
		button.hidden = false;
		button.addEventListener('click', () => {
			const paused = button.getAttribute('aria-pressed') !== 'true';
			button.setAttribute('aria-pressed', String(paused));
			holos.forEach((holo) => holo.pause(paused));
			zone.storm?.pause(paused);
		});
	});
})();
