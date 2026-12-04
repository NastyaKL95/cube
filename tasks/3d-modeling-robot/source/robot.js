// Reference model for the "Robot Kubik" assignment.
// Units: millimetres. Y is up, the robot faces +Z, X is its right-to-left width axis.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';

export const PARTS = {
  chassis: { w: 70, h: 10, d: 50, r: 3, y0: 8 },
  wheel: { r: 10, w: 8, x: 39, z: 15 },
  hub: { r: 4, w: 2 },
  body: { w: 56, h: 46, d: 40, r: 6 },
  screen: { w: 36, h: 24, d: 2, r: 2, y: 44 },
  neck: { r: 6, h: 6 },
  head: { w: 48, h: 32, d: 36, r: 5 },
  eye: { r: 5, d: 2, x: 10, y: 88 },
  pupil: { r: 2.5, d: 1 },
  ear: { r: 5, w: 4 },
  antenna: { r: 1.5, h: 14, ball: 4 },
  shoulder: { r: 7, x: 33, y: 56 },
  arm: { r: 4.5, yBottom: 30 },
  hand: { r: 6 },
};

const P = PARTS;
export const LEVELS = {
  chassisTop: P.chassis.y0 + P.chassis.h, // 18
  bodyTop: P.chassis.y0 + P.chassis.h + P.body.h, // 64
  headBottom: P.chassis.y0 + P.chassis.h + P.body.h + P.neck.h, // 70
  headTop: P.chassis.y0 + P.chassis.h + P.body.h + P.neck.h + P.head.h, // 102
};
LEVELS.antennaTop = LEVELS.headTop + P.antenna.h; // 116
LEVELS.ballCenter = LEVELS.antennaTop + P.antenna.ball; // 120
LEVELS.total = LEVELS.ballCenter + P.antenna.ball; // 124
LEVELS.headCenter = (LEVELS.headBottom + LEVELS.headTop) / 2; // 86
LEVELS.hubOuter = P.wheel.x + P.wheel.w / 2 + P.hub.w; // 45

/**
 * @param {Record<string, THREE.Material>} m materials: shell, accent, dark, rubber, metal, screen, glow, eye
 */
export function buildRobot(m) {
  const g = new THREE.Group();
  const add = (geo, mat, x, y, z, rot) => {
    const mesh = new THREE.Mesh(geo, mat);
    mesh.position.set(x, y, z);
    if (rot) mesh.rotation.set(...rot);
    mesh.castShadow = mesh.receiveShadow = true;
    g.add(mesh);
    return mesh;
  };
  const rbox = (w, h, d, r) => new RoundedBoxGeometry(w, h, d, 6, r);
  const cyl = (r, h, seg = 64) => new THREE.CylinderGeometry(r, r, h, seg);
  const alongX = [0, 0, Math.PI / 2];
  const alongZ = [Math.PI / 2, 0, 0];

  const c = P.chassis;
  add(rbox(c.w, c.h, c.d, c.r), m.dark, 0, c.y0 + c.h / 2, 0);

  for (const sx of [-1, 1]) {
    for (const sz of [-1, 1]) {
      add(cyl(P.wheel.r, P.wheel.w), m.rubber, sx * P.wheel.x, P.wheel.r, sz * P.wheel.z, alongX);
      add(cyl(P.hub.r, P.hub.w), m.metal, sx * (P.wheel.x + P.wheel.w / 2 + P.hub.w / 2), P.wheel.r, sz * P.wheel.z, alongX);
    }
  }

  const b = P.body;
  add(rbox(b.w, b.h, b.d, b.r), m.shell, 0, LEVELS.chassisTop + b.h / 2, 0);
  const s = P.screen;
  add(rbox(s.w, s.h, s.d + 2, s.r * 0.75), m.screen, 0, s.y, b.d / 2);
  if (m.glow) g.add(logo(m, 0, s.y, b.d / 2 + s.d / 2 + 1.05));

  add(cyl(P.neck.r, P.neck.h), m.metal, 0, LEVELS.bodyTop + P.neck.h / 2, 0);

  const h = P.head;
  add(rbox(h.w, h.h, h.d, h.r), m.accent, 0, LEVELS.headCenter, 0);
  for (const sx of [-1, 1]) {
    add(cyl(P.eye.r, P.eye.d + 2), m.dark, sx * P.eye.x, P.eye.y, h.d / 2, alongZ);
    add(cyl(P.pupil.r, P.pupil.d + 2), m.eye, sx * P.eye.x, P.eye.y, h.d / 2 + 1, alongZ);
    add(cyl(P.ear.r, P.ear.w), m.metal, sx * (h.w / 2 + P.ear.w / 2), LEVELS.headCenter, 0, alongX);
  }

  add(cyl(P.antenna.r, P.antenna.h, 24), m.metal, 0, LEVELS.headTop + P.antenna.h / 2, 0);
  add(new THREE.SphereGeometry(P.antenna.ball, 48, 24), m.eye, 0, LEVELS.ballCenter, 0);

  for (const sx of [-1, 1]) {
    const x = sx * P.shoulder.x;
    add(new THREE.SphereGeometry(P.shoulder.r, 48, 24), m.accent, x, P.shoulder.y, 0);
    const len = P.shoulder.y - P.arm.yBottom;
    add(cyl(P.arm.r, len), m.shell, x, P.arm.yBottom + len / 2, 0);
    add(new THREE.SphereGeometry(P.hand.r, 48, 24), m.dark, x, P.arm.yBottom, 0);
  }
  return g;
}

// IT-Cube logo on the chest screen (bonus detail): three rhombi of the isometric cube.
function logo(m, cx, cy, z) {
  const k = 0.32;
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
