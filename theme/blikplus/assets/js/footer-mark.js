/**
 * БЛИК+ — знак в подвале: гроза над водой, от молний логотип сверкает.
 *
 * Что происходит: каждые 3–4 секунды бьёт молния — за буквами, до самой воды,
 * или прямо в знак. Вспышка проходит между буквами лучами, по металлу от места
 * удара разбегается блеск, на углах вспыхивают искры. Первая молния зажигает
 * погасший логотип. Сам он не движется и на курсор ничего не отвечает.
 *
 * Как устроено: WebGL 2, без библиотек. Молния рисуется на обычном холсте один
 * раз за удар и уходит в текстуру. Проход 1, мелкий, тоже один раз за
 * удар: сколько света дошло до точки мимо букв. Проход 2: небо, логотип и вода с
 * отражением. Контуры берутся из SVG-логотипа, который уже стоит в подвале
 * (inc/logo.php), по ним один раз считается поле расстояний.
 *
 * Файл подключает main.js (раздел 13), когда подвал близко к экрану.
 * Без WebGL 2 остаётся обычный SVG. При «уменьшить движение» — один
 * неподвижный кадр, для остальных есть кнопка паузы. Вне экрана ничего не
 * рисуется; если устройство не успевает, падает чёткость, а затем сцена
 * останавливается на готовом кадре. Вспышки — не чаще одной в 0,9 с вместе с
 * грозами из energy.js (WCAG 2.3.1).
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
	const STARS = 8; // Столько искр горит одновременно, не больше.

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
uniform vec4 uLight;       // Вспышка: x, y, сила; насколько освещён сам логотип.
uniform float uTime;
out vec4 outColor;

const float WATER = ${WATER.toFixed(1)}; // Линия воды.

vec4 shape(vec2 p) {
	return texture(uShape, (p - uBox.xy) / uBox.zw);
}
`;

	// Проход 1, мелкий холст: сколько света доходит до точки мимо букв.
	const raysSource = `${commonSource}
uniform float uDense;      // Насколько буквы перекрывают свет.

void main() {
	vec2 p = uView.yz + vec2(gl_FragCoord.x, uSize.y - gl_FragCoord.y) * uView.x;
	if (p.y < -52.0 || p.y > WATER + 3.0) { // Сюда лучи не доходят, см. sky().
		outColor = vec4(0);
		return;
	}
	// Молния вытянута по высоте, поэтому и свет идёт не из одной точки.
	vec2 from = uLight.xy + vec2(0.0, clamp(p.y - uLight.y, -24.0, 24.0) * 0.45);
	vec2 way = p - from;
	float far = length(way);
	float jitter = fract(52.9829189 * fract(dot(gl_FragCoord.xy, vec2(0.06711056, 0.00583715))));
	float wall = 0.0;
	const int STEPS = 44;
	for (int i = 0; i < STEPS; i += 1) {
		vec4 s = shape(from + way * (float(i) + jitter) / float(STEPS));
		wall += smoothstep(-1.4, 1.4, max(max(s.r, s.g), max(s.b, s.a)));
	}
	wall *= far / float(STEPS);
	float light = exp(-wall * uDense) / (1.0 + far * far / 3600.0);
	outColor = vec4(sqrt(light), 0.0, 0.0, 1.0);
}`;

	// Проход 2: небо, логотип, вода.
	const fragmentSource = `${commonSource}
#define STARS ${STARS}
uniform sampler2D uRays;
uniform sampler2D uBolt;    // Нарисованная молния: r — сама, g — свечение вокруг.
uniform vec4 uPatch;        // Прямоугольник, который занимает uBolt.
uniform vec2 uCore;         // Яркость самой молнии; докуда она уже дошла.
uniform vec4 uShine;        // Блеск по металлу: откуда, радиус, сила.
uniform vec4 uStars[STARS]; // Искры: x, y, размер, яркость.
uniform float uText;        // Нижний край текста над знаком.

const vec3 ENERGY = vec3(0.202, 0.597, 0.078); // #7ccb4f
const vec3 DEEP = vec3(0.020, 0.230, 0.110);   // Дальний свет уходит в изумруд.
const vec3 LIME = vec3(0.62, 1.0, 0.36);       // Ближний — в лайм.
const vec3 WHITE = vec3(0.95, 1.0, 0.90);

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

// Небо: тёмные тучи, молния и её свет между буквами.
vec3 sky(vec2 p) {
	if (p.y < -50.0) {
		return vec3(0);
	}
	vec2 c = p * vec2(0.017, 0.034) + vec2(uTime * 0.03, 0.0);
	c += 0.9 * vec2(noise(c * 1.7 + 5.0), noise(c * 1.7 - uTime * 0.02));
	float cloud = 0.52 * noise(c) + 0.28 * noise(c * 2.3 + 7.0) + 0.20 * noise(c * 5.1 - 3.0);
	float puff = smoothstep(0.28, 0.72, cloud);
	float high = (p.y - 26.0) / 44.0;
	float low = (p.y - WATER) / 26.0;
	vec3 light = DEEP * 0.055 * puff * exp(-high * high) + ENERGY * 0.030 * exp(-low * low);

	if (uLight.z > 0.002) {
		vec2 to = p - uLight.xy;
		float d2 = dot(to, to);
		vec2 uv = (p - uView.yz) / (uView.x * uSize);
		float ray = texture(uRays, vec2(uv.x, 1.0 - uv.y)).r;
		float far = sqrt(d2);
		vec3 tint = mix(LIME, ENERGY * 1.3, smoothstep(6.0, 60.0, far));
		tint = mix(tint, DEEP, smoothstep(50.0, 170.0, far));
		light += ray * ray * (0.50 + 0.85 * puff) * tint * uLight.z * 1.15;
	}
	if (uCore.x > 0.002) {
		vec2 b = (p - uPatch.xy) / uPatch.zw;
		float sharp = max(0.0, log2(uView.x * float(textureSize(uBolt, 0).y) / uPatch.w));
		float core = textureLod(uBolt, b, sharp).r;
		vec2 near = textureLod(uBolt, b, max(sharp, 3.0)).rg; // Уменьшенная копия — уже размытая.
		float seen = smoothstep(0.0, 0.10, b.x) * smoothstep(1.0, 0.90, b.x) * smoothstep(uCore.y, uCore.y - 8.0, p.y);
		seen *= smoothstep(uText + 1.0, uText + 16.0, p.y); // Молния выходит из туч ниже текста.
		light += (WHITE * core * 5.0 + LIME * near.r * 1.5 + ENERGY * near.g * near.g * 0.9) * uCore.x * seen;
	}
	light *= smoothstep(-50.0, 10.0, p.y);
	// Выше знака стоит текст: под ним свет не ярче предела, чтобы строки читались.
	float limit = 0.034 * exp(max(p.y - uText, 0.0) * 0.17);
	return light / (1.0 + max(light.r, light.g) / limit);
}

// Искры на углах букв: четырёхлучевые звёздочки.
vec3 stars(vec2 p) {
	float sum = 0.0;
	float thin = max(0.20, uView.x * 0.75);
	for (int i = 0; i < STARS; i += 1) {
		vec4 s = uStars[i];
		if (s.w <= 0.0) { // Отсортированы по яркости: дальше только погасшие.
			break;
		}
		vec2 d = abs(p - s.xy);
		if (max(d.x, d.y) < s.z * 5.0) {
			sum += s.w * (exp(-d.x / thin - d.y / s.z) + exp(-d.y / thin - d.x / s.z) + 0.55 * exp(-dot(d, d) / (s.z * s.z * 0.16)) + 0.10 * exp(-dot(d, d) / (s.z * s.z)));
		}
	}
	return mix(LIME, WHITE, 0.7) * sum * 2.2;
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

	// Вспышка: ближние буквы светлеют, контур горит со стороны молнии.
	vec2 to = uLight.xy - p;
	float d2 = dot(to, to);
	float turned = max(dot(outward, to) / (length(to) + 3.0), 0.0);
	float thin = max(0.24, soft * 0.95);
	float edge = exp(-d * d / (thin * thin));
	float halo = exp(-d / 1.6);
	float close = 1.0 / (1.0 + d2 / 900.0);
	float grain = 0.97 + 0.06 * noise(vec2(p.x * 0.5, p.y * 9.0)); // Шлифовка металла.
	vec3 color = paint * grain * (0.008 + uLight.w * 0.95 + uLight.z * 1.3 * exp(-d2 / 5200.0));
	color *= 1.0 - 0.30 * edge * max(outward.y, 0.0);
	color += paint * uLight.w * edge * max(-outward.y, 0.0) * 0.8;
	color += mix(ENERGY, LIME, close) * uLight.z * close * (edge * (0.3 + 2.4 * turned) + halo * turned * 0.5);
	// Блеск: наклонная полоса света уходит от места удара в обе стороны.
	float line = (abs(p.x - uShine.x + (p.y - uShine.y) * 0.42) - uShine.z) / 5.5;
	color += (paint * 1.8 + WHITE * 0.25 + WHITE * edge * 0.8) * uShine.w * exp(-line * line);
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
		color = sign.rgb * sign.a;
		if (sign.a < 1.0) { // Под буквами небо не видно.
			color += sky(p) * (1.0 - sign.a);
		}
		color += stars(p);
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
		vec3 image = sky(q) * (1.0 - sign.a) + sign.rgb * sign.a + stars(q);
		color = image * mix(vec3(0.42), vec3(0.22, 0.34, 0.25), calm) * exp(-deep / 16.0);
		// Дорожка света под молнией: короткие горизонтальные блики.
		float dx = (p.x - uLight.x) / (6.0 + deep * 1.4);
		float glint = noise(vec2(across * 0.34 + uTime * 0.35, row * 1.9 + uTime * 1.7));
		glint *= 0.45 + 0.75 * noise(vec2(across * 0.8 - uTime * 0.5, row * 0.8 + uTime * 0.6));
		color += mix(LIME, WHITE, 0.45) * uLight.z * exp(-dx * dx) * smoothstep(0.50, 0.80, glint) * 1.3 * exp(-deep / 13.0);
		alpha = 0.0;
	}
	// Кромка воды ловит свет.
	float shore = (p.x - uLight.x) / 46.0;
	float wide = (p.x - 136.0) / 150.0;
	color += mix(LIME, WHITE, 0.4) * exp(-abs(p.y - WATER) / 0.20) * (0.06 * exp(-wide * wide) + uLight.z * 0.7 / (1.0 + shore * shore)) * (1.0 - alpha);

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
			list: (name, values) => {
				places[name] ??= gl.getUniformLocation(program, name);
				gl.uniform4fv(places[name], values);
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
		const mask = document.createElement('canvas');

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

			mask.width = w;
			mask.height = h;
			const ctx = mask.getContext('2d', { willReadFrequently: true });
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

	/* ---------- Молния ---------- */
	// Куда бьёт, в единицах логотипа, по порядку: в просвет за буквами или (hit) в сам знак.
	const SPOTS = [
		{ x: 151, y: 40 },               // между Л и И
		{ x: 258, y: 22, hit: true },    // плюс
		{ x: 112, y: 28 },               // между Б и Л
		{ x: 236, y: 39 },               // между К и плюсом
		{ x: 92, y: 13.8, hit: true },   // верх Б
		{ x: 198.6, y: 40 },             // между И и К
		{ x: 61, y: 40 },                // между знаком и Б
		{ x: 238.6, y: 13.8, hit: true }, // верх К
	];
	const TOP = -52;
	const PATCH = { w: 104, h: WATER - TOP };
	const sheet = document.createElement('canvas');
	sheet.width = 768;
	sheet.height = 1024;
	const boltTexture = gl.createTexture();

	// Свой ряд случайных чисел: первые удары у всех одинаковые и проверены на глаз.
	let seed = 20;
	const random = (from, to) => {
		seed = (seed * 16807) % 2147483647;
		return from + (seed / 2147483647) * (to - from);
	};

	/** Ломаная: каждый отрезок делится пополам со случайным сдвигом. */
	const crack = (from, to, sway) => {
		let points = [from, to];
		let length = Math.hypot(to[0] - from[0], to[1] - from[1]);
		let offset = length * sway;
		while (length > 1.6) {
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
			offset *= 0.55;
		}
		return points;
	};

	const branches = ({ x, y, hit }) => {
		const trunk = crack([x + random(-20, 20), TOP], [x, y], 0.13);
		if (!hit) {
			trunk.push(...crack([x, y], [x + random(-3, 3), WATER], 0.10).slice(1));
		}
		const paths = [{ points: trunk, from: 1, to: hit ? 0.9 : 0.7 }];
		for (let i = 0; i < 7; i += 1) {
			const root = trunk[Math.floor(random(0.12, hit ? 0.85 : 0.6) * trunk.length)];
			const angle = Math.PI / 2 + random(0.35, 1.05) * (i % 2 ? 1 : -1);
			const size = random(12, 34);
			const branch = crack(root, [root[0] + Math.cos(angle) * size, root[1] + Math.sin(angle) * size], 0.15);
			const width = random(0.35, 0.6);
			paths.push({ points: branch, from: width, to: 0.12 });
			if (i % 2) {
				const knot = branch[Math.floor(branch.length * random(0.3, 0.6))];
				const turn = angle + random(-0.8, 0.8);
				paths.push({ points: crack(knot, [knot[0] + Math.cos(turn) * size * 0.5, knot[1] + Math.sin(turn) * size * 0.5], 0.15), from: width * 0.6, to: 0.1 });
			}
		}
		return paths;
	};

	const plan = (index, at) => {
		const spot = SPOTS[index % SPOTS.length];
		return { ...spot, index, at, paths: branches(spot), fired: false };
	};
	let strike = plan(0, 0.5);

	// Толщина — в пикселях экрана: на телефоне молния не тоньше волоса.
	const drawBolt = () => {
		const ctx = sheet.getContext('2d');
		const scale = sheet.height / PATCH.h;
		const thick = Math.max(0.5, Math.min(1.3, (1.5 * view.width) / logo.getBoundingClientRect().width));
		ctx.setTransform(1, 0, 0, 1, 0, 0);
		ctx.globalCompositeOperation = 'source-over';
		ctx.fillStyle = '#000';
		ctx.fillRect(0, 0, sheet.width, sheet.height);
		ctx.setTransform(scale, 0, 0, scale, (PATCH.w / 2 - strike.x) * scale, -TOP * scale);
		ctx.lineCap = 'round';
		ctx.lineJoin = 'round';
		// Свечение — ствол, обведённый всё более тонкими линиями: они складываются.
		ctx.globalCompositeOperation = 'lighter';
		ctx.strokeStyle = 'rgb(0 25 0)';
		ctx.beginPath();
		strike.paths[0].points.forEach((point) => ctx.lineTo(...point));
		[34, 28, 23, 18.5, 14.5, 11, 8, 5.5, 3.5, 2].forEach((width) => {
			ctx.lineWidth = width;
			ctx.stroke();
		});
		ctx.globalCompositeOperation = 'lighten';
		strike.paths.forEach(({ points, from, to }) => {
			for (let i = 1; i < points.length; i += 1) {
				const width = from + ((to - from) * i) / points.length;
				ctx.lineWidth = thick * width;
				ctx.strokeStyle = `rgb(${Math.round(255 * Math.min(1, 0.25 + width))} 0 0)`;
				ctx.beginPath();
				ctx.moveTo(...points[i - 1]);
				ctx.lineTo(...points[i]);
				ctx.stroke();
			}
		});
		gl.activeTexture(gl.TEXTURE2);
		gl.bindTexture(gl.TEXTURE_2D, boltTexture);
		gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, sheet);
		gl.generateMipmap(gl.TEXTURE_2D);
		smooth();
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
	};

	/* ---------- Искры ---------- */
	// Углы, на которых металл ловит свет, в единицах логотипа.
	const CORNERS = [
		[45.6, 0], [15.5, 30.8], [36.7, 46.7], [10.4, 76], [69.8, 14.3], [103, 14.3], [70.2, 61.7], [136, 14.3],
		[110.1, 61.7], [158.3, 14.3], [195.4, 61.5], [201.7, 14.3], [238.6, 14.3], [239.4, 61.5], [254.7, 23], [272, 40.2],
	];
	const bump = (x) => (x > 0 && x < 1 ? Math.sin(Math.PI * x) ** 2 : 0);

	const sparkle = (time, age) => {
		const size = Math.max(2.9, Math.min(5.4, (9 * view.width) / logo.getBoundingClientRect().width));
		const lit = [];
		// От удара — волной, вслед за блеском.
		CORNERS.forEach(([x, y], i) => {
			const away = Math.abs(x - strike.x);
			const power = bump((age - 0.10 - away / SHINE) / 0.6) * Math.exp(-away / 170) * [1, 0.35, 0.7, 0.2, 0.55][(i * 3 + strike.index) % 5];
			lit.push([x, y, size * (0.8 + power * 0.7), power]);
		});
		if (strike.hit) {
			lit.push([strike.x, strike.y, size * 1.9, 1.5 * bump((age + 0.05) / 0.9)]);
		}
		// Между ударами — по одной-две, в разных местах.
		if (time > strike.at || strike.index) {
			[1.7, 2.3].forEach((period, k) => {
				const turn = Math.floor(time / period);
				const [x, y] = CORNERS[(turn * 7 + k * 9 + 5) % CORNERS.length];
				const power = 0.8 * bump(((time / period) % 1) * period / 0.85);
				lit.push([x, y, size * (0.7 + 0.6 * power), power]);
			});
		}
		return lit.sort((a, b) => b[3] - a[3]).slice(0, STARS).flat();
	};

	/* ---------- Размер и положение холста ---------- */
	// Холст — во всю ширину подвала, чтобы свет не обрезался по краям контейнера.
	let quality = 1;
	let raysWidth = 1;
	let raysHeight = 1;
	let raysFor = null; // Удар, для которого лучи уже посчитаны.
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
		raysFor = null;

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
		drawBolt();
	};

	/* ---------- Сценарий ---------- */
	const clamp = (value) => Math.max(0, Math.min(1, value));
	const span = (time, from, to) => clamp((time - from) / (to - from));
	const ease = (x) => 1 - (1 - x) ** 3;

	const SHINE = 230; // Скорость блеска по буквам, единиц в секунду.
	const fade = (age, from, length) => (age < from ? 0 : Math.exp((from - age) / length));

	const scene = (time) => {
		const age = time - strike.at;
		// Разряд дошёл — вспышка, через 0,15 с слабее вторая, потом отсвет.
		const flash = Math.max(fade(age, 0.05, 0.13), 0.6 * fade(age, 0.20, 0.16), 0.28 * fade(age, 0.05, 0.5));
		const core = Math.max(age > 0 ? 0.35 * fade(age, 0, 0.1) : 0, fade(age, 0.05, 0.16), 0.75 * fade(age, 0.20, 0.13));
		const face = strike.index ? 1 : ease(span(age, 0.05, 0.9)); // Первый удар зажигает знак.
		const light = [strike.x, strike.y - (strike.hit ? 9 : 0), flash, face];
		const run = Math.max(0, age - 0.06);

		if (flash > 0.002 && raysFor !== strike) { // Молния стоит на месте: лучей хватает одних на удар.
			raysFor = strike;
			rays.use();
			rays.set('uLight', ...light);
			rays.set('uDense', strike.hit ? 0.035 : 0.16); // Удар в знак светит перед буквами.
			gl.bindFramebuffer(gl.FRAMEBUFFER, raysFrame);
			gl.viewport(0, 0, raysWidth, raysHeight);
			gl.drawArrays(gl.TRIANGLES, 0, 3);
		}

		picture.use();
		picture.set('uLight', ...light);
		picture.set('uCore', core, TOP + (WATER + 8 - TOP) * span(age, 0, 0.06));
		picture.set('uPatch', strike.x - PATCH.w / 2, TOP, PATCH.w, PATCH.h);
		picture.set('uShine', strike.x, strike.y, run * SHINE, run ? Math.exp(-run / 0.7) : 0);
		picture.list('uStars', sparkle(time, age));
		picture.set('uTime', time);
		gl.bindFramebuffer(gl.FRAMEBUFFER, null);
		gl.viewport(0, 0, canvas.width, canvas.height);
		gl.drawArrays(gl.TRIANGLES, 0, 3);
	};

	// Время последней вспышки — общее с грозами из energy.js.
	const flashes = (window.blikplusFlashes ??= { last: -1e4 });
	const storm = (now) => {
		if (!strike.fired && time >= strike.at) {
			if (now - flashes.last < 900) {
				strike.at = time + 0.9;
				return;
			}
			strike.fired = true;
			flashes.last = now;
		} else if (time > strike.at + 2) {
			strike = plan(strike.index + 1, strike.at + random(2.9, 4.2));
			drawBolt();
		}
	};

	/* ---------- Запуск ---------- */
	const STILL = 0.21; // Неподвижный кадр: столько секунд после удара.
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

		storm(now);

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
			strike = plan(SPOTS.length, 0); // Удар в середину, знак уже горит.
			drawBolt();
			scene(strike.at + STILL);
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
		picture.sampler('uBolt', 2);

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
		run(); // Погасший знак стоит сразу, гроза начнётся, когда он появится на экране.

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
