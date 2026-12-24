/**
 * БЛИК+ — «Энергетический ландшафт»: живой знак, на котором всё движется.
 *
 * Основа — исходники из пакета «БЛИК+ · Энергетический ландшафт · 05» (Google
 * Диск компании): рендер знака, шейдеры пара, воды, тока и лопастей оттуда
 * без изменений рисунка. Для сайта добавлено:
 * - сцена любого размера, а не только квадрат: знак встаёт в «место» (slot);
 * - камера: плавный полёт к объекту и обратно (fly);
 * - свет: удар молнии освещает знак (strike), включение питания (power),
 *   мягкий свет за курсором;
 * - машины с фарами на обеих дорогах;
 * - крупные планы: рядом с объектом поверх общей картинки ложится своя, втрое
 *   чётче (details, prepare). Она загружается, только когда камера летит туда;
 * - вблизи крутятся вентиляторы обдува и мигают огоньки на шкафах;
 * - работы: на площадке проекта над листом поднимается чертёж трансформатора,
 *   на испытательном посту между шарами бьёт дуга;
 * - вес: 0,6 МБ вместо 2,4 (на телефоне 0,35): картинка знака лежит рядом
 *   отдельным файлом, а текстура пара считается на месте.
 *
 * <blik-landscape world="world.webp" world-small="world-small.webp" camera="316,118,4.2">
 *
 * Все координаты — в единицах знака: квадрат 566 × 566 с центром (320, 305).
 * Без внешних библиотек. Нужен WebGL 2; если его нет, выставляется атрибут
 * failed и страница показывает неподвижный кадр. Вне экрана и на скрытой
 * вкладке не рисует; если устройство не успевает — рисует реже, но так же чётко.
 */
