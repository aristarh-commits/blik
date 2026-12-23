/**
 * БЛИК+ — знак в подвале: логотип из чёрного стекла, по которому идёт ток и свет.
 *
 * Что происходит: ток заполняет ленты знака, с острия зелёной стрелки уходит
 * волной через буквы и зажигает плюс. Дальше сцена живёт спокойно: блик медленно
 * ходит по граням букв, раз в несколько секунд проходит новый импульс, а за
 * курсором движется свет — он проявляет стекло и чертёжную сетку подвала.
 *
 * Как устроено: WebGL 2, один прямоугольник и один шейдер, без библиотек.
 * Контуры берутся из SVG-логотипа, который уже стоит в подвале (inc/logo.php),
 * — второй копии логотипа здесь нет. По контурам один раз считается поле
 * расстояний: из него шейдер получает грани, края и свечение.
 *
 * Файл подключает main.js (раздел 13), когда подвал близко к экрану.
 * Без WebGL 2 остаётся обычный SVG. При «уменьшить движение» — один
 * неподвижный кадр. Вне экрана ничего не рисуется; если устройство не
 * успевает, падает чёткость, а затем сцена останавливается на готовом кадре.
 */
(() => {
	'use strict';

	const mark = document.querySelector('[data-footer-mark]');
	const footer = mark?.closest('.site-footer');
	const logo = mark?.querySelector('.logo');
	if (!footer || !logo) {
		return;
	}

	const canvas = document.createElement('canvas');
	canvas.className = 'site-footer__light';
	canvas.setAttribute('aria-hidden', 'true');
	const gl = canvas.getContext('webgl2', { antialias: false, depth: false });
	if (!gl) {
		return;
	}

	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const PAD = 10; // Поле вокруг логотипа в карте расстояний, в единицах логотипа (ширина 272).
	const view = logo.viewBox.baseVal;

	/* ---------- Шейдеры ---------- */
	const vertexSource = `#version 300 es
void main() {
	vec2 p = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
	gl_Position = vec4(p * 2.0 - 1.0, 0.0, 1.0);
}`;

	// Все размеры — в единицах логотипа, y вниз. Цвет считаем в линейном свете.
	const fragmentSource = `#version 300 es
precision highp float;

uniform sampler2D uShape;  // Расстояние до края, внутри > 0: зелёная лента, стальная лента, буквы, плюс.
uniform sampler2D uFlow;   // Координаты вдоль и поперёк лент: зелёная (t, v), стальная (t, v).
uniform vec2 uSize;        // Холст, px.
uniform vec3 uView;        // Единиц в одном px; левый верхний угол холста.
uniform vec4 uBox;         // Прямоугольник карты расстояний.
uniform vec4 uGrid;        // Чертёжная сетка: сдвиг x, y; шаг; толщина — в px холста.
uniform vec2 uPlus;        // Центр плюса.
uniform vec2 uTip;         // Остриё зелёной стрелки.
uniform float uTime;
uniform vec4 uHead;        // Импульс: по зелёной ленте, по стальной, x волны в буквах, сила волны.
uniform vec4 uLit;         // Что уже под током: ленты до t, буквы до x, плюс (яркость).
uniform vec3 uKey;         // Главный свет: x, y, сила.
uniform vec3 uCursor;      // Свет за курсором: x, y, сила.
out vec4 outColor;

const vec3 ENERGY = vec3(0.202, 0.597, 0.078); // #7ccb4f
const vec3 HOT = vec3(0.72, 1.0, 0.46);
const vec3 WARM = vec3(1.0, 0.985, 0.95);

float hash(vec2 p) {
	p = fract(p * vec2(123.34, 456.21));
	p += dot(p, p + 45.32);
	return fract(p.x * p.y);
}

// Тонкая линия на глубине at от края, шириной width.
float edgeLine(float d, float at, float width) {
	float x = (d - at) / width;
	return exp(-x * x);
}

// Кромка, повёрнутая к источнику света: ярче рядом с ним и с его стороны.
float facing(vec2 p, vec2 outward, vec2 at, float reach) {
	vec2 to = at - p;
	float fall = 1.0 / (1.0 + dot(to, to) / (reach * reach));
	return fall * pow(max(dot(outward, to) / (length(to) + 4.0), 0.0), 1.4);
}

// Блик на стекле: косая полоса, с одной стороны резкая, с другой тает.
float glare(vec2 p, float x, float width) {
	float q = p.x + p.y * 0.42 - x;
	return smoothstep(0.35, -0.35, q) * exp(min(q, 0.0) / width);
}

// Световоды в ленте: пять тонких нитей, по ним бегут огни.
float fibres(vec2 flow, float speed) {
	float sum = 0.0;
	for (int i = 0; i < 5; i += 1) {
		float k = float(i);
		float x = (flow.y - (k - 2.0) * 1.75 - 0.5 * sin(flow.x * 5.0 + k * 1.7)) / 0.17;
		float run = 0.5 + 0.5 * sin(6.2832 * (flow.x * 0.9 - uTime * speed * (0.8 + 0.17 * k) + k * 0.37));
		sum += exp(-x * x) * (0.10 + pow(run, 14.0));
	}
	return sum * smoothstep(0.0, 0.05, flow.x) * smoothstep(1.0, 0.94, flow.x);
}

void main() {
	vec2 frag = vec2(gl_FragCoord.x, uSize.y - gl_FragCoord.y);
	vec2 p = uView.yz + frag * uView.x;
	vec2 uv = (p - uBox.xy) / uBox.zw;
	vec4 s = texture(uShape, uv);

	float px = uView.x;
	vec4 cover = clamp(s / px + 0.5, 0.0, 1.0);
	cover.g *= 1.0 - cover.r; // Зелёная лента лежит поверх стальной.
	float alpha = min(1.0, cover.r + cover.g + cover.b + cover.a);

	vec3 color = vec3(0);

	if (alpha > 0.0) {
		vec4 pick = cover / (cover.r + cover.g + cover.b + cover.a);
		float d = max(dot(s, pick), 0.0);

		// Куда смотрит край — по градиенту поля расстояний.
		vec2 e = vec2(0.6, 0.0);
		vec2 outward = -vec2(
			dot(texture(uShape, uv + e.xy / uBox.zw) - texture(uShape, uv - e.xy / uBox.zw), pick),
			dot(texture(uShape, uv + e.yx / uBox.zw) - texture(uShape, uv - e.yx / uBox.zw), pick)
		) / (2.0 * e.x);

		// Стекло: яркая кромка снаружи и вторая, бледная, в толще — на обратной стороне.
		float thin = max(0.20, px * 0.9);
		float outer = edgeLine(d, thin * 0.7, thin);
		float inner = edgeLine(d, 1.2, 0.17);
		float sky = max(-outward.y, 0.0);

		float key = uKey.z * (outer * facing(p, outward, uKey.xy, 62.0) + inner * 0.10 * facing(p, -outward, uKey.xy, 40.0));
		float cursor = uCursor.z * (outer * facing(p, outward, uCursor.xy, 26.0) * 1.5 + inner * 0.35 * facing(p, -outward, uCursor.xy, 22.0));
		vec2 toCursorP = p - uCursor.xy;
		float pool = uCursor.z * exp(-dot(toCursorP, toCursorP) / 260.0);
		float shine = uKey.z * (glare(p, uKey.x + 16.0, 20.0) + 0.5 * glare(p, uKey.x + 21.5, 1.3));

		/* Буквы: чёрное стекло */
		float awake = smoothstep(uLit.z + 6.0, uLit.z - 10.0, p.x);
		float along = p.x - uHead.z;
		float front = uHead.w * (exp(-along * along / 26.0) + step(along, 0.0) * 0.5 * exp(min(along, 0.0) / 15.0));
		float height = smoothstep(62.0, 14.0, p.y);
		vec3 glass = vec3(0.0058, 0.0070, 0.0065) * mix(0.62, 1.25, height);
		glass += WARM * outer * sky * 0.05;
		glass += WARM * outer * 0.010;
		glass += WARM * awake * (key * 0.62 + shine * 0.036 * mix(0.25, 1.0, height));
		glass += WARM * (cursor * 0.85 + pool * 0.022);
		glass += ENERGY * uLit.w * (outer * facing(p, outward, uPlus, 34.0) * 1.3 + 0.020 * exp(-dot(p - uPlus, p - uPlus) / 700.0));
		glass += ENERGY * smoothstep(0.7, 1.0, uLit.x) * outer * facing(p, outward, uTip, 24.0) * 1.1;
		glass += mix(ENERGY, HOT, 0.5) * front * (outer * 1.7 + exp(-d / 0.8) * 0.30 + 0.018);

		/* Ленты: сатин, внутри — световоды */
		vec4 flow = texture(uFlow, uv);
		float onG = smoothstep(uLit.x + 0.015, uLit.x - 0.05, flow.x);
		float onS = smoothstep(uLit.y + 0.015, uLit.y - 0.05, flow.z);
		float tailG = flow.x - uHead.x;
		float tailS = flow.z - uHead.y;
		float pulseG = exp(-tailG * tailG / 0.0014) + step(tailG, 0.0) * 0.4 * exp(min(tailG, 0.0) / 0.11);
		float pulseS = exp(-tailS * tailS / 0.0014) + step(tailS, 0.0) * 0.4 * exp(min(tailS, 0.0) / 0.11);

		// Лента перегибается: свет вдоль неё то гаснет, то вспыхивает; поперёк — мягкий валик.
		float foldG = 0.5 + 0.5 * cos((flow.x - 0.16) * 11.0);
		float foldS = 0.5 + 0.5 * cos((flow.z - 0.60) * 8.0);
		float rollG = exp(-pow((flow.y + 1.6) / 3.0, 2.0));
		float rollS = exp(-pow((flow.w - 1.6) / 3.0, 2.0));

		vec3 green = ENERGY * 0.022 + ENERGY * outer * (0.05 + sky * 0.12);
		green += onG * (mix(vec3(0.014, 0.085, 0.008), vec3(0.135, 0.455, 0.050), smoothstep(0.0, 1.0, foldG * 0.72 + rollG * 0.28)) + HOT * rollG * foldG * foldG * 0.16 + WARM * shine * 0.05);
		green += onG * HOT * (fibres(flow.xy, 0.34) * 0.46 + outer * (0.10 + sky * 0.45 + key * 0.5));
		green += HOT * pulseG * (0.34 + 0.5 * rollG + outer * 0.7);
		green += WARM * (cursor * 0.8 + pool * 0.05);

		vec3 steel = vec3(0.0085, 0.0098, 0.0092) + WARM * outer * (0.014 + sky * 0.05);
		steel += onS * vec3(0.95, 1.0, 0.96) * (mix(0.014, 0.34, foldS * foldS) * (0.45 + 0.55 * rollS) + foldS * foldS * rollS * 0.20 + shine * 0.05);
		steel += onS * WARM * (fibres(flow.zw + vec2(0.4, 0.0), 0.26) * 0.12 + outer * (0.06 + sky * 0.35 + key * 0.6));
		steel += WARM * pulseS * (0.26 + 0.4 * rollS + outer * 0.6);
		steel += WARM * (cursor * 0.9 + pool * 0.05);
		float under = max(-s.r, 0.0); // Зелёная лента бросает на стальную тень и отсвет.
		steel *= 1.0 - 0.75 * exp(-under / 1.6);
		steel += ENERGY * onG * exp(-under / 3.0) * 0.07;

		/* Плюс: светящаяся панель */
		float core = smoothstep(0.0, 3.4, d);
		vec3 plus = ENERGY * (0.024 + outer * (0.05 + sky * 0.14)) + WARM * (cursor * 0.5 + pool * 0.03);
		plus += uLit.w * (mix(ENERGY * 1.05, vec3(1.15, 1.9, 0.72), core * core * 0.8) + HOT * outer * 0.2);

		color = green * pick.r + steel * pick.g + glass * pick.b + plus * pick.a;
	}

	/* Свет в воздухе: складывается с фоном подвала */
	vec2 toPlus = p - uPlus;
	vec2 toSign = (p - vec2(24.0, 32.0)) * vec2(1.0, 0.85);
	float along = p.x - uHead.z;
	vec3 air = ENERGY * uLit.w * (exp(min(s.a, 0.0) / 2.6) * 0.075 + 0.034 / (1.0 + dot(toPlus, toPlus) / 150.0) - 0.0012);
	air += ENERGY * smoothstep(0.0, 1.0, uLit.x) * (exp(min(s.r, 0.0) / 2.4) * 0.028 + 0.013 / (1.0 + dot(toSign, toSign) / 380.0) - 0.0005);
	air = max(air, 0.0);
	air += mix(ENERGY, HOT, 0.3) * uHead.w * exp(min(s.b, 0.0) / 1.5) * exp(-along * along / 60.0) * 0.16;

	// Импульс вырывается с острия стрелки к буквам.
	vec2 jet = p - vec2(uHead.z, uTip.y);
	float gap = smoothstep(uTip.x - 2.0, uTip.x + 3.0, p.x) * smoothstep(76.0, 66.0, p.x);
	air += HOT * uHead.w * gap * exp(-abs(jet.y) / 0.32) * (exp(-jet.x * jet.x / 30.0) + step(jet.x, 0.0) * 0.5 * exp(min(jet.x, 0.0) / 10.0)) * 0.9;

	// Сетка подвала проявляется там, куда падает свет.
	vec2 cell = mod(frag + uGrid.xy, uGrid.z);
	float line = 1.0 - min(step(uGrid.w, cell.x), step(uGrid.w, cell.y));
	vec2 toKey = (p - uKey.xy) / 40.0;
	vec2 toCursor = (p - uCursor.xy) / 20.0;
	float seen = uKey.z * 0.35 * exp(-dot(toKey, toKey)) + uCursor.z * exp(-dot(toCursor, toCursor)) + uLit.w * 0.5 * exp(-dot(toPlus, toPlus) / 900.0);
	air += mix(ENERGY, WARM, 0.25) * line * seen * 0.055;
	air += WARM * uCursor.z * 0.006 * exp(-dot(toCursor, toCursor));

	// К верхнему краю холста свет сходит на нет, без видимой границы.
	air *= smoothstep(0.0, 0.22, frag.y / uSize.y);

	color = 1.0 - exp(-color * 1.35);
	air = 1.0 - exp(-air * 1.35);
	vec3 rgb = pow(color, vec3(1.0 / 2.2)) * alpha;
	rgb += (pow(air + 0.0012, vec3(1.0 / 2.2)) - pow(0.0012, 1.0 / 2.2)) * (1.0 - alpha);
	rgb += (hash(frag + fract(uTime) * 61.0) - 0.5) / 255.0; // Без шума на тёмном видны полосы.
	outColor = vec4(max(rgb, 0.0), alpha);
}`;

	const program = gl.createProgram();
	[
		[gl.VERTEX_SHADER, vertexSource],
		[gl.FRAGMENT_SHADER, fragmentSource],
	].forEach(([type, source]) => {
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
	gl.bindVertexArray(gl.createVertexArray());

	const uniforms = {};
	const uniform = (name, ...values) => {
		uniforms[name] ??= gl.getUniformLocation(program, name);
		gl[`uniform${values.length}f`](uniforms[name], ...values);
	};

	/* ---------- Контуры логотипа → карта расстояний ---------- */
	const box = { x: -PAD, y: -PAD, w: view.width + PAD * 2, h: view.height + PAD * 2 };

	// <use> → контур и его положение в единицах логотипа.
	const shapeOf = (use) => {
		const path = document.querySelector(use.getAttribute('href'));
		const place = logo.getScreenCTM().inverse().multiply(use.getScreenCTM());
		const own = path.transform.baseVal.consolidate();
		return { path, d: new Path2D(path.getAttribute('d')), m: own ? place.multiply(own.matrix) : place };
	};

	// Квадраты расстояний вдоль одной строки или столбца (Felzenszwalb, Huttenlocher).
	const spread = (grid, offset, stride, length, f, v, z) => {
		v[0] = 0;
		z[0] = -Infinity;
		z[1] = Infinity;
		f[0] = grid[offset];
		for (let q = 1, k = 0; q < length; q += 1) {
			f[q] = grid[offset + q * stride];
			let edge;
			do {
				const r = v[k];
				edge = (f[q] - f[r] + q * q - r * r) / (q - r) / 2;
			} while (edge <= z[k] && (k -= 1) > -1);
			k += 1;
			v[k] = q;
			z[k] = edge;
			z[k + 1] = Infinity;
		}
		for (let q = 0, k = 0; q < length; q += 1) {
			while (z[k + 1] < q) {
				k += 1;
			}
			const r = v[k];
			grid[offset + q * stride] = f[r] + (q - r) * (q - r);
		}
	};

	const distances = (coverage, width, height) => {
		const size = Math.max(width, height);
		const outer = new Float64Array(width * height);
		const inner = new Float64Array(width * height);
		const f = new Float64Array(size);
		const v = new Uint16Array(size);
		const z = new Float64Array(size + 1);
		for (let i = 0; i < outer.length; i += 1) {
			const a = coverage[i * 4 + 3] / 255;
			outer[i] = a === 0 ? 1e12 : Math.max(0, 0.5 - a) ** 2;
			inner[i] = a === 1 ? 1e12 : Math.max(0, a - 0.5) ** 2;
		}
		[outer, inner].forEach((grid) => {
			for (let x = 0; x < width; x += 1) {
				spread(grid, x, width, height, f, v, z);
			}
			for (let y = 0; y < height; y += 1) {
				spread(grid, y * width, 1, width, f, v, z);
			}
		});
		const field = outer.map((value, i) => Math.sqrt(inner[i]) - Math.sqrt(value));
		// Лёгкое сглаживание (1-2-1 по обеим осям): без него на дугах заметны ступеньки.
		[
			[1, width],
			[width, 1],
		].forEach(([near, across]) => {
			const lines = (width * height) / (near === 1 ? width : height);
			const length = near === 1 ? width : height;
			for (let line = 0; line < lines; line += 1) {
				let at = line * across;
				let previous = field[at];
				for (let i = 1; i < length - 1; i += 1) {
					at += near;
					const own = field[at];
					field[at] = (previous + 2 * own + field[at + near]) / 4;
					previous = own;
				}
			}
		});
		return field;
	};

	// Карты считаем частями и отдаём управление между ними: прокрутка не дёргается.
	const breathe = () => new Promise((resolve) => setTimeout(resolve));

	const upload = (unit, width, height, data) => {
		gl.activeTexture(gl.TEXTURE0 + unit);
		gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
		gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA16F, width, height, 0, gl.RGBA, gl.FLOAT, data);
		[gl.TEXTURE_MIN_FILTER, gl.TEXTURE_MAG_FILTER].forEach((key) => gl.texParameteri(gl.TEXTURE_2D, key, gl.LINEAR));
		[gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach((key) => gl.texParameteri(gl.TEXTURE_2D, key, gl.CLAMP_TO_EDGE));
	};

	const buildShapes = async (groups, density) => {
		const width = Math.round(box.w * density);
		const height = Math.round(box.h * density);
		const data = new Float32Array(width * height * 4).fill(-PAD);
		const sheet = document.createElement('canvas');

		for (const [channel, uses] of groups.entries()) {
			await breathe();
			// Считаем только вокруг фигуры: так в несколько раз быстрее.
			const area = logo.getBoundingClientRect();
			const unit = view.width / area.width;
			const rects = uses.map((use) => use.getBoundingClientRect());
			const left = Math.max(0, Math.floor(((Math.min(...rects.map((r) => r.left)) - area.left) * unit - PAD - box.x) * density));
			const top = Math.max(0, Math.floor(((Math.min(...rects.map((r) => r.top)) - area.top) * unit - PAD - box.y) * density));
			const right = Math.min(width, Math.ceil(((Math.max(...rects.map((r) => r.right)) - area.left) * unit + PAD - box.x) * density));
			const bottom = Math.min(height, Math.ceil(((Math.max(...rects.map((r) => r.bottom)) - area.top) * unit + PAD - box.y) * density));
			const w = right - left;
			const h = bottom - top;

			sheet.width = w;
			sheet.height = h;
			const ctx = sheet.getContext('2d', { willReadFrequently: true });
			uses.map(shapeOf).forEach(({ d, m }) => {
				ctx.setTransform(
					m.a * density,
					m.b * density,
					m.c * density,
					m.d * density,
					(m.e - box.x) * density - left,
					(m.f - box.y) * density - top
				);
				ctx.fill(d);
			});

			const field = distances(ctx.getImageData(0, 0, w, h).data, w, h);
			for (let y = 0; y < h; y += 1) {
				for (let x = 0; x < w; x += 1) {
					data[((y + top) * width + x + left) * 4 + channel] = Math.max(-PAD, field[y * w + x] / density);
				}
			}
		}
		upload(0, width, height, data);
	};

	// Координаты внутри лент: t — доля пути по средней линии, v — расстояние от неё.
	const buildFlow = async (lines) => {
		const density = 1.5;
		const steps = 72;
		const width = Math.round(box.w * density);
		const height = Math.round(box.h * density);
		const data = new Float32Array(width * height * 4);
		const limit = Math.ceil((60 - box.x) * density); // Правее знака лент нет.
		const ends = [];
		for (const [line, { path, m }] of lines.entries()) {
			const total = path.getTotalLength();
			const points = Array.from({ length: steps + 1 }, (_, i) => {
				const point = path.getPointAtLength((total * i) / steps);
				return [m.a * point.x + m.e, m.d * point.y + m.f];
			});
			for (let y = 0; y < height; y += 1) {
				if (y % 32 === 0) {
					await breathe();
				}
				for (let x = 0; x < limit; x += 1) {
					const px = (x + 0.5) / density + box.x;
					const py = (y + 0.5) / density + box.y;
					let best = Infinity;
					let t = 0;
					let v = 0;
					for (let i = 0; i < steps; i += 1) {
						const [ax, ay] = points[i];
						const dx = points[i + 1][0] - ax;
						const dy = points[i + 1][1] - ay;
						const k = Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / (dx * dx + dy * dy)));
						const ox = px - ax - dx * k;
						const oy = py - ay - dy * k;
						const distance = ox * ox + oy * oy;
						if (distance < best) {
							best = distance;
							t = (i + k) / steps;
							v = Math.sqrt(distance) * Math.sign(dx * oy - dy * ox);
						}
					}
					const at = (y * width + x) * 4 + line * 2;
					data[at] = t;
					data[at + 1] = v;
				}
			}
			ends.push(points[steps]);
		}
		upload(1, width, height, data);
		return ends;
	};

	/* ---------- Размер и положение холста ---------- */
	// Холст — во всю ширину подвала, чтобы свет не обрезался по краям контейнера.
	let quality = 1;
	const resize = () => {
		const area = logo.getBoundingClientRect();
		const base = footer.getBoundingClientRect();
		const unit = view.width / area.width;
		const rise = area.height * 0.55;
		const height = Math.ceil(base.bottom - area.top + rise);
		const ratio = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(3.2e6 / (base.width * height))) * quality;

		canvas.style.height = `${height}px`;
		canvas.width = Math.round(base.width * ratio);
		canvas.height = Math.round(height * ratio);
		gl.viewport(0, 0, canvas.width, canvas.height);
		uniform('uSize', canvas.width, canvas.height);
		uniform('uView', unit / ratio, (base.left - area.left) * unit, -rise * unit);
		uniform('uGrid', 0, (base.height - height) * ratio, 80 * ratio, Math.max(1, ratio));
	};

	/* ---------- Сценарий ---------- */
	const clamp = (value) => Math.max(0, Math.min(1, value));
	const span = (time, from, to) => clamp((time - from) / (to - from));
	const ease = (x) => (x < 0.5 ? 4 * x ** 3 : 1 - (2 - 2 * x) ** 3 / 2);
	const FAR = -9;      // Импульса нет.
	const PERIOD = 7.5;  // Между импульсами, с.
	const WORD = [36, 214]; // Путь волны: от острия стрелки до плюса.

	const scene = (time) => {
		// Включение: ленты → буквы → плюс.
		const green = ease(span(time, 0.25, 1.55));
		const steel = ease(span(time, 0.5, 1.65));
		const word = span(time, 1.45, 2.45);
		// Плюс загорается как разрядная лампа: два всполоха, затем ровный свет.
		const strike = [
			[2.3, 0.75],
			[2.36, 0.1],
			[2.45, 0.9],
			[2.52, 0.3],
		].reduce((level, [at, value]) => (time > at ? value : level), 0);
		let plus = time > 2.6 ? 1 + 0.55 * Math.exp((2.6 - time) * 2.4) : strike;

		let head = time < 1.75 ? green * 1.12 : FAR;
		let headSteel = time < 1.85 ? steel * 1.12 : FAR;
		let wave = word;

		// Дальше — новый импульс каждые PERIOD секунд.
		const beat = time - PERIOD;
		if (beat > 0) {
			const local = beat % PERIOD;
			head = local < 1.5 ? ease(local / 1.5) * 1.12 : FAR;
			headSteel = local > 0.2 && local < 1.7 ? ease((local - 0.2) / 1.5) * 1.12 : FAR;
			wave = span(local, 1.3, 2.4);
			plus = 1 + (local > 2.3 ? 0.5 * Math.exp((2.3 - local) * 1.7) : 0) + (beat > PERIOD ? 0.5 * Math.exp(-(PERIOD + local - 2.3) * 1.7) : 0);
		}
		const power = wave > 0 && wave < 1 ? Math.sin(Math.PI * wave) ** 0.35 : 0;
		const x = WORD[0] + (WORD[1] - WORD[0]) * wave;

		uniform('uTime', time);
		uniform('uHead', head, headSteel, x, power);
		uniform('uLit', time < 1.75 ? green * 1.1 : 2, time < 1.85 ? steel * 1.1 : 2, time < 2.45 ? x : 400, plus * (1 + 0.025 * Math.sin(time * 1.9)));
		// Главный свет ведёт за собой волну, потом медленно ходит вдоль букв.
		const roam = 138 - 96 * Math.cos((time - 2.45) * 0.42 + 2.55);
		const settle = ease(span(time, 1.45, 3.6));
		uniform('uKey', x + (roam - x) * settle, 6 + 7 * Math.sin(time * 0.31), ease(span(time, 1.4, 2.6)));
		uniform('uCursor', pointer.x, pointer.y, pointer.power);
		gl.drawArrays(gl.TRIANGLES, 0, 3);
	};

	/* ---------- Курсор ---------- */
	const pointer = { x: 140, y: 38, power: 0, toX: 140, toY: 38, to: 0 };
	footer.addEventListener('pointermove', (event) => {
		if (event.pointerType !== 'mouse') {
			return;
		}
		const area = logo.getBoundingClientRect();
		const unit = view.width / area.width;
		pointer.toX = (event.clientX - area.left) * unit;
		pointer.toY = (event.clientY - area.top) * unit;
		if (pointer.power < 0.02) {
			pointer.x = pointer.toX;
			pointer.y = pointer.toY;
		}
		pointer.to = 1;
	});
	footer.addEventListener('pointerleave', () => {
		pointer.to = 0;
	});

	/* ---------- Запуск ---------- */
	const STILL = 5.2; // Кадр, на котором сцена полностью горит.
	let time = 0;
	let last = 0;
	let frame = 0;
	let visible = false;
	let frozen = false;
	let slow = 0;
	let counted = 0;
	let before = null;   // Чёткость и время кадра до последнего снижения.
	let settled = false; // Чёткость подобрана.

	// Не успеваем за экраном — рисуем мельче. Если стало не быстрее (экран сам
	// идёт на 30 кадрах, как телефон в экономии заряда), возвращаем чёткость.
	const adapt = (average) => {
		if (average > 24 && !settled) {
			if (before && average > before.average * 0.85) {
				settled = true;
				quality = before.quality;
			} else if (quality > 0.5) {
				before = { quality, average };
				quality = Math.max(0.5, quality * 0.75);
			} else {
				settled = true;
			}
			resize();
		} else if (average > 45) {
			// Совсем слабое устройство: один чёткий неподвижный кадр.
			frozen = true;
			quality = 1;
			resize();
		}
	};

	const tick = (now) => {
		frame = requestAnimationFrame(tick);
		const real = last ? now - last : 16;
		last = now;
		const step = Math.min(real, 50) / 1000;
		time += step;

		const follow = 1 - Math.exp(-step * 7);
		pointer.x += (pointer.toX - pointer.x) * follow;
		pointer.y += (pointer.toY - pointer.y) * follow;
		pointer.power += (pointer.to - pointer.power) * (1 - Math.exp(-step * 4));

		if (real < 250) {
			slow += real;
			counted += 1;
		}
		if (counted === 45) {
			adapt(slow / counted);
			slow = 0;
			counted = 0;
		}
		if (frozen) {
			run();
		} else {
			scene(time);
		}
	};

	const run = () => {
		cancelAnimationFrame(frame);
		frame = 0;
		last = 0;
		if (gl.isContextLost()) {
			return;
		}
		if (frozen || reduceMotion.matches) {
			pointer.power = 0;
			scene(STILL);
			return;
		}
		scene(time);
		if (visible) {
			frame = requestAnimationFrame(tick);
		}
	};

	const start = async () => {
		mark.classList.add('is-live'); // SVG скрыт, но по-прежнему держит место.
		const letters = [...logo.querySelectorAll('.logo__letter')];
		const green = logo.querySelector('.logo__g');
		const steel = logo.querySelector('.logo__d');
		const density = Math.max(3, Math.min(5.5, (logo.getBoundingClientRect().width / view.width) * Math.min(window.devicePixelRatio || 1, 2)));
		await buildShapes([[green], [steel], letters.filter((el) => !el.matches('.logo__plus')), letters.filter((el) => el.matches('.logo__plus'))], density);

		const line = (id, use) => ({ path: document.getElementById(id), m: shapeOf(use).m });
		const [tip] = await buildFlow([line('blik-gl', green), line('blik-dl', steel)]);

		const plus = logo.querySelector('.logo__plus').getBoundingClientRect();
		const area = logo.getBoundingClientRect();
		const unit = view.width / area.width;
		gl.uniform1i(gl.getUniformLocation(program, 'uShape'), 0);
		gl.uniform1i(gl.getUniformLocation(program, 'uFlow'), 1);
		uniform('uBox', box.x, box.y, box.w, box.h);
		uniform('uTip', tip[0], tip[1]);
		uniform('uPlus', (plus.left + plus.width / 2 - area.left) * unit, (plus.top + plus.height / 2 - area.top) * unit);

		if (gl.isContextLost()) {
			throw new Error('WebGL context lost');
		}
		footer.prepend(canvas);
		resize();
		run(); // Погасший знак стоит сразу, ток пойдёт, когда он появится на экране.

		new ResizeObserver(() => {
			resize(); // Очищает холст, поэтому кадр сразу рисуем заново.
			run();
		}).observe(footer);
		new IntersectionObserver(
			(entries) => {
				visible = entries.at(-1).isIntersecting; // Важна последняя запись.
				run();
			},
			{ threshold: 0.25 }
		).observe(mark);
		reduceMotion.addEventListener('change', run);
		canvas.addEventListener('webglcontextlost', () => {
			cancelAnimationFrame(frame);
			frame = 0;
			mark.classList.remove('is-live');
			canvas.remove();
		});
	};

	start().catch(() => {
		canvas.remove();
		mark.classList.remove('is-live');
	});
})();
