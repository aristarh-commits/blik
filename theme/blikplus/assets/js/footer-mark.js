/**
 * БЛИК+ — знак в подвале: логотип над водой, за которым всходит солнце.
 *
 * Что происходит: из-за воды поднимается солнце, лучи идут сквозь буквы, и
 * логотип из тёмного силуэта становится светлым. Дальше он стоит неподвижно,
 * движется только свет: солнце медленно ходит за буквами (за курсором —
 * охотнее), вместе с ним поворачиваются лучи и дорожка на воде.
 *
 * Как устроено: WebGL 2, без библиотек, два прохода. В первом, мелком, для
 * каждой точки считается, сколько света дошло от солнца мимо букв; во втором
 * рисуются небо, логотип и вода с отражением. Контуры берутся из SVG-логотипа,
 * который уже стоит в подвале (inc/logo.php), — второй копии логотипа здесь
 * нет. По контурам один раз считается поле расстояний.
 *
 * Файл подключает main.js (раздел 13), когда подвал близко к экрану.
 * Без WebGL 2 остаётся обычный SVG. При «уменьшить движение» — один
 * неподвижный кадр, для остальных есть кнопка паузы. Вне экрана ничего не
 * рисуется; если устройство не успевает, падает чёткость, а затем сцена
 * останавливается на готовом кадре.
 */
