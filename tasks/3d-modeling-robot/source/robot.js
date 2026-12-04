// Reference model for the "Robot Kubik" assignment (version 2: tracks, booleans, jointed arms).
// Units: millimetres. Y is up, the robot faces +Z, X is the width axis.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { Brush, Evaluator, SUBTRACTION } from 'three-bvh-csg';

export const PARTS = {
  track: { x: 34, w: 12, len: 64, h: 22, belt: 3, treads: 24, tread: { t: 2, l: 3 } },
  idler: { r: 6, w: 8, z: 21 },
  roller: { r: 4, w: 8, z: 7 },
  hubCap: { r: 2.5, w: 3.5 },
  hull: { w: 56, d: 56, y0: 6, y1: 22, chamfer: 6 },
  torso: { w: 54, h: 46, d: 40, r: 6 },
  screen: { w: 32, h: 22, depth: 2, y: 47 },
  vent: { w: 2.5, h: 18, depth: 1.5, z: [-13.5, -9.5, -5.5], y: 45 },
  collar: { r: 9, h: 2 },
  neck: { r: 6, h: 4 },
  head: { w: 50, h: 34, d: 38, r: 6 },
  eye: { bezel: 7, lens: 5, x: 11, y: 95, out: 1.5 },
  mouth: { slots: 5, w: 2.5, h: 8, step: 5, depth: 2, y: 81 },
  ear: { r: 6, w: 4, y: 92 },
  antenna: { baseR: 4, baseH: 3, rodR: 1, rodH: 20, ring: { R: 2.2, tube: 0.7, y: [2, 4.5, 7] }, ball: 3.5 },
  shoulder: { r: 7, x: 32, y: 58 },
  upperArm: { r: 4 },
  elbow: { r: 5, y: 40 },
  forearm: { r: 4, len: 16 },
  wrist: { r: 5, len: 3 },
  finger: { w: 2.5, h: 3, len: 11, gap: 2.5, angle: 14 },
};

const P = PARTS;
const L = {};
L.trackTop = P.track.h; // 22
L.torsoBottom = P.hull.y1; // 22
L.torsoTop = L.torsoBottom + P.torso.h; // 68
L.neckTop = L.torsoTop + P.collar.h + P.neck.h; // 74
L.headTop = L.neckTop + P.head.h; // 108
L.headCenter = (L.neckTop + L.headTop) / 2; // 91
L.antennaBaseTop = L.headTop + P.antenna.baseH; // 111
L.rodTop = L.antennaBaseTop + P.antenna.rodH; // 131
L.ballCenter = L.rodTop + P.antenna.ball; // 134.5
L.total = L.ballCenter + P.antenna.ball; // 138
L.trackOuter = P.track.x + P.track.w / 2; // 40
L.trackCenter = P.track.h / 2; // 11: axis height of the idlers
L.beltOuter = L.trackCenter - P.track.tread.t; // 9: belt radius without treads
L.beltInner = L.beltOuter - P.track.belt; // 6
L.idlerFace = P.track.x + P.idler.w / 2; // 38
L.hubOuter = L.idlerFace + P.hubCap.w; // 41.5
L.wristEnd = P.forearm.len + P.wrist.len; // 19
L.fingerTip = L.wristEnd + P.finger.len * Math.cos(P.finger.angle * Math.PI / 180); // ≈29.7
export const LEVELS = L;

const evaluator = new Evaluator();
evaluator.attributes = ['position', 'normal'];

function subtract(baseGeo, cutters) {
  let result = new Brush(baseGeo);
  result.updateMatrixWorld();
  for (const c of cutters) {
    c.updateMatrixWorld();
    result = evaluator.evaluate(result, c, SUBTRACTION);
  }
  return result.geometry;
}

function cutterBox(w, h, d, x, y, z) {
  const b = new Brush(new THREE.BoxGeometry(w, h, d));
  b.position.set(x, y, z);
  return b;
}

// Stadium (rounded slot) in the Z–Y plane: centres at z = ±c, height 2r, centred at y = cy.
function stadium(c, r, cy, path = new THREE.Shape()) {
  path.moveTo(-c, cy - r);
  path.lineTo(c, cy - r);
  path.absarc(c, cy, r, -Math.PI / 2, Math.PI / 2, false);
  path.lineTo(-c, cy + r);
  path.absarc(-c, cy, r, Math.PI / 2, Math.PI * 1.5, false);
  return path;
}

