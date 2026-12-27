/*
 * Modèle Mack (D-115) : le phénix qui grandit. Un œuf bat à l'accueil, se fissure et éclot dans « À propos » ; l'oisillon devient
 * adulte au fil du défilement et déploie ses ailes à la fin de la page. Entièrement calculé (WebGL, plume par plume) : aucune image,
 * aucune bibliothèque, aux couleurs du modèle. Appelé par ph-mack.js ; sans WebGL, la page reste complète sans lui.
 */
window.phMackPhenix = function (petit, leger) {
  'use strict';
  var c = document.createElement('canvas'); c.id = 'mkPhenix'; c.setAttribute('aria-hidden', 'true');
  var g = c.getContext('webgl', { alpha: true, antialias: !leger, depth: false, premultipliedAlpha: true, powerPreference: 'low-power' });
  if (!g) { return null; }

  var COMMUN = 'precision highp float;uniform float t,cr,ph,am,ya,ro,na,op;uniform vec2 ps,sc;uniform vec3 a,b;'
    + 'vec4 placer(vec3 p){float cy=cos(ya),sy=sin(ya);p=vec3(p.x*cy+p.z*sy,p.y,p.z*cy-p.x*sy);float c=cos(ro),s=sin(ro);p.xy=mat2(c,s,-s,c)*p.xy;float k=1./(1.-p.z*.28);return vec4(ps+p.xy*sc*k,0.,1.);}';
  /* A = (genre, rang 0..1, côté ou travers -1..1, hasard) ; B = (long de la plume 0..1, travers de la plume -1..1, rangée) */
  var PLUME_V = COMMUN + 'attribute vec4 A;attribute vec3 B;varying vec4 V;varying vec3 K;'
    + 'float prof(float s){return smoothstep(0.,.14,s)*sqrt(max(0.,1.-pow(s,5.)));}'
    + 'void main(){float ty=A.x,q=A.y,sd=A.z,rn=A.w,s=B.x,w=B.y,y=1.-cr;vec2 p=vec2(0.),d,o;float L=.1,W=.03,z=0.,co=0.;float ht=mix(1.75,1.,smoothstep(0.,.55,cr));'
    + 'if(ty<.5){float e=mix(.2,1.,smoothstep(.04,.9,cr));o=vec2(.09+q*1.02*e,.2+.34*e*sin(q*2.5));float th=mix(-1.85,.12,pow(q,1.25))+B.z*.1+(rn-.5)*.05;'
    + 'L=mix(.5,1.02,smoothstep(.1,.8,q))*e*(B.z<.5?1.:B.z<1.5?.56:.3)*(.94+.12*rn);W=.062*mix(.7,1.,q)*mix(1.,.8,B.z*.5)*(.45+.55*e);d=vec2(cos(th),sin(th));vec2 n=vec2(-d.y,d.x);'
    + 'p=o+d*s*L+n*(w*W*prof(s)+.16*s*s*L*(q-.35));vec2 u=p-vec2(.09,.2);float r=length(u),f=am*sin(ph-r*1.15)+.10;float cf=cos(f),sf=sin(f);p=vec2(.09,.2)+mat2(cf,sf,-sf,cf)*u;z=.42*r*cos(ph-r*1.15)*am-.05*B.z;p.x*=sd;}'
    + 'else if(ty<1.5){float an=-1.5708+(q-.5)*mix(.5,1.25,cr);L=mix(.1,1.75,pow(cr,1.5))*(.66+.34*cos((q-.5)*2.6))*(.9+.2*rn);d=vec2(cos(an),sin(an));vec2 n=vec2(-d.y,d.x);W=.034*(1.+1.5*smoothstep(.55,.9,s))*(.5+.5*cr);'
    + 'p=vec2((q-.5)*.12,-.3)+d*s*L+n*(w*W*prof(s)+sin(t*1.5-s*4.2+q*5.)*.13*s*L+(q-.5)*.5*s*s*L);z=-.12-.3*s*sin(t*.9+q*3.);}'
    + 'else if(ty<2.5){float yy=mix(-.36,.5,q);float R=yy<.16?.165*sqrt(max(0.,1.-pow((yy-.02)/.4,2.))):mix(.155,.07,smoothstep(.16,.42,yy));R*=1.+.55*y*smoothstep(.5,.1,yy);L=.15;W=.036;'
    + 'd=normalize(vec2(sd*.35,-1.));p=vec2(sd*R,yy)+d*s*L+vec2(-d.y,d.x)*w*W*prof(s);z=.16*(1.-sd*sd);}'
    + 'else{vec2 h=vec2(.015,.53);if(ty<3.5){float an=q*6.2832;o=vec2(cos(an),sin(an))*.052*sd;d=normalize(vec2(-.85,-.5));L=.115;W=.026;p=o+d*s*L+vec2(-d.y,d.x)*w*W*prof(s);}'
    + 'else if(ty<4.5){float an=mix(1.35,2.9,q);d=vec2(cos(an),sin(an));L=.42*smoothstep(.3,1.,cr)*(.75+.4*rn)+.02;W=.015*(1.+1.6*smoothstep(.6,.95,s));p=vec2(-.02,.04)+d*s*L+vec2(-d.y,d.x)*(w*W*prof(s)+.3*s*s*L+sin(t*2.-s*3.+q*4.)*.03*s);}'
    + 'else if(ty<5.5){p=vec2(.045+s*.125,.012-.055*s*s+w*.032*(1.-s));}'
    + 'else if(ty<6.5){p=vec2(.03,.022)+vec2(s*2.-1.,w)*.017;}'
    + 'else{p=vec2(0.,-.4)+vec2(s*2.-1.,w)*mix(.75,1.9,cr);}'
    + 'if(ty<6.5){p=vec2(.0,.42)+(h+p-vec2(.0,.42))*ht;z=.1;}}'
    + 'V=vec4(ty,s,w,q);K=vec3(rn,B.z,length(p));gl_Position=placer(vec3(p,z));}';
  var PLUME_F = COMMUN + 'varying vec4 V;varying vec3 K;'
    + 'void main(){float ty=V.x,s=V.y,w=abs(V.z);vec3 bl=mix(a,vec3(1.),.72);'
    + 'if(ty>6.5){float d=length(vec2(s*2.-1.,V.z));float x=pow(max(0.,1.-d),2.2)*.42*op;gl_FragColor=vec4(a*x,x*.55);return;}'
    + 'if(ty>5.5){float d=length(vec2(s*2.-1.,V.z));float x=smoothstep(1.,.75,d)*op;vec3 k=mix(vec3(1.),b,smoothstep(.5,.4,d));gl_FragColor=vec4(k*x,x);return;}'
    + 'if(ty>4.5){gl_FragColor=vec4(mix(a,bl,.35+.5*s)*op,op);return;}'
    + 'float bo=smoothstep(1.,.8,w),ra=smoothstep(.13,.0,w),ba=.5+.5*sin(s*95.-w*13.),lu=.5+.5*sin(t*1.1-K.z*3.4+K.x*1.2);'
    + 'float x=.13+.34*s*s+.16*ba*s+ra*.3+.3*smoothstep(.62,.95,w)*(.4+.6*s)+lu*.22*s;if(ty>1.5&&ty<3.5){x=.2+.55*smoothstep(.35,1.,s)+ra*.2+lu*.12;}'
    + 'vec3 k=mix(b,a,clamp(x,0.,1.));k=mix(k,bl,smoothstep(.75,1.,s)*(.18+.5*lu)*(ty<1.5||ty>3.5?1.:.35));if(ty>.5&&ty<1.5){float o=length(vec2((s-.86)*7.,V.z*1.1));k=mix(k,bl,smoothstep(.55,.35,o)*.85);k=mix(k,b,smoothstep(.3,.2,o)*.8);}'
    + 'float al=bo*op*(ty<.5?.93:.96);gl_FragColor=vec4(k*al,al);}';
  var OEUF_V = COMMUN + 'attribute vec3 A,B;attribute float C;varying vec3 V;varying float K;'
    + 'void main(){float f=smoothstep(.12,.62,na),x=clamp((na-.6)/.4,0.,1.);float ry=t*.35;vec3 p=mix(A,B,f*(.05+.16*C));p+=B*x*(1.1+2.4*C)+vec3(0.,x*.6-x*x*2.6,0.);'
    + 'float c=cos(ry),s=sin(ry);p=vec3(p.x*c+p.z*s,p.y,p.z*c-p.x*s);V=vec3(B.x*c+B.z*s,B.y,B.z*c-B.x*s);p.x*=.74-.13*p.y*(1.-x);p.z*=.74;float bat=1.+.025*pow(.5+.5*sin(t*3.),6.);'
    + 'p.x+=sin(t*31.)*.018*f*(1.-x);K=x;gl_Position=placer(p*.36*bat);}';
  var OEUF_F = COMMUN + 'varying vec3 V;varying float K;void main(){vec3 N=normalize(V);if(N.z<-.05&&K<.02)discard;float l=max(dot(N,normalize(vec3(-.5,.7,.6))),0.),r=pow(1.-abs(N.z),2.);'
    + 'vec3 k=mix(b,a,clamp(.12+l*l*.55+r*.75,0.,1.));k+=vec3(1.)*pow(l,18.)*.5;float al=op*(1.-K);gl_FragColor=vec4(k*al,al);}';

  function prog(v, f) {
    var P = g.createProgram(); [[g.VERTEX_SHADER, v], [g.FRAGMENT_SHADER, f]].forEach(function (x) { var s = g.createShader(x[0]); g.shaderSource(s, x[1]); g.compileShader(s); if (!g.getShaderParameter(s, g.COMPILE_STATUS) && window.console) { console.warn('phenix', g.getShaderInfoLog(s)); } g.attachShader(P, s); });
    g.linkProgram(P); if (!g.getProgramParameter(P, g.LINK_STATUS)) { return null; }
    var U = {}; ['t', 'cr', 'ph', 'am', 'ya', 'ro', 'na', 'op', 'ps', 'sc', 'a', 'b'].forEach(function (n) { U[n] = g.getUniformLocation(P, n); });
    return { P: P, U: U };
  }
  var P1 = prog(PLUME_V, PLUME_F), P2 = prog(OEUF_V, OEUF_F); if (!P1 || !P2) { return null; }

  var gr = 7; function alea() { gr = (gr * 16807) % 2147483647; return gr / 2147483647; }
  var D = [], seg = leger ? 5 : petit ? 8 : 12;
  function plume(ty, q, sd, rang, n) {
    var r = alea(), i; n = n || seg;
    for (i = 0; i < n; i++) { [[i, -1], [i, 1], [i + 1, -1], [i + 1, -1], [i, 1], [i + 1, 1]].forEach(function (k) { D.push(ty, q, sd, r, k[0] / n, k[1], rang); }); }
  }
  var i, j, n;
  plume(7, 0, 0, 0, 1);                                                                                   // halo
  for (i = 0, n = 13; i < n; i++) { plume(1, (i % 2 ? n - 1 - (i >> 1) : i >> 1) / (n - 1), 0, 0, seg + 8); }     // queue, des bords vers le milieu
  [[0, 24], [1, 22], [2, 18]].forEach(function (R) { for (j = R[1] - 1; j >= 0; j--) { plume(0, j / (R[1] - 1) * (1 - R[0] * 0.06), -1, R[0]); plume(0, j / (R[1] - 1) * (1 - R[0] * 0.06), 1, R[0]); } });
  for (i = 0; i < 15; i++) { n = 8; for (j = 0; j < n; j++) { plume(2, i / 14, ((j + (i % 2) * 0.5) / (n - 0.5)) * 2 - 1, 0, 5); } }  // corps, comme des tuiles : du bas vers le haut
  for (i = 0; i < 9; i++) { plume(4, i / 8, 0, 0); }
  for (i = 0; i < 18; i++) { plume(3, i / 18, i % 3 / 2, 0, 5); }
  plume(5, 0, 0, 0, 4); plume(6, 0, 0, 0, 1);
  var nP = D.length / 7, bP = g.createBuffer(); g.bindBuffer(g.ARRAY_BUFFER, bP); g.bufferData(g.ARRAY_BUFFER, new Float32Array(D), g.STATIC_DRAW);

  D = []; var la = 9, lo = 13, pts = [];
  for (i = 0; i <= la; i++) { pts.push([]); for (j = 0; j < lo; j++) { var bord = i === 0 || i === la, th = (i + (bord ? 0 : (alea() - 0.5) * 0.7)) / la * Math.PI, fi = (j + (i % 2) * 0.5 + (alea() - 0.5) * 0.7) / lo * 6.2832; pts[i].push([Math.sin(th) * Math.cos(fi), Math.cos(th), Math.sin(th) * Math.sin(fi)]); } }
  for (i = 0; i < la; i++) { for (j = 0; j < lo; j++) { var A = pts[i][j], B = pts[i][(j + 1) % lo], C = pts[i + 1][(j + 1) % lo], E = pts[i + 1][j];
    [[A, B, C], [A, C, E]].forEach(function (T) { var m = [0, 1, 2].map(function (k) { return (T[0][k] + T[1][k] + T[2][k]) / 3; }), h = alea(); T.forEach(function (p) { D.push(p[0], p[1], p[2], m[0], m[1], m[2], h); }); }); } }
  var nO = D.length / 7, bO = g.createBuffer(); g.bindBuffer(g.ARRAY_BUFFER, bO); g.bufferData(g.ARRAY_BUFFER, new Float32Array(D), g.STATIC_DRAW);
  g.enable(g.BLEND); g.blendFunc(g.ONE, g.ONE_MINUS_SRC_ALPHA);

  var perdu = false; c.addEventListener('webglcontextlost', function (e) { e.preventDefault(); perdu = true; c.remove(); });
  function attr(P, nom, taille, dec) { var l = g.getAttribLocation(P, nom); if (l > -1) { g.enableVertexAttribArray(l); g.vertexAttribPointer(l, taille, g.FLOAT, false, 28, dec); } }
  function dessin(p, e) {
    g.useProgram(p.P); var U = p.U;
    ['t', 'cr', 'ph', 'am', 'ya', 'ro', 'na', 'op'].forEach(function (n) { if (U[n]) { g.uniform1f(U[n], e[n]); } });
    g.uniform2f(U.ps, e.x, e.y); g.uniform2f(U.sc, e.sx, e.sy); g.uniform3fv(U.a, e.a); g.uniform3fv(U.b, e.b);
  }
  return {
    toile: c,
    taille: function (w, h) { c.width = w; c.height = h; if (!perdu) { g.viewport(0, 0, w, h); } },
    /** e.na : naissance (0 œuf … 1 éclos) ; e.cr : croissance (0 oisillon … 1 adulte). */
    rendre: function (e) {
      if (perdu) { return; }
      g.clearColor(0, 0, 0, 0); g.clear(g.COLOR_BUFFER_BIT);
      var op = e.op, eclos = Math.max(0, Math.min(1, (e.na - 0.5) / 0.16));
      e.op = op * Math.max(eclos, 0.001); dessin(P1, e);
      g.bindBuffer(g.ARRAY_BUFFER, bP); attr(P1.P, 'A', 4, 0); attr(P1.P, 'B', 3, 16);
      if (e.na < 0.5) { e.op = op; g.uniform1f(P1.U.op, op); g.drawArrays(g.TRIANGLES, 0, 6); } else { g.drawArrays(g.TRIANGLES, 0, nP); }
      if (e.na < 1) { e.op = op; dessin(P2, e); g.bindBuffer(g.ARRAY_BUFFER, bO); attr(P2.P, 'A', 3, 0); attr(P2.P, 'B', 3, 12); attr(P2.P, 'C', 1, 24); g.drawArrays(g.TRIANGLES, 0, nO); }
    },
    liberer: function () { var x = g.getExtension('WEBGL_lose_context'); perdu = true; if (x) { x.loseContext(); } }
  };
};