(() => {
	'use strict';

	if (customElements.get('blik-landscape')) {
		return;
	}

	// Камера: x, y, приближение. Общий план — весь квадрат знака.
	const WHOLE = [320, 305, 1];
	const BOX = 566;

	/* ---------- Дороги: по ним едут машины ---------- */
	// Ось дороги; gaps — участки (доли пути), где дорога уходит за опору или башню.
	const ROADS = [
		{
			line: [[202, 362.5], [193, 358], [186, 352.5], [179, 345], [173, 335], [168.5, 322], [166.5, 310], [166.3, 299], [167.5, 290], [170.7, 280], [175, 270], [182, 260], [188, 250], [194, 240], [201, 230], [209, 220], [217.5, 210], [226.5, 200], [234.6, 190], [242, 180], [249.5, 170], [260, 160], [269, 150], [280.5, 140], [289.5, 130], [298.5, 120], [313, 110], [321, 105], [332, 100], [342, 95.5]],
			hidden: [[232.5, 192, 246, 176], [299, 119, 311, 110]],
			lane: 1.25,
			cars: 5,
			speed: 9,
		},
		{
			line: [[413, 263.7], [423, 267.3], [433, 270.8], [444, 275.1], [454, 280.6], [462, 286.5], [468.2, 294.8], [472.8, 304], [475.4, 313.2], [476.8, 324], [477.2, 334.8], [475.8, 345.6], [472.8, 353.8], [469, 362], [464.2, 370.5], [458, 381.5], [450, 392.6], [445.7, 398], [437, 408.6], [424, 424.5], [413.5, 435], [407.8, 440.8], [392.8, 454.6], [385, 460.5], [375.2, 468.8], [360.4, 481.4], [343, 498.4], [328.8, 510.2], [316, 520.4], [301, 534.6]],
			hidden: [[441, 272, 455, 283]],
			lane: 1.3,
			cars: 7,
			speed: 13,
		},
	];

	/* ---------- Шейдеры ---------- */
	const HEAD = `#version 300 es
precision highp float;
precision highp int;
precision highp sampler3D;
precision highp sampler2D;
`;
	const AXES = `mat3 axes(int k){if(k==0)return mat3(0.9909014,0.1345903,0.0000000,-0.0128615,0.0946912,0.9954237,0.1339744,-0.9863666,0.0955607);if(k==1)return mat3(0.9820042,-0.1888590,0.0000000,0.0180475,0.0938410,0.9954236,-0.1879947,-0.9775102,0.0955607);return mat3(0.9565109,-0.2916965,0.0000000,0.0278747,0.0914048,0.9954236,-0.2903616,-0.9521335,0.0955607);}
vec3 origin(int k){if(k==0)return vec3(43.3333168,262.4322815,57.4151917);if(k==1)return vec3(-14.4623184,214.7527771,68.0742416);return vec3(-81.7491989,126.3199844,55.9860001);}
float lengthR(int k){if(k==0)return float(31.4000000);if(k==1)return float(37.1600000);return float(32.8000000);}
`;

	// Свет сцены — общий для знака и лопастей: питание, удар молнии, курсор.
	const LIGHT = `
uniform float power;   // 0 — знак обесточен, 1 — под напряжением
uniform vec3 bolt;     // удар молнии: x, y, сила
uniform vec3 boltHue;
uniform vec3 lamp;     // свет за курсором: x, y, сила
vec3 relight(vec3 c,float a,vec2 p){
 float grey=dot(c,vec3(.3,.59,.11));
 vec3 lit=mix(vec3(grey)*vec3(.82,.95,1.),c,.25+.75*power)*mix(.3,1.,power);
 vec2 d=p-bolt.xy;
 float near=bolt.z*exp(-dot(d,d)/4200.);
 lit+=c*(near*1.7+bolt.z*.34)*mix(vec3(1.),boltHue,.45)+a*near*.16*boltHue;
 vec2 l=p-lamp.xy;
 lit*=1.+lamp.z*exp(-dot(l,l)/2400.)*.22;  // свет курсора: чуть ярче, без белёсой дымки
 return min(lit,vec3(a));
}
`;

	const plateVertex = `in vec2 coord;
uniform vec3 focus;
uniform vec2 frame;
out vec2 pt;
out vec2 uv;
void main(){
 pt=focus.xy+vec2(coord.x,-coord.y)/(focus.z*frame);
 uv=(pt-vec2(320.,305.))/566.+.5;
 gl_Position=vec4(coord,0.,1.);
}`;
	const plateFragment = `in vec2 pt;
in vec2 uv;
out vec4 color;
uniform sampler2D plate;
uniform sampler2D near0,near1;  // крупные планы
uniform vec4 box0,box1;         // их место на знаке: x, y, ширина, высота
uniform vec2 nearMix,nearLod;
uniform float grain;            // точка экрана в единицах знака
uniform int fans;               // вентиляторы в кадре: центр, поворот и оси диска
uniform vec4 fanAt[16];
uniform vec4 fanAxes[16];
uniform sampler3D turbulence;
uniform float t;
uniform vec3 mill[3];
uniform vec4 vents[2];
uniform vec3 lamps[7];
uniform vec3 windPulse[9];
const float S=.77714596,C=.62932039,PI=3.1415926536,TW=6.28318530718;
float clip(float x){return clamp(x,0.,1.);}

// Orthographic volume in outlet radii. Increasing height faces the eye.
// Material coordinates travel through a periodic brick exactly once in 12 s.
float moisture(vec3 p,float seed,bool fine){
 float z=p.z;
 float h=max(z,0.);
 float gust=smoothstep(.15,3.6,h);
 float wave=1.51*h-2.*TW*t+seed*3.64;
 vec2 c=vec2(.803*h*h/(h+3.93),.059*h)
      +gust*vec2(.313*sin(wave)+.124*cos(.5*wave),.246*cos(wave-.83));
 float radius=.817+.119*h+.023*h*gust;
 vec2 dx=p.xy-c;
 float rad=length(dx);
 if(rad>radius*1.66||z>8.1) return 0.;
 float envelope=smoothstep(-.58,.52,z)*(1.-smoothstep(1.36,7.43,h));
 float col=1.-smoothstep(.59,.884,rad);
 // Air is initially undersaturated just inside the outlet.
 float fog=.475*col*(1.-smoothstep(.19,1.6,h))*smoothstep(-.76,.052,z);
 float a=h*.8-TW*t+seed*3.56;
 vec3 q=vec3(dx.x+.17*cos(a),dx.y+.11*sin(a),z*.938-.26*rad)/11.;
 q+=vec3(.234*seed,.348*seed,.62*seed-t);
 vec3 v=texture(turbulence,q).rgb-.5;
 vec3 r=q*2.+vec3(.45,.22,.772)+v*.134;
 vec4 n=texture(turbulence,r);
 vec3 d=(.38+.59*gust)*(v+.38*(n.rgb-.5));
 float dist=length(dx+d.xy)/radius;
 vec4 m=texture(turbulence,2.*r+.086*(n.rgb-.5));
 float bubble=.64*(n.a-.52)+.46*(m.a-.52);
 float tide=.59*v.z+.47*(n.y-.5)+.23*(m.x-.5)+bubble*.62;
 if(fine){
  vec4 l=texture(turbulence,mix(q*8.,r*4.,.61)+.118*(m.rgb-.5));
  vec4 b=texture(turbulence,q*16.+m.xyz*.24);
  tide+=.205*(l.a-.506)+.139*(l.r-.5)+.117*(b.y-.5)+.067*(b.a-.506);
 }
 float noise=tide*(.31+.88*smoothstep(.02,1.59,h));
 float shape=.933-dist+noise*1.26-.351*smoothstep(2.8,6.31,h);
 float density=smoothstep(-.22,.34,shape)*clamp(.687+noise*1.76,.022,1.31);
 return fog+envelope*density*(1.-smoothstep(1.37,1.66,rad/radius));
}
vec4 vapour(vec2 rel,float seed){
 if(rel.x< -2.4||rel.x>6.8||rel.y>1.02||rel.y< -7.6)return vec4(0.);
 float lip=length(vec2(rel.x,rel.y/S));
 if(rel.y>0.&&lip>1.09)return vec4(0.);
 const float dz=.117;
 vec3 rgb=vec3(0.);float acc=0.;
 int j0=max(0,int(floor((( -rel.y-4.09*S)/C+.643)/dz)));
 for(int j=j0;j<71;j++){
  float z=-.643+float(j)*dz;
  float y=(-rel.y-C*z)/S;
  vec3 p=vec3(rel.x,y,z);
  if(y< -3.5)break;
  if(y>4.09||abs(rel.x-.803*z*z/(z+3.93))>1.58+max(z,0.)*.248) continue;
  float mass=moisture(p,seed,true);
  if(mass<.002) continue;
  if(z<.07||rel.y>0.)mass*=1.-smoothstep(.90,.983,lip);
  vec3 sun=vec3(-.516,.467,.73);
  float low=moisture(p+.345*sun,seed,false);
  float high=moisture(p+1.06*sun,seed,false);
  float tr=exp(-1.78*(low*.68+high*.83+mass*.12));
  float up=smoothstep(-.3,1.19,z);
  vec3 radiance=mix(vec3(.355,.419,.46),vec3(.591,.642,.692),up)
      +vec3(.502,.457,.423)*tr*(.37+.63*up)+.034*mass;
  float alpha=1.-exp(-mass*dz*2.07);
  rgb=mix(rgb,radiance,alpha);acc=mix(acc,1.,alpha);
 }
 return vec4(min(rgb,vec3(acc)),acc);
}
vec4 over(vec4 a,vec4 b){return a*(1.-b.a)+b;}
float g2(float x){return exp(-x*x);}
float boxwindow(float x,float a,float b,float edge){return smoothstep(a-edge,a+edge,x)*(1.-smoothstep(b-edge,b+edge,x));}
vec3 solarPV(vec3 c,vec2 origin,float count,float scale){
 // Pull the orthographic point back onto the inclined rows. The 23° tilt
 // projects extra module height along screen Y, relative to the aisle pitch.
 vec2 d=(pt-origin)/scale;
 vec2 local=mat2(.990216,.139543,-.139543,.990216)*vec2(d.x,-d.y/S);
 float row=clamp(floor(local.y/7.19+count*.5),0.,count-1.);
 float off=local.y-(row-(count-1.)*.5)*7.19;
 vec2 glass=vec2(local.x+.0359*off,off/1.2334);
 float panel=boxwindow(glass.x,-15.78,15.78,.16)*boxwindow(glass.y,-2.61,2.61,.124);
 vec2 unit=vec2(mod(glass.x,5.29),glass.y+2.64);
 panel*=boxwindow(unit.x,.095,5.195,.064);
 if(panel<.001)return c;
 vec2 cell=fract(unit/vec2(1.3225,.88));
 float metal=1.-smoothstep(.028,.11,min(min(cell.x,cell.y),min(1.-cell.x,1.-cell.y)));
 float light=fract(4.*t+.10);
 float pos=pt.x+.235*(pt.y-361.)-314.+light*256.;
 // Reflection from panel glass follows the advancing front. Narrow ribbon
 // and a dimmer return reflection catch the edges of each busbar.
 float offset=pos+.43*sin(row*7.41)+.175*sin(4.88*floor(local.x/5.29));
 float flare=g2(offset/2.73);
 float wash=g2((offset-1.16)/10.14);
 float edge=g2((offset-5.11)/.649);
 float cellGlow=boxwindow(pos,0.,37.,7.)*(.648+.26*cos(6.28*(cell.y-.47)));
 float moving=.5+.5*sin(TW*3.*t+.24*pt.x+.24*pt.y);
 vec3 reflection=vec3(.316,.724,.994)*(.538*wash+.075*moving)
       +vec3(.935,.992,1.)*(.427*flare+.157*edge+.167*metal*wash);
 vec3 rx=vec3(.122,.922,.91)*cellGlow*(.081+.32*metal);
 vec3 shell=c+(.945-c)*reflection+rx;
 float foot=mod((local.y+count*3.595)*.187+20.*t,1.);
 float run=g2((foot-.54)/.163)*cellGlow;
 shell+=vec3(.058,.169,.223)*run;
 return mix(c,min(shell,vec3(1.)),panel);
}
vec3 spillway(vec3 rgb){
 vec2 p=pt;
 float wet=clip(smoothstep(.045,.234,rgb.g-rgb.r)*smoothstep(.062,.298,rgb.b-rgb.r));
 // Reflecting water plane, gravity chutes, hydraulic jump and the tailrace.
 float pond=wet*boxwindow(p.y,323.,350.73,.28);
 float lower=wet*boxwindow(p.y,373.75,405.,.92);
 if((pond+lower)>.001){
  float s=TW*t;
  vec3 noise=texture(turbulence,vec3(p.x*.03167-.14*sin(s),p.y*.231-2.*t,.41+.054*sin(3.*s))).rgb;
  vec3 waves=texture(turbulence,vec3(p.x*.0821+.13*cos(2.*s),p.y*.294-4.*t,.43)+noise*.068).rgb;
  float facet=waves.g*.55+.45*noise.r;
  float ripple=(facet-.5)*.739;
  float spec=smoothstep(.651,.815,facet);
  vec3 reflection=mix(vec3(.033,.277,.346),vec3(.149,.67,.73),clip(.586+ripple*2.45))+spec*vec3(.417,.398,.413);
  rgb=mix(rgb,reflection,.51*pond);
  vec2 river=vec2((p.x-329.+.77*(p.y-378.))*.063,p.y*.064-4.*t);
  vec4 eddy=texture(turbulence,vec3(river,.33)+noise*.053);
  vec4 crest=texture(turbulence,vec3(2.*river,.61)+eddy.rga*.116);
  float fast=eddy.r*.46+crest.a*.54;
  vec3 tail=mix(vec3(.032,.397,.423),vec3(.286,.825,.816),clip(1.9*fast-.53));
  tail+=vec3(.428,.624,.635)*smoothstep(.586,.829,fast);
  rgb=mix(rgb,tail,lower*.631);
  float X=p.x-328.+.212*(p.y-374.);
  float zone=boxwindow(X,-12.,12.,1.8)*g2((p.y-373.8)*.247);
  rgb=mix(rgb,vec3(.883,.989,1.),lower*zone*smoothstep(.135,.660,fast));
 }
 float chan=clamp(floor((p.x-316.2)/5.9),0.,3.);
 float dx=p.x-(319.15+5.9*chan);
 if(abs(dx)<4.3&&p.y>352.4&&p.y<379.41){
  float y=clip((p.y-354.39)/18.45);
  // Features speed up as the flow falls. Four independent noise offsets.
  float z=(sqrt(.163+y*1.08)-.4037)*.729;
  vec3 uvw=vec3(dx*.142+chan*.333,z-6.*t,.315+chan*.171);
  vec4 f0=texture(turbulence,uvw);
  vec4 f1=texture(turbulence,vec3(uvw.x*3.11,uvw.y*2.,.759)+f0.rgb*.088);
  vec4 f2=texture(turbulence,vec3(uvw.x*5.13,uvw.y*4.,.289)+f1.rgb*.078);
  float fall=boxwindow(p.y,354.46,373.36,.364)*boxwindow(dx,-2.38,2.38,.127);
  float fog=clip(.32*f0.y+.38*f1.w+.3*f2.g);
  float line=sin(dx*27.5+3.*f0.x+2.*f1.x);
  float streaks=clip(.56+1.553*(fog-.482)+.177*(line*.5+.5)+.185*y-.062*dx*dx);
  vec3 sheet=mix(vec3(.084,.473,.558),vec3(.926,.994,1.),streaks);
  sheet+=.17*vec3(.79,.858,1.)*g2((fog-.725)/.102);
  rgb=mix(rgb,sheet,fall*.864);
  float x=p.x+sin(3.*TW*t)*.372;
  vec3 r=vec3(x*.0914,p.y*.0931-3.*t,3.*t+chan*.135);
  vec4 foam=texture(turbulence,r);
  vec4 mist=texture(turbulence,2.*r+foam.rgb*.21);
  float froth=foam.y+mist.a*.629-.77;
  float splash=g2((p.y-373.71+froth*3.63)*.438)*g2(dx*.339);
  float flume=clip(.62+froth*1.05);
  float b=clip(splash*(.64+.66*flume));
  rgb=mix(rgb,vec3(.857,.933,.956)+flume*.08,b);
  float spray=g2((p.y-372.8)*.548)*g2(dx*.451)*smoothstep(.59,.77,mist.g);
  rgb+=spray*.248;
 }
 return min(vec3(1.),rgb);
}
void sourceLight(inout vec4 o,vec2 pos,vec3 hue,float clock,float sz){
 vec2 v=(pt-pos)/sz;
 float light=g2((fract(clock+.50)-.5)*16.);
 float w=light*(.46*exp(-dot(v,v)*.68)+.68*exp(-dot(v,v)*7.2));
 vec3 c=mix(hue,vec3(1.),smoothstep(.45,1.09,w));
 o=over(o,vec4(c*min(1.,w),min(1.,w)));
}
void activity(inout vec4 o){
 float renewable=4.*t+.10, power=4.*t+.49;
 const vec3 green=vec3(.53,1.,.137), blue=vec3(.126,.734,1.);
 if(pt.y>65.&&pt.y<234.&&pt.x>197.&&pt.x<375.){
  for(int i=0;i<9;i++){
   vec3 site=windPulse[i];vec2 k=pt-site.xy;
   bool merge=(i%3)==2;
   if(dot(k,k)<88.){
    float passing=fract(renewable-site.z+.5)-.5;
    float power=g2(passing*(merge?18.4:21.));
    float glow=power*exp(-dot(k,k)/(merge?13.:7.));
    float glint=g2(k.y/.235)*g2(k.x/(merge?3.58:2.8));
    float alpha=min(.86,glow*.56+.69*glint*power);
    vec3 lightColor=mix(vec3(.353,1.,.066),vec3(.895,1.,.72),glint);
    o=over(o,vec4(lightColor*alpha,alpha));
   }
  }
 }
 if(pt.y>333.&&pt.y<386.&&pt.x>221.&&pt.x<305.){
  if(pt.x<257.9)o.rgb=solarPV(o.rgb,vec2(240.45,355.514),5.,.897);
  else o.rgb=solarPV(o.rgb,vec2(274.92,362.155),6.,.897);
 }
 if(pt.y>321.&&pt.y<410.&&pt.x>297.&&pt.x<350.2)o.rgb=spillway(o.rgb);
 if(pt.x<382.){
  sourceLight(o,vec2(310.38,373.04),green,renewable,4.34);
  sourceLight(o,vec2(272.4,378.2),green,renewable-.158,2.97);
  sourceLight(o,vec2(245.84,372.6),green,renewable-.244,3.31);
  sourceLight(o,vec2(213.36,359.),green,renewable-.458,4.723);
  sourceLight(o,vec2(351.37,95.15),green,renewable-.982,4.417);
 }
 if(pt.x>245.&&pt.y>251.){
  sourceLight(o,vec2(408.52,287.26),blue,power,4.8);
  sourceLight(o,vec2(425.9,270.06),blue,power-.118,4.629);
  sourceLight(o,vec2(332.9,461.4),blue,power-.051,4.48);
  sourceLight(o,vec2(261.7,519.42),blue,power-.997,5.73);
  sourceLight(o,vec2(289.,508.2),blue,power-.817,4.11);
 }
}

vec4 closeUp(vec4 c,sampler2D near,vec4 box,float part,float lod,vec2 p){
 vec2 q=(p-box.xy)/box.zw;
 vec2 e=min(q,1.-q)*box.zw;
 float edge=min(e.x,e.y);
 if(part<=0.||edge<=0.)return c;
 return mix(c,textureLod(near,q,lod),part*smoothstep(0.,9.,edge));
}
// Общая картинка крупнее экрана. Обычная выборка берёт уже уменьшенную копию и
// мылит её ещё раз, поэтому усредняем четыре точки из более подробной копии
// и слегка подчёркиваем грани.
vec4 sharp(vec2 p){
 vec2 q=(p-vec2(320.,305.))/566.+.5;
 float d=grain/566.,lod=log2(d*float(textureSize(plate,0).x)),fine=max(0.,lod-1.);
 vec4 c=.25*(textureLod(plate,q+d*vec2(.125,.375),fine)+textureLod(plate,q+d*vec2(-.375,.125),fine)
            +textureLod(plate,q+d*vec2(.375,-.125),fine)+textureLod(plate,q+d*vec2(-.125,-.375),fine));
 vec4 soft=textureLod(plate,q,max(0.,lod)+1.);
 if(soft.a>.02)c.rgb=clamp(c.rgb+.42*(c.rgb-soft.rgb*(c.a/soft.a)),0.,c.a);
 return c;
}
void main(){
 if(uv.x<0.||uv.y<0.||uv.x>1.||uv.y>1.){color=vec4(0.);return;}
 // Вентиляторы: картинка внутри диска повёрнута вместе с лопастями.
 vec2 at=pt;
 for(int i=0;i<16;i++){
  if(i>=fans)break;
  vec2 d=pt-fanAt[i].xy;
  if(dot(d,d)>5.)continue;
  vec4 m=fanAxes[i];
  vec2 r=vec2(d.x*m.w-d.y*m.z,d.y*m.x-d.x*m.y)/(m.x*m.w-m.y*m.z);
  if(dot(r,r)<.94){
   float c=cos(fanAt[i].z),s=sin(fanAt[i].z);
   r=vec2(r.x*c-r.y*s,r.x*s+r.y*c);
   at=fanAt[i].xy+m.xy*r.x+m.zw*r.y;
  }
 }
 vec4 o=sharp(at);
 o=closeUp(o,near0,box0,nearMix.x,nearLod.x,at);
 o=closeUp(o,near1,box1,nearMix.y,nearLod.y,at);
 if(pt.y<285.&&pt.x>201.&&pt.x<446.&&o.a>.01){
   float shade=0.;
   for(int i=0;i<3;i++){
    mat3 M=axes(i);vec3 base=origin(i);
    vec2 shift=vec2(.656,S*.543+C);
    vec2 ref=mill[i].xy+(base.z-3.1)*shift;
    if(length(pt-ref)>58.)continue;
    for(int j=0;j<3;j++){
     float a=mill[i].z-2.*TW*t+.096*(sin(TW*t+float(i)*1.04)-sin(float(i)*1.04))+TW*float(j)/3.;
     vec3 d=M*vec3(-sin(a),cos(a),0.)*lengthR(i);
     vec2 b=vec2(d.x,-d.y*S-d.z*C)+shift*d.z;
     float h=clip(dot(pt-ref,b)/dot(b,b));
     vec2 r=pt-ref-b*h;
     float s=1.79+.95*h;
     shade+=exp(-dot(r,r)/(s*s))*(1.-.34*h);
    }
   }
   o.rgb*=1.-min(.264,shade*.205)*smoothstep(.0,.12,o.g-o.b);
 }
 o.rgb=relight(o.rgb,o.a,pt);
 for(int j=0;j<7;j++){
  vec3 b=lamps[j];vec2 d=pt-b.xy;float r=dot(d,d);
  if(r<26.){
    float rate=.36+.63*pow(.5+.5*cos(5.*TW*t+b.z),12.);
    float opacity=rate*(.83*exp(-r*2.98)+.22*exp(-r*.28));
    o=over(o,vec4(vec3(1.,.21,.04)*opacity,opacity));
  }
 }
 if(pt.y<263.&&pt.y>149.&&pt.x>333.&&pt.x<470.){
   for(int i=0;i<2;i++){
    vec2 d=(pt-vents[i].xy)/vents[i].z;
    vec4 steam=vapour(d,float(i)+1.);
    steam.rgb=relight(steam.rgb,steam.a,pt);
    o=over(o,steam);
   }
 }
 vec4 busy=o;activity(busy);
 o=mix(o,busy,power);
 color=o;
}`;
	const currentVertex = `in vec4 point;
in vec4 track;
out vec2 path;
out vec4 info;
uniform vec3 focus;
uniform vec2 frame;
void main(){
 path=point.zw;
 info=track;
 gl_Position=vec4((point.xy-focus.xy)*vec2(1.,-1.)*focus.z*frame,0.,1.);
}`;
	const currentFragment = `in vec2 path;
in vec4 info;
out vec4 color;
uniform float t;
uniform float power;
uniform float surge;  // бросок тока после удара молнии
const float TAU=6.28318530718;
float gauss(float x){return exp(-x*x);}
float hash(float p){float r=fract(p*.1031);r*=r+33.33;return fract(r*(r+r));}
float ridge(float k){return mix(hash(floor(k)),hash(floor(k)+1.),fract(k))-.5;}
void main(){
 float id=info.x, lane=info.y;
 bool wind=id>3.5;
 bool clean=(id>.5&&id<2.5)||wind;
 float stem=wind?1.-smoothstep(.06,.88,lane):0.;
 bool primary=abs(lane)<.5&&id<1.5;
 float period=clean?256.:192.;
 float head=period*(t*4.+(clean?.10:.49));
 float d=path.x, v=path.y;
 float lag=id>1.5?0.:(lane<-.5?19.:lane>.5?37.:0.);
 float h=mod(head-d-lag+period*.241,period)-period*.241;
 float fw=clamp(length(vec2(dFdx(v),dFdy(v))),.06,1.9);
 float length0=wind?mix(54.,42.,stem):primary?(clean?93.:80.):(id>1.5?39.:37.);
 float tail=smoothstep(-2.4,3.,h)*(1.-smoothstep(0.,length0,h));
 float fore=gauss(h/(wind?3.92:primary?3.9:2.18));
 float near=gauss(info.z/1.54);
 float base=wind?mix(.22,.092,stem):primary?.159:.064;
 float reach=(primary?1.:.57)*(min(1.,fore+tail));
 if(wind)reach*=1.94;else if(id>1.5)reach*=1.33;
 reach=max(reach,surge*(.34+.66*gauss(sin(d*.045-t*150.)*1.6)))*power;
 float dim=1.-smoothstep(.77,1.,abs(v)/info.w);
 float line=gauss(v/(.261+fw*.42));
 float leak=gauss(v/(primary?2.21:1.36));
 float w=t*TAU;
 float random0=d+50.*id+(wind?0.:lane*96.);
 float jitter=.32*sin(22.*w+.44*d)+.18*sin(39.*w-.327*d);
 float s=random0+jitter;
 float arc=.96*ridge(.39*s+.43*cos(w*18.-d*.23))+1.12*ridge(.963*s+.53*sin(w*23.+d*.12))+.376*ridge(1.91*s);
 arc*=mix(.052,primary?1.66:.89,1.-near);
 if(wind)arc*=mix(1.34,.72,stem)*(.5+.5*smoothstep(0.,.36,abs(lane-.5)));
 float scale=wind?mix(.266,.336,stem):primary?.264:.158;
 float width=sqrt(scale*scale+.232*fw*fw);
 float beam=gauss((v-arc)/width);
 float veil=gauss((v-arc)/(.81+fw*.3));
 // Thin forked streamers return to the line at the next pin.
 float local=fract((s+7.3)/13.);
 float branch=arc*.646+sin(local*3.1415926)*((hash(floor((s+7.3)/13.))>.5?1.:-1.)*(1.66+1.45*ridge(s*.917))+.43*sin(d*.53+w*28.));
 float fork=gauss((v-branch)/(.135+.239*fw))*smoothstep(.01,.36,local)*(1.-smoothstep(.57,1.,local));
 float flare=fore*(.88*gauss(v/(.715+.33*fw))+.34*gauss(v/2.56));
 float flash=(.53*fore+.28*tail)*near;
 float rim=leak*(base*.28+reach*.41)+.22*reach*veil+.67*flash*gauss(v/2.6);
 float hot=line*(base+.296*reach)+reach*(beam+.72*veil+.486*fork)+.68*flare;
 float white=reach*(.91*beam+.36*fork+.15*line)+.824*flare+.64*flash*gauss(v/.891);
 vec3 hue=clean?vec3(.346,1.,.086):vec3(.018,.514,1.);
 vec3 core=clean?vec3(.724,1.,.242):vec3(.188,.811,1.);
 if(wind){
  float sheath=gauss(v/(1.235+.16*fw))*reach;
  hue=mix(vec3(.338,1.,.098),vec3(.085,.915,.118),stem);
  rim+=sheath*(.117+stem*.552);
  white*=1.-.27*stem;
 }
 float alpha=clamp(rim*.85+hot,0.,1.);
 vec3 col=mix(hue,core,smoothstep(.02,.914,hot));
 col=mix(col,vec3(.994,1.,1.),min(1.,white));
 color=vec4(col*alpha,alpha)*dim;
}`;
	const bladeVertex = `in vec3 loc;
in vec3 baseNormal;
in vec2 label;
out vec3 N;
out float red;
uniform vec3 focus;
uniform vec2 frame;
out vec2 spot;
uniform float t;
uniform vec3 mill[3];
void main(){
 int i=int(label.x+.1);float a=mill[i].z-12.56637061*t+.096*(sin(6.28318530718*t+float(i)*1.04)-sin(float(i)*1.04));
 mat3 R=axes(i)*mat3(vec3(cos(a),sin(a),0.),vec3(-sin(a),cos(a),0.),vec3(0.,0.,1.));
 vec3 move=R*loc;
 N=normalize(R*baseNormal);
 red=label.y;
 float S=.77714596,C=.62932039;
 vec2 xy=mill[i].xy+vec2(move.x,-move.y*S-move.z*C);
 spot=xy;
 vec3 p=origin(i)+move;
 gl_Position=vec4((xy-focus.xy)*vec2(1.,-1.)*focus.z*frame,(C*p.y-S*p.z)*.002,1.);
}`;
	const bladeFragment = `in vec3 N;
in float red;
in vec2 spot;
out vec4 color;
void main(){
 vec3 n=normalize(N);
 vec3 eye=vec3(0.,-.62932,.77715);
 if(dot(n,eye)<0.)n=-n;
 float a=max(0.,dot(normalize(vec3(-.656,.543,1)),n));
 float b=max(0.,dot(normalize(vec3(.3,-.75,.93)),n));
 float base=.505+.291*a+.183*b+.045*n.z;
 vec3 c=mix(vec3(.997,1.,1.018),vec3(.968,.221,.089),red)*base;
 float s=pow(max(dot(n,normalize(eye+vec3(-.656,.543,1.))),0.),44.);
 color=vec4(relight(min(c+vec3(.191,.194,.201)*s,vec3(1.)),1.,spot),1.);
}`;

	// Машина: кузов, фары с лучом по дороге, красные огни сзади.
	const carVertex = `in vec2 corner;
in vec4 place;  // x, y, направление
in vec2 look;   // видимость, оттенок кузова
out vec2 at;
out vec2 tone;
uniform vec3 focus;
uniform vec2 frame;
void main(){
 at=mix(vec2(-4.,-4.5),vec2(15.,4.5),corner);
 tone=look;
 vec2 p=place.xy+place.zw*at.x+vec2(-place.w,place.z)*at.y;
 gl_Position=vec4((p-focus.xy)*vec2(1.,-1.)*focus.z*frame,0.,1.);
}`;
	const carFragment = `in vec2 at;
in vec2 tone;
out vec4 color;
uniform float power;
float g(float x){return exp(-x*x);}
void main(){
 vec2 q=abs(at)-vec2(1.25,.42);
 float d=length(max(q,0.))+min(max(q.x,q.y),0.)-.22;
 float aa=max(fwidth(d),.02);
 float body=clamp(.5-d/aa,0.,1.);
 float roof=clamp(.5-(max(abs(at.x+.2)-.62,abs(at.y)-.4))/aa,0.,1.);
 vec3 paint=mix(vec3(.80,.84,.86),vec3(.30,.36,.40),tone.y);
 paint=mix(paint,paint*.34,roof*.8);
 float ahead=at.x-1.3;
 float beam=ahead>0.?exp(-ahead/4.6)*(g((at.y-.45)/(.34+.25*ahead))+g((at.y+.45)/(.34+.25*ahead))):0.;
 vec2 side=vec2(at.x,abs(at.y)-.42);
 float front=exp(-dot(side-vec2(1.42,0.),side-vec2(1.42,0.))/.10);
 float halo=exp(-dot(side-vec2(1.6,0.),side-vec2(1.6,0.))/1.5);
 float rear=exp(-dot(side+vec2(1.42,0.),side+vec2(1.42,0.))/.07);
 float rearHalo=exp(-dot(side+vec2(1.6,0.),side+vec2(1.6,0.))/.9);
 vec3 light=vec3(1.,.93,.74)*(beam*.42+front*1.3+halo*.42)+vec3(1.,.13,.05)*(rear*1.2+rearHalo*.4);
 color=vec4(paint*body*mix(.4,.9,power)+light,body)*tone.x;
}`;

	// Огонёк на шкафу или мачте: точка и мягкий ореол, у каждого свой ритм.
	const ledVertex = `in vec2 corner;
in vec4 place;  // x, y, цвет, сдвиг ритма
out vec2 at;
out vec2 kind;
uniform vec3 focus;
uniform vec2 frame;
void main(){
 at=corner*2.-1.;
 kind=place.zw;
 vec2 p=place.xy+at*(place.z==1.?2.1:1.5);
 gl_Position=vec4((p-focus.xy)*vec2(1.,-1.)*focus.z*frame,0.,1.);
}`;
	const ledFragment = `in vec2 at;
in vec2 kind;
out vec4 color;
uniform float power;
uniform float clock;
uniform float seen;
void main(){
 float r=dot(at,at);
 if(r>1.)discard;
 int k=int(kind.x+.5);
 vec3 hue=k==0?vec3(.35,1.,.3):k==1?vec3(1.,.16,.09):k==2?vec3(.3,.66,1.):vec3(1.,.66,.12);
 float beat=k==1?smoothstep(.35,.85,.5+.5*sin(clock*2.6+kind.y*6.28)):.62+.38*step(.32,fract(clock*(.45+.4*kind.y)+kind.y));
 float a=(exp(-r*46.)+.34*exp(-r*7.)*(1.-r))*beat*seen*mix(.15,1.,power);
 color=vec4(mix(hue,vec3(1.),exp(-r*90.)*.7)*a,a*.35);
}`;

	/* ---------- Работы: чертёж на площадке и дуга на испытательном посту ---------- */
	// Линия: начало и конец в метрах от середины листа, вес; у дуги — доли пути и номер нити.
	const lineVertex = `in float corner;
in vec4 a;
in vec4 b;
out vec3 at;
out vec4 paint;
uniform vec3 focus;
uniform vec2 frame;
uniform float power;
uniform float clock;
uniform float seen;
uniform float grain;  // единиц знака в точке экрана
const float S=.77714596,C=.62932039;
float hash(float n){return fract(sin(n*12.9898)*43758.5453);}
vec2 sheet(vec3 p,float lift){p*=1.2;return vec2(407.1+p.x,95.6-p.y*S-p.z*lift*C);}
// Дуга выгибается вверх и дрожит: новый путь двадцать раз в секунду.
vec2 arc(float k,float n){
 float id=n*7.+floor(k*10.+.5),beat=floor(clock*20.);
 vec2 p=mix(vec2(394.19,424.53),vec2(396.21,424.53),k);
 float loose=sin(k*3.14159);
 return p+vec2(hash(id+beat*1.7)-.5,hash(id+beat*2.3+4.)-.5)*loose*vec2(.5,.9)-vec2(0.,loose*(.5+.45*n));
}
void main(){
 int kind=int(b.w+.5);
 float beat=fract(clock/14.);
 // Лист лежит, поднимается в объём, стоит и складывается; первый миг — уже объём.
 float lift=beat<.66?1.:beat<.75?1.-smoothstep(.66,.75,beat):smoothstep(.84,1.,beat);
 vec2 p,q;float glow=0.;
 if(kind==1){
  float turn=fract(clock/5.2+.62);
  float on=smoothstep(0.,.02,turn)*(1.-smoothstep(.34,.4,turn));
  p=arc(a.x,a.w);q=arc(b.x,a.w);
  glow=on*power*(1.-.3*a.w)*mix(.3,1.,seen);
 }else{
  p=sheet(a.xyz,lift);q=sheet(b.xyz,lift);
  // Мелкие линии проявляются вблизи.
  glow=mix(.2,1.,power)*(a.w>.9?1.:mix(.12,1.,seen)*a.w)*mix(.62,1.,seen);
 }
 vec2 way=q-p;float len=max(length(way),1e-4);way/=len;
 vec2 side=vec2(-way.y,way.x);
 int i=int(corner);
 float ex=(i&1)==0?-1.:1.,ey=i<2?-1.:1.,reach=(kind==1?11.:5.)*grain;
 vec2 spot=(ex<0.?p:q)+way*ex*reach+side*ey*reach;
 at=vec3(ex<0.?-reach:len+reach,ey*reach,len)/grain;
 paint=vec4(kind==1?vec3(.55,.8,1.):vec3(.42,.9,.24),glow);
 gl_Position=glow<.004?vec4(2.,2.,2.,1.):vec4((spot-focus.xy)*vec2(1.,-1.)*focus.z*frame,0.,1.);
}`;
	const lineFragment = `in vec3 at;
in vec4 paint;
out vec4 color;
void main(){
 float x=max(max(-at.x,at.x-at.z),0.),d=length(vec2(x,at.y));
 bool spark=paint.b>.9;
 float core=smoothstep(spark?1.5:1.05,.35,d),glow=exp(-d*d*(spark?.05:.3));
 vec3 rgb=(mix(paint.rgb,vec3(1.),core*(spark?.85:.25))*core+paint.rgb*glow*(spark?.5:.22))*paint.w;
 color=vec4(rgb,max(core*.9,glow*.2)*paint.w);
}`;
	/** Трансформатор с размерами: x — вправо, y — вглубь, z — вверх. Вес 1 видно и издалека. */
	const sketch = () => {
		const rows = [];
		const line = (a, b, weight = 0.6) => rows.push(...a, weight, ...b, 0);
		const loop = (points, weight) => points.forEach((point, i) => line(point, points[(i + 1) % points.length], weight));
		const box = (x0, y0, z0, x1, y1, z1, weight) => {
			const ring = (z) => [[x0, y0, z], [x1, y0, z], [x1, y1, z], [x0, y1, z]];
			loop(ring(z0), weight);
			loop(ring(z1), weight);
			ring(z0).forEach((point, i) => line(point, ring(z1)[i], weight));
		};
		const ring = (x, y, z, radius, count, weight, upright) =>
			loop(
				Array.from({ length: count }, (_, i) => {
					const [c, s] = [Math.cos((i / count) * 2 * Math.PI) * radius, Math.sin((i / count) * 2 * Math.PI) * radius];
					return upright ? [x, y + c, z + s] : [x + c, y + s, z];
				}),
				weight
			);
		box(-4.6, -1.9, 0.7, 4.6, 1.9, 6.4, 1);
		box(-4.9, -2.2, 6.4, 4.9, 2.2, 6.8, 0.7);
		box(-5.2, -1.6, 0, 5.2, 1.6, 0.7, 0.5);
		for (let i = 0; i < 8; i += 1) {
			const x = -4 + i * 1.14;
			loop([[x, -1.9, 1.3], [x, -3.3, 1.3], [x, -3.3, 5.8], [x, -1.9, 5.8]], 0.5);
			loop([[x, 1.9, 1.3], [x, 3.3, 1.3], [x, 3.3, 5.8], [x, 1.9, 5.8]], 0.3);
		}
		[-3.6, 1.2].forEach((x) => ring(x, 1.5, 8.7, 0.85, 12, 0.6, true));
		[0, 3, 6, 9].forEach((i) => {
			const [c, s] = [Math.cos((i / 6) * Math.PI) * 0.85, Math.sin((i / 6) * Math.PI) * 0.85];
			line([-3.6, 1.5 + c, 8.7 + s], [1.2, 1.5 + c, 8.7 + s], 0.6);
		});
		[-2.9, 0, 2.9].forEach((x) => {
			line([x, -0.7, 6.8], [x, -0.7, 11.8], 1);
			[7.3, 8.2, 9.1, 10, 10.9].forEach((z, i) => ring(x, -0.7, z, 0.72 - i * 0.07, 8, 0.6));
			// Оси вводов на листе.
			line([x, -3.8, 0], [x, -3.4, 0], 0.5);
			line([x, 3.5, 0], [x, 4.3, 0], 0.5);
		});
		// Размеры: длина, ширина, высота.
		const tick = ([x, y, z]) => line([x - 0.3, y - 0.3, z], [x + 0.3, y + 0.3, z], 0.8);
		const size = (a, b) => {
			line(a, b, 0.8);
			[a, b].forEach(tick);
		};
		size([-4.9, -4.1, 0], [4.9, -4.1, 0]);
		size([6, -2.2, 0], [6, 2.2, 0]);
		size([6, -2.2, 0], [6, -2.2, 6.8]);
		line([4.9, -2.2, 6.8], [6.4, -2.2, 6.8], 0.5);
		line([4.9, -2.2, 0], [6.4, -2.2, 0], 0.5);
		line([4.9, 2.2, 0], [6.4, 2.2, 0], 0.5);
		[-4.9, 4.9].forEach((x) => line([x, -2.2, 0], [x, -4.4, 0], 0.5));
		// Дуга: три нити по десять отрезков.
		for (let thread = 0; thread < 3; thread += 1) {
			for (let i = 0; i < 10; i += 1) {
				rows.push(i / 10, 0, 0, thread, (i + 1) / 10, 0, 0, 1);
			}
		}
		return new Float32Array(rows);
	};

	/* ---------- Данные сцены ---------- */
	// Провода и лопасти из пакета, сжатые до целых чисел; положение огней и труб.
	const PROPS = {
		windPulse: [238.7036, 184.652, 0.9223, 232.9744, 215.4865, 1.091, 209.7757, 196.2039, 1.2276, 305.5556, 108.2357, 1.3018, 299.8264, 143.6367, 1.4898, 279.832, 111.166, 1.6562, 361.9834, 77.8604, 1.4807, 356.2541, 106.3649, 1.6393, 324.5624, 80.4098, 1.87],
		mill: [363.3333, 78.4193, 0.51, 305.5377, 108.7652, 1.16, 238.2508, 185.0978, 1.62],
		vents: [365, 241.3469, 11.2087, 55.7, 400.8, 250.6392, 8.5685, 43],
		lamps: [362.0316, 69.4576, 0, 307.3643, 99.8704, 0.45, 241.0721, 176.3946, 0.9, 375.7277, 243.5328, 1.35, 409.0129, 252.1992, 1.8, 292.1276, 483.325, 2.25, 443.6133, 339.4864, 2.7],
	};
	// Огоньки: x, y, цвет (0 — зелёный, 1 — красный, 2 — синий, 3 — жёлтый).
	const LEDS = [[387.4, 432.4, 0], [390.8, 425.1, 1], [405.2, 435.9, 1], [389.4, 435.9, 1], [265.8, 529.2, 2], [271.4, 527.5, 2], [277.0, 525.8, 2], [282.6, 524.1, 2], [288.2, 522.5, 2], [309.0, 488.8, 0], [309.0, 489.0, 3], [309.0, 489.2, 1], [327.6, 471.0, 0], [327.6, 471.2, 3], [327.6, 471.4, 1], [338.0, 482.8, 1], [356.1, 464.8, 1], [245.9, 217.5, 0], [313.0, 144.0, 0], [369.2, 105.6, 0], [351.1, 97.3, 0], [253.9, 369.5, 0], [254.8, 364.5, 0], [255.7, 359.6, 0], [256.6, 354.6, 0], [257.5, 349.6, 0], [287.9, 378.3, 0], [288.8, 373.3, 0], [289.7, 368.4, 0], [290.6, 363.4, 0], [291.5, 358.4, 0], [292.4, 353.5, 0], [298.4, 375.5, 0], [298.4, 375.8, 2], [298.4, 369.2, 0], [298.4, 369.5, 2], [298.4, 363.0, 0], [298.4, 363.2, 2], [305.7, 367.8, 0], [315.1, 367.8, 0], [405.0, 294.0, 0], [233.4, 537.3, 0], [237.9, 537.0, 0], [242.3, 536.8, 3], [246.8, 536.5, 0], [251.3, 536.3, 0], [251.6, 525.5, 1]];
	// Вентиляторы: центр и две полуоси диска на знаке.
	const FANS = [[332.71, 473.87, 0.74, -0.46, 0.0, -0.6], [334.81, 472.55, 0.74, -0.47, 0.0, -0.6], [336.91, 471.23, 0.74, -0.46, 0.0, -0.6], [339.01, 469.91, 0.74, -0.47, 0.0, -0.6], [415.53, 294.23, 0.93, 0.14, 0.0, -0.6], [418.18, 294.63, 0.93, 0.14, 0.0, -0.6], [420.83, 295.03, 0.93, 0.14, 0.0, -0.6], [423.48, 295.43, 0.93, 0.14, 0.0, -0.6], [423.49, 280.8, 0.92, 0.17, 0.0, -0.6], [426.12, 281.28, 0.92, 0.17, 0.0, -0.6], [428.74, 281.77, 0.92, 0.17, 0.0, -0.6], [332.85, 490.5, 0.43, -0.35, -0.45, -0.34], [335.91, 488.04, 0.43, -0.35, -0.45, -0.34], [350.95, 472.54, 0.43, -0.35, -0.45, -0.34], [354.01, 470.08, 0.43, -0.35, -0.45, -0.34], [299.15, 370.96, 0.78, 0.0, 0.0, -0.61], [301.25, 370.96, 0.78, 0.0, 0.0, -0.61], [299.15, 364.67, 0.78, 0.0, 0.0, -0.61], [301.25, 364.67, 0.78, 0.0, 0.0, -0.61], [299.15, 358.38, 0.78, 0.0, 0.0, -0.61], [301.25, 358.38, 0.78, 0.0, 0.0, -0.61], [306.8, 364.89, 0.42, 0.0, 0.0, -0.33], [313.9, 364.89, 0.42, 0.0, 0.0, -0.33], [403.9, 287.09, 0.62, 0.0, 0.0, -0.48], [403.9, 289.11, 0.62, 0.0, 0.0, -0.48], [234.9, 530.27, 1.92, 0.0, 0.0, -1.49], [240.8, 529.88, 1.92, 0.0, 0.0, -1.49], [246.8, 529.57, 1.92, 0.0, 0.0, -1.49], [312.1, 255.56, 1.92, 0.0, 0.0, -1.49], [320.9, 255.87, 1.92, 0.0, 0.0, -1.49], [329.7, 256.18, 1.92, 0.0, 0.0, -1.49], [321.8, 279.15, 1.92, 0.0, 0.0, -1.49], [326.9, 279.38, 1.92, 0.0, 0.0, -1.49], [332.1, 279.62, 1.92, 0.0, 0.0, -1.49], [308.0, 361.11, 1.45, 0.0, 0.0, -1.13], [312.8, 361.11, 1.45, 0.0, 0.0, -1.13]];
	const DATA = {
		ribbons: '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',
		ribbonScale: [50.0, 50.0, 50.0, 50.0, 100.0, 100.0, 50.0, 50.0],
		blades: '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',
		bladeScale: [800, 800, 800, 30000, 30000, 30000, 1000, 1000],
		indices: 'AAAQABEAAAARAAEAAQARABIAAQASAAIAAgASABMAAgATAAMAAwATABQAAwAUAAQABAAUABUABAAVAAUABQAVABYABQAWAAYABgAWABcABgAXAAcABwAXABgABwAYAAgACAAYABkACAAZAAkACQAZABoACQAaAAoACgAaABsACgAbAAsACwAbABwACwAcAAwADAAcAB0ADAAdAA0ADQAdAB4ADQAeAA4ADgAeAB8ADgAfAA8ADwAfABAADwAQAAAAIAAwADEAIAAxACEAIQAxADIAIQAyACIAIgAyADMAIgAzACMAIwAzADQAIwA0ACQAJAA0ADUAJAA1ACUAJQA1ADYAJQA2ACYAJgA2ADcAJgA3ACcAJwA3ADgAJwA4ACgAKAA4ADkAKAA5ACkAKQA5ADoAKQA6ACoAKgA6ADsAKgA7ACsAKwA7ADwAKwA8ACwALAA8AD0ALAA9AC0ALQA9AD4ALQA+AC4ALgA+AD8ALgA/AC8ALwA/ADAALwAwACAAQABQAFEAQABRAEEAQQBRAFIAQQBSAEIAQgBSAFMAQgBTAEMAQwBTAFQAQwBUAEQARABUAFUARABVAEUARQBVAFYARQBWAEYARgBWAFcARgBXAEcARwBXAFgARwBYAEgASABYAFkASABZAEkASQBZAFoASQBaAEoASgBaAFsASgBbAEsASwBbAFwASwBcAEwATABcAF0ATABdAE0ATQBdAF4ATQBeAE4ATgBeAF8ATgBfAE8ATwBfAFAATwBQAEAAYABwAHEAYABxAGEAYQBxAHIAYQByAGIAYgByAHMAYgBzAGMAYwBzAHQAYwB0AGQAZAB0AHUAZAB1AGUAZQB1AHYAZQB2AGYAZgB2AHcAZgB3AGcAZwB3AHgAZwB4AGgAaAB4AHkAaAB5AGkAaQB5AHoAaQB6AGoAagB6AHsAagB7AGsAawB7AHwAawB8AGwAbAB8AH0AbAB9AG0AbQB9AH4AbQB+AG4AbgB+AH8AbgB/AG8AbwB/AHAAbwBwAGAAgACQAJEAgACRAIEAgQCRAJIAgQCSAIIAggCSAJMAggCTAIMAgwCTAJQAgwCUAIQAhACUAJUAhACVAIUAhQCVAJYAhQCWAIYAhgCWAJcAhgCXAIcAhwCXAJgAhwCYAIgAiACYAJkAiACZAIkAiQCZAJoAiQCaAIoAigCaAJsAigCbAIsAiwCbAJwAiwCcAIwAjACcAJ0AjACdAI0AjQCdAJ4AjQCeAI4AjgCeAJ8AjgCfAI8AjwCfAJAAjwCQAIAAoACwALEAoACxAKEAoQCxALIAoQCyAKIAogCyALMAogCzAKMAowCzALQAowC0AKQApAC0ALUApAC1AKUApQC1ALYApQC2AKYApgC2ALcApgC3AKcApwC3ALgApwC4AKgAqAC4ALkAqAC5AKkAqQC5ALoAqQC6AKoAqgC6ALsAqgC7AKsAqwC7ALwAqwC8AKwArAC8AL0ArAC9AK0ArQC9AL4ArQC+AK4ArgC+AL8ArgC/AK8ArwC/ALAArwCwAKAAwADQANEAwADRAMEAwQDRANIAwQDSAMIAwgDSANMAwgDTAMMAwwDTANQAwwDUAMQAxADUANUAxADVAMUAxQDVANYAxQDWAMYAxgDWANcAxgDXAMcAxwDXANgAxwDYAMgAyADYANkAyADZAMkAyQDZANoAyQDaAMoAygDaANsAygDbAMsAywDbANwAywDcAMwAzADcAN0AzADdAM0AzQDdAN4AzQDeAM4AzgDeAN8AzgDfAM8AzwDfANAAzwDQAMAA4ADwAPEA4ADxAOEA4QDxAPIA4QDyAOIA4gDyAPMA4gDzAOMA4wDzAPQA4wD0AOQA5AD0APUA5AD1AOUA5QD1APYA5QD2AOYA5gD2APcA5gD3AOcA5wD3APgA5wD4AOgA6AD4APkA6AD5AOkA6QD5APoA6QD6AOoA6gD6APsA6gD7AOsA6wD7APwA6wD8AOwA7AD8AP0A7AD9AO0A7QD9AP4A7QD+AO4A7gD+AP8A7gD/AO8A7wD/APAA7wDwAOAAAAEQAREBAAERAQEBAQERARIBAQESAQIBAgESARMBAgETAQMBAwETARQBAwEUAQQBBAEUARUBBAEVAQUBBQEVARYBBQEWAQYBBgEWARcBBgEXAQcBBwEXARgBBwEYAQgBCAEYARkBCAEZAQkBCQEZARoBCQEaAQoBCgEaARsBCgEbAQsBCwEbARwBCwEcAQwBDAEcAR0BDAEdAQ0BDQEdAR4BDQEeAQ4BDgEeAR8BDgEfAQ8BDwEfARABDwEQAQABIAEwATEBIAExASEBIQExATIBIQEyASIBIgEyATMBIgEzASMBIwEzATQBIwE0ASQBJAE0ATUBJAE1ASUBJQE1ATYBJQE2ASYBJgE2ATcBJgE3AScBJwE3ATgBJwE4ASgBKAE4ATkBKAE5ASkBKQE5AToBKQE6ASoBKgE6ATsBKgE7ASsBKwE7ATwBKwE8ASwBLAE8AT0BLAE9AS0BLQE9AT4BLQE+AS4BLgE+AT8BLgE/AS8BLwE/ATABLwEwASABQAFQAVEBQAFRAUEBQQFRAVIBQQFSAUIBQgFSAVMBQgFTAUMBQwFTAVQBQwFUAUQBRAFUAVUBRAFVAUUBRQFVAVYBRQFWAUYBRgFWAVcBRgFXAUcBRwFXAVgBRwFYAUgBSAFYAVkBSAFZAUkBSQFZAVoBSQFaAUoBSgFaAVsBSgFbAUsBSwFbAVwBSwFcAUwBTAFcAV0BTAFdAU0BTQFdAV4BTQFeAU4BTgFeAV8BTgFfAU8BTwFfAVABTwFQAUABYAFwAXEBYAFxAWEBYQFxAXIBYQFyAWIBYgFyAXMBYgFzAWMBYwFzAXQBYwF0AWQBZAF0AXUBZAF1AWUBZQF1AXYBZQF2AWYBZgF2AXcBZgF3AWcBZwF3AXgBZwF4AWgBaAF4AXkBaAF5AWkBaQF5AXoBaQF6AWoBagF6AXsBagF7AWsBawF7AXwBawF8AWwBbAF8AX0BbAF9AW0BbQF9AX4BbQF+AW4BbgF+AX8BbgF/AW8BbwF/AXABbwFwAWABgAGPAY4BjgGNAYwBiwGKAYkBjgGMAYsBgQGAAY4BgwGCAYEBhQGEAYMBhwGGAYUBiQGIAYcBgQGOAYsBiwGJAYcBhwGFAYMBgwGBAYsBiwGHAYMBkAGfAZ4BngGdAZwBmwGaAZkBngGcAZsBkQGQAZ4BkwGSAZEBlQGUAZMBlwGWAZUBmQGYAZcBkQGeAZsBmwGZAZcBlwGVAZMBkwGRAZsBmwGXAZMBoAGvAa4BrgGtAawBqwGqAakBrgGsAasBoQGgAa4BowGiAaEBpQGkAaMBpwGmAaUBqQGoAacBoQGuAasBqwGpAacBpwGlAaMBowGhAasBqwGnAaMBsAGxAdEBsAHRAdABsQGyAdIBsQHSAdEBsgGzAdMBsgHTAdIBswG0AdQBswHUAdMBtAG1AdUBtAHVAdQBtQG2AdYBtQHWAdUBtgG3AdcBtgHXAdYBtwG4AdgBtwHYAdcBuAG5AdkBuAHZAdgBuQG6AdoBuQHaAdkBugG7AdsBugHbAdoBuwG8AdwBuwHcAdsBvAG9Ad0BvAHdAdwBvQG+Ad4BvQHeAd0BvgG/Ad8BvgHfAd4BvwHAAeABvwHgAd8BwAHBAeEBwAHhAeABwQHCAeIBwQHiAeEBwgHDAeMBwgHjAeIBwwHEAeQBwwHkAeMBxAHFAeUBxAHlAeQBxQHGAeYBxQHmAeUBxgHHAecBxgHnAeYBxwHIAegBxwHoAecByAHJAekByAHpAegByQHKAeoByQHqAekBygHLAesBygHrAeoBywHMAewBywHsAesBzAHNAe0BzAHtAewBzQHOAe4BzQHuAe0BzgHPAe8BzgHvAe4BzwGwAdABzwHQAe8B0AHRAfEB0AHxAfAB0QHSAfIB0QHyAfEB0gHTAfMB0gHzAfIB0wHUAfQB0wH0AfMB1AHVAfUB1AH1AfQB1QHWAfYB1QH2AfUB1gHXAfcB1gH3AfYB1wHYAfgB1wH4AfcB2AHZAfkB2AH5AfgB2QHaAfoB2QH6AfkB2gHbAfsB2gH7AfoB2wHcAfwB2wH8AfsB3AHdAf0B3AH9AfwB3QHeAf4B3QH+Af0B3gHfAf8B3gH/Af4B3wHgAQAC3wEAAv8B4AHhAQEC4AEBAgAC4QHiAQIC4QECAgEC4gHjAQMC4gEDAgIC4wHkAQQC4wEEAgMC5AHlAQUC5AEFAgQC5QHmAQYC5QEGAgUC5gHnAQcC5gEHAgYC5wHoAQgC5wEIAgcC6AHpAQkC6AEJAggC6QHqAQoC6QEKAgkC6gHrAQsC6gELAgoC6wHsAQwC6wEMAgsC7AHtAQ0C7AENAgwC7QHuAQ4C7QEOAg0C7gHvAQ8C7gEPAg4C7wHQAfAB7wHwAQ8C8AHxAREC8AERAhAC8QHyARIC8QESAhEC8gHzARMC8gETAhIC8wH0ARQC8wEUAhMC9AH1ARUC9AEVAhQC9QH2ARYC9QEWAhUC9gH3ARcC9gEXAhYC9wH4ARgC9wEYAhcC+AH5ARkC+AEZAhgC+QH6ARoC+QEaAhkC+gH7ARsC+gEbAhoC+wH8ARwC+wEcAhsC/AH9AR0C/AEdAhwC/QH+AR4C/QEeAh0C/gH/AR8C/gEfAh4C/wEAAiAC/wEgAh8CAAIBAiECAAIhAiACAQICAiICAQIiAiECAgIDAiMCAgIjAiICAwIEAiQCAwIkAiMCBAIFAiUCBAIlAiQCBQIGAiYCBQImAiUCBgIHAicCBgInAiYCBwIIAigCBwIoAicCCAIJAikCCAIpAigCCQIKAioCCQIqAikCCgILAisCCgIrAioCCwIMAiwCCwIsAisCDAINAi0CDAItAiwCDQIOAi4CDQIuAi0CDgIPAi8CDgIvAi4CDwLwARACDwIQAi8CEAIRAjECEAIxAjACEQISAjICEQIyAjECEgITAjMCEgIzAjICEwIUAjQCEwI0AjMCFAIVAjUCFAI1AjQCFQIWAjYCFQI2AjUCFgIXAjcCFgI3AjYCFwIYAjgCFwI4AjcCGAIZAjkCGAI5AjgCGQIaAjoCGQI6AjkCGgIbAjsCGgI7AjoCGwIcAjwCGwI8AjsCHAIdAj0CHAI9AjwCHQIeAj4CHQI+Aj0CHgIfAj8CHgI/Aj4CHwIgAkACHwJAAj8CIAIhAkECIAJBAkACIQIiAkICIQJCAkECIgIjAkMCIgJDAkICIwIkAkQCIwJEAkMCJAIlAkUCJAJFAkQCJQImAkYCJQJGAkUCJgInAkcCJgJHAkYCJwIoAkgCJwJIAkcCKAIpAkkCKAJJAkgCKQIqAkoCKQJKAkkCKgIrAksCKgJLAkoCKwIsAkwCKwJMAksCLAItAk0CLAJNAkwCLQIuAk4CLQJOAk0CLgIvAk8CLgJPAk4CLwIQAjACLwIwAk8CMAIxAlECMAJRAlACMQIyAlICMQJSAlECMgIzAlMCMgJTAlICMwI0AlQCMwJUAlMCNAI1AlUCNAJVAlQCNQI2AlYCNQJWAlUCNgI3AlcCNgJXAlYCNwI4AlgCNwJYAlcCOAI5AlkCOAJZAlgCOQI6AloCOQJaAlkCOgI7AlsCOgJbAloCOwI8AlwCOwJcAlsCPAI9Al0CPAJdAlwCPQI+Al4CPQJeAl0CPgI/Al8CPgJfAl4CPwJAAmACPwJgAl8CQAJBAmECQAJhAmACQQJCAmICQQJiAmECQgJDAmMCQgJjAmICQwJEAmQCQwJkAmMCRAJFAmUCRAJlAmQCRQJGAmYCRQJmAmUCRgJHAmcCRgJnAmYCRwJIAmgCRwJoAmcCSAJJAmkCSAJpAmgCSQJKAmoCSQJqAmkCSgJLAmsCSgJrAmoCSwJMAmwCSwJsAmsCTAJNAm0CTAJtAmwCTQJOAm4CTQJuAm0CTgJPAm8CTgJvAm4CTwIwAlACTwJQAm8CUAJRAnECUAJxAnACUQJSAnICUQJyAnECUgJTAnMCUgJzAnICUwJUAnQCUwJ0AnMCVAJVAnUCVAJ1AnQCVQJWAnYCVQJ2AnUCVgJXAncCVgJ3AnYCVwJYAngCVwJ4AncCWAJZAnkCWAJ5AngCWQJaAnoCWQJ6AnkCWgJbAnsCWgJ7AnoCWwJcAnwCWwJ8AnsCXAJdAn0CXAJ9AnwCXQJeAn4CXQJ+An0CXgJfAn8CXgJ/An4CXwJgAoACXwKAAn8CYAJhAoECYAKBAoACYQJiAoICYQKCAoECYgJjAoMCYgKDAoICYwJkAoQCYwKEAoMCZAJlAoUCZAKFAoQCZQJmAoYCZQKGAoUCZgJnAocCZgKHAoYCZwJoAogCZwKIAocCaAJpAokCaAKJAogCaQJqAooCaQKKAokCagJrAosCagKLAooCawJsAowCawKMAosCbAJtAo0CbAKNAowCbQJuAo4CbQKOAo0CbgJvAo8CbgKPAo4CbwJQAnACbwJwAo8CcAJxApECcAKRApACcQJyApICcQKSApECcgJzApMCcgKTApICcwJ0ApQCcwKUApMCdAJ1ApUCdAKVApQCdQJ2ApYCdQKWApUCdgJ3ApcCdgKXApYCdwJ4ApgCdwKYApcCeAJ5ApkCeAKZApgCeQJ6ApoCeQKaApkCegJ7ApsCegKbApoCewJ8ApwCewKcApsCfAJ9Ap0CfAKdApwCfQJ+Ap4CfQKeAp0CfgJ/Ap8CfgKfAp4CfwKAAqACfwKgAp8CgAKBAqECgAKhAqACgQKCAqICgQKiAqECggKDAqMCggKjAqICgwKEAqQCgwKkAqMChAKFAqUChAKlAqQChQKGAqYChQKmAqUChgKHAqcChgKnAqYChwKIAqgChwKoAqcCiAKJAqkCiAKpAqgCiQKKAqoCiQKqAqkCigKLAqsCigKrAqoCiwKMAqwCiwKsAqsCjAKNAq0CjAKtAqwCjQKOAq4CjQKuAq0CjgKPAq8CjgKvAq4CjwJwApACjwKQAq8CkAKRArECkAKxArACkQKSArICkQKyArECkgKTArMCkgKzArICkwKUArQCkwK0ArMClAKVArUClAK1ArQClQKWArYClQK2ArUClgKXArcClgK3ArYClwKYArgClwK4ArcCmAKZArkCmAK5ArgCmQKaAroCmQK6ArkCmgKbArsCmgK7AroCmwKcArwCmwK8ArsCnAKdAr0CnAK9ArwCnQKeAr4CnQK+Ar0CngKfAr8CngK/Ar4CnwKgAsACnwLAAr8CoAKhAsECoALBAsACoQKiAsICoQLCAsECogKjAsMCogLDAsICowKkAsQCowLEAsMCpAKlAsUCpALFAsQCpQKmAsYCpQLGAsUCpgKnAscCpgLHAsYCpwKoAsgCpwLIAscCqAKpAskCqALJAsgCqQKqAsoCqQLKAskCqgKrAssCqgLLAsoCqwKsAswCqwLMAssCrAKtAs0CrALNAswCrQKuAs4CrQLOAs0CrgKvAs8CrgLPAs4CrwKQArACrwKwAs8C0ALgAuEC0ALhAtEC0QLhAuIC0QLiAtIC0gLiAuMC0gLjAtMC0wLjAuQC0wLkAtQC1ALkAuUC1ALlAtUC1QLlAuYC1QLmAtYC1gLmAucC1gLnAtcC1wLnAugC1wLoAtgC2ALoAukC2ALpAtkC2QLpAuoC2QLqAtoC2gLqAusC2gLrAtsC2wLrAuwC2wLsAtwC3ALsAu0C3ALtAt0C3QLtAu4C3QLuAt4C3gLuAu8C3gLvAt8C3wLvAuAC3wLgAtAC8AIAAwED8AIBA/EC8QIBAwID8QICA/IC8gICAwMD8gIDA/MC8wIDAwQD8wIEA/QC9AIEAwUD9AIFA/UC9QIFAwYD9QIGA/YC9gIGAwcD9gIHA/cC9wIHAwgD9wIIA/gC+AIIAwkD+AIJA/kC+QIJAwoD+QIKA/oC+gIKAwsD+gILA/sC+wILAwwD+wIMA/wC/AIMAw0D/AINA/0C/QINAw4D/QIOA/4C/gIOAw8D/gIPA/8C/wIPAwAD/wIAA/ACEAMgAyEDEAMhAxEDEQMhAyIDEQMiAxIDEgMiAyMDEgMjAxMDEwMjAyQDEwMkAxQDFAMkAyUDFAMlAxUDFQMlAyYDFQMmAxYDFgMmAycDFgMnAxcDFwMnAygDFwMoAxgDGAMoAykDGAMpAxkDGQMpAyoDGQMqAxoDGgMqAysDGgMrAxsDGwMrAywDGwMsAxwDHAMsAy0DHAMtAx0DHQMtAy4DHQMuAx4DHgMuAy8DHgMvAx8DHwMvAyADHwMgAxADMANAA0EDMANBAzEDMQNBA0IDMQNCAzIDMgNCA0MDMgNDAzMDMwNDA0QDMwNEAzQDNANEA0UDNANFAzUDNQNFA0YDNQNGAzYDNgNGA0cDNgNHAzcDNwNHA0gDNwNIAzgDOANIA0kDOANJAzkDOQNJA0oDOQNKAzoDOgNKA0sDOgNLAzsDOwNLA0wDOwNMAzwDPANMA00DPANNAz0DPQNNA04DPQNOAz4DPgNOA08DPgNPAz8DPwNPA0ADPwNAAzADUANgA2EDUANhA1EDUQNhA2IDUQNiA1IDUgNiA2MDUgNjA1MDUwNjA2QDUwNkA1QDVANkA2UDVANlA1UDVQNlA2YDVQNmA1YDVgNmA2cDVgNnA1cDVwNnA2gDVwNoA1gDWANoA2kDWANpA1kDWQNpA2oDWQNqA1oDWgNqA2sDWgNrA1sDWwNrA2wDWwNsA1wDXANsA20DXANtA10DXQNtA24DXQNuA14DXgNuA28DXgNvA18DXwNvA2ADXwNgA1ADcAOAA4EDcAOBA3EDcQOBA4IDcQOCA3IDcgOCA4MDcgODA3MDcwODA4QDcwOEA3QDdAOEA4UDdAOFA3UDdQOFA4YDdQOGA3YDdgOGA4cDdgOHA3cDdwOHA4gDdwOIA3gDeAOIA4kDeAOJA3kDeQOJA4oDeQOKA3oDegOKA4sDegOLA3sDewOLA4wDewOMA3wDfAOMA40DfAONA30DfQONA44DfQOOA34DfgOOA48DfgOPA38DfwOPA4ADfwOAA3ADkAOgA6EDkAOhA5EDkQOhA6IDkQOiA5IDkgOiA6MDkgOjA5MDkwOjA6QDkwOkA5QDlAOkA6UDlAOlA5UDlQOlA6YDlQOmA5YDlgOmA6cDlgOnA5cDlwOnA6gDlwOoA5gDmAOoA6kDmAOpA5kDmQOpA6oDmQOqA5oDmgOqA6sDmgOrA5sDmwOrA6wDmwOsA5wDnAOsA60DnAOtA50DnQOtA64DnQOuA54DngOuA68DngOvA58DnwOvA6ADnwOgA5ADsAPAA8EDsAPBA7EDsQPBA8IDsQPCA7IDsgPCA8MDsgPDA7MDswPDA8QDswPEA7QDtAPEA8UDtAPFA7UDtQPFA8YDtQPGA7YDtgPGA8cDtgPHA7cDtwPHA8gDtwPIA7gDuAPIA8kDuAPJA7kDuQPJA8oDuQPKA7oDugPKA8sDugPLA7sDuwPLA8wDuwPMA7wDvAPMA80DvAPNA70DvQPNA84DvQPOA74DvgPOA88DvgPPA78DvwPPA8ADvwPAA7AD0APgA+ED0APhA9ED0QPhA+ID0QPiA9ID0gPiA+MD0gPjA9MD0wPjA+QD0wPkA9QD1APkA+UD1APlA9UD1QPlA+YD1QPmA9YD1gPmA+cD1gPnA9cD1wPnA+gD1wPoA9gD2APoA+kD2APpA9kD2QPpA+oD2QPqA9oD2gPqA+sD2gPrA9sD2wPrA+wD2wPsA9wD3APsA+0D3APtA90D3QPtA+4D3QPuA94D3gPuA+8D3gPvA98D3wPvA+AD3wPgA9AD8AMABAEE8AMBBPED8QMBBAIE8QMCBPID8gMCBAME8gMDBPMD8wMDBAQE8wMEBPQD9AMEBAUE9AMFBPUD9QMFBAYE9QMGBPYD9gMGBAcE9gMHBPcD9wMHBAgE9wMIBPgD+AMIBAkE+AMJBPkD+QMJBAoE+QMKBPoD+gMKBAsE+gMLBPsD+wMLBAwE+wMMBPwD/AMMBA0E/AMNBP0D/QMNBA4E/QMOBP4D/gMOBA8E/gMPBP8D/wMPBAAE/wMABPADEAQgBCEEEAQhBBEEEQQhBCIEEQQiBBIEEgQiBCMEEgQjBBMEEwQjBCQEEwQkBBQEFAQkBCUEFAQlBBUEFQQlBCYEFQQmBBYEFgQmBCcEFgQnBBcEFwQnBCgEFwQoBBgEGAQoBCkEGAQpBBkEGQQpBCoEGQQqBBoEGgQqBCsEGgQrBBsEGwQrBCwEGwQsBBwEHAQsBC0EHAQtBB0EHQQtBC4EHQQuBB4EHgQuBC8EHgQvBB8EHwQvBCAEHwQgBBAEMARABEEEMARBBDEEMQRBBEIEMQRCBDIEMgRCBEMEMgRDBDMEMwRDBEQEMwREBDQENAREBEUENARFBDUENQRFBEYENQRGBDYENgRGBEcENgRHBDcENwRHBEgENwRIBDgEOARIBEkEOARJBDkEOQRJBEoEOQRKBDoEOgRKBEsEOgRLBDsEOwRLBEwEOwRMBDwEPARMBE0EPARNBD0EPQRNBE4EPQROBD4EPgROBE8EPgRPBD8EPwRPBEAEPwRABDAEUARgBGEEUARhBFEEUQRhBGIEUQRiBFIEUgRiBGMEUgRjBFMEUwRjBGQEUwRkBFQEVARkBGUEVARlBFUEVQRlBGYEVQRmBFYEVgRmBGcEVgRnBFcEVwRnBGgEVwRoBFgEWARoBGkEWARpBFkEWQRpBGoEWQRqBFoEWgRqBGsEWgRrBFsEWwRrBGwEWwRsBFwEXARsBG0EXARtBF0EXQRtBG4EXQRuBF4EXgRuBG8EXgRvBF8EXwRvBGAEXwRgBFAEcASABIEEcASBBHEEcQSBBIIEcQSCBHIEcgSCBIMEcgSDBHMEcwSDBIQEcwSEBHQEdASEBIUEdASFBHUEdQSFBIYEdQSGBHYEdgSGBIcEdgSHBHcEdwSHBIgEdwSIBHgEeASIBIkEeASJBHkEeQSJBIoEeQSKBHoEegSKBIsEegSLBHsEewSLBIwEewSMBHwEfASMBI0EfASNBH0EfQSNBI4EfQSOBH4EfgSOBI8EfgSPBH8EfwSPBIAEfwSABHAEkASgBKEEkAShBJEEkQShBKIEkQSiBJIEkgSiBKMEkgSjBJMEkwSjBKQEkwSkBJQElASkBKUElASlBJUElQSlBKYElQSmBJYElgSmBKcElgSnBJcElwSnBKgElwSoBJgEmASoBKkEmASpBJkEmQSpBKoEmQSqBJoEmgSqBKsEmgSrBJsEmwSrBKwEmwSsBJwEnASsBK0EnAStBJ0EnQStBK4EnQSuBJ4EngSuBK8EngSvBJ8EnwSvBKAEnwSgBJAEsATABMEEsATBBLEEsQTBBMIEsQTCBLIEsgTCBMMEsgTDBLMEswTDBMQEswTEBLQEtATEBMUEtATFBLUEtQTFBMYEtQTGBLYEtgTGBMcEtgTHBLcEtwTHBMgEtwTIBLgEuATIBMkEuATJBLkEuQTJBMoEuQTKBLoEugTKBMsEugTLBLsEuwTLBMwEuwTMBLwEvATMBM0EvATNBL0EvQTNBM4EvQTOBL4EvgTOBM8EvgTPBL8EvwTPBMAEvwTABLAE0ATgBOEE0AThBNEE0QThBOIE0QTiBNIE0gTiBOME0gTjBNME0wTjBOQE0wTkBNQE1ATkBOUE1ATlBNUE1QTlBOYE1QTmBNYE1gTmBOcE1gTnBNcE1wTnBOgE1wToBNgE2AToBOkE2ATpBNkE2QTpBOoE2QTqBNoE2gTqBOsE2gTrBNsE2wTrBOwE2wTsBNwE3ATsBO0E3ATtBN0E3QTtBO4E3QTuBN4E3gTuBO8E3gTvBN8E3wTvBOAE3wTgBNAE8AQABQEF8AQBBfEE8QQBBQIF8QQCBfIE8gQCBQMF8gQDBfME8wQDBQQF8wQEBfQE9AQEBQUF9AQFBfUE9QQFBQYF9QQGBfYE9gQGBQcF9gQHBfcE9wQHBQgF9wQIBfgE+AQIBQkF+AQJBfkE+QQJBQoF+QQKBfoE+gQKBQsF+gQLBfsE+wQLBQwF+wQMBfwE/AQMBQ0F/AQNBf0E/QQNBQ4F/QQOBf4E/gQOBQ8F/gQPBf8E/wQPBQAF/wQABfAEEAUgBSEFEAUhBREFEQUhBSIFEQUiBRIFEgUiBSMFEgUjBRMFEwUjBSQFEwUkBRQFFAUkBSUFFAUlBRUFFQUlBSYFFQUmBRYFFgUmBScFFgUnBRcFFwUnBSgFFwUoBRgFGAUoBSkFGAUpBRkFGQUpBSoFGQUqBRoFGgUqBSsFGgUrBRsFGwUrBSwFGwUsBRwFHAUsBS0FHAUtBR0FHQUtBS4FHQUuBR4FHgUuBS8FHgUvBR8FHwUvBSAFHwUgBRAFMAVABUEFMAVBBTEFMQVBBUIFMQVCBTIFMgVCBUMFMgVDBTMFMwVDBUQFMwVEBTQFNAVEBUUFNAVFBTUFNQVFBUYFNQVGBTYFNgVGBUcFNgVHBTcFNwVHBUgFNwVIBTgFOAVIBUkFOAVJBTkFOQVJBUoFOQVKBToFOgVKBUsFOgVLBTsFOwVLBUwFOwVMBTwFPAVMBU0FPAVNBT0FPQVNBU4FPQVOBT4FPgVOBU8FPgVPBT8FPwVPBUAFPwVABTAFUAVgBWEFUAVhBVEFUQVhBWIFUQViBVIFUgViBWMFUgVjBVMFUwVjBWQFUwVkBVQFVAVkBWUFVAVlBVUFVQVlBWYFVQVmBVYFVgVmBWcFVgVnBVcFVwVnBWgFVwVoBVgFWAVoBWkFWAVpBVkFWQVpBWoFWQVqBVoFWgVqBWsFWgVrBVsFWwVrBWwFWwVsBVwFXAVsBW0FXAVtBV0FXQVtBW4FXQVuBV4FXgVuBW8FXgVvBV8FXwVvBWAFXwVgBVAFcAWABYEFcAWBBXEFcQWBBYIFcQWCBXIFcgWCBYMFcgWDBXMFcwWDBYQFcwWEBXQFdAWEBYUFdAWFBXUFdQWFBYYFdQWGBXYFdgWGBYcFdgWHBXcFdwWHBYgFdwWIBXgFeAWIBYkFeAWJBXkFeQWJBYoFeQWKBXoFegWKBYsFegWLBXsFewWLBYwFewWMBXwFfAWMBY0FfAWNBX0FfQWNBY4FfQWOBX4FfgWOBY8FfgWPBX8FfwWPBYAFfwWABXAFkAWgBaEFkAWhBZEFkQWhBaIFkQWiBZIFkgWiBaMFkgWjBZMFkwWjBaQFkwWkBZQFlAWkBaUFlAWlBZUFlQWlBaYFlQWmBZYFlgWmBacFlgWnBZcFlwWnBagFlwWoBZgFmAWoBakFmAWpBZkFmQWpBaoFmQWqBZoFmgWqBasFmgWrBZsFmwWrBawFmwWsBZwFnAWsBa0FnAWtBZ0FnQWtBa4FnQWuBZ4FngWuBa8FngWvBZ8FnwWvBaAFnwWgBZAFsAXABcEFsAXBBbEFsQXBBcIFsQXCBbIFsgXCBcMFsgXDBbMFswXDBcQFswXEBbQFtAXEBcUFtAXFBbUFtQXFBcYFtQXGBbYFtgXGBccFtgXHBbcFtwXHBcgFtwXIBbgFuAXIBckFuAXJBbkFuQXJBcoFuQXKBboFugXKBcsFugXLBbsFuwXLBcwFuwXMBbwFvAXMBc0FvAXNBb0FvQXNBc4FvQXOBb4FvgXOBc8FvgXPBb8FvwXPBcAFvwXABbAF0AXgBeEF0AXhBdEF0QXhBeIF0QXiBdIF0gXiBeMF0gXjBdMF0wXjBeQF0wXkBdQF1AXkBeUF1AXlBdUF1QXlBeYF1QXmBdYF1gXmBecF1gXnBdcF1wXnBegF1wXoBdgF2AXoBekF2AXpBdkF2QXpBeoF2QXqBdoF2gXqBesF2gXrBdsF2wXrBewF2wXsBdwF3AXsBe0F3AXtBd0F3QXtBe4F3QXuBd4F3gXuBe8F3gXvBd8F3wXvBeAF3wXgBdAF8AUABgEG8AUBBvEF8QUBBgIG8QUCBvIF8gUCBgMG8gUDBvMF8wUDBgQG8wUEBvQF9AUEBgUG9AUFBvUF9QUFBgYG9QUGBvYF9gUGBgcG9gUHBvcF9wUHBggG9wUIBvgF+AUIBgkG+AUJBvkF+QUJBgoG+QUKBvoF+gUKBgsG+gULBvsF+wULBgwG+wUMBvwF/AUMBg0G/AUNBv0F/QUNBg4G/QUOBv4F/gUOBg8G/gUPBv8F/wUPBgAG/wUABvAFEAYgBiEGEAYhBhEGEQYhBiIGEQYiBhIGEgYiBiMGEgYjBhMGEwYjBiQGEwYkBhQGFAYkBiUGFAYlBhUGFQYlBiYGFQYmBhYGFgYmBicGFgYnBhcGFwYnBigGFwYoBhgGGAYoBikGGAYpBhkGGQYpBioGGQYqBhoGGgYqBisGGgYrBhsGGwYrBiwGGwYsBhwGHAYsBi0GHAYtBh0GHQYtBi4GHQYuBh4GHgYuBi8GHgYvBh8GHwYvBiAGHwYgBhAGMAZABkEGMAZBBjEGMQZBBkIGMQZCBjIGMgZCBkMGMgZDBjMGMwZDBkQGMwZEBjQGNAZEBkUGNAZFBjUGNQZFBkYGNQZGBjYGNgZGBkcGNgZHBjcGNwZHBkgGNwZIBjgGOAZIBkkGOAZJBjkGOQZJBkoGOQZKBjoGOgZKBksGOgZLBjsGOwZLBkwGOwZMBjwGPAZMBk0GPAZNBj0GPQZNBk4GPQZOBj4GPgZOBk8GPgZPBj8GPwZPBkAGPwZABjAGUAZgBmEGUAZhBlEGUQZhBmIGUQZiBlIGUgZiBmMGUgZjBlMGUwZjBmQGUwZkBlQGVAZkBmUGVAZlBlUGVQZlBmYGVQZmBlYGVgZmBmcGVgZnBlcGVwZnBmgGVwZoBlgGWAZoBmkGWAZpBlkGWQZpBmoGWQZqBloGWgZqBmsGWgZrBlsGWwZrBmwGWwZsBlwGXAZsBm0GXAZtBl0GXQZtBm4GXQZuBl4GXgZuBm8GXgZvBl8GXwZvBmAGXwZgBlAGcAaABoEGcAaBBnEGcQaBBoIGcQaCBnIGcgaCBoMGcgaDBnMGcwaDBoQGcwaEBnQGdAaEBoUGdAaFBnUGdQaFBoYGdQaGBnYGdgaGBocGdgaHBncGdwaHBogGdwaIBngGeAaIBokGeAaJBnkGeQaJBooGeQaKBnoGegaKBosGegaLBnsGewaLBowGewaMBnwGfAaMBo0GfAaNBn0GfQaNBo4GfQaOBn4GfgaOBo8GfgaPBn8GfwaPBoAGfwaABnAGkAavBq4GrgatBqwGrAarBqoGqgapBqgGqAanBqYGpgalBqQGpAajBqIGogahBqAGoAafBp4GngadBpwGnAabBpoGmgaZBpgGmAaXBpYGlgaVBpQGlAaTBpIGkgaRBpAGkAauBqwGrAaqBqgGqAamBqQGpAaiBqAGoAaeBpwGnAaaBpgGmAaWBpQGlAaSBpAGkAasBqgGqAakBqAGoAacBpgGmAaUBpAGkAaoBqAGoAaYBpAGzwawBrEGsQayBrMGswa0BrUGtQa2BrcGtwa4BrkGuQa6BrsGuwa8Br0GvQa+Br8GvwbABsEGwQbCBsMGwwbEBsUGxQbGBscGxwbIBskGyQbKBssGywbMBs0GzQbOBs8GzwaxBrMGswa1BrcGtwa5BrsGuwa9Br8GvwbBBsMGwwbFBscGxwbJBssGywbNBs8GzwazBrcGtwa7Br8GvwbDBscGxwbLBs8Gzwa3Br8GvwbHBs8G0AbgBuEG0AbhBtEG0QbhBuIG0QbiBtIG0gbiBuMG0gbjBtMG0wbjBuQG0wbkBtQG1AbkBuUG1AblBtUG1QblBuYG1QbmBtYG1gbmBucG1gbnBtcG1wbnBugG1wboBtgG2AboBukG2AbpBtkG2QbpBuoG2QbqBtoG2gbqBusG2gbrBtsG2wbrBuwG2wbsBtwG3AbsBu0G3AbtBt0G3QbtBu4G3QbuBt4G3gbuBu8G3gbvBt8G3wbvBuAG3wbgBtAG8AYABwEH8AYBB/EG8QYBBwIH8QYCB/IG8gYCBwMH8gYDB/MG8wYDBwQH8wYEB/QG9AYEBwUH9AYFB/UG9QYFBwYH9QYGB/YG9gYGBwcH9gYHB/cG9wYHBwgH9wYIB/gG+AYIBwkH+AYJB/kG+QYJBwoH+QYKB/oG+gYKBwsH+gYLB/sG+wYLBwwH+wYMB/wG/AYMBw0H/AYNB/0G/QYNBw4H/QYOB/4G/gYOBw8H/gYPB/8G/wYPBwAH/wYAB/AGEAcgByEHEAchBxEHEQchByIHEQciBxIHEgciByMHEgcjBxMHEwcjByQHEwckBxQHFAckByUHFAclBxUHFQclByYHFQcmBxYHFgcmBycHFgcnBxcHFwcnBygHFwcoBxgHGAcoBykHGAcpBxkHGQcpByoHGQcqBxoHGgcqBysHGgcrBxsHGwcrBywHGwcsBxwHHAcsBy0HHActBx0HHQctBy4HHQcuBx4HHgcuBy8HHgcvBx8HHwcvByAHHwcgBxAHMAdAB0EHMAdBBzEHMQdBB0IHMQdCBzIHMgdCB0MHMgdDBzMHMwdDB0QHMwdEBzQHNAdEB0UHNAdFBzUHNQdFB0YHNQdGBzYHNgdGB0cHNgdHBzcHNwdHB0gHNwdIBzgHOAdIB0kHOAdJBzkHOQdJB0oHOQdKBzoHOgdKB0sHOgdLBzsHOwdLB0wHOwdMBzwHPAdMB00HPAdNBz0HPQdNB04HPQdOBz4HPgdOB08HPgdPBz8HPwdPB0AHPwdABzAHUAdgB2EHUAdhB1EHUQdhB2IHUQdiB1IHUgdiB2MHUgdjB1MHUwdjB2QHUwdkB1QHVAdkB2UHVAdlB1UHVQdlB2YHVQdmB1YHVgdmB2cHVgdnB1cHVwdnB2gHVwdoB1gHWAdoB2kHWAdpB1kHWQdpB2oHWQdqB1oHWgdqB2sHWgdrB1sHWwdrB2wHWwdsB1wHXAdsB20HXAdtB10HXQdtB24HXQduB14HXgduB28HXgdvB18HXwdvB2AHXwdgB1AHcAeAB4EHcAeBB3EHcQeBB4IHcQeCB3IHcgeCB4MHcgeDB3MHcweDB4QHcweEB3QHdAeEB4UHdAeFB3UHdQeFB4YHdQeGB3YHdgeGB4cHdgeHB3cHdweHB4gHdweIB3gHeAeIB4kHeAeJB3kHeQeJB4oHeQeKB3oHegeKB4sHegeLB3sHeweLB4wHeweMB3wHfAeMB40HfAeNB30HfQeNB44HfQeOB34HfgeOB48HfgePB38HfwePB4AHfweAB3AHkAegB6EHkAehB5EHkQehB6IHkQeiB5IHkgeiB6MHkgejB5MHkwejB6QHkwekB5QHlAekB6UHlAelB5UHlQelB6YHlQemB5YHlgemB6cHlgenB5cHlwenB6gHlweoB5gHmAeoB6kHmAepB5kHmQepB6oHmQeqB5oHmgeqB6sHmgerB5sHmwerB6wHmwesB5wHnAesB60HnAetB50HnQetB64HnQeuB54HngeuB68HngevB58HnwevB6AHnwegB5AHsAfAB8EHsAfBB7EHsQfBB8IHsQfCB7IHsgfCB8MHsgfDB7MHswfDB8QHswfEB7QHtAfEB8UHtAfFB7UHtQfFB8YHtQfGB7YHtgfGB8cHtgfHB7cHtwfHB8gHtwfIB7gHuAfIB8kHuAfJB7kHuQfJB8oHuQfKB7oHugfKB8sHugfLB7sHuwfLB8wHuwfMB7wHvAfMB80HvAfNB70HvQfNB84HvQfOB74HvgfOB88HvgfPB78HvwfPB8AHvwfAB7AH0AfgB+EH0AfhB9EH0QfhB+IH0QfiB9IH0gfiB+MH0gfjB9MH0wfjB+QH0wfkB9QH1AfkB+UH1AflB9UH1QflB+YH1QfmB9YH1gfmB+cH1gfnB9cH1wfnB+gH1wfoB9gH2AfoB+kH2AfpB9kH2QfpB+oH2QfqB9oH2gfqB+sH2gfrB9sH2wfrB+wH2wfsB9wH3AfsB+0H3AftB90H3QftB+4H3QfuB94H3gfuB+8H3gfvB98H3wfvB+AH3wfgB9AH8AcACAEI8AcBCPEH8QcBCAII8QcCCPIH8gcCCAMI8gcDCPMH8wcDCAQI8wcECPQH9AcECAUI9AcFCPUH9QcFCAYI9QcGCPYH9gcGCAcI9gcHCPcH9wcHCAgI9wcICPgH+AcICAkI+AcJCPkH+QcJCAoI+QcKCPoH+gcKCAsI+gcLCPsH+wcLCAwI+wcMCPwH/AcMCA0I/AcNCP0H/QcNCA4I/QcOCP4H/gcOCA8I/gcPCP8H/wcPCAAI/wcACPAHEAggCCEIEAghCBEIEQghCCIIEQgiCBIIEggiCCMIEggjCBMIEwgjCCQIEwgkCBQIFAgkCCUIFAglCBUIFQglCCYIFQgmCBYIFggmCCcIFggnCBcIFwgnCCgIFwgoCBgIGAgoCCkIGAgpCBkIGQgpCCoIGQgqCBoIGggqCCsIGggrCBsIGwgrCCwIGwgsCBwIHAgsCC0IHAgtCB0IHQgtCC4IHQguCB4IHgguCC8IHggvCB8IHwgvCCAIHwggCBAIMAhACEEIMAhBCDEIMQhBCEIIMQhCCDIIMghCCEMIMghDCDMIMwhDCEQIMwhECDQINAhECEUINAhFCDUINQhFCEYINQhGCDYINghGCEcINghHCDcINwhHCEgINwhICDgIOAhICEkIOAhJCDkIOQhJCEoIOQhKCDoIOghKCEsIOghLCDsIOwhLCEwIOwhMCDwIPAhMCE0IPAhNCD0IPQhNCE4IPQhOCD4IPghOCE8IPghPCD8IPwhPCEAIPwhACDAIUAhfCF4IXghdCFwIWwhaCFkIXghcCFsIUQhQCF4IUwhSCFEIVQhUCFMIVwhWCFUIWQhYCFcIUQheCFsIWwhZCFcIVwhVCFMIUwhRCFsIWwhXCFMIYAhvCG4IbghtCGwIawhqCGkIbghsCGsIYQhgCG4IYwhiCGEIZQhkCGMIZwhmCGUIaQhoCGcIYQhuCGsIawhpCGcIZwhlCGMIYwhhCGsIawhnCGMIcAh/CH4Ifgh9CHwIewh6CHkIfgh8CHsIcQhwCH4IcwhyCHEIdQh0CHMIdwh2CHUIeQh4CHcIcQh+CHsIewh5CHcIdwh1CHMIcwhxCHsIewh3CHMIgAiBCKEIgAihCKAIgQiCCKIIgQiiCKEIggiDCKMIggijCKIIgwiECKQIgwikCKMIhAiFCKUIhAilCKQIhQiGCKYIhQimCKUIhgiHCKcIhginCKYIhwiICKgIhwioCKcIiAiJCKkIiAipCKgIiQiKCKoIiQiqCKkIigiLCKsIigirCKoIiwiMCKwIiwisCKsIjAiNCK0IjAitCKwIjQiOCK4IjQiuCK0IjgiPCK8IjgivCK4IjwiQCLAIjwiwCK8IkAiRCLEIkAixCLAIkQiSCLIIkQiyCLEIkgiTCLMIkgizCLIIkwiUCLQIkwi0CLMIlAiVCLUIlAi1CLQIlQiWCLYIlQi2CLUIlgiXCLcIlgi3CLYIlwiYCLgIlwi4CLcImAiZCLkImAi5CLgImQiaCLoImQi6CLkImgibCLsImgi7CLoImwicCLwImwi8CLsInAidCL0InAi9CLwInQieCL4InQi+CL0IngifCL8Ingi/CL4InwiACKAInwigCL8IoAihCMEIoAjBCMAIoQiiCMIIoQjCCMEIogijCMMIogjDCMIIowikCMQIowjECMMIpAilCMUIpAjFCMQIpQimCMYIpQjGCMUIpginCMcIpgjHCMYIpwioCMgIpwjICMcIqAipCMkIqAjJCMgIqQiqCMoIqQjKCMkIqgirCMsIqgjLCMoIqwisCMwIqwjMCMsIrAitCM0IrAjNCMwIrQiuCM4IrQjOCM0IrgivCM8IrgjPCM4IrwiwCNAIrwjQCM8IsAixCNEIsAjRCNAIsQiyCNIIsQjSCNEIsgizCNMIsgjTCNIIswi0CNQIswjUCNMItAi1CNUItAjVCNQItQi2CNYItQjWCNUItgi3CNcItgjXCNYItwi4CNgItwjYCNcIuAi5CNkIuAjZCNgIuQi6CNoIuQjaCNkIugi7CNsIugjbCNoIuwi8CNwIuwjcCNsIvAi9CN0IvAjdCNwIvQi+CN4IvQjeCN0Ivgi/CN8IvgjfCN4IvwigCMAIvwjACN8IwAjBCOEIwAjhCOAIwQjCCOIIwQjiCOEIwgjDCOMIwgjjCOIIwwjECOQIwwjkCOMIxAjFCOUIxAjlCOQIxQjGCOYIxQjmCOUIxgjHCOcIxgjnCOYIxwjICOgIxwjoCOcIyAjJCOkIyAjpCOgIyQjKCOoIyQjqCOkIygjLCOsIygjrCOoIywjMCOwIywjsCOsIzAjNCO0IzAjtCOwIzQjOCO4IzQjuCO0IzgjPCO8IzgjvCO4IzwjQCPAIzwjwCO8I0AjRCPEI0AjxCPAI0QjSCPII0QjyCPEI0gjTCPMI0gjzCPII0wjUCPQI0wj0CPMI1AjVCPUI1Aj1CPQI1QjWCPYI1Qj2CPUI1gjXCPcI1gj3CPYI1wjYCPgI1wj4CPcI2AjZCPkI2Aj5CPgI2QjaCPoI2Qj6CPkI2gjbCPsI2gj7CPoI2wjcCPwI2wj8CPsI3AjdCP0I3Aj9CPwI3QjeCP4I3Qj+CP0I3gjfCP8I3gj/CP4I3wjACOAI3wjgCP8I4AjhCAEJ4AgBCQAJ4QjiCAIJ4QgCCQEJ4gjjCAMJ4ggDCQIJ4wjkCAQJ4wgECQMJ5AjlCAUJ5AgFCQQJ5QjmCAYJ5QgGCQUJ5gjnCAcJ5ggHCQYJ5wjoCAgJ5wgICQcJ6AjpCAkJ6AgJCQgJ6QjqCAoJ6QgKCQkJ6gjrCAsJ6ggLCQoJ6wjsCAwJ6wgMCQsJ7AjtCA0J7AgNCQwJ7QjuCA4J7QgOCQ0J7gjvCA8J7ggPCQ4J7wjwCBAJ7wgQCQ8J8AjxCBEJ8AgRCRAJ8QjyCBIJ8QgSCREJ8gjzCBMJ8ggTCRIJ8wj0CBQJ8wgUCRMJ9Aj1CBUJ9AgVCRQJ9Qj2CBYJ9QgWCRUJ9gj3CBcJ9ggXCRYJ9wj4CBgJ9wgYCRcJ+Aj5CBkJ+AgZCRgJ+Qj6CBoJ+QgaCRkJ+gj7CBsJ+ggbCRoJ+wj8CBwJ+wgcCRsJ/Aj9CB0J/AgdCRwJ/Qj+CB4J/QgeCR0J/gj/CB8J/ggfCR4J/wjgCAAJ/wgACR8JAAkBCSEJAAkhCSAJAQkCCSIJAQkiCSEJAgkDCSMJAgkjCSIJAwkECSQJAwkkCSMJBAkFCSUJBAklCSQJBQkGCSYJBQkmCSUJBgkHCScJBgknCSYJBwkICSgJBwkoCScJCAkJCSkJCAkpCSgJCQkKCSoJCQkqCSkJCgkLCSsJCgkrCSoJCwkMCSwJCwksCSsJDAkNCS0JDAktCSwJDQkOCS4JDQkuCS0JDgkPCS8JDgkvCS4JDwkQCTAJDwkwCS8JEAkRCTEJEAkxCTAJEQkSCTIJEQkyCTEJEgkTCTMJEgkzCTIJEwkUCTQJEwk0CTMJFAkVCTUJFAk1CTQJFQkWCTYJFQk2CTUJFgkXCTcJFgk3CTYJFwkYCTgJFwk4CTcJGAkZCTkJGAk5CTgJGQkaCToJGQk6CTkJGgkbCTsJGgk7CToJGwkcCTwJGwk8CTsJHAkdCT0JHAk9CTwJHQkeCT4JHQk+CT0JHgkfCT8JHgk/CT4JHwkACSAJHwkgCT8JIAkhCUEJIAlBCUAJIQkiCUIJIQlCCUEJIgkjCUMJIglDCUIJIwkkCUQJIwlECUMJJAklCUUJJAlFCUQJJQkmCUYJJQlGCUUJJgknCUcJJglHCUYJJwkoCUgJJwlICUcJKAkpCUkJKAlJCUgJKQkqCUoJKQlKCUkJKgkrCUsJKglLCUoJKwksCUwJKwlMCUsJLAktCU0JLAlNCUwJLQkuCU4JLQlOCU0JLgkvCU8JLglPCU4JLwkwCVAJLwlQCU8JMAkxCVEJMAlRCVAJMQkyCVIJMQlSCVEJMgkzCVMJMglTCVIJMwk0CVQJMwlUCVMJNAk1CVUJNAlVCVQJNQk2CVYJNQlWCVUJNgk3CVcJNglXCVYJNwk4CVgJNwlYCVcJOAk5CVkJOAlZCVgJOQk6CVoJOQlaCVkJOgk7CVsJOglbCVoJOwk8CVwJOwlcCVsJPAk9CV0JPAldCVwJPQk+CV4JPQleCV0JPgk/CV8JPglfCV4JPwkgCUAJPwlACV8JQAlBCWEJQAlhCWAJQQlCCWIJQQliCWEJQglDCWMJQgljCWIJQwlECWQJQwlkCWMJRAlFCWUJRAllCWQJRQlGCWYJRQlmCWUJRglHCWcJRglnCWYJRwlICWgJRwloCWcJSAlJCWkJSAlpCWgJSQlKCWoJSQlqCWkJSglLCWsJSglrCWoJSwlMCWwJSwlsCWsJTAlNCW0JTAltCWwJTQlOCW4JTQluCW0JTglPCW8JTglvCW4JTwlQCXAJTwlwCW8JUAlRCXEJUAlxCXAJUQlSCXIJUQlyCXEJUglTCXMJUglzCXIJUwlUCXQJUwl0CXMJVAlVCXUJVAl1CXQJVQlWCXYJVQl2CXUJVglXCXcJVgl3CXYJVwlYCXgJVwl4CXcJWAlZCXkJWAl5CXgJWQlaCXoJWQl6CXkJWglbCXsJWgl7CXoJWwlcCXwJWwl8CXsJXAldCX0JXAl9CXwJXQleCX4JXQl+CX0JXglfCX8JXgl/CX4JXwlACWAJXwlgCX8JYAlhCYEJYAmBCYAJYQliCYIJYQmCCYEJYgljCYMJYgmDCYIJYwlkCYQJYwmECYMJZAllCYUJZAmFCYQJZQlmCYYJZQmGCYUJZglnCYcJZgmHCYYJZwloCYgJZwmICYcJaAlpCYkJaAmJCYgJaQlqCYoJaQmKCYkJaglrCYsJagmLCYoJawlsCYwJawmMCYsJbAltCY0JbAmNCYwJbQluCY4JbQmOCY0JbglvCY8JbgmPCY4JbwlwCZAJbwmQCY8JcAlxCZEJcAmRCZAJcQlyCZIJcQmSCZEJcglzCZMJcgmTCZIJcwl0CZQJcwmUCZMJdAl1CZUJdAmVCZQJdQl2CZYJdQmWCZUJdgl3CZcJdgmXCZYJdwl4CZgJdwmYCZcJeAl5CZkJeAmZCZgJeQl6CZoJeQmaCZkJegl7CZsJegmbCZoJewl8CZwJewmcCZsJfAl9CZ0JfAmdCZwJfQl+CZ4JfQmeCZ0Jfgl/CZ8JfgmfCZ4JfwlgCYAJfwmACZ8JoAmwCbEJoAmxCaEJoQmxCbIJoQmyCaIJogmyCbMJogmzCaMJowmzCbQJowm0CaQJpAm0CbUJpAm1CaUJpQm1CbYJpQm2CaYJpgm2CbcJpgm3CacJpwm3CbgJpwm4CagJqAm4CbkJqAm5CakJqQm5CboJqQm6CaoJqgm6CbsJqgm7CasJqwm7CbwJqwm8CawJrAm8Cb0JrAm9Ca0JrQm9Cb4JrQm+Ca4Jrgm+Cb8Jrgm/Ca8Jrwm/CbAJrwmwCaAJwAnQCdEJwAnRCcEJwQnRCdIJwQnSCcIJwgnSCdMJwgnTCcMJwwnTCdQJwwnUCcQJxAnUCdUJxAnVCcUJxQnVCdYJxQnWCcYJxgnWCdcJxgnXCccJxwnXCdgJxwnYCcgJyAnYCdkJyAnZCckJyQnZCdoJyQnaCcoJygnaCdsJygnbCcsJywnbCdwJywncCcwJzAncCd0JzAndCc0JzQndCd4JzQneCc4JzgneCd8JzgnfCc8JzwnfCdAJzwnQCcAJ4AnwCfEJ4AnxCeEJ4QnxCfIJ4QnyCeIJ4gnyCfMJ4gnzCeMJ4wnzCfQJ4wn0CeQJ5An0CfUJ5An1CeUJ5Qn1CfYJ5Qn2CeYJ5gn2CfcJ5gn3CecJ5wn3CfgJ5wn4CegJ6An4CfkJ6An5CekJ6Qn5CfoJ6Qn6CeoJ6gn6CfsJ6gn7CesJ6wn7CfwJ6wn8CewJ7An8Cf0J7An9Ce0J7Qn9Cf4J7Qn+Ce4J7gn+Cf8J7gn/Ce8J7wn/CfAJ7wnwCeAJAAoQChEKAAoRCgEKAQoRChIKAQoSCgIKAgoSChMKAgoTCgMKAwoTChQKAwoUCgQKBAoUChUKBAoVCgUKBQoVChYKBQoWCgYKBgoWChcKBgoXCgcKBwoXChgKBwoYCggKCAoYChkKCAoZCgkKCQoZChoKCQoaCgoKCgoaChsKCgobCgsKCwobChwKCwocCgwKDAocCh0KDAodCg0KDQodCh4KDQoeCg4KDgoeCh8KDgofCg8KDwofChAKDwoQCgAKIAowCjEKIAoxCiEKIQoxCjIKIQoyCiIKIgoyCjMKIgozCiMKIwozCjQKIwo0CiQKJAo0CjUKJAo1CiUKJQo1CjYKJQo2CiYKJgo2CjcKJgo3CicKJwo3CjgKJwo4CigKKAo4CjkKKAo5CikKKQo5CjoKKQo6CioKKgo6CjsKKgo7CisKKwo7CjwKKwo8CiwKLAo8Cj0KLAo9Ci0KLQo9Cj4KLQo+Ci4KLgo+Cj8KLgo/Ci8KLwo/CjAKLwowCiAKQApQClEKQApRCkEKQQpRClIKQQpSCkIKQgpSClMKQgpTCkMKQwpTClQKQwpUCkQKRApUClUKRApVCkUKRQpVClYKRQpWCkYKRgpWClcKRgpXCkcKRwpXClgKRwpYCkgKSApYClkKSApZCkkKSQpZCloKSQpaCkoKSgpaClsKSgpbCksKSwpbClwKSwpcCkwKTApcCl0KTApdCk0KTQpdCl4KTQpeCk4KTgpeCl8KTgpfCk8KTwpfClAKTwpQCkAKYApwCnEKYApxCmEKYQpxCnIKYQpyCmIKYgpyCnMKYgpzCmMKYwpzCnQKYwp0CmQKZAp0CnUKZAp1CmUKZQp1CnYKZQp2CmYKZgp2CncKZgp3CmcKZwp3CngKZwp4CmgKaAp4CnkKaAp5CmkKaQp5CnoKaQp6CmoKagp6CnsKagp7CmsKawp7CnwKawp8CmwKbAp8Cn0KbAp9Cm0KbQp9Cn4KbQp+Cm4Kbgp+Cn8Kbgp/Cm8Kbwp/CnAKbwpwCmAKgAqQCpEKgAqRCoEKgQqRCpIKgQqSCoIKggqSCpMKggqTCoMKgwqTCpQKgwqUCoQKhAqUCpUKhAqVCoUKhQqVCpYKhQqWCoYKhgqWCpcKhgqXCocKhwqXCpgKhwqYCogKiAqYCpkKiAqZCokKiQqZCpoKiQqaCooKigqaCpsKigqbCosKiwqbCpwKiwqcCowKjAqcCp0KjAqdCo0KjQqdCp4KjQqeCo4KjgqeCp8KjgqfCo8KjwqfCpAKjwqQCoAKoAqwCrEKoAqxCqEKoQqxCrIKoQqyCqIKogqyCrMKogqzCqMKowqzCrQKowq0CqQKpAq0CrUKpAq1CqUKpQq1CrYKpQq2CqYKpgq2CrcKpgq3CqcKpwq3CrgKpwq4CqgKqAq4CrkKqAq5CqkKqQq5CroKqQq6CqoKqgq6CrsKqgq7CqsKqwq7CrwKqwq8CqwKrAq8Cr0KrAq9Cq0KrQq9Cr4KrQq+Cq4Krgq+Cr8Krgq/Cq8Krwq/CrAKrwqwCqAKwArQCtEKwArRCsEKwQrRCtIKwQrSCsIKwgrSCtMKwgrTCsMKwwrTCtQKwwrUCsQKxArUCtUKxArVCsUKxQrVCtYKxQrWCsYKxgrWCtcKxgrXCscKxwrXCtgKxwrYCsgKyArYCtkKyArZCskKyQrZCtoKyQraCsoKygraCtsKygrbCssKywrbCtwKywrcCswKzArcCt0KzArdCs0KzQrdCt4KzQreCs4KzgreCt8KzgrfCs8KzwrfCtAKzwrQCsAK4ArwCvEK4ArxCuEK4QrxCvIK4QryCuIK4gryCvMK4grzCuMK4wrzCvQK4wr0CuQK5Ar0CvUK5Ar1CuUK5Qr1CvYK5Qr2CuYK5gr2CvcK5gr3CucK5wr3CvgK5wr4CugK6Ar4CvkK6Ar5CukK6Qr5CvoK6Qr6CuoK6gr6CvsK6gr7CusK6wr7CvwK6wr8CuwK7Ar8Cv0K7Ar9Cu0K7Qr9Cv4K7Qr+Cu4K7gr+Cv8K7gr/Cu8K7wr/CvAK7wrwCuAKAAsQCxELAAsRCwELAQsRCxILAQsSCwILAgsSCxMLAgsTCwMLAwsTCxQLAwsUCwQLBAsUCxULBAsVCwULBQsVCxYLBQsWCwYLBgsWCxcLBgsXCwcLBwsXCxgLBwsYCwgLCAsYCxkLCAsZCwkLCQsZCxoLCQsaCwoLCgsaCxsLCgsbCwsLCwsbCxwLCwscCwwLDAscCx0LDAsdCw0LDQsdCx4LDQseCw4LDgseCx8LDgsfCw8LDwsfCxALDwsQCwALIAswCzELIAsxCyELIQsxCzILIQsyCyILIgsyCzMLIgszCyMLIwszCzQLIws0CyQLJAs0CzULJAs1CyULJQs1CzYLJQs2CyYLJgs2CzcLJgs3CycLJws3CzgLJws4CygLKAs4CzkLKAs5CykLKQs5CzoLKQs6CyoLKgs6CzsLKgs7CysLKws7CzwLKws8CywLLAs8Cz0LLAs9Cy0LLQs9Cz4LLQs+Cy4LLgs+Cz8LLgs/Cy8LLws/CzALLwswCyALQAtQC1ELQAtRC0ELQQtRC1ILQQtSC0ILQgtSC1MLQgtTC0MLQwtTC1QLQwtUC0QLRAtUC1ULRAtVC0ULRQtVC1YLRQtWC0YLRgtWC1cLRgtXC0cLRwtXC1gLRwtYC0gLSAtYC1kLSAtZC0kLSQtZC1oLSQtaC0oLSgtaC1sLSgtbC0sLSwtbC1wLSwtcC0wLTAtcC10LTAtdC00LTQtdC14LTQteC04LTgteC18LTgtfC08LTwtfC1ALTwtQC0ALYAtwC3ELYAtxC2ELYQtxC3ILYQtyC2ILYgtyC3MLYgtzC2MLYwtzC3QLYwt0C2QLZAt0C3ULZAt1C2ULZQt1C3YLZQt2C2YLZgt2C3cLZgt3C2cLZwt3C3gLZwt4C2gLaAt4C3kLaAt5C2kLaQt5C3oLaQt6C2oLagt6C3sLagt7C2sLawt7C3wLawt8C2wLbAt8C30LbAt9C20LbQt9C34LbQt+C24Lbgt+C38Lbgt/C28Lbwt/C3ALbwtwC2ALgAuQC5ELgAuRC4ELgQuRC5ILgQuSC4ILgguSC5MLgguTC4MLgwuTC5QLgwuUC4QLhAuUC5ULhAuVC4ULhQuVC5YLhQuWC4YLhguWC5cLhguXC4cLhwuXC5gLhwuYC4gLiAuYC5kLiAuZC4kLiQuZC5oLiQuaC4oLiguaC5sLigubC4sLiwubC5wLiwucC4wLjAucC50LjAudC40LjQudC54LjQueC44LjgueC58LjgufC48LjwufC5ALjwuQC4ALoAuwC7ELoAuxC6ELoQuxC7ILoQuyC6ILoguyC7MLoguzC6MLowuzC7QLowu0C6QLpAu0C7ULpAu1C6ULpQu1C7YLpQu2C6YLpgu2C7cLpgu3C6cLpwu3C7gLpwu4C6gLqAu4C7kLqAu5C6kLqQu5C7oLqQu6C6oLqgu6C7sLqgu7C6sLqwu7C7wLqwu8C6wLrAu8C70LrAu9C60LrQu9C74LrQu+C64Lrgu+C78Lrgu/C68Lrwu/C7ALrwuwC6ALwAvQC9ELwAvRC8ELwQvRC9ILwQvSC8ILwgvSC9MLwgvTC8MLwwvTC9QLwwvUC8QLxAvUC9ULxAvVC8ULxQvVC9YLxQvWC8YLxgvWC9cLxgvXC8cLxwvXC9gLxwvYC8gLyAvYC9kLyAvZC8kLyQvZC9oLyQvaC8oLygvaC9sLygvbC8sLywvbC9wLywvcC8wLzAvcC90LzAvdC80LzQvdC94LzQveC84LzgveC98LzgvfC88LzwvfC9ALzwvQC8AL4AvwC/EL4AvxC+EL4QvxC/IL4QvyC+IL4gvyC/ML4gvzC+ML4wvzC/QL4wv0C+QL5Av0C/UL5Av1C+UL5Qv1C/YL5Qv2C+YL5gv2C/cL5gv3C+cL5wv3C/gL5wv4C+gL6Av4C/kL6Av5C+kL6Qv5C/oL6Qv6C+oL6gv6C/sL6gv7C+sL6wv7C/wL6wv8C+wL7Av8C/0L7Av9C+0L7Qv9C/4L7Qv+C+4L7gv+C/8L7gv/C+8L7wv/C/AL7wvwC+ALAAwQDBEMAAwRDAEMAQwRDBIMAQwSDAIMAgwSDBMMAgwTDAMMAwwTDBQMAwwUDAQMBAwUDBUMBAwVDAUMBQwVDBYMBQwWDAYMBgwWDBcMBgwXDAcMBwwXDBgMBwwYDAgMCAwYDBkMCAwZDAkMCQwZDBoMCQwaDAoMCgwaDBsMCgwbDAsMCwwbDBwMCwwcDAwMDAwcDB0MDAwdDA0MDQwdDB4MDQweDA4MDgweDB8MDgwfDA8MDwwfDBAMDwwQDAAMIAwwDDEMIAwxDCEMIQwxDDIMIQwyDCIMIgwyDDMMIgwzDCMMIwwzDDQMIww0DCQMJAw0DDUMJAw1DCUMJQw1DDYMJQw2DCYMJgw2DDcMJgw3DCcMJww3DDgMJww4DCgMKAw4DDkMKAw5DCkMKQw5DDoMKQw6DCoMKgw6DDsMKgw7DCsMKww7DDwMKww8DCwMLAw8DD0MLAw9DC0MLQw9DD4MLQw+DC4MLgw+DD8MLgw/DC8MLww/DDAMLwwwDCAMQAxQDFEMQAxRDEEMQQxRDFIMQQxSDEIMQgxSDFMMQgxTDEMMQwxTDFQMQwxUDEQMRAxUDFUMRAxVDEUMRQxVDFYMRQxWDEYMRgxWDFcMRgxXDEcMRwxXDFgMRwxYDEgMSAxYDFkMSAxZDEkMSQxZDFoMSQxaDEoMSgxaDFsMSgxbDEsMSwxbDFwMSwxcDEwMTAxcDF0MTAxdDE0MTQxdDF4MTQxeDE4MTgxeDF8MTgxfDE8MTwxfDFAMTwxQDEAMYAxwDHEMYAxxDGEMYQxxDHIMYQxyDGIMYgxyDHMMYgxzDGMMYwxzDHQMYwx0DGQMZAx0DHUMZAx1DGUMZQx1DHYMZQx2DGYMZgx2DHcMZgx3DGcMZwx3DHgMZwx4DGgMaAx4DHkMaAx5DGkMaQx5DHoMaQx6DGoMagx6DHsMagx7DGsMawx7DHwMawx8DGwMbAx8DH0MbAx9DG0MbQx9DH4MbQx+DG4Mbgx+DH8Mbgx/DG8Mbwx/DHAMbwxwDGAMgAyQDJEMgAyRDIEMgQyRDJIMgQySDIIMggySDJMMggyTDIMMgwyTDJQMgwyUDIQMhAyUDJUMhAyVDIUMhQyVDJYMhQyWDIYMhgyWDJcMhgyXDIcMhwyXDJgMhwyYDIgMiAyYDJkMiAyZDIkMiQyZDJoMiQyaDIoMigyaDJsMigybDIsMiwybDJwMiwycDIwMjAycDJ0MjAydDI0MjQydDJ4MjQyeDI4MjgyeDJ8MjgyfDI8MjwyfDJAMjwyQDIAMoAywDLEMoAyxDKEMoQyxDLIMoQyyDKIMogyyDLMMogyzDKMMowyzDLQMowy0DKQMpAy0DLUMpAy1DKUMpQy1DLYMpQy2DKYMpgy2DLcMpgy3DKcMpwy3DLgMpwy4DKgMqAy4DLkMqAy5DKkMqQy5DLoMqQy6DKoMqgy6DLsMqgy7DKsMqwy7DLwMqwy8DKwMrAy8DL0MrAy9DK0MrQy9DL4MrQy+DK4Mrgy+DL8Mrgy/DK8Mrwy/DLAMrwywDKAMwAzQDNEMwAzRDMEMwQzRDNIMwQzSDMIMwgzSDNMMwgzTDMMMwwzTDNQMwwzUDMQMxAzUDNUMxAzVDMUMxQzVDNYMxQzWDMYMxgzWDNcMxgzXDMcMxwzXDNgMxwzYDMgMyAzYDNkMyAzZDMkMyQzZDNoMyQzaDMoMygzaDNsMygzbDMsMywzbDNwMywzcDMwMzAzcDN0MzAzdDM0MzQzdDN4MzQzeDM4MzgzeDN8MzgzfDM8MzwzfDNAMzwzQDMAM4AzwDPEM4AzxDOEM4QzxDPIM4QzyDOIM4gzyDPMM4gzzDOMM4wzzDPQM4wz0DOQM5Az0DPUM5Az1DOUM5Qz1DPYM5Qz2DOYM5gz2DPcM5gz3DOcM5wz3DPgM5wz4DOgM6Az4DPkM6Az5DOkM6Qz5DPoM6Qz6DOoM6gz6DPsM6gz7DOsM6wz7DPwM6wz8DOwM7Az8DP0M7Az9DO0M7Qz9DP4M7Qz+DO4M7gz+DP8M7gz/DO8M7wz/DPAM7wzwDOAMAA0QDRENAA0RDQENAQ0RDRINAQ0SDQINAg0SDRMNAg0TDQMNAw0TDRQNAw0UDQQNBA0UDRUNBA0VDQUNBQ0VDRYNBQ0WDQYNBg0WDRcNBg0XDQcNBw0XDRgNBw0YDQgNCA0YDRkNCA0ZDQkNCQ0ZDRoNCQ0aDQoNCg0aDRsNCg0bDQsNCw0bDRwNCw0cDQwNDA0cDR0NDA0dDQ0NDQ0dDR4NDQ0eDQ4NDg0eDR8NDg0fDQ8NDw0fDRANDw0QDQANIA0wDTENIA0xDSENIQ0xDTINIQ0yDSINIg0yDTMNIg0zDSMNIw0zDTQNIw00DSQNJA00DTUNJA01DSUNJQ01DTYNJQ02DSYNJg02DTcNJg03DScNJw03DTgNJw04DSgNKA04DTkNKA05DSkNKQ05DToNKQ06DSoNKg06DTsNKg07DSsNKw07DTwNKw08DSwNLA08DT0NLA09DS0NLQ09DT4NLQ0+DS4NLg0+DT8NLg0/DS8NLw0/DTANLw0wDSANQA1QDVENQA1RDUENQQ1RDVINQQ1SDUINQg1SDVMNQg1TDUMNQw1TDVQNQw1UDUQNRA1UDVUNRA1VDUUNRQ1VDVYNRQ1WDUYNRg1WDVcNRg1XDUcNRw1XDVgNRw1YDUgNSA1YDVkNSA1ZDUkNSQ1ZDVoNSQ1aDUoNSg1aDVsNSg1bDUsNSw1bDVwNSw1cDUwNTA1cDV0NTA1dDU0NTQ1dDV4NTQ1eDU4NTg1eDV8NTg1fDU8NTw1fDVANTw1QDUANYA1/DX4Nfg19DXwNfA17DXoNeg15DXgNeA13DXYNdg11DXQNdA1zDXINcg1xDXANcA1vDW4Nbg1tDWwNbA1rDWoNag1pDWgNaA1nDWYNZg1lDWQNZA1jDWINYg1hDWANYA1+DXwNfA16DXgNeA12DXQNdA1yDXANcA1uDWwNbA1qDWgNaA1mDWQNZA1iDWANYA18DXgNeA10DXANcA1sDWgNaA1kDWANYA14DXANcA1oDWANnw2ADYENgQ2CDYMNgw2EDYUNhQ2GDYcNhw2IDYkNiQ2KDYsNiw2MDY0NjQ2ODY8Njw2QDZENkQ2SDZMNkw2UDZUNlQ2WDZcNlw2YDZkNmQ2aDZsNmw2cDZ0NnQ2eDZ8Nnw2BDYMNgw2FDYcNhw2JDYsNiw2NDY8Njw2RDZMNkw2VDZcNlw2ZDZsNmw2dDZ8Nnw2DDYcNhw2LDY8Njw2TDZcNlw2bDZ8Nnw2HDY8Njw2XDZ8NoA2wDbENoA2xDaENoQ2xDbINoQ2yDaINog2yDbMNog2zDaMNow2zDbQNow20DaQNpA20DbUNpA21DaUNpQ21DbYNpQ22DaYNpg22DbcNpg23DacNpw23DbgNpw24DagNqA24DbkNqA25DakNqQ25DboNqQ26DaoNqg26DbsNqg27DasNqw27DbwNqw28DawNrA28Db0NrA29Da0NrQ29Db4NrQ2+Da4Nrg2+Db8Nrg2/Da8Nrw2/DbANrw2wDaANwA3QDdENwA3RDcENwQ3RDdINwQ3SDcINwg3SDdMNwg3TDcMNww3TDdQNww3UDcQNxA3UDdUNxA3VDcUNxQ3VDdYNxQ3WDcYNxg3WDdcNxg3XDccNxw3XDdgNxw3YDcgNyA3YDdkNyA3ZDckNyQ3ZDdoNyQ3aDcoNyg3aDdsNyg3bDcsNyw3bDdwNyw3cDcwNzA3cDd0NzA3dDc0NzQ3dDd4NzQ3eDc4Nzg3eDd8Nzg3fDc8Nzw3fDdANzw3QDcAN4A3wDfEN4A3xDeEN4Q3xDfIN4Q3yDeIN4g3yDfMN4g3zDeMN4w3zDfQN4w30DeQN5A30DfUN5A31DeUN5Q31DfYN5Q32DeYN5g32DfcN5g33DecN5w33DfgN5w34DegN6A34DfkN6A35DekN6Q35DfoN6Q36DeoN6g36DfsN6g37DesN6w37DfwN6w38DewN7A38Df0N7A39De0N7Q39Df4N7Q3+De4N7g3+Df8N7g3/De8N7w3/DfAN7w3wDeANAA4QDhEOAA4RDgEOAQ4RDhIOAQ4SDgIOAg4SDhMOAg4TDgMOAw4TDhQOAw4UDgQOBA4UDhUOBA4VDgUOBQ4VDhYOBQ4WDgYOBg4WDhcOBg4XDgcOBw4XDhgOBw4YDggOCA4YDhkOCA4ZDgkOCQ4ZDhoOCQ4aDgoOCg4aDhsOCg4bDgsOCw4bDhwOCw4cDgwODA4cDh0ODA4dDg0ODQ4dDh4ODQ4eDg4ODg4eDh8ODg4fDg8ODw4fDhAODw4QDgAOIA4wDjEOIA4xDiEOIQ4xDjIOIQ4yDiIOIg4yDjMOIg4zDiMOIw4zDjQOIw40DiQOJA40DjUOJA41DiUOJQ41DjYOJQ42DiYOJg42DjcOJg43DicOJw43DjgOJw44DigOKA44DjkOKA45DikOKQ45DjoOKQ46DioOKg46DjsOKg47DisOKw47DjwOKw48DiwOLA48Dj0OLA49Di0OLQ49Dj4OLQ4+Di4OLg4+Dj8OLg4/Di8OLw4/DjAOLw4wDiAOQA5QDlEOQA5RDkEOQQ5RDlIOQQ5SDkIOQg5SDlMOQg5TDkMOQw5TDlQOQw5UDkQORA5UDlUORA5VDkUORQ5VDlYORQ5WDkYORg5WDlcORg5XDkcORw5XDlgORw5YDkgOSA5YDlkOSA5ZDkkOSQ5ZDloOSQ5aDkoOSg5aDlsOSg5bDksOSw5bDlwOSw5cDkwOTA5cDl0OTA5dDk0OTQ5dDl4OTQ5eDk4OTg5eDl8OTg5fDk8OTw5fDlAOTw5QDkAOYA5wDnEOYA5xDmEOYQ5xDnIOYQ5yDmIOYg5yDnMOYg5zDmMOYw5zDnQOYw50DmQOZA50DnUOZA51DmUOZQ51DnYOZQ52DmYOZg52DncOZg53DmcOZw53DngOZw54DmgOaA54DnkOaA55DmkOaQ55DnoOaQ56DmoOag56DnsOag57DmsOaw57DnwOaw58DmwObA58Dn0ObA59Dm0ObQ59Dn4ObQ5+Dm4Obg5+Dn8Obg5/Dm8Obw5/DnAObw5wDmAOgA6QDpEOgA6RDoEOgQ6RDpIOgQ6SDoIOgg6SDpMOgg6TDoMOgw6TDpQOgw6UDoQOhA6UDpUOhA6VDoUOhQ6VDpYOhQ6WDoYOhg6WDpcOhg6XDocOhw6XDpgOhw6YDogOiA6YDpkOiA6ZDokOiQ6ZDpoOiQ6aDooOig6aDpsOig6bDosOiw6bDpwOiw6cDowOjA6cDp0OjA6dDo0OjQ6dDp4OjQ6eDo4Ojg6eDp8Ojg6fDo8Ojw6fDpAOjw6QDoAOoA6wDrEOoA6xDqEOoQ6xDrIOoQ6yDqIOog6yDrMOog6zDqMOow6zDrQOow60DqQOpA60DrUOpA61DqUOpQ61DrYOpQ62DqYOpg62DrcOpg63DqcOpw63DrgOpw64DqgOqA64DrkOqA65DqkOqQ65DroOqQ66DqoOqg66DrsOqg67DqsOqw67DrwOqw68DqwOrA68Dr0OrA69Dq0OrQ69Dr4OrQ6+Dq4Org6+Dr8Org6/Dq8Orw6/DrAOrw6wDqAOwA7QDtEOwA7RDsEOwQ7RDtIOwQ7SDsIOwg7SDtMOwg7TDsMOww7TDtQOww7UDsQOxA7UDtUOxA7VDsUOxQ7VDtYOxQ7WDsYOxg7WDtcOxg7XDscOxw7XDtgOxw7YDsgOyA7YDtkOyA7ZDskOyQ7ZDtoOyQ7aDsoOyg7aDtsOyg7bDssOyw7bDtwOyw7cDswOzA7cDt0OzA7dDs0OzQ7dDt4OzQ7eDs4Ozg7eDt8Ozg7fDs8Ozw7fDtAOzw7QDsAO4A7wDvEO4A7xDuEO4Q7xDvIO4Q7yDuIO4g7yDvMO4g7zDuMO4w7zDvQO4w70DuQO5A70DvUO5A71DuUO5Q71DvYO5Q72DuYO5g72DvcO5g73DucO5w73DvgO5w74DugO6A74DvkO6A75DukO6Q75DvoO6Q76DuoO6g76DvsO6g77DusO6w77DvwO6w78DuwO7A78Dv0O7A79Du0O7Q79Dv4O7Q7+Du4O7g7+Dv8O7g7/Du8O7w7/DvAO7w7wDuAOAA8QDxEPAA8RDwEPAQ8RDxIPAQ8SDwIPAg8SDxMPAg8TDwMPAw8TDxQPAw8UDwQPBA8UDxUPBA8VDwUPBQ8VDxYPBQ8WDwYPBg8WDxcPBg8XDwcPBw8XDxgPBw8YDwgPCA8YDxkPCA8ZDwkPCQ8ZDxoPCQ8aDwoPCg8aDxsPCg8bDwsPCw8bDxwPCw8cDwwPDA8cDx0PDA8dDw0PDQ8dDx4PDQ8eDw4PDg8eDx8PDg8fDw8PDw8fDxAPDw8QDwAPIA8vDy4PLg8tDywPKw8qDykPLg8sDysPIQ8gDy4PIw8iDyEPJQ8kDyMPJw8mDyUPKQ8oDycPIQ8uDysPKw8pDycPJw8lDyMPIw8hDysPKw8nDyMPMA8/Dz4PPg89DzwPOw86DzkPPg88DzsPMQ8wDz4PMw8yDzEPNQ80DzMPNw82DzUPOQ84DzcPMQ8+DzsPOw85DzcPNw81DzMPMw8xDzsPOw83DzMPQA9PD04PTg9ND0wPSw9KD0kPTg9MD0sPQQ9AD04PQw9CD0EPRQ9ED0MPRw9GD0UPSQ9ID0cPQQ9OD0sPSw9JD0cPRw9FD0MPQw9BD0sPSw9HD0MPUA9RD3EPUA9xD3APUQ9SD3IPUQ9yD3EPUg9TD3MPUg9zD3IPUw9UD3QPUw90D3MPVA9VD3UPVA91D3QPVQ9WD3YPVQ92D3UPVg9XD3cPVg93D3YPVw9YD3gPVw94D3cPWA9ZD3kPWA95D3gPWQ9aD3oPWQ96D3kPWg9bD3sPWg97D3oPWw9cD3wPWw98D3sPXA9dD30PXA99D3wPXQ9eD34PXQ9+D30PXg9fD38PXg9/D34PXw9gD4APXw+AD38PYA9hD4EPYA+BD4APYQ9iD4IPYQ+CD4EPYg9jD4MPYg+DD4IPYw9kD4QPYw+ED4MPZA9lD4UPZA+FD4QPZQ9mD4YPZQ+GD4UPZg9nD4cPZg+HD4YPZw9oD4gPZw+ID4cPaA9pD4kPaA+JD4gPaQ9qD4oPaQ+KD4kPag9rD4sPag+LD4oPaw9sD4wPaw+MD4sPbA9tD40PbA+ND4wPbQ9uD44PbQ+OD40Pbg9vD48Pbg+PD44Pbw9QD3APbw9wD48PcA9xD5EPcA+RD5APcQ9yD5IPcQ+SD5EPcg9zD5MPcg+TD5IPcw90D5QPcw+UD5MPdA91D5UPdA+VD5QPdQ92D5YPdQ+WD5UPdg93D5cPdg+XD5YPdw94D5gPdw+YD5cPeA95D5kPeA+ZD5gPeQ96D5oPeQ+aD5kPeg97D5sPeg+bD5oPew98D5wPew+cD5sPfA99D50PfA+dD5wPfQ9+D54PfQ+eD50Pfg9/D58Pfg+fD54Pfw+AD6APfw+gD58PgA+BD6EPgA+hD6APgQ+CD6IPgQ+iD6EPgg+DD6MPgg+jD6IPgw+ED6QPgw+kD6MPhA+FD6UPhA+lD6QPhQ+GD6YPhQ+mD6UPhg+HD6cPhg+nD6YPhw+ID6gPhw+oD6cPiA+JD6kPiA+pD6gPiQ+KD6oPiQ+qD6kPig+LD6sPig+rD6oPiw+MD6wPiw+sD6sPjA+ND60PjA+tD6wPjQ+OD64PjQ+uD60Pjg+PD68Pjg+vD64Pjw9wD5APjw+QD68PkA+RD7EPkA+xD7APkQ+SD7IPkQ+yD7EPkg+TD7MPkg+zD7IPkw+UD7QPkw+0D7MPlA+VD7UPlA+1D7QPlQ+WD7YPlQ+2D7UPlg+XD7cPlg+3D7YPlw+YD7gPlw+4D7cPmA+ZD7kPmA+5D7gPmQ+aD7oPmQ+6D7kPmg+bD7sPmg+7D7oPmw+cD7wPmw+8D7sPnA+dD70PnA+9D7wPnQ+eD74PnQ++D70Png+fD78Png+/D74Pnw+gD8APnw/AD78PoA+hD8EPoA/BD8APoQ+iD8IPoQ/CD8EPog+jD8MPog/DD8IPow+kD8QPow/ED8MPpA+lD8UPpA/FD8QPpQ+mD8YPpQ/GD8UPpg+nD8cPpg/HD8YPpw+oD8gPpw/ID8cPqA+pD8kPqA/JD8gPqQ+qD8oPqQ/KD8kPqg+rD8sPqg/LD8oPqw+sD8wPqw/MD8sPrA+tD80PrA/ND8wPrQ+uD84PrQ/OD80Prg+vD88Prg/PD84Prw+QD7APrw+wD88PsA+xD9EPsA/RD9APsQ+yD9IPsQ/SD9EPsg+zD9MPsg/TD9IPsw+0D9QPsw/UD9MPtA+1D9UPtA/VD9QPtQ+2D9YPtQ/WD9UPtg+3D9cPtg/XD9YPtw+4D9gPtw/YD9cPuA+5D9kPuA/ZD9gPuQ+6D9oPuQ/aD9kPug+7D9sPug/bD9oPuw+8D9wPuw/cD9sPvA+9D90PvA/dD9wPvQ++D94PvQ/eD90Pvg+/D98Pvg/fD94Pvw/AD+APvw/gD98PwA/BD+EPwA/hD+APwQ/CD+IPwQ/iD+EPwg/DD+MPwg/jD+IPww/ED+QPww/kD+MPxA/FD+UPxA/lD+QPxQ/GD+YPxQ/mD+UPxg/HD+cPxg/nD+YPxw/ID+gPxw/oD+cPyA/JD+kPyA/pD+gPyQ/KD+oPyQ/qD+kPyg/LD+sPyg/rD+oPyw/MD+wPyw/sD+sPzA/ND+0PzA/tD+wPzQ/OD+4PzQ/uD+0Pzg/PD+8Pzg/vD+4Pzw+wD9APzw/QD+8P0A/RD/EP0A/xD/AP0Q/SD/IP0Q/yD/EP0g/TD/MP0g/zD/IP0w/UD/QP0w/0D/MP1A/VD/UP1A/1D/QP1Q/WD/YP1Q/2D/UP1g/XD/cP1g/3D/YP1w/YD/gP1w/4D/cP2A/ZD/kP2A/5D/gP2Q/aD/oP2Q/6D/kP2g/bD/sP2g/7D/oP2w/cD/wP2w/8D/sP3A/dD/0P3A/9D/wP3Q/eD/4P3Q/+D/0P3g/fD/8P3g//D/4P3w/gDwAQ3w8AEP8P4A/hDwEQ4A8BEAAQ4Q/iDwIQ4Q8CEAEQ4g/jDwMQ4g8DEAIQ4w/kDwQQ4w8EEAMQ5A/lDwUQ5A8FEAQQ5Q/mDwYQ5Q8GEAUQ5g/nDwcQ5g8HEAYQ5w/oDwgQ5w8IEAcQ6A/pDwkQ6A8JEAgQ6Q/qDwoQ6Q8KEAkQ6g/rDwsQ6g8LEAoQ6w/sDwwQ6w8MEAsQ7A/tDw0Q7A8NEAwQ7Q/uDw4Q7Q8OEA0Q7g/vDw8Q7g8PEA4Q7w/QD/AP7w/wDw8Q8A/xDxEQ8A8REBAQ8Q/yDxIQ8Q8SEBEQ8g/zDxMQ8g8TEBIQ8w/0DxQQ8w8UEBMQ9A/1DxUQ9A8VEBQQ9Q/2DxYQ9Q8WEBUQ9g/3DxcQ9g8XEBYQ9w/4DxgQ9w8YEBcQ+A/5DxkQ+A8ZEBgQ+Q/6DxoQ+Q8aEBkQ+g/7DxsQ+g8bEBoQ+w/8DxwQ+w8cEBsQ/A/9Dx0Q/A8dEBwQ/Q/+Dx4Q/Q8eEB0Q/g//Dx8Q/g8fEB4Q/w8AECAQ/w8gEB8QABABECEQABAhECAQARACECIQARAiECEQAhADECMQAhAjECIQAxAEECQQAxAkECMQBBAFECUQBBAlECQQBRAGECYQBRAmECUQBhAHECcQBhAnECYQBxAIECgQBxAoECcQCBAJECkQCBApECgQCRAKECoQCRAqECkQChALECsQChArECoQCxAMECwQCxAsECsQDBANEC0QDBAtECwQDRAOEC4QDRAuEC0QDhAPEC8QDhAvEC4QDxDwDxAQDxAQEC8QEBAREDEQEBAxEDAQERASEDIQERAyEDEQEhATEDMQEhAzEDIQExAUEDQQExA0EDMQFBAVEDUQFBA1EDQQFRAWEDYQFRA2EDUQFhAXEDcQFhA3EDYQFxAYEDgQFxA4EDcQGBAZEDkQGBA5EDgQGRAaEDoQGRA6EDkQGhAbEDsQGhA7EDoQGxAcEDwQGxA8EDsQHBAdED0QHBA9EDwQHRAeED4QHRA+ED0QHhAfED8QHhA/ED4QHxAgEEAQHxBAED8QIBAhEEEQIBBBEEAQIRAiEEIQIRBCEEEQIhAjEEMQIhBDEEIQIxAkEEQQIxBEEEMQJBAlEEUQJBBFEEQQJRAmEEYQJRBGEEUQJhAnEEcQJhBHEEYQJxAoEEgQJxBIEEcQKBApEEkQKBBJEEgQKRAqEEoQKRBKEEkQKhArEEsQKhBLEEoQKxAsEEwQKxBMEEsQLBAtEE0QLBBNEEwQLRAuEE4QLRBOEE0QLhAvEE8QLhBPEE4QLxAQEDAQLxAwEE8QMBAxEFEQMBBREFAQMRAyEFIQMRBSEFEQMhAzEFMQMhBTEFIQMxA0EFQQMxBUEFMQNBA1EFUQNBBVEFQQNRA2EFYQNRBWEFUQNhA3EFcQNhBXEFYQNxA4EFgQNxBYEFcQOBA5EFkQOBBZEFgQORA6EFoQORBaEFkQOhA7EFsQOhBbEFoQOxA8EFwQOxBcEFsQPBA9EF0QPBBdEFwQPRA+EF4QPRBeEF0QPhA/EF8QPhBfEF4QPxBAEGAQPxBgEF8QQBBBEGEQQBBhEGAQQRBCEGIQQRBiEGEQQhBDEGMQQhBjEGIQQxBEEGQQQxBkEGMQRBBFEGUQRBBlEGQQRRBGEGYQRRBmEGUQRhBHEGcQRhBnEGYQRxBIEGgQRxBoEGcQSBBJEGkQSBBpEGgQSRBKEGoQSRBqEGkQShBLEGsQShBrEGoQSxBMEGwQSxBsEGsQTBBNEG0QTBBtEGwQTRBOEG4QTRBuEG0QThBPEG8QThBvEG4QTxAwEFAQTxBQEG8QcBCAEIEQcBCBEHEQcRCBEIIQcRCCEHIQchCCEIMQchCDEHMQcxCDEIQQcxCEEHQQdBCEEIUQdBCFEHUQdRCFEIYQdRCGEHYQdhCGEIcQdhCHEHcQdxCHEIgQdxCIEHgQeBCIEIkQeBCJEHkQeRCJEIoQeRCKEHoQehCKEIsQehCLEHsQexCLEIwQexCMEHwQfBCMEI0QfBCNEH0QfRCNEI4QfRCOEH4QfhCOEI8QfhCPEH8QfxCPEIAQfxCAEHAQkBCgEKEQkBChEJEQkRChEKIQkRCiEJIQkhCiEKMQkhCjEJMQkxCjEKQQkxCkEJQQlBCkEKUQlBClEJUQlRClEKYQlRCmEJYQlhCmEKcQlhCnEJcQlxCnEKgQlxCoEJgQmBCoEKkQmBCpEJkQmRCpEKoQmRCqEJoQmhCqEKsQmhCrEJsQmxCrEKwQmxCsEJwQnBCsEK0QnBCtEJ0QnRCtEK4QnRCuEJ4QnhCuEK8QnhCvEJ8QnxCvEKAQnxCgEJAQsBDAEMEQsBDBELEQsRDBEMIQsRDCELIQshDCEMMQshDDELMQsxDDEMQQsxDEELQQtBDEEMUQtBDFELUQtRDFEMYQtRDGELYQthDGEMcQthDHELcQtxDHEMgQtxDIELgQuBDIEMkQuBDJELkQuRDJEMoQuRDKELoQuhDKEMsQuhDLELsQuxDLEMwQuxDMELwQvBDMEM0QvBDNEL0QvRDNEM4QvRDOEL4QvhDOEM8QvhDPEL8QvxDPEMAQvxDAELAQ0BDgEOEQ0BDhENEQ0RDhEOIQ0RDiENIQ0hDiEOMQ0hDjENMQ0xDjEOQQ0xDkENQQ1BDkEOUQ1BDlENUQ1RDlEOYQ1RDmENYQ1hDmEOcQ1hDnENcQ1xDnEOgQ1xDoENgQ2BDoEOkQ2BDpENkQ2RDpEOoQ2RDqENoQ2hDqEOsQ2hDrENsQ2xDrEOwQ2xDsENwQ3BDsEO0Q3BDtEN0Q3RDtEO4Q3RDuEN4Q3hDuEO8Q3hDvEN8Q3xDvEOAQ3xDgENAQ8BAAEQER8BABEfEQ8RABEQIR8RACEfIQ8hACEQMR8hADEfMQ8xADEQQR8xAEEfQQ9BAEEQUR9BAFEfUQ9RAFEQYR9RAGEfYQ9hAGEQcR9hAHEfcQ9xAHEQgR9xAIEfgQ+BAIEQkR+BAJEfkQ+RAJEQoR+RAKEfoQ+hAKEQsR+hALEfsQ+xALEQwR+xAMEfwQ/BAMEQ0R/BANEf0Q/RANEQ4R/RAOEf4Q/hAOEQ8R/hAPEf8Q/xAPEQAR/xAAEfAQEBEgESEREBEhEREREREhESIREREiERIREhEiESMREhEjERMRExEjESQRExEkERQRFBEkESURFBElERURFRElESYRFREmERYRFhEmEScRFhEnERcRFxEnESgRFxEoERgRGBEoESkRGBEpERkRGREpESoRGREqERoRGhEqESsRGhErERsRGxErESwRGxEsERwRHBEsES0RHBEtER0RHREtES4RHREuER4RHhEuES8RHhEvER8RHxEvESARHxEgERARMBFAEUERMBFBETERMRFBEUIRMRFCETIRMhFCEUMRMhFDETMRMxFDEUQRMxFEETQRNBFEEUURNBFFETURNRFFEUYRNRFGETYRNhFGEUcRNhFHETcRNxFHEUgRNxFIETgROBFIEUkROBFJETkRORFJEUoRORFKEToROhFKEUsROhFLETsROxFLEUwROxFMETwRPBFMEU0RPBFNET0RPRFNEU4RPRFOET4RPhFOEU8RPhFPET8RPxFPEUARPxFAETARUBFgEWERUBFhEVERURFhEWIRURFiEVIRUhFiEWMRUhFjEVMRUxFjEWQRUxFkEVQRVBFkEWURVBFlEVURVRFlEWYRVRFmEVYRVhFmEWcRVhFnEVcRVxFnEWgRVxFoEVgRWBFoEWkRWBFpEVkRWRFpEWoRWRFqEVoRWhFqEWsRWhFrEVsRWxFrEWwRWxFsEVwRXBFsEW0RXBFtEV0RXRFtEW4RXRFuEV4RXhFuEW8RXhFvEV8RXxFvEWARXxFgEVARcBGAEYERcBGBEXERcRGBEYIRcRGCEXIRchGCEYMRchGDEXMRcxGDEYQRcxGEEXQRdBGEEYURdBGFEXURdRGFEYYRdRGGEXYRdhGGEYcRdhGHEXcRdxGHEYgRdxGIEXgReBGIEYkReBGJEXkReRGJEYoReRGKEXoRehGKEYsRehGLEXsRexGLEYwRexGMEXwRfBGMEY0RfBGNEX0RfRGNEY4RfRGOEX4RfhGOEY8RfhGPEX8RfxGPEYARfxGAEXARkBGgEaERkBGhEZERkRGhEaIRkRGiEZIRkhGiEaMRkhGjEZMRkxGjEaQRkxGkEZQRlBGkEaURlBGlEZURlRGlEaYRlRGmEZYRlhGmEacRlhGnEZcRlxGnEagRlxGoEZgRmBGoEakRmBGpEZkRmRGpEaoRmRGqEZoRmhGqEasRmhGrEZsRmxGrEawRmxGsEZwRnBGsEa0RnBGtEZ0RnRGtEa4RnRGuEZ4RnhGuEa8RnhGvEZ8RnxGvEaARnxGgEZARsBHAEcERsBHBEbERsRHBEcIRsRHCEbIRshHCEcMRshHDEbMRsxHDEcQRsxHEEbQRtBHEEcURtBHFEbURtRHFEcYRtRHGEbYRthHGEccRthHHEbcRtxHHEcgRtxHIEbgRuBHIEckRuBHJEbkRuRHJEcoRuRHKEboRuhHKEcsRuhHLEbsRuxHLEcwRuxHMEbwRvBHMEc0RvBHNEb0RvRHNEc4RvRHOEb4RvhHOEc8RvhHPEb8RvxHPEcARvxHAEbAR0BHgEeER0BHhEdER0RHhEeIR0RHiEdIR0hHiEeMR0hHjEdMR0xHjEeQR0xHkEdQR1BHkEeUR1BHlEdUR1RHlEeYR1RHmEdYR1hHmEecR1hHnEdcR1xHnEegR1xHoEdgR2BHoEekR2BHpEdkR2RHpEeoR2RHqEdoR2hHqEesR2hHrEdsR2xHrEewR2xHsEdwR3BHsEe0R3BHtEd0R3RHtEe4R3RHuEd4R3hHuEe8R3hHvEd8R3xHvEeAR3xHgEdAR8BEAEgES8BEBEvER8REBEgIS8RECEvIR8hECEgMS8hEDEvMR8xEDEgQS8xEEEvQR9BEEEgUS9BEFEvUR9REFEgYS9REGEvYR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txPHE8gTtxPIE7gTuBPIE8kTuBPJE7kTuRPJE8oTuRPKE7oTuhPKE8sTuhPLE7sTuxPLE8wTuxPME7wTvBPME80TvBPNE70TvRPNE84TvRPOE74TvhPOE88TvhPPE78TvxPPE8ATvxPAE7AT0BPgE+ET0BPhE9ET0RPhE+IT0RPiE9IT0hPiE+MT0hPjE9MT0xPjE+QT0xPkE9QT1BPkE+UT1BPlE9UT1RPlE+YT1RPmE9YT1hPmE+cT1hPnE9cT1xPnE+gT1xPoE9gT2BPoE+kT2BPpE9kT2RPpE+oT2RPqE9oT2hPqE+sT2hPrE9sT2xPrE+wT2xPsE9wT3BPsE+0T3BPtE90T3RPtE+4T3RPuE94T3hPuE+8T3hPvE98T3xPvE+AT3xPgE9AT8BMAFAEU8BMBFPET8RMBFAIU8RMCFPIT8hMCFAMU8hMDFPMT8xMDFAQU8xMEFPQT9BMEFAUU9BMFFPUT9RMFFAYU9RMGFPYT9hMGFAcU9hMHFPcT9xMHFAgU9xMIFPgT+BMIFAkU+BMJFPkT+RMJFAoU+RMKFPoT+hMKFAsU+hMLFPsT+xMLFAwU+xMMFPwT/BMMFA0U/BMNFP0T/RMNFA4U/RMOFP4T/hMOFA8U/hMPFP8T/xMPFAAU/xMAFPATEBQgFCEUEBQhFBEUERQhFCIUERQiFBIUEhQiFCMUEhQjFBMUExQjFCQUExQkFBQUFBQkFCUUFBQlFBUUFRQlFCYUFRQmFBYUFhQmFCcUFhQnFBcUFxQnFCgUFxQoFBgUGBQoFCkUGBQpFBkUGRQpFCoUGRQqFBoUGhQqFCsUGhQrFBsUGxQrFCwUGxQsFBwUHBQsFC0UHBQtFB0UHRQtFC4UHRQuFB4UHhQuFC8UHhQvFB8UHxQvFCAUHxQgFBAUMBRPFE4UThRNFEwUTBRLFEoUShRJFEgUSBRHFEYURhRFFEQURBRDFEIUQhRBFEAUQBQ/FD4UPhQ9FDwUPBQ7FDoUOhQ5FDgUOBQ3FDYUNhQ1FDQUNBQzFDIUMhQxFDAUMBROFEwUTBRKFEgUSBRGFEQURBRCFEAUQBQ+FDwUPBQ6FDgUOBQ2FDQUNBQyFDAUMBRMFEgUSBREFEAUQBQ8FDgUOBQ0FDAUMBRIFEAUQBQ4FDAUbxRQFFEUURRSFFMUUxRUFFUUVRRWFFcUVxRYFFkUWRRaFFsUWxRcFF0UXRReFF8UXxRgFGEUYRRiFGMUYxRkFGUUZRRmFGcUZxRoFGkUaRRqFGsUaxRsFG0UbRRuFG8UbxRRFFMUUxRVFFcUVxRZFFsUWxRdFF8UXxRhFGMUYxRlFGcUZxRpFGsUaxRtFG8UbxRTFFcUVxRbFF8UXxRjFGcUZxRrFG8UbxRXFF8UXxRnFG8U',
	};

	const bytes = (text) => Uint8Array.from(atob(text), (char) => char.charCodeAt(0));
	const unpack = (text, scale) => {
		const packed = new Int16Array(bytes(text).buffer);
		return Float32Array.from(packed, (value, i) => value / scale[i % scale.length]);
	};
	const pause = () => new Promise((resolve) => setTimeout(resolve));

	// Поле турбулентности 64³ для пара и воды (weather.cjs из пакета, байт в байт).
	// Считается кусками, чтобы не задерживать прокрутку. Одно на все сцены страницы.
	let turbulence = null;
	const makeTurbulence = async () => {
		const D = 64;
		const N = D * D * D;
		const out = new Uint8Array(N * 4);
		let seed = 1687739263;
		const random = () => {
			seed ^= seed << 13;
			seed ^= seed >>> 17;
			seed ^= seed << 5;
			return (seed >>> 0) / 4294967296;
		};
		const byte = (value) => Math.max(0, Math.min(255, Math.round(value * 255)));
		for (let channel = 0; channel < 3; channel += 1) {
			const sum = new Float32Array(N);
			for (let octave = 0; octave < 4; octave += 1) {
				const w = 8 << octave;
				const amp = [0.87, 0.46, 0.28, 0.16][octave];
				const grid = new Float32Array(w ** 3);
				for (let i = 0; i < grid.length; i += 1) {
					grid[i] = random() - 0.5;
				}
				const [ax, ay, az] = [random(), random(), random()].map((shift) => {
					const from = new Int32Array(D);
					const to = new Int32Array(D);
					const mix = new Float64Array(D);
					for (let i = 0; i < D; i += 1) {
						const at = (i * w) / D + shift;
						const cell = Math.floor(at);
						const part = at - cell;
						from[i] = cell & (w - 1);
						to[i] = (cell + 1) & (w - 1);
						mix[i] = part * part * (3 - 2 * part);
					}
					return { from, to, mix };
				});
				let p = 0;
				for (let z = 0; z < D; z += 1) {
					const z0 = az.from[z] * w * w;
					const z1 = az.to[z] * w * w;
					for (let y = 0; y < D; y += 1) {
						const y0 = ay.from[y] * w;
						const y1 = ay.to[y] * w;
						const b = ay.mix[y];
						for (let x = 0; x < D; x += 1) {
							const x0 = ax.from[x];
							const x1 = ax.to[x];
							const a = ax.mix[x];
							const q0 = grid[z0 + y0 + x0];
							const q1 = grid[z0 + y1 + x0];
							const q2 = grid[z1 + y0 + x0];
							const q3 = grid[z1 + y1 + x0];
							const r0 = q0 + a * (grid[z0 + y0 + x1] - q0);
							const r1 = q1 + a * (grid[z0 + y1 + x1] - q1);
							const r2 = q2 + a * (grid[z1 + y0 + x1] - q2);
							const r3 = q3 + a * (grid[z1 + y1 + x1] - q3);
							const u = r0 + b * (r1 - r0);
							sum[p] += (u + az.mix[z] * (r2 + b * (r3 - r2) - u)) * amp;
							p += 1;
						}
					}
					if (z % 16 === 15) {
						await pause();
					}
				}
			}
			for (let i = 0; i < N; i += 1) {
				out[i * 4 + channel] = byte(0.5 + sum[i]);
			}
		}
		const cells = new Float32Array(1536);
		for (let i = 0; i < 1536; i += 1) {
			cells[i] = random() * 0.8 + 0.1;
		}
		for (let p = 0; p < N; p += 1) {
			const X = (p & 63) / 8;
			const Y = ((p >> 6) & 63) / 8;
			const Z = (p >> 12) / 8;
			let best = 2;
			for (let z = (Z | 0) - 1; z <= (Z | 0) + 1; z += 1) {
				for (let y = (Y | 0) - 1; y <= (Y | 0) + 1; y += 1) {
					for (let x = (X | 0) - 1; x <= (X | 0) + 1; x += 1) {
						const n = 3 * ((x & 7) + 8 * (y & 7) + 64 * (z & 7));
						const a = X - x - cells[n];
						const b = Y - y - cells[n + 1];
						const c = Z - z - cells[n + 2];
						best = Math.min(best, a * a + b * b + c * c);
					}
				}
			}
			out[p * 4 + 3] = byte(1 - Math.sqrt(best) * 0.934);
			if (p % 20000 === 19999) {
				await pause();
			}
		}
		return out;
	};

	// Путь машины: точка и направление по пройденному расстоянию.
	const roads = ROADS.map((road) => {
		const lengths = [0];
		road.line.forEach((point, i) => {
			if (i) {
				lengths.push(lengths[i - 1] + Math.hypot(point[0] - road.line[i - 1][0], point[1] - road.line[i - 1][1]));
			}
		});
		return { ...road, lengths, total: lengths[lengths.length - 1] };
	});
	const placeCar = (road, distance) => {
		let i = 1;
		while (i < road.lengths.length - 1 && road.lengths[i] < distance) {
			i += 1;
		}
		const [a, b] = [road.line[i - 1], road.line[i]];
		const before = road.line[Math.max(0, i - 2)];
		const after = road.line[Math.min(road.line.length - 1, i + 1)];
		const part = (distance - road.lengths[i - 1]) / (road.lengths[i] - road.lengths[i - 1]);
		// Направление сглажено между соседними отрезками, иначе машину дёргает на стыках.
		const dx = (b[0] - before[0]) * (1 - part) + (after[0] - a[0]) * part;
		const dy = (b[1] - before[1]) * (1 - part) + (after[1] - a[1]) * part;
		const length = Math.hypot(dx, dy);
		return [a[0] + (b[0] - a[0]) * part, a[1] + (b[1] - a[1]) * part, dx / length, dy / length];
	};
	const cars = roads.flatMap((road, r) =>
		Array.from({ length: road.cars }, (_, i) => ({
			road,
			way: i % 2 ? -1 : 1,
			start: ((i + 0.35 * ((i * 7 + r * 3) % 5)) / road.cars) * road.total,
			speed: road.speed * (0.85 + 0.12 * ((i * 5 + r) % 4)),
			tone: (i * 3 + r) % 4 === 0 ? 1 : 0,
		}))
	);

	/* ---------- Рисование ---------- */
	const createRenderer = (canvas, world, noise) => {
		const gl = canvas.getContext('webgl2', {
			alpha: true,
			premultipliedAlpha: true,
			antialias: true,
			depth: true,
			powerPreference: 'low-power',
		});
		if (!gl) {
			throw new Error('нет WebGL 2');
		}

		const program = (vertex, fragment) => {
			const handle = gl.createProgram();
			[[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]].forEach(([type, source]) => {
				const shader = gl.createShader(type);
				gl.shaderSource(shader, HEAD + source);
				gl.compileShader(shader);
				gl.attachShader(handle, shader);
				gl.deleteShader(shader);
			});
			gl.linkProgram(handle);
			const vao = gl.createVertexArray();
			const places = {};
			return {
				handle,
				vao,
				use() {
					if (!gl.getProgramParameter(handle, gl.LINK_STATUS)) {
						throw new Error(gl.getProgramInfoLog(handle) || 'шейдер не собрался');
					}
					gl.useProgram(handle);
					gl.bindVertexArray(vao);
				},
				at(name) {
					if (!(name in places)) {
						places[name] = gl.getUniformLocation(handle, name);
					}
					return places[name];
				},
				attribute(name, size, stride = 0, offset = 0, divisor = 0) {
					const place = gl.getAttribLocation(handle, name);
					gl.enableVertexAttribArray(place);
					gl.vertexAttribPointer(place, size, gl.FLOAT, false, stride, offset);
					gl.vertexAttribDivisor(place, divisor);
				},
			};
		};
		const buffer = (values, kind = gl.ARRAY_BUFFER, usage = gl.STATIC_DRAW) => {
			const handle = gl.createBuffer();
			gl.bindBuffer(kind, handle);
			gl.bufferData(kind, values, usage);
			return handle;
		};
		const texture = (kind, unit) => {
			gl.activeTexture(gl.TEXTURE0 + unit);
			gl.bindTexture(kind, gl.createTexture());
			gl.texParameteri(kind, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
			gl.texParameteri(kind, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
		};

		// Все программы собираем сразу: браузер компилирует их параллельно.
		const plate = program(plateVertex, AXES + LIGHT + plateFragment);
		const current = program(currentVertex, currentFragment);
		const car = program(carVertex, carFragment);
		const blade = program(AXES + bladeVertex, LIGHT + bladeFragment);
		const led = program(ledVertex, ledFragment);
		const line = program(lineVertex, lineFragment);
		const all = [plate, current, car, blade, led, line];

		plate.use();
		buffer(new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]));
		plate.attribute('coord', 2);
		texture(gl.TEXTURE_2D, 0);
		gl.uniform1i(plate.at('plate'), 0);
		gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
		gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, world);
		gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
		gl.generateMipmap(gl.TEXTURE_2D);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
		gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
		texture(gl.TEXTURE_3D, 1);
		gl.uniform1i(plate.at('turbulence'), 1);
		gl.texImage3D(gl.TEXTURE_3D, 0, gl.RGBA8, 64, 64, 64, 0, gl.RGBA, gl.UNSIGNED_BYTE, noise);

		// Два места для крупных планов: пока камера летит, нужны оба.
		const layers = [2, 3].map((unit, i) => {
			texture(gl.TEXTURE_2D, unit);
			gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, 1, 1, 0, gl.RGBA, gl.UNSIGNED_BYTE, new Uint8Array(4));
			gl.uniform1i(plate.at(`near${i}`), unit);
			return { unit, name: '', box: [0, 0, 1, 1], density: 1, mix: 0, used: 0 };
		});

		current.use();
		const ribbons = unpack(DATA.ribbons, DATA.ribbonScale);
		buffer(ribbons);
		current.attribute('point', 4, 32, 0);
		current.attribute('track', 4, 32, 16);

		car.use();
		buffer(new Float32Array([0, 0, 1, 0, 0, 1, 1, 1]));
		car.attribute('corner', 2);
		const fleet = new Float32Array(cars.length * 6);
		const fleetBuffer = buffer(fleet, gl.ARRAY_BUFFER, gl.DYNAMIC_DRAW);
		car.attribute('place', 4, 24, 0, 1);
		car.attribute('look', 2, 24, 16, 1);

		led.use();
		buffer(new Float32Array([0, 0, 1, 0, 0, 1, 1, 1]));
		led.attribute('corner', 2);
		buffer(new Float32Array(LEDS.flatMap(([x, y, hue], i) => [x, y, hue, (i * 0.618) % 1])));
		led.attribute('place', 4, 16, 0, 1);

		line.use();
		buffer(new Float32Array([0, 1, 2, 3]));
		line.attribute('corner', 1);
		const works = sketch();
		buffer(works);
		line.attribute('a', 4, 32, 0, 1);
		line.attribute('b', 4, 32, 16, 1);

		blade.use();
		buffer(unpack(DATA.blades, DATA.bladeScale));
		blade.attribute('loc', 3, 32, 0);
		blade.attribute('baseNormal', 3, 32, 12);
		blade.attribute('label', 2, 32, 24);
		const indices = new Uint16Array(bytes(DATA.indices).buffer);
		buffer(indices, gl.ELEMENT_ARRAY_BUFFER);

		all.forEach((item) => {
			item.use();
			Object.entries(PROPS).forEach(([name, values]) => {
				const place = item.at(`${name}[0]`);
				if (place) {
					gl[name === 'vents' ? 'uniform4fv' : 'uniform3fv'](place, values);
				}
			});
		});
		gl.disable(gl.CULL_FACE);

		const moveCars = (clock) => {
			cars.forEach((item, i) => {
				const { road, way } = item;
				const run = (((item.start + item.speed * clock) % road.total) + road.total) % road.total;
				const [x, y, dx, dy] = placeCar(road, way > 0 ? run : road.total - run);
				// Плавно появляется в начале дороги, гаснет в конце и за опорами.
				let seen = Math.min(1, run / 9, (road.total - run) / 9);
				road.hidden.forEach(([x0, y0, x1, y1]) => {
					const inside = Math.min((x - Math.min(x0, x1)) / 2, (Math.max(x0, x1) - x) / 2, (y - Math.min(y0, y1)) / 2, (Math.max(y0, y1) - y) / 2);
					seen = Math.min(seen, 1 - Math.max(0, Math.min(1, inside)));
				});
				fleet.set([x - dy * way * road.lane, y + dx * way * road.lane, dx * way, dy * way, Math.max(0, seen), item.tone], i * 6);
			});
			gl.bindBuffer(gl.ARRAY_BUFFER, fleetBuffer);
			gl.bufferSubData(gl.ARRAY_BUFFER, 0, fleet);
		};

		const fanAt = new Float32Array(64);
		const fanAxes = new Float32Array(64);

		return {
			gl,
			layers,
			/** Кладёт крупный план на место того, которым дольше не пользовались. */
			place(name, box, image) {
				const layer = layers.reduce((a, b) => (b.used < a.used ? b : a));
				gl.activeTexture(gl.TEXTURE0 + layer.unit);
				gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, true);
				gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, image);
				gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false);
				gl.generateMipmap(gl.TEXTURE_2D);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
				gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
				Object.assign(layer, { name, box: [box[0], box[1], box[2] - box[0], box[3] - box[1]], density: image.width / (box[2] - box[0]), mix: 0 });
				return layer;
			},
			draw(state) {
				const { width, height } = canvas;
				gl.viewport(0, 0, width, height);
				gl.clearColor(0, 0, 0, 0);
				gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
				const set = (item) => {
					gl.useProgram(item.handle);
					gl.bindVertexArray(item.vao);
					gl.uniform3fv(item.at('focus'), state.focus);
					gl.uniform2fv(item.at('frame'), state.frame);
					gl.uniform1f(item.at('t'), state.time / 12);
					gl.uniform1f(item.at('power'), state.power);
					gl.uniform1f(item.at('surge'), state.surge);
					gl.uniform3fv(item.at('bolt'), state.bolt);
					gl.uniform3fv(item.at('boltHue'), state.hue);
					gl.uniform3fv(item.at('lamp'), state.lamp);
				};
				gl.disable(gl.DEPTH_TEST);
				gl.disable(gl.BLEND);
				set(plate);
				const { focus, frame, near, pixels } = state;
				layers.forEach((layer, i) => gl.uniform4fv(plate.at(`box${i}`), layer.box));
				gl.uniform2f(plate.at('nearMix'), layers[0].mix * near, layers[1].mix * near);
				gl.uniform2f(plate.at('nearLod'), ...layers.map((layer) => Math.max(0, Math.log2(layer.density / pixels) - 0.25)));
				let fans = 0;
				if (near > 0) {
					FANS.forEach(([x, y, ...axes], i) => {
						if (fans < 16 && Math.abs(x - focus[0]) * frame[0] < 1.05 && Math.abs(y - focus[1]) * frame[1] < 1.05) {
							fanAt.set([x, y, -state.clock * (3.1 + (i % 3) * 0.7) - i], fans * 4);
							fanAxes.set(axes, fans * 4);
							fans += 1;
						}
					});
				}
				gl.uniform1i(plate.at('fans'), fans);
				gl.uniform1f(plate.at('grain'), 1 / pixels);
				if (fans) {
					gl.uniform4fv(plate.at('fanAt[0]'), fanAt);
					gl.uniform4fv(plate.at('fanAxes[0]'), fanAxes);
				}
				gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);

				gl.enable(gl.BLEND);
				gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
				moveCars(state.clock);
				set(car);
				gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, cars.length);
				if (near > 0) {
					set(led);
					gl.uniform1f(led.at('clock'), state.clock);
					gl.uniform1f(led.at('seen'), near);
					gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, LEDS.length);
				}
				set(current);
				gl.drawArrays(gl.TRIANGLE_STRIP, 0, ribbons.length / 8);
				set(line);
				gl.uniform1f(line.at('clock'), state.clock);
				gl.uniform1f(line.at('seen'), near);
				gl.uniform1f(line.at('grain'), state.density / pixels);
				gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, works.length / 8);

				gl.disable(gl.BLEND);
				gl.enable(gl.DEPTH_TEST);
				set(blade);
				gl.drawElements(gl.TRIANGLES, indices.length, gl.UNSIGNED_SHORT, 0);
			},
			dispose() {
				gl.getExtension('WEBGL_lose_context')?.loseContext();
			},
		};
	};

	/* ---------- Элемент ---------- */
	const PACES = [30, 46, 62]; // Промежуток между кадрами в покое, мс.
	const ease = (x) => (x < 0.5 ? 4 * x * x * x : 1 - (-2 * x + 2) ** 3 / 2);
	const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
	const isSmall = () => Math.min(window.screen.width, window.screen.height) < 700 || (navigator.deviceMemory || 8) <= 4;
	const loadImage = async (src) => {
		const image = new Image();
		image.decoding = 'async';
		image.src = src;
		await image.decode();
		return image;
	};

	class Landscape extends HTMLElement {
		constructor() {
			super();
			this.time = 0.15; // С этого мгновения снят неподвижный кадр.
			this.clock = 0;
			this.camera = [...WHOLE];
			this.shift = [0, 0]; // Лёгкий сдвиг за курсором.
			this.speed = [0, 0]; // Ход камеры в полёте, единиц знака в секунду.
			this.wish = [0, 0];
			this.lamp = [0, 0, 0];
			this.lampWish = 0;
			this.power = 1;
			this.powerWish = 1;
			this.flash = null;
			this.surge = 0;
			this.quality = 1; // Чёткость в покое…
			this.haste = 1; // …и поправка к ней на время полёта.
			this.slow = 0; // Ступень PACES: как редко рисуем, когда устройство не успевает.
			this.limit = 27; // Среднее время кадра, мс, после которого считаем, что не успевает.
			this.mercy = 2; // Сколько раз пробуем вернуться на ступень выше.
			this.visible = false;
			this.halted = false;
			this.slotElement = null;
			this.details = {}; // Крупные планы: имя → { src, small, box: [x0, y0, x1, y1] }.
			this.loading = {};
			this.attachShadow({ mode: 'open' }).innerHTML =
				'<style>:host{display:block;position:relative}:host([hidden]){display:none}canvas{display:block;position:absolute;left:0;top:0;width:100%;height:100%;pointer-events:none}</style><canvas aria-hidden="true"></canvas>';
			this.canvas = this.shadowRoot.querySelector('canvas');
		}

		connectedCallback() {
			const camera = (this.getAttribute('camera') || '').split(',').map(Number);
			this.camera = camera.length === 3 && camera.every(Number.isFinite) ? camera : [...WHOLE];
			this.life = new AbortController();
			const { signal } = this.life;
			this.canvas.addEventListener('webglcontextlost', (event) => {
				event.preventDefault();
				this.fail();
			}, { signal });
			document.addEventListener('visibilitychange', this.refresh, { signal });
			reduced.addEventListener('change', this.refresh, { signal });
			this.sizes = new ResizeObserver(() => this.measure());
			this.sizes.observe(this);
			this.screen = new IntersectionObserver((entries) => {
				this.visible = entries.at(-1).isIntersecting;
				this.refresh();
			});
			this.screen.observe(this);
			this.launch();
		}

		disconnectedCallback() {
			this.life.abort();
			this.sizes.disconnect();
			this.screen.disconnect();
			cancelAnimationFrame(this.frameId);
			this.renderer?.dispose();
			this.renderer = null;
		}

		/** Пауза по кнопке посетителя. */
		get paused() {
			return this.halted;
		}

		set paused(value) {
			this.halted = value;
			this.refresh();
		}

		// Место, в которое на общем плане встаёт квадрат знака. Без него знак
		// (или выбранный крупный план) заполняет весь элемент.
		set slotBox(element) {
			this.slotElement = element;
			this.sizes?.observe(element);
			this.measure();
		}

		async launch() {
			try {
				const small = isSmall();
				const picture = loadImage((small && this.getAttribute('world-small')) || this.getAttribute('world'));
				turbulence ||= makeTurbulence();
				const [noise, world] = await Promise.all([turbulence, picture]);
				if (!this.isConnected) {
					return;
				}
				this.renderer = createRenderer(this.canvas, world, noise);
				this.measure();
				this.render();
				this.removeAttribute('failed');
				this.dispatchEvent(new Event('live'));
				this.refresh();
			} catch (error) {
				console.warn('БЛИК+: сцена не запустилась —', error.message);
				this.fail();
			}
		}

		fail() {
			cancelAnimationFrame(this.frameId);
			this.renderer = null;
			this.setAttribute('failed', '');
			this.dispatchEvent(new Event('fail'));
		}

		measure() {
			const host = this.getBoundingClientRect();
			const width = this.clientWidth;
			const height = this.clientHeight;
			if (!width || !height) {
				return;
			}
			// Место считаем в координатах элемента без учёта CSS-трансформаций страницы.
			let slot = { x: width / 2, y: height / 2, size: Math.max(width, height) };
			if (this.slotElement) {
				const box = this.slotElement.getBoundingClientRect();
				slot = { x: box.left - host.left + box.width / 2, y: box.top - host.top + box.height / 2, size: box.width };
			}
			// Окно — часть элемента, занятая холстом. На общем плане это только сам знак:
			// точек вдвое меньше, и их хватает, чтобы рисовать точка в точку с экраном.
			const whole = this.slotElement && !this.flight && this.camera.every((value, i) => value === WHOLE[i]);
			const half = whole ? slot.size * 0.52 : Infinity;
			const left = Math.max(0, slot.x - half);
			const top = Math.max(0, slot.y - half);
			const right = Math.min(width, slot.x + half);
			const bottom = Math.min(height, slot.y + half);
			const area = Math.max(1, (right - left) * (bottom - top));
			const limit = window.innerWidth < 700 ? 1.5e6 : 3.8e6;
			const density = Math.min(window.devicePixelRatio || 1, 2, Math.sqrt(limit / area)) * this.quality * (this.flight ? this.haste : 1);
			// Края окна — ровно по точкам холста, иначе браузер растянет картинку и смажет её.
			const x = Math.floor(left * density) / density;
			const y = Math.floor(top * density) / density;
			const w = Math.max(1, Math.round((right - x) * density));
			const h = Math.max(1, Math.round((bottom - y) * density));
			const view = { x, y, width: w / density, height: h / density };
			const old = this.layout?.view;
			this.layout = { width, height, slot, view, density };
			if (this.canvas.width !== w || this.canvas.height !== h || !old || Object.keys(view).some((key) => view[key] !== old[key])) {
				if (this.canvas.width !== w || this.canvas.height !== h) {
					this.canvas.width = w;
					this.canvas.height = h;
				}
				Object.assign(this.canvas.style, { left: `${view.x}px`, top: `${view.y}px`, width: `${view.width}px`, height: `${view.height}px` });
				// Смена размера стирает холст — сразу рисуем заново, чтобы не мигнуло.
				if (this.renderer) {
					this.render();
				}
			}
		}

		get scale() {
			return (this.layout.slot.size / BOX) * this.camera[2];
		}

		// Точка знака → точка внутри элемента, и обратно.
		toElement(x, y) {
			const { slot } = this.layout;
			return [slot.x + (x - this.camera[0] - this.shift[0]) * this.scale, slot.y + (y - this.camera[1] - this.shift[1]) * this.scale];
		}

		toMark(x, y) {
			const { slot } = this.layout;
			return [(x - slot.x) / this.scale + this.camera[0] + this.shift[0], (y - slot.y) / this.scale + this.camera[1] + this.shift[1]];
		}

		/**
		 * Крупный план объекта: загрузить картинку и показать её поверх общей.
		 * Зовут заранее (курсор на метке) и при подлёте. Не загрузилась — остаётся общая.
		 */
		async prepare(name) {
			const detail = this.details[name];
			if (!detail || !this.renderer) {
				return;
			}
			const { renderer } = this;
			const ready = renderer.layers.find((layer) => layer.name === name);
			if (ready) {
				ready.used = performance.now();
				return;
			}
			this.loading[name] ||= loadImage((isSmall() && detail.small) || detail.src);
			try {
				const image = await this.loading[name];
				if (this.renderer === renderer && !renderer.layers.some((layer) => layer.name === name)) {
					renderer.place(name, detail.box, image).used = performance.now();
					this.refresh();
				}
			} catch {
				delete this.loading[name];
			}
		}

		/**
		 * Полёт камеры: to — [x, y, приближение]. Всегда по прямой, кратчайшим путём.
		 * Без времени — перелёт между соседними крупными планами: длится столько,
		 * сколько до него ехать, и подхватывает ход, если прошлый полёт не закончен.
		 */
		fly(to = WHOLE, duration = 0) {
			const from = [...this.camera];
			const way = [to[0] - from[0], to[1] - from[1]];
			const far = Math.hypot(...way);
			let start = null;
			let bend = [0, 0]; // прежний ход не по пути: гасим плавно, а не рывком
			if (!duration) {
				const pixels = far * (this.layout.slot.size / BOX) * Math.sqrt(from[2] * to[2]);
				duration = Math.min(1500, Math.max(800, 650 + pixels * 0.55));
				const along = this.flight && far > 1 ? (this.speed[0] * way[0] + this.speed[1] * way[1]) / far ** 2 : 0;
				start = Math.min(2.6, Math.max(0, along * duration / 1000));
				if (this.flight) {
					bend = way.map((value, i) => this.speed[i] * duration / 1000 - value * start);
				}
			}
			this.flight = { from, to, start, bend, duration, passed: 0 };
			if (to[2] < 2) {
				this.wish = [0, 0];
			}
			this.measure();
			this.refresh();
		}

		/** Удар молнии в точку знака: вспышка, свет вокруг и бросок тока. */
		strike(x, y, strength = 1, hue = [0.62, 1, 0.42]) {
			this.flash = { x, y, strength, hue, passed: 0 };
			this.surge = 1;
			this.powerWish = 1;
			this.refresh();
		}

		/** Без питания (0) или под напряжением (1). */
		energize(value, instant = false) {
			this.powerWish = value;
			if (instant) {
				this.power = value;
			}
			this.refresh();
		}

		/** Курсор: −1…1 по ширине и высоте экрана и точка света на знаке. */
		pointer(x, y, point) {
			// Общий план стоит на месте: сдвиг на доли точки размывал бы знак и подписи.
			// Вблизи курсор ведёт камеру: можно осмотреться вокруг объекта.
			const near = (this.flight ? this.flight.to : this.camera)[2] > 2;
			this.wish = near ? [x * 16, y * 12.8] : [0, 0];
			if (point) {
				this.lamp[0] = point[0];
				this.lamp[1] = point[1];
				this.lampWish = 1;
			} else {
				this.lampWish = 0;
			}
			this.refresh();
		}

		refresh = () => {
			if (this.frameId || this.halted || !this.renderer || !this.isConnected || !this.visible || document.hidden) {
				return;
			}
			this.last = 0;
			this.frameId = requestAnimationFrame(this.tick);
		};

		tick = (now) => {
			this.frameId = 0;
			if (this.halted || !this.renderer || !this.visible || document.hidden) {
				return;
			}
			const passed = this.last ? now - this.last : 16;
			this.adapt(now);
			if (!this.renderer) {
				return; // устройство не тянет: место отдано неподвижному кадру
			}
			// Все кадры нужны, только когда едет камера; остальному хватает 30 в секунду,
			// а на слабом устройстве — и меньше.
			const drift = !this.slow && Math.hypot(this.wish[0] - this.shift[0], this.wish[1] - this.shift[1]) > 0.02;
			if (!this.last || this.flight || drift || passed >= PACES[this.slow] || reduced.matches) {
				this.step(Math.min(passed, 100) / 1000);
				this.render();
				this.last = now;
			}
			if (!reduced.matches) {
				this.frameId = requestAnimationFrame(this.tick);
			}
		};

		step(dt) {
			if (!reduced.matches) {
				this.time = (this.time + dt) % 12;
				this.clock += dt;
			}
			let landed = false;
			if (this.flight) {
				const { from, to, start, bend, duration } = this.flight;
				this.flight.passed += dt * 1000;
				const part = Math.min(1, this.flight.passed / duration);
				const e = start === null ? ease(part) : start * part * (1 - part) ** 2 + part * part * (3 - 2 * part);
				const zoom = from[2] * (to[2] / from[2]) ** e;
				// При наезде точка кадра, к которой летим, не уходит из-под камеры.
				const near = Math.abs(from[2] - to[2]) > 0.4 ? (1 / zoom - 1 / from[2]) / (1 / to[2] - 1 / from[2]) : e;
				const fade = part * (1 - part) ** 4;
				const [x, y] = this.camera;
				this.camera = [from[0] + (to[0] - from[0]) * near + bend[0] * fade, from[1] + (to[1] - from[1]) * near + bend[1] * fade, zoom];
				this.speed = dt ? [(this.camera[0] - x) / dt, (this.camera[1] - y) / dt] : [0, 0];
				if (part === 1) {
					this.camera = [...to];
					this.flight = null;
					this.speed = [0, 0];
					landed = true;
				}
			}
			const soft = 1 - Math.exp(-dt * 3.2);
			this.shift = this.shift.map((value, i) => {
				const gap = this.wish[i] / Math.sqrt(this.camera[2]) - value;
				return Math.abs(gap) < 0.01 ? value + gap : value + gap * soft;
			});
			this.lamp[2] += (this.lampWish - this.lamp[2]) * (1 - Math.exp(-dt * 5));
			const gap = this.powerWish - this.power;
			this.power = Math.abs(gap) < 0.004 ? this.powerWish : this.power + gap * (1 - Math.exp(-dt * 6));
			this.surge *= Math.exp(-dt * 0.9);
			this.renderer?.layers.forEach((layer) => {
				layer.mix = layer.name ? Math.min(1, layer.mix + dt * 2.2) : 0;
			});
			if (this.flash) {
				this.flash.passed += dt;
				if (this.flash.passed > 1.1) {
					this.flash = null;
				}
			}
			if (landed) {
				this.measure();
			}
		}

		render() {
			if (!this.layout) {
				return;
			}
			const { slot, view, density } = this.layout;
			const scale = this.scale;
			let bolt = [0, 0, 0];
			let hue = [1, 1, 1];
			if (this.flash) {
				// Вспышка: удар, короткий провал, второй удар слабее и затухание.
				// Не больше двух пиков в секунду — безопасно для светочувствительных.
				const p = this.flash.passed;
				const light = p < 0.09 ? 1 - p * 7 : Math.max(0.37, 0.92 - Math.abs(p - 0.15) * 9) * Math.exp(-Math.max(0, p - 0.15) * 4.6);
				bolt = [this.flash.x, this.flash.y, light * this.flash.strength];
				hue = this.flash.hue;
			}
			this.renderer.draw({
				focus: [
					this.camera[0] + this.shift[0] - (slot.x - view.x - view.width / 2) / scale,
					this.camera[1] + this.shift[1] - (slot.y - view.y - view.height / 2) / scale,
					1,
				],
				frame: [(2 * scale) / view.width, (2 * scale) / view.height],
				// Крупный план проявляется, когда камера уже близко.
				near: Math.max(0, Math.min(1, (this.camera[2] - 1.5) / 0.9)),
				pixels: scale * density,
				density,
				time: this.time,
				clock: this.clock,
				power: this.power,
				surge: this.surge,
				bolt,
				hue,
				lamp: this.lamp,
			});
			this.onframe?.(this);
		}

		/**
		 * Следит, успевает ли устройство. Чёткость бережём до последнего: сначала
		 * рисуем реже, потом немного снижаем её и, если не помогло, отдаём место
		 * неподвижному кадру. В полёте наоборот — важнее плавность, а мягкость не
		 * видна; после посадки чёткость возвращается.
		 */
		adapt(now) {
			const gap = now - (this.beat || now);
			this.beat = now;
			if (gap <= 0 || gap > 400) {
				return;
			}
			this.pace = this.pace ? this.pace * 0.94 + gap * 0.06 : 16;
			this.beats = (this.beats || 0) + 1;
			const again = () => {
				this.beats = 0;
				this.pace = 16;
			};
			if (this.flight) {
				if (this.beats >= 30 && this.pace > this.limit && this.haste > 0.55) {
					this.haste *= 0.8;
					again();
					this.measure();
				}
				return;
			}
			if (this.beats >= 240 && this.pace < 19 && this.mercy && (this.slow || this.quality < 1)) {
				// Помеха прошла (грузилась страница, работала другая вкладка).
				this.mercy -= 1;
				this.slow = this.quality < 1 ? this.slow : this.slow - 1;
				this.quality = 1;
				again();
				this.measure();
				return;
			}
			if (this.beats < (this.pace > 60 ? 24 : 45) || this.pace <= this.limit) {
				return;
			}
			const { pace } = this;
			again();
			if (this.slow && pace < 40 && pace > this.before * 0.88) {
				// Реже рисовать не помогло: это сам экран обновляется 30 раз в секунду
				// (так бывает при экономии заряда), сцена ни при чём.
				this.limit = pace * 1.25;
				this.slow = 0;
			} else if (this.slow < PACES.length - 1) {
				this.before = pace;
				this.slow = pace > 90 ? PACES.length - 1 : this.slow + 1;
			} else if (this.quality > this.floor && pace > 45) {
				this.quality = Math.max(this.floor, this.quality * (pace > 90 ? 0.5 : 0.8));
				this.measure();
			} else if (pace > 90) {
				this.renderer.dispose();
				this.fail();
			}
		}

		// Ниже этой чёткости знак заметно мутный.
		get floor() {
			return (window.devicePixelRatio || 1) > 1.4 ? 0.64 : 0.85;
		}
	}

	customElements.define('blik-landscape', Landscape);
})();