(() => {
	'use strict';

	const mark = document.querySelector('[data-footer-mark]');
	const footer = mark?.closest('.site-footer');
	const logo = mark?.querySelector('.logo');
	const button = footer?.querySelector('[data-footer-pause]');
	const text = footer?.querySelector('.site-footer__bottom');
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
	const WATER = 80; // Линия воды, в единицах логотипа: его высота 76.
	const PAD = 10; // Поле вокруг логотипа в карте расстояний, в единицах логотипа (ширина 272).
	const view = logo.viewBox.baseVal;

	/* ---------- Шейдеры ---------- */
	const vertexSource = `#version 300 es
void main() {
	vec2 p = vec2((gl_VertexID << 1) & 2, gl_VertexID & 2);
	gl_Position = vec4(p * 2.0 - 1.0, 0.0, 1.0);
}`;

	// Все размеры — в единицах логотипа, y вниз. Цвет считаем в линейном свете.
	const commonSource = `#version 300 es
precision highp float;

uniform sampler2D uShape;  // Расстояние до края, внутри > 0: зелёная лента, стальная лента, буквы, плюс.
uniform vec2 uSize;        // Холст, px.
uniform vec3 uView;        // Единиц в одном px; левый верхний угол холста.
uniform vec4 uBox;         // Прямоугольник карты расстояний.
uniform vec4 uSun;         // Солнце: x, y, сила, насколько освещён сам логотип.
uniform float uTime;
out vec4 outColor;

const float WATER = ${WATER.toFixed(1)}; // Линия воды.

vec4 shape(vec2 p) {
	return texture(uShape, (p - uBox.xy) / uBox.zw);
}
`;

	// Проход 1, мелкий холст: сколько света доходит до точки мимо букв.
	const raysSource = `${commonSource}
void main() {
	vec2 p = uView.yz + vec2(gl_FragCoord.x, uSize.y - gl_FragCoord.y) * uView.x;
	if (p.y < -52.0 || p.y > WATER + 3.0) { // Сюда лучи не доходят, см. sky().
		outColor = vec4(0);
		return;
	}
	vec2 way = p - uSun.xy;
	float far = length(way);
	float jitter = fract(52.9829189 * fract(dot(gl_FragCoord.xy, vec2(0.06711056, 0.00583715))));
	float wall = 0.0;
	const int STEPS = 44;
	for (int i = 0; i < STEPS; i += 1) {
		vec4 s = shape(uSun.xy + way * (float(i) + jitter) / float(STEPS));
		wall += smoothstep(-1.4, 1.4, max(max(s.r, s.g), max(s.b, s.a)));
	}
	wall *= far / float(STEPS);
	float light = exp(-wall * 0.16) / (1.0 + far * far / 2600.0);
	outColor = vec4(sqrt(light), 0.0, 0.0, 1.0);
}`;

	// Проход 2: небо, логотип, вода.
	const fragmentSource = `${commonSource}
uniform sampler2D uRays;
uniform float uText;        // Нижний край текста над знаком.

const vec3 ENERGY = vec3(0.202, 0.597, 0.078); // #7ccb4f
const vec3 DEEP = vec3(0.020, 0.230, 0.110);   // Дальний свет уходит в изумруд.
const vec3 GOLD = vec3(0.80, 1.0, 0.34);       // У самого солнца — в тёплый лайм.
const vec3 WARM = vec3(1.0, 0.985, 0.88);

float hash(vec2 p) {
	p = fract(p * vec2(123.34, 456.21));
	p += dot(p, p + 45.32);
	return fract(p.x * p.y);
}

float noise(vec2 p) {
	vec2 i = floor(p);
	vec2 f = fract(p);
	f = f * f * (3.0 - 2.0 * f);
	return mix(mix(hash(i), hash(i + vec2(1, 0)), f.x), mix(hash(i + vec2(0, 1)), hash(i + vec2(1, 1)), f.x), f.y);
}

vec3 rgb(float r, float g, float b) {
	return pow(vec3(r, g, b) / 255.0, vec3(2.2));
}

// Небо: солнце, лучи между буквами и узкий горизонтальный блик.
vec3 sky(vec2 p) {
	vec2 to = p - uSun.xy;
	float d2 = dot(to, to);
	vec2 uv = (p - uView.yz) / (uView.x * uSize);
	float ray = texture(uRays, vec2(uv.x, 1.0 - uv.y)).r;
	ray *= ray;
	// Дымка: лучи не ровные, в них медленно плывёт воздух.
	float mist = 0.72 + 0.56 * noise(p * vec2(0.028, 0.045) + vec2(uTime * 0.09, -uTime * 0.05));
	float far = sqrt(d2);
	vec3 tint = mix(GOLD, ENERGY * 1.25, smoothstep(6.0, 52.0, far));
	tint = mix(tint, DEEP, smoothstep(40.0, 150.0, far));
	vec3 light = ray * mist * tint * 0.95;
	light += WARM * 3.2 * exp(-d2 / 15.0) + GOLD * 0.75 * exp(-d2 / 110.0) + ENERGY * 0.16 * exp(-d2 / 900.0);
	float flare = exp(-to.x * to.x / 2600.0);
	light += mix(GOLD, WARM, 0.5) * exp(-abs(to.y) / 0.24) * 0.55 * flare * flare;
	light *= uSun.z * smoothstep(-50.0, 10.0, p.y);
	// Выше знака стоит текст: под ним свет не ярче предела, чтобы строки читались.
	float limit = 0.034 * exp(max(p.y - uText, 0.0) * 0.15);
	return light / (1.0 + max(light.r, light.g) / limit);
}

// Логотип в фирменных цветах. soft — размытие края, для отражения.
vec4 logo(vec2 p, float soft) {
	vec4 s = shape(p);
	vec4 cover = clamp(s / soft + 0.5, 0.0, 1.0);
	cover.g *= 1.0 - cover.r; // Зелёная лента лежит поверх серебряной.
	float sum = cover.r + cover.g + cover.b + cover.a;
	if (sum <= 0.0) {
		return vec4(0);
	}
	vec4 pick = cover / sum;
	float d = max(dot(s, pick), 0.0);
	vec2 e = vec2(0.5, 0.0);
	vec2 outward = -vec2(dot(shape(p + e.xy) - shape(p - e.xy), pick), dot(shape(p + e.yx) - shape(p - e.yx), pick));

	// Ленты: переливы вдоль, как в векторном логотипе.
	vec2 q = (p + vec2(27.24, 15.47)) / 0.16814;
	float g = clamp(dot(q - vec2(430, 95), vec2(-230, 305)) / 145925.0, 0.0, 1.0);
	float k = clamp(dot(q - vec2(470, 270), vec2(-240, 270)) / 130500.0, 0.0, 1.0);
	vec3 green = mix(rgb(95.0, 178.0, 58.0), rgb(124.0, 200.0, 77.0), smoothstep(0.0, 0.35, g));
	green = mix(green, rgb(74.0, 150.0, 40.0), smoothstep(0.35, 0.62, g));
	green = mix(green, rgb(136.0, 214.0, 86.0), smoothstep(0.62, 0.80, g));
	green = mix(green, rgb(84.0, 164.0, 48.0), smoothstep(0.80, 1.0, g));
	vec3 steel = mix(rgb(246.0, 248.0, 243.0), rgb(196.0, 202.0, 196.0), smoothstep(0.0, 0.45, k));
	steel = mix(steel, rgb(120.0, 126.0, 121.0), smoothstep(0.45, 1.0, k));
	steel *= 1.0 - 0.62 * exp(-max(-s.r, 0.0) / 1.5); // Тень от зелёной ленты.
	float h = clamp((p.y - 14.3) / 47.4, 0.0, 1.0);
	vec3 word = mix(rgb(252.0, 254.0, 250.0), rgb(170.0, 178.0, 172.0), h);
	vec3 plus = mix(rgb(158.0, 224.0, 106.0), rgb(79.0, 156.0, 43.0), clamp((p.y - 23.0) / 26.0, 0.0, 1.0));
	vec3 paint = green * pick.r + steel * pick.g + word * pick.b + plus * pick.a;

	// Свет за спиной: рядом с солнцем лицо букв светлее, а контур горит с его стороны.
	vec2 to = uSun.xy - p;
	float d2 = dot(to, to);
	float turned = max(dot(outward, to) / (length(to) + 3.0), 0.0);
	float thin = max(0.24, soft * 0.95);
	float edge = exp(-d * d / (thin * thin));
	float halo = exp(-d / 1.6);
	float close = 1.0 / (1.0 + d2 / 520.0);
	float reach = exp(-d2 / 7800.0);
	float grain = 0.97 + 0.06 * noise(vec2(p.x * 0.5, p.y * 9.0)); // Шлифовка металла.
	vec3 color = paint * grain * (0.008 + uSun.w * (0.40 + 0.92 * reach));
	color *= 1.0 - 0.30 * edge * max(outward.y, 0.0);
	color += paint * uSun.w * edge * max(-outward.y, 0.0) * 0.8;
	color += mix(ENERGY, GOLD, close) * uSun.z * close * (edge * (0.3 + 2.4 * turned) + halo * turned * 0.55);
	return vec4(color, min(sum, 1.0));
}

void main() {
	vec2 frag = vec2(gl_FragCoord.x, uSize.y - gl_FragCoord.y);
	vec2 p = uView.yz + frag * uView.x;
	float px = uView.x;
	vec3 color;
	float alpha;

	if (p.y < WATER) {
		vec4 sign = logo(p, px);
		color = sky(p) * (1.0 - sign.a) + sign.rgb * sign.a;
		alpha = sign.a;
	} else {
		// Вода: то же самое, перевёрнутое, сжатое и смятое рябью.
		float deep = p.y - WATER;
		// Строки ряби: у горизонта тонкие и частые, ближе к зрителю шире.
		float row = 20.0 * log(deep + 2.5);
		float across = (p.x - 136.0) / (1.0 + deep * 0.05);
		float wave = noise(vec2(across * 0.09 + uTime * 0.11, row * 0.55 + uTime * 0.7)) + 0.5 * noise(vec2(across * 0.26 - uTime * 0.17, row * 1.3 + uTime * 1.1)) - 0.75;
		float calm = smoothstep(0.0, 6.0, deep);
		vec2 q = vec2(p.x + wave * (0.4 + deep * 0.13) * calm, WATER - deep * 2.0 + wave * deep * 0.09);
		vec4 sign = logo(q, px + 0.3 + deep * 0.15);
		vec3 image = sky(q) * (1.0 - sign.a) + sign.rgb * sign.a;
		color = image * mix(vec3(0.42), vec3(0.22, 0.34, 0.25), calm) * exp(-deep / 16.0);
		// Дорожка света под солнцем: короткие горизонтальные блики.
		float dx = (p.x - uSun.x) / (4.0 + deep * 1.0);
		float glint = noise(vec2(across * 0.34 + uTime * 0.35, row * 1.9 + uTime * 1.7));
		glint *= 0.45 + 0.75 * noise(vec2(across * 0.8 - uTime * 0.5, row * 0.8 + uTime * 0.6));
		color += mix(GOLD, WARM, 0.45) * uSun.z * exp(-dx * dx) * smoothstep(0.50, 0.80, glint) * 1.3 * exp(-deep / 13.0);
		alpha = 0.0;
	}
	// Кромка воды ловит свет.
	float shore = (p.x - uSun.x) / 34.0;
	color += mix(GOLD, WARM, 0.4) * uSun.z * exp(-abs(p.y - WATER) / 0.20) * 0.6 / (1.0 + shore * shore * shore * shore * 0.15 + shore * shore) * (1.0 - alpha);

	color *= mix(smoothstep(0.0, 0.16, 1.0 - frag.y / uSize.y), 1.0, alpha); // Низ холста тает.
	color = 1.0 - exp(-color * 1.25);
	vec3 rgb = pow(color + 0.0008, vec3(1.0 / 2.2)) - pow(0.0008, 1.0 / 2.2);
	rgb += (hash(frag + fract(uTime) * 61.0) - 0.5) / 255.0; // Без шума на тёмном видны полосы.
	outColor = vec4(max(rgb, 0.0), alpha);
}`;

	const build = (source) => {
		const program = gl.createProgram();
		[
			[gl.VERTEX_SHADER, vertexSource],
			[gl.FRAGMENT_SHADER, source],
		].forEach(([type, text]) => {
			const shader = gl.createShader(type);
			gl.shaderSource(shader, text);
			gl.compileShader(shader);
			gl.attachShader(program, shader);
		});
		gl.linkProgram(program);
		if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
			return null;
		}
		const places = {};
		return {
			use: () => gl.useProgram(program),
			set: (name, ...values) => {
				places[name] ??= gl.getUniformLocation(program, name);
				gl[`uniform${values.length}f`](places[name], ...values);
			},
			sampler: (name, unit) => gl.uniform1i(gl.getUniformLocation(program, name), unit),
		};
	};
	const rays = build(raysSource);
	const picture = build(fragmentSource);
	if (!rays || !picture) {
		return;
	}
	gl.bindVertexArray(gl.createVertexArray());

	// Лучи — в маленькую текстуру: они мягкие, полная чёткость им не нужна.
	const raysTexture = gl.createTexture();
	const raysFrame = gl.createFramebuffer();
	const RAYS_SCALE = 4;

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

	const smooth = () => {
		[gl.TEXTURE_MIN_FILTER, gl.TEXTURE_MAG_FILTER].forEach((key) => gl.texParameteri(gl.TEXTURE_2D, key, gl.LINEAR));
		[gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach((key) => gl.texParameteri(gl.TEXTURE_2D, key, gl.CLAMP_TO_EDGE));
	};

	const upload = (unit, width, height, data) => {
		gl.activeTexture(gl.TEXTURE0 + unit);
		gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
		gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA16F, width, height, 0, gl.RGBA, gl.FLOAT, data);
		smooth();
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

	/* ---------- Размер и положение холста ---------- */
	// Холст — во всю ширину подвала, чтобы свет не обрезался по краям контейнера.
	let quality = 1;
	let raysWidth = 1;
	let raysHeight = 1;
	const resize = () => {
		const area = logo.getBoundingClientRect();
		const base = footer.getBoundingClientRect();
		const unit = view.width / area.width;
		const rise = area.height * 0.9;
		const height = Math.ceil(base.bottom - area.top + rise);
		const ratio = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(3.2e6 / (base.width * height))) * quality;
		const left = (base.left - area.left) * unit;

		canvas.style.height = `${height}px`;
		canvas.width = Math.round(base.width * ratio);
		canvas.height = Math.round(height * ratio);
		raysWidth = Math.ceil(base.width / RAYS_SCALE);
		raysHeight = Math.ceil(height / RAYS_SCALE);

		gl.activeTexture(gl.TEXTURE1);
		gl.bindTexture(gl.TEXTURE_2D, raysTexture);
		gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB10_A2, raysWidth, raysHeight, 0, gl.RGBA, gl.UNSIGNED_INT_2_10_10_10_REV, null);
		smooth();
		gl.bindFramebuffer(gl.FRAMEBUFFER, raysFrame);
		gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, raysTexture, 0);

		rays.use();
		rays.set('uSize', raysWidth, raysHeight);
		rays.set('uView', (base.width * unit) / raysWidth, left, -rise * unit);
		picture.use();
		picture.set('uSize', canvas.width, canvas.height);
		picture.set('uView', unit / ratio, left, -rise * unit);
		picture.set('uText', ((text ? text.getBoundingClientRect().bottom : area.top) - area.top) * unit);
	};

	/* ---------- Сценарий ---------- */
	const clamp = (value) => Math.max(0, Math.min(1, value));
	const span = (time, from, to) => clamp((time - from) / (to - from));
	const ease = (x) => 1 - (1 - x) ** 3;

	const scene = (time) => {
		// Восход: солнце поднимается из-за воды, следом светлеет сам логотип.
		const rise = ease(span(time, 0.2, 4.6));
		const power = ease(span(time, 0.1, 2.6));
		const face = span(time, 1.3, 4.4);
		// Дальше оно медленно ходит за буквами, а за курсором — охотнее.
		const roam = 128 - 78 * Math.cos(time * 0.2 + 0.4);
		const x = roam + (pointer.x - roam) * pointer.power;
		const y = 36 + 5 * Math.sin(time * 0.31) + (pointer.y - 36) * pointer.power;
		const sun = [x, y + (WATER + 8 - y) * (1 - rise), power, face * face * (3 - 2 * face)];

		rays.use();
		rays.set('uSun', ...sun);
		gl.bindFramebuffer(gl.FRAMEBUFFER, raysFrame);
		gl.viewport(0, 0, raysWidth, raysHeight);
		gl.drawArrays(gl.TRIANGLES, 0, 3);

		picture.use();
		picture.set('uSun', ...sun);
		picture.set('uTime', time);
		gl.bindFramebuffer(gl.FRAMEBUFFER, null);
		gl.viewport(0, 0, canvas.width, canvas.height);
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
		// Солнце остаётся за знаком, даже если курсор ушёл к тексту или в воду.
		pointer.toX = Math.max(-8, Math.min(view.width + 8, (event.clientX - area.left) * unit));
		pointer.toY = Math.max(20, Math.min(WATER - 8, (event.clientY - area.top) * unit));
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
	const STILL = 8; // Кадр, на котором сцена полностью горит.
	let time = 0;
	let last = 0;
	let frame = 0;
	let visible = false;
	let frozen = false;
	let paused = false;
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
			button?.remove(); // Останавливать больше нечего.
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

		const follow = 1 - Math.exp(-step * 5);
		pointer.x += (pointer.toX - pointer.x) * follow;
		pointer.y += (pointer.toY - pointer.y) * follow;
		pointer.power += (pointer.to - pointer.power) * (1 - Math.exp(-step * 2.5));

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
		if (visible && !paused) {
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

		[rays, picture].forEach((program) => {
			program.use();
			program.sampler('uShape', 0);
			program.set('uBox', box.x, box.y, box.w, box.h);
		});
		picture.sampler('uRays', 1);

		if (gl.isContextLost()) {
			throw new Error('WebGL context lost');
		}
		footer.prepend(canvas);
		resize();
		if (button) {
			const show = () => {
				button.hidden = reduceMotion.matches;
			};
			show();
			reduceMotion.addEventListener('change', show);
			button.addEventListener('click', () => {
				paused = !paused;
				button.setAttribute('aria-pressed', String(paused));
				run();
			});
		}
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
			button?.remove();
		});
	};

	start().catch(() => {
		canvas.remove();
		mark.classList.remove('is-live');
	});
})();