// Extrudes a Z–Y profile along X, centred on x0.
function extrudeX(shape, width, x0) {
  const geo = new THREE.ExtrudeGeometry(shape, { depth: width, bevelEnabled: false, curveSegments: 48 });
  geo.rotateY(-Math.PI / 2);
  geo.translate(x0 + width / 2, 0, 0);
  return geo;
}

/**
 * @param {Record<string, THREE.Material|null>} m shell, accent, dark, rubber, metal, screen, glow, eye
 */
export function buildRobot(m) {
  const g = new THREE.Group();
  const add = (geo, mat, x = 0, y = 0, z = 0, rot) => {
    const mesh = new THREE.Mesh(geo, mat);
    mesh.position.set(x, y, z);
    if (rot) mesh.rotation.set(...rot);
    mesh.castShadow = mesh.receiveShadow = true;
    g.add(mesh);
    return mesh;
  };
  const rbox = (w, h, d, r) => new RoundedBoxGeometry(w, h, d, 6, r);
  const cyl = (r, h, seg = 64) => new THREE.CylinderGeometry(r, r, h, seg);
  const sphere = (r) => new THREE.SphereGeometry(r, 48, 24);
  const alongX = [0, 0, Math.PI / 2];
  const alongZ = [Math.PI / 2, 0, 0];

  // Tracks: belt profile = outer stadium minus inner stadium, treads arrayed along the outer path.
  const t = P.track;
  const cy = L.trackCenter, rOut = L.beltOuter, rIn = L.beltInner, c = t.len / 2 - cy;
  for (const sx of [-1, 1]) {
    const x = sx * t.x;
    const belt = stadium(c, rOut, cy);
    belt.holes.push(stadium(c, rIn, cy, new THREE.Path()));
    add(extrudeX(belt, t.w, x), m.rubber);
    const outline = stadium(c, rOut + t.tread.t / 2, cy);
    const pts = outline.getSpacedPoints(t.treads);
    for (let i = 0; i < t.treads; i++) {
      const p = pts[i], q = pts[i + 1];
      const angle = Math.atan2(q.y - p.y, q.x - p.x);
      const tread = add(new THREE.BoxGeometry(t.w, t.tread.t, t.tread.l), m.rubber, x, (p.y + q.y) / 2, (p.x + q.x) / 2);
      tread.rotation.x = -angle;
    }
    for (const sz of [-1, 1]) {
      add(cyl(P.idler.r, P.idler.w), m.metal, x, cy, sz * P.idler.z, alongX);
      add(cyl(P.hubCap.r, P.hubCap.w), m.dark, sx * (L.idlerFace + P.hubCap.w / 2), cy, sz * P.idler.z, alongX);
      add(cyl(P.roller.r, P.roller.w), m.metal, x, cy - rIn + P.roller.r, sz * P.roller.z, alongX);
    }
  }

  // Hull: side profile with a chamfered nose, extruded across the width.
  const h = P.hull, hz = h.d / 2;
  const hullShape = new THREE.Shape([
    new THREE.Vector2(-hz, h.y0),
    new THREE.Vector2(hz - h.chamfer, h.y0),
    new THREE.Vector2(hz, h.y0 + h.chamfer),
    new THREE.Vector2(hz, h.y1),
    new THREE.Vector2(-hz, h.y1),
  ]);
  add(extrudeX(hullShape, h.w, 0), m.dark);

  // Torso with a recessed screen and side vents (boolean subtraction).
  const tr = P.torso, sc = P.screen, v = P.vent;
  const torsoY = L.torsoBottom + tr.h / 2;
  const cutters = [cutterBox(sc.w, sc.h, sc.depth * 2, 0, sc.y - torsoY, tr.d / 2)];
  for (const sx of [-1, 1]) for (const z of v.z) cutters.push(cutterBox(v.depth * 2, v.h, v.w, sx * tr.w / 2, v.y - torsoY, z));
  add(subtract(rbox(tr.w, tr.h, tr.d, tr.r), cutters), m.shell, 0, torsoY, 0);
  add(new THREE.BoxGeometry(sc.w - 1, sc.h - 1, 0.6), m.screen, 0, sc.y, tr.d / 2 - sc.depth + 0.3);
  if (m.glow) g.add(logo(m, 0, sc.y, tr.d / 2 - sc.depth + 0.65));

  add(cyl(P.collar.r, P.collar.h), m.metal, 0, L.torsoTop + P.collar.h / 2, 0);
  add(cyl(P.neck.r, P.neck.h), m.metal, 0, L.torsoTop + P.collar.h + P.neck.h / 2, 0);

  // Head with a mouth grille cut into the front face.
  const hd = P.head, mo = P.mouth;
  const mouthCuts = [];
  for (let i = 0; i < mo.slots; i++) {
    mouthCuts.push(cutterBox(mo.w, mo.h, mo.depth * 2, (i - (mo.slots - 1) / 2) * mo.step, mo.y - L.headCenter, hd.d / 2));
  }
  add(subtract(rbox(hd.w, hd.h, hd.d, hd.r), mouthCuts), m.accent, 0, L.headCenter, 0);
  const e = P.eye;
  for (const sx of [-1, 1]) {
    add(cyl(e.bezel, 3), m.metal, sx * e.x, e.y, hd.d / 2 + e.out - 1.5, alongZ);
    add(cyl(e.lens, 3), m.eye, sx * e.x, e.y, hd.d / 2 + e.out + 1 - 1.5, alongZ);
    add(cyl(P.ear.r, P.ear.w), m.metal, sx * (hd.w / 2 + P.ear.w / 2), P.ear.y, 0, alongX);
    add(cyl(P.ear.r / 2, 1), m.eye, sx * (hd.w / 2 + P.ear.w + 0.5), P.ear.y, 0, alongX);
  }

  // Antenna with a spring of three rings.
  const a = P.antenna;
  add(cyl(a.baseR, a.baseH), m.metal, 0, L.headTop + a.baseH / 2, 0);
  add(cyl(a.rodR, a.rodH, 24), m.metal, 0, L.antennaBaseTop + a.rodH / 2, 0);
  for (const dy of a.ring.y) add(new THREE.TorusGeometry(a.ring.R, a.ring.tube, 16, 48), m.metal, 0, L.antennaBaseTop + dy, 0, [Math.PI / 2, 0, 0]);
  add(sphere(a.ball), m.eye, 0, L.ballCenter, 0);

  // Arms: shoulder → upper arm → elbow → forearm pointing forward → wrist → two-finger claw.
  const f = P.finger;
  for (const sx of [-1, 1]) {
    const x = sx * P.shoulder.x;
    add(sphere(P.shoulder.r), m.accent, x, P.shoulder.y, 0);
    const upper = P.shoulder.y - P.elbow.y;
    add(cyl(P.upperArm.r, upper), m.shell, x, P.elbow.y + upper / 2, 0);
    add(sphere(P.elbow.r), m.accent, x, P.elbow.y, 0);
    add(cyl(P.forearm.r, P.forearm.len), m.shell, x, P.elbow.y, P.forearm.len / 2, alongZ);
    add(cyl(P.wrist.r, P.wrist.len), m.dark, x, P.elbow.y, P.forearm.len + P.wrist.len / 2, alongZ);
    for (const side of [-1, 1]) {
      const pivot = new THREE.Group();
      pivot.position.set(x + side * f.gap, P.elbow.y, L.wristEnd);
      pivot.rotation.y = side * f.angle * Math.PI / 180;
      const finger = new THREE.Mesh(new RoundedBoxGeometry(f.w, f.h, f.len, 3, 0.6), m.dark);
      finger.position.z = f.len / 2;
      finger.castShadow = finger.receiveShadow = true;
      pivot.add(finger);
      g.add(pivot);
    }
  }
  return g;
}

// IT-Cube logo on the chest screen (bonus detail): three rhombi of the isometric cube.
function logo(m, cx, cy, z) {
  const k = 0.3;
  const shape = (pts) => {
    const sh = new THREE.Shape();
    pts.forEach(([x, y], i) => (i ? sh.lineTo : sh.moveTo).call(sh, (x - 32) * k, (32 - y) * k));
    return new THREE.ShapeGeometry(sh);
  };
  const grp = new THREE.Group();
  const parts = [
    [[[32, 10], [52, 21.5], [32, 33], [12, 21.5]], 0xffffff],
    [[[12, 21.5], [32, 33], [32, 55], [12, 43.5]], 0x60a5fa],
    [[[52, 21.5], [32, 33], [32, 55], [52, 43.5]], 0xf472b6],
  ];
  for (const [pts, color] of parts) {
    const mat = m.glow.clone();
    mat.color = new THREE.Color(color);
    if (mat.emissive) mat.emissive = new THREE.Color(color);
    grp.add(new THREE.Mesh(shape(pts), mat));
  }
  grp.position.set(cx, cy + 0.5, z);
  return grp;
}
