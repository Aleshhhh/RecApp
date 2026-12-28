/**
 * The badges as enamel medals in 3D, one drawing per badge slug. The metal tells how hard the badge
 * is to win, the enamel what it is for. Shapes are SVG paths on a 100x100 grid (y down); each part
 * is [finish, path, { from, to, grow, bevel }], where from/to are heights in the finished medal.
 * Parts that start from 0 are its body: they reach through to the back, which gets its own enamel
 * and a plate with the name and the date, because a medal that spins is seen from every side.
 *
 * public/images/badges holds photographs of these models: after changing or adding a drawing run
 * `node scripts/photograph-badges.mjs`.
 */
import {
    CanvasTexture,
    Color,
    ConeGeometry,
    CylinderGeometry,
    ExtrudeGeometry,
    Float32BufferAttribute,
    Group,
    Mesh,
    MeshPhysicalMaterial,
    MeshStandardMaterial,
    OctahedronGeometry,
    Path,
    PlaneGeometry,
    Shape,
    SRGBColorSpace,
    Vector2,
    Vector3,
} from 'three';
import { SVGLoader } from 'three/addons/loaders/SVGLoader.js';
import { toCreasedNormals } from 'three/addons/utils/BufferGeometryUtils.js';

const metal = (color, roughness, more) => new MeshPhysicalMaterial({ color, roughness, metalness: 1, ...more });

/** The materials, shared by every medal of the page. */
export const FINISHES = {
    bronze: metal('#d98a55', 0.2),
    silver: metal('#dfe4f2', 0.15),
    gold: metal('#ffc247', 0.16),
    // Holographic: its hues move with the angle you look from.
    rainbow: metal('#ffffff', 0.14, { vertexColors: true, iridescence: 1, iridescenceIOR: 1.7, iridescenceThicknessMaximum: 460 }),
    raw: metal('#9aa3ba', 0.4),
    enamel: new MeshPhysicalMaterial({ vertexColors: true, roughness: 0.4, specularIntensity: 0.3, clearcoat: 1, clearcoatRoughness: 0.03 }),
};

// Each enamel goes from its light, at the top of a part, to its shade at the bottom.
const ENAMELS = {
    indigo: ['#4f43ee', '#2419a0'], violet: ['#a088ff', '#5a3be0'], lilac: ['#d9d0ff', '#a08cf5'], night: ['#322ba0', '#17124a'],
    teal: ['#18bd9f', '#067262'], mint: ['#a4f3df', '#43c9a9'], cream: ['#fffaf0', '#ffe3b5'], sky: ['#b9deff', '#5aa2f6'],
    blue: ['#4c8dff', '#1748b8'], pink: ['#ff66a3', '#c41c63'], rose: ['#ffbdd3', '#ff6f9f'], red: ['#fb4c5e', '#b30f2b'],
    orange: ['#e81f0c', '#ff8a14'], amber: ['#ffb01f', '#ffe07a'], honey: ['#ffd95c', '#ff9c12'],
    green: ['#3cc46f', '#136b35'], forest: ['#168b68', '#073f30'],
};

const BODY = 0.13; // How far the body reaches behind the drawing.

// --- Path helpers: everything is SVG path data, so a shape can also be drawn in any SVG editor. ---

const circle = (x, y, r) => `M${x - r} ${y}A${r} ${r} 0 1 1 ${x + r} ${y}A${r} ${r} 0 1 1 ${x - r} ${y}Z`;
const ring = (x, y, outer, inner) => circle(x, y, outer) + `M${x - inner} ${y}A${inner} ${inner} 0 1 0 ${x + inner} ${y}A${inner} ${inner} 0 1 0 ${x - inner} ${y}Z`;

/** Closed polygon with rounded corners. */
function poly(points, radius = 0) {
    return points.map(([x, y], i) => {
        const [px, py] = points.at(i - 1);
        const [nx, ny] = points[(i + 1) % points.length];
        const near = (tx, ty) => {
            const length = Math.hypot(tx - x, ty - y);
            const k = Math.min(radius, length / 2) / length;
            return [x + (tx - x) * k, y + (ty - y) * k];
        };
        const [ax, ay] = near(px, py);
        const [bx, by] = near(nx, ny);
        return `${i ? 'L' : 'M'}${ax} ${ay}Q${x} ${y} ${bx} ${by}`;
    }).join('') + 'Z';
}

const rect = (x, y, w, h, r) => poly([[x, y], [x + w, y], [x + w, y + h], [x, y + h]], r);

const star = (count, outer, inner, radius) => poly(Array.from({ length: count * 2 }, (_, i) => {
    const angle = (i / count) * Math.PI;
    const r = i % 2 ? inner : outer;
    return [50 + r * Math.sin(angle), 50 - r * Math.cos(angle)];
}), radius);

/** A leaf growing from (x, y) towards `angle` (degrees, clockwise from the right). */
function leaf(x, y, angle, length, width) {
    const c = Math.cos((angle * Math.PI) / 180);
    const s = Math.sin((angle * Math.PI) / 180);
    const at = (u, v) => `${x + u * c - v * s} ${y + u * s + v * c}`;
    return `M${at(0, 0)}C${at(length * 0.25, -width)} ${at(length * 0.75, -width * 0.8)} ${at(length, 0)}`
        + `C${at(length * 0.75, width * 0.8)} ${at(length * 0.25, width)} ${at(0, 0)}Z`;
}

/** Moves and scales an existing path. Only absolute M L Q C H V Z are used in the drawings. */
function place(d, x, y, scale = 1) {
    let axis = 0;
    let command = '';
    return d.replace(/([MLQCHVZ])|(-?\d*\.?\d+)/g, (_, letter, number) => {
        if (letter) {
            command = letter;
            axis = 0;
            return letter;
        }
        const vertical = command === 'V' || (command !== 'H' && axis++ % 2 === 1);
        return `${(vertical ? y : x) + Number(number) * scale} `;
    });
}

// Digits and marks: outlines of Manrope ExtraBold (SIL OFL 1.1), cap height 1, centred on x = 0.
const GLYPHS = {
    '5': 'M-0.015 0.021Q-0.09 0.021 -0.157 -0.01Q-0.223 -0.042 -0.271 -0.097Q-0.319 -0.153 -0.34 -0.226L-0.158 -0.275Q-0.149 -0.24 -0.125 -0.214Q-0.102 -0.188 -0.071 -0.174Q-0.04 -0.16 -0.008 -0.16Q0.035 -0.16 0.071 -0.181Q0.107 -0.201 0.128 -0.237Q0.149 -0.272 0.149 -0.315Q0.149 -0.358 0.128 -0.394Q0.107 -0.429 0.071 -0.45Q0.035 -0.471 -0.008 -0.471Q-0.06 -0.471 -0.094 -0.453Q-0.127 -0.435 -0.144 -0.419L-0.303 -0.468L-0.273 -1H0.273V-0.824H-0.169L-0.102 -0.886L-0.123 -0.543L-0.155 -0.582Q-0.117 -0.613 -0.069 -0.626Q-0.022 -0.64 0.02 -0.64Q0.115 -0.64 0.186 -0.598Q0.258 -0.556 0.299 -0.483Q0.34 -0.41 0.34 -0.315Q0.34 -0.221 0.29 -0.145Q0.241 -0.069 0.16 -0.024Q0.08 0.021 -0.015 0.021Z',
    '10': 'M-0.498 0V-0.794L-0.685 -0.679V-0.888L-0.498 -1H-0.304V0ZM0.3 0.021Q0.189 0.021 0.106 -0.026Q0.022 -0.072 -0.024 -0.156Q-0.071 -0.239 -0.071 -0.35V-0.65Q-0.071 -0.761 -0.024 -0.844Q0.022 -0.928 0.106 -0.974Q0.189 -1.021 0.3 -1.021Q0.411 -1.021 0.495 -0.974Q0.578 -0.928 0.625 -0.844Q0.671 -0.761 0.671 -0.65V-0.35Q0.671 -0.239 0.625 -0.156Q0.578 -0.072 0.495 -0.026Q0.411 0.021 0.3 0.021ZM0.3 -0.158Q0.35 -0.158 0.391 -0.182Q0.431 -0.206 0.454 -0.246Q0.478 -0.286 0.478 -0.336V-0.665Q0.478 -0.715 0.454 -0.756Q0.431 -0.796 0.391 -0.819Q0.35 -0.843 0.3 -0.843Q0.25 -0.843 0.21 -0.819Q0.17 -0.796 0.146 -0.756Q0.122 -0.715 0.122 -0.665V-0.336Q0.122 -0.286 0.146 -0.246Q0.17 -0.206 0.21 -0.182Q0.25 -0.158 0.3 -0.158Z',
    '20': 'M-0.803 -0.001V-0.165L-0.384 -0.537Q-0.336 -0.579 -0.317 -0.616Q-0.297 -0.653 -0.297 -0.685Q-0.297 -0.731 -0.316 -0.766Q-0.335 -0.802 -0.369 -0.823Q-0.403 -0.843 -0.449 -0.843Q-0.497 -0.843 -0.533 -0.821Q-0.57 -0.799 -0.59 -0.764Q-0.61 -0.728 -0.609 -0.686H-0.803Q-0.803 -0.789 -0.758 -0.864Q-0.713 -0.939 -0.632 -0.98Q-0.552 -1.021 -0.445 -1.021Q-0.347 -1.021 -0.269 -0.978Q-0.192 -0.935 -0.148 -0.859Q-0.103 -0.783 -0.103 -0.682Q-0.103 -0.608 -0.124 -0.559Q-0.145 -0.51 -0.186 -0.468Q-0.227 -0.427 -0.286 -0.375L-0.557 -0.138L-0.573 -0.179H-0.103V-0.001ZM0.404 0.021Q0.293 0.021 0.21 -0.026Q0.127 -0.072 0.08 -0.156Q0.034 -0.239 0.034 -0.35V-0.65Q0.034 -0.761 0.08 -0.844Q0.127 -0.928 0.21 -0.974Q0.293 -1.021 0.404 -1.021Q0.516 -1.021 0.599 -0.974Q0.682 -0.928 0.729 -0.844Q0.775 -0.761 0.775 -0.65V-0.35Q0.775 -0.239 0.729 -0.156Q0.682 -0.072 0.599 -0.026Q0.516 0.021 0.404 0.021ZM0.404 -0.158Q0.454 -0.158 0.495 -0.182Q0.535 -0.206 0.559 -0.246Q0.582 -0.286 0.582 -0.336V-0.665Q0.582 -0.715 0.559 -0.756Q0.535 -0.796 0.495 -0.819Q0.454 -0.843 0.404 -0.843Q0.354 -0.843 0.314 -0.819Q0.274 -0.796 0.25 -0.756Q0.227 -0.715 0.227 -0.665V-0.336Q0.227 -0.286 0.25 -0.246Q0.274 -0.206 0.314 -0.182Q0.354 -0.158 0.404 -0.158Z',
    '50': 'M-0.468 0.021Q-0.543 0.021 -0.61 -0.01Q-0.676 -0.042 -0.724 -0.097Q-0.772 -0.153 -0.793 -0.226L-0.611 -0.275Q-0.602 -0.24 -0.578 -0.214Q-0.555 -0.188 -0.524 -0.174Q-0.493 -0.16 -0.461 -0.16Q-0.418 -0.16 -0.382 -0.181Q-0.346 -0.201 -0.325 -0.237Q-0.304 -0.272 -0.304 -0.315Q-0.304 -0.358 -0.325 -0.394Q-0.346 -0.429 -0.382 -0.45Q-0.418 -0.471 -0.461 -0.471Q-0.513 -0.471 -0.547 -0.453Q-0.58 -0.435 -0.597 -0.419L-0.757 -0.468L-0.726 -1H-0.18V-0.824H-0.622L-0.555 -0.886L-0.576 -0.543L-0.608 -0.582Q-0.57 -0.613 -0.523 -0.626Q-0.475 -0.64 -0.433 -0.64Q-0.338 -0.64 -0.267 -0.598Q-0.195 -0.556 -0.154 -0.483Q-0.113 -0.41 -0.113 -0.315Q-0.113 -0.221 -0.163 -0.145Q-0.212 -0.069 -0.293 -0.024Q-0.373 0.021 -0.468 0.021ZM0.394 0.021Q0.283 0.021 0.2 -0.026Q0.116 -0.072 0.07 -0.156Q0.023 -0.239 0.023 -0.35V-0.65Q0.023 -0.761 0.07 -0.844Q0.116 -0.928 0.2 -0.974Q0.283 -1.021 0.394 -1.021Q0.505 -1.021 0.588 -0.974Q0.672 -0.928 0.718 -0.844Q0.765 -0.761 0.765 -0.65V-0.35Q0.765 -0.239 0.718 -0.156Q0.672 -0.072 0.588 -0.026Q0.505 0.021 0.394 0.021ZM0.394 -0.158Q0.444 -0.158 0.484 -0.182Q0.525 -0.206 0.548 -0.246Q0.572 -0.286 0.572 -0.336V-0.665Q0.572 -0.715 0.548 -0.756Q0.525 -0.796 0.484 -0.819Q0.444 -0.843 0.394 -0.843Q0.344 -0.843 0.304 -0.819Q0.263 -0.796 0.24 -0.756Q0.216 -0.715 0.216 -0.665V-0.336Q0.216 -0.286 0.24 -0.246Q0.263 -0.206 0.304 -0.182Q0.344 -0.158 0.394 -0.158Z',
    '100': 'M-0.951 0V-0.794L-1.138 -0.679V-0.888L-0.951 -1H-0.757V0ZM-0.153 0.021Q-0.264 0.021 -0.347 -0.026Q-0.431 -0.072 -0.477 -0.156Q-0.524 -0.239 -0.524 -0.35V-0.65Q-0.524 -0.761 -0.477 -0.844Q-0.431 -0.928 -0.347 -0.974Q-0.264 -1.021 -0.153 -1.021Q-0.042 -1.021 0.042 -0.974Q0.125 -0.928 0.172 -0.844Q0.218 -0.761 0.218 -0.65V-0.35Q0.218 -0.239 0.172 -0.156Q0.125 -0.072 0.042 -0.026Q-0.042 0.021 -0.153 0.021ZM-0.153 -0.158Q-0.103 -0.158 -0.062 -0.182Q-0.022 -0.206 0.001 -0.246Q0.025 -0.286 0.025 -0.336V-0.665Q0.025 -0.715 0.001 -0.756Q-0.022 -0.796 -0.062 -0.819Q-0.103 -0.843 -0.153 -0.843Q-0.203 -0.843 -0.243 -0.819Q-0.283 -0.796 -0.307 -0.756Q-0.331 -0.715 -0.331 -0.665V-0.336Q-0.331 -0.286 -0.307 -0.246Q-0.283 -0.206 -0.243 -0.182Q-0.203 -0.158 -0.153 -0.158ZM0.753 0.021Q0.642 0.021 0.559 -0.026Q0.476 -0.072 0.429 -0.156Q0.382 -0.239 0.382 -0.35V-0.65Q0.382 -0.761 0.429 -0.844Q0.476 -0.928 0.559 -0.974Q0.642 -1.021 0.753 -1.021Q0.864 -1.021 0.948 -0.974Q1.031 -0.928 1.078 -0.844Q1.124 -0.761 1.124 -0.65V-0.35Q1.124 -0.239 1.078 -0.156Q1.031 -0.072 0.948 -0.026Q0.864 0.021 0.753 0.021ZM0.753 -0.158Q0.803 -0.158 0.844 -0.182Q0.884 -0.206 0.907 -0.246Q0.931 -0.286 0.931 -0.336V-0.665Q0.931 -0.715 0.907 -0.756Q0.884 -0.796 0.844 -0.819Q0.803 -0.843 0.753 -0.843Q0.703 -0.843 0.663 -0.819Q0.623 -0.796 0.599 -0.756Q0.576 -0.715 0.576 -0.665V-0.336Q0.576 -0.286 0.599 -0.246Q0.623 -0.206 0.663 -0.182Q0.703 -0.158 0.753 -0.158Z',
    '?': 'M-0.117 -0.271Q-0.117 -0.317 -0.107 -0.362Q-0.096 -0.408 -0.074 -0.446Q-0.057 -0.481 -0.036 -0.502Q-0.016 -0.522 0.011 -0.544Q0.038 -0.565 0.074 -0.604Q0.103 -0.635 0.112 -0.666Q0.122 -0.696 0.122 -0.732Q0.122 -0.751 0.118 -0.768Q0.114 -0.785 0.103 -0.799Q0.087 -0.822 0.059 -0.832Q0.032 -0.842 0.001 -0.842Q-0.023 -0.842 -0.045 -0.836Q-0.068 -0.831 -0.084 -0.818Q-0.103 -0.803 -0.113 -0.781Q-0.122 -0.759 -0.122 -0.732H-0.322Q-0.313 -0.806 -0.279 -0.868Q-0.245 -0.93 -0.191 -0.965Q-0.151 -0.992 -0.103 -1.006Q-0.056 -1.019 -0.008 -1.019Q0.072 -1.019 0.142 -0.995Q0.212 -0.97 0.258 -0.914Q0.288 -0.878 0.305 -0.832Q0.322 -0.785 0.322 -0.738Q0.322 -0.662 0.288 -0.6Q0.253 -0.538 0.203 -0.485Q0.182 -0.462 0.165 -0.445Q0.148 -0.428 0.134 -0.413Q0.121 -0.398 0.11 -0.382Q0.091 -0.35 0.087 -0.33Q0.083 -0.31 0.083 -0.271ZM-0.116 0V-0.2H0.083V0Z',
    '!': 'M-0.094 0V-0.167H0.094V0ZM-0.094 -0.25V-1H0.094V-0.25Z',
};
const text = (value, x, baseline, height) => place(GLYPHS[value], x, baseline, height);

const FLAME = 'M50 4C55 21 79 34 79 62C79 81 66 94 50 94C34 94 21 81 21 62C21 49 28 41 33 31C36 39 39 42 43 43C41 29 43 14 50 4Z';
const FLAME_CORE = 'M51 36C55 49 67 55 67 70C67 82 59 89 50 89C41 89 33 82 33 71C33 62 38 57 42 49C44 54 46 56 48 56C47 48 48 41 51 36Z';

/** A streak pin: the flame is always the same, what is around it grows with the days. */
const streak = (metal, days, height, back, frame = [], flame = { x: 0, y: 0, k: 1 }) => {
    const f = (d) => place(d, flame.x, flame.y, flame.k);
    const base = flame.y + 82 * flame.k;
    return {
        metal,
        back,
        parts: [
            ...frame,
            ['metal', f(FLAME), { grow: 0.06, from: metal === 'rainbow' ? 0.04 : 0, to: 0.2 }],
            ['orange', f(FLAME), { from: 0.18, to: 0.26, grow: -0.01, bevel: 0.02 }],
            ['amber', f(FLAME_CORE), { from: 0.22, to: 0.3, bevel: 0.02 }],
            ['night', text(days, 50, base, height), { from: 0.2, to: 0.35, grow: 0.046 }],
            ['cream', text(days, 50, base, height), { from: 0.3, to: 0.41, bevel: 0.015 }],
        ],
    };
};

const laurel = Array.from({ length: 7 }, (_, i) => i).flatMap((i) => {
    const angle = 112 + i * 21;
    return [1, -1].flatMap((side) => {
        const a = (angle * Math.PI) / 180;
        const x = 50 + side * 33 * Math.cos(a);
        const y = 47 + 33 * Math.sin(a);
        const along = side === 1 ? angle + 90 : 90 - angle;
        return [leaf(x, y, along - side * 34, 19, 5.6), leaf(x, y, along + side * 30, 15, 5)];
    });
});

const wing = (side) => [[30, 0], [26, 11], [20, 21]].map(([length, drop]) => {
    const x = (u) => 50 + side * u;
    return `M${x(16)} ${40 + drop}C${x(24)} ${30 + drop} ${x(20 + length * 0.8)} ${18 + drop} ${x(20 + length)} ${20 + drop}`
        + `C${x(18 + length)} ${34 + drop} ${x(30)} ${50 + drop} ${x(16)} ${52 + drop}Z`;
});

const BUBBLE = 'M36 10H64C80 10 92 22 92 40C92 58 80 70 64 70H46L24 92C25 84 25 77 24 68C14 63 8 53 8 40C8 22 20 10 36 10Z';
const RIBBON = [poly([[52, 78], [66, 96], [56, 96], [50.5, 85]], 1.5), poly([[48, 78], [49.5, 85], [44, 96], [34, 96]], 1.5)];
const PENCIL = new Vector3(0.52, 0.6, 0.6).normalize();

const PINS = {
    'primo-passo': {
        metal: 'bronze',
        back: { enamel: 'indigo', at: [64, 74], width: 50 },
        parts: [
            ['metal', poly([[8, 91], [8, 71], [35, 71], [35, 56], [62, 56], [62, 41], [92, 41], [92, 91]], 4), { grow: 0.05, to: 0.16 }],
            ['metal', 'M73 45V6H80V45Z', { grow: 0.02, to: 0.2 }],
            ['metal', 'M78 8L99 17L78 27Z', { grow: 0.05, to: 0.14 }],
            ['red', poly([[79, 10], [97, 17.4], [79, 25]], 1.5), { from: 0.12, to: 0.21, bevel: 0.012 }],
            ['honey', rect(9, 72, 25, 18, 2.5), { from: 0.14, to: 0.42 }],
            ['violet', rect(37, 57, 24, 33, 2.5), { from: 0.14, to: 0.3 }],
            ['indigo', rect(64, 42, 27, 48, 2.5), { from: 0.14, to: 0.22 }],
            ['metal', circle(21.5, 45, 7) + poly([[21.5, 48], [31, 71], [12, 71]], 5), { grow: 0.05, to: 0.18 }],
            ['cream', poly([[21.5, 48], [30, 70], [13, 70]], 5), { from: 0.14, to: 0.3 }],
            ['cream', circle(21.5, 45, 6.6), { from: 0.14, to: 0.34, bevel: 0.06 }],
        ],
    },
    'costanza-5': streak('bronze', '5', 38, { enamel: 'orange', at: [50, 65], width: 48 }),
    'costanza-10': streak('silver', '10', 30, { enamel: 'indigo', at: [50, 53], width: 66 }, [
        ['metal', circle(50, 53, 45), { to: 0.14 }],
        ['indigo', circle(50, 53, 40), { from: 0.12, to: 0.17 }],
    ], { x: 4, y: 0, k: 0.92 }),
    'costanza-20': streak('gold', '20', 28, { enamel: 'indigo', at: [50, 50], width: 66 }, [
        ['metal', star(12, 50, 42, 5), { to: 0.14 }],
        ['indigo', star(12, 44, 37, 4), { from: 0.12, to: 0.17 }],
    ], { x: 6.5, y: 3, k: 0.87 }),
    'costanza-50': streak('gold', '50', 27, { enamel: 'violet', at: [50, 56], width: 50 }, [
        ...[1, -1].flatMap(wing).map((d) => ['metal', d, { grow: 0.045, to: 0.12 }]),
        ...[1, -1].flatMap(wing).map((d, i) => [['cream', 'lilac', 'violet'][i % 3], d, { from: 0.1, to: 0.17 + (i % 3) * 0.02, bevel: 0.025 }]),
    ], { x: 9, y: 8, k: 0.82 }),
    'costanza-100': streak('rainbow', '100', 21, { enamel: 'night', at: [50, 50], width: 62 }, [
        ['metal', star(16, 50, 41, 2.5), { to: 0.16, bevel: 0.05 }],
        ['night', circle(50, 50, 33), { from: 0.14, to: 0.19 }],
        ...Array.from({ length: 16 }, (_, i) => ['gem', ((i + 0.5) / 8) * Math.PI]),
    ], { x: 11, y: 8, k: 0.78 }),
    'primo-contributo': {
        metal: 'bronze',
        back: { enamel: 'teal', at: [50, 58], width: 50 },
        parts: [
            ['metal', poly([[20, 7], [60, 7], [81, 28], [81, 93], [20, 93]], 5), { grow: 0.055, to: 0.16 }],
            ['cream', poly([[21, 8], [57, 8], [57, 32], [80, 32], [80, 92], [21, 92]], 4), { from: 0.14, to: 0.22 }],
            ['mint', poly([[60.5, 9.5], [79, 28.5], [60.5, 28.5]], 3), { from: 0.14, to: 0.28, bevel: 0.02 }],
            ['teal', poly([[50.5, 38], [70, 59], [58, 59], [58, 80], [43, 80], [43, 59], [31, 59]], 3), { from: 0.2, to: 0.4, bevel: 0.025 }],
        ],
    },
    archivista: {
        metal: 'gold',
        back: { enamel: 'teal', at: [50, 67], width: 70 },
        parts: [
            ['metal', rect(16, 7, 54, 50, 4), { grow: 0.045, to: 0.1 }],
            ['sky', rect(17, 8, 52, 48, 3), { from: 0.08, to: 0.14 }],
            ['metal', rect(30, 17, 55, 50, 4), { grow: 0.045, to: 0.18 }],
            ['cream', rect(31, 18, 53, 48, 3), { from: 0.16, to: 0.22 }],
            ...[24, 30].map((y) => ['teal', rect(37, y, y === 24 ? 40 : 28, 2.6, 1), { from: 0.2, to: 0.25, bevel: 0.01 }]),
            ['metal', poly([[6, 34], [30, 34], [37, 42], [94, 42], [94, 92], [6, 92]], 6), { grow: 0.04, to: 0.3 }],
            ['teal', poly([[7.5, 35.5], [29.5, 35.5], [36.5, 43.5], [92.5, 43.5], [92.5, 90.5], [7.5, 90.5]], 5), { from: 0.28, to: 0.36 }],
            ['metal', rect(31, 58, 38, 19, 4), { from: 0.3, to: 0.44 }],
            ['cream', rect(35, 62, 30, 11, 2), { from: 0.4, to: 0.47, bevel: 0.015 }],
        ],
    },
    curioso: {
        metal: 'bronze',
        back: { enamel: 'pink', at: [50, 40], width: 68 },
        parts: [
            ['metal', BUBBLE, { grow: 0.06, to: 0.18 }],
            ['pink', BUBBLE, { from: 0.16, to: 0.25, bevel: 0.03 }],
            ['cream', text('?', 50, 61, 41), { from: 0.2, to: 0.4, bevel: 0.03 }],
        ],
    },
    collaboratore: {
        metal: 'silver',
        back: { enamel: 'violet', at: [37, 57], width: 50 },
        parts: [
            ['metal', 'M56 5H76C88 5 96 14 96 27C96 36 92 43 85 47C85 53 86 58 88 64L70 49H56C44 49 36 40 36 27C36 14 44 5 56 5Z', { grow: 0.05, to: 0.12 }],
            ['rose', 'M56 5H76C88 5 96 14 96 27C96 36 92 43 85 47C85 53 86 58 88 64L70 49H56C44 49 36 40 36 27C36 14 44 5 56 5Z', { from: 0.1, to: 0.18, bevel: 0.025 }],
            ['cream', text('?', 71, 40, 26), { from: 0.16, to: 0.27, bevel: 0.02 }],
            ['metal', 'M26 34H48C61 34 70 44 70 57C70 71 61 80 48 80H34L16 95C17 89 17 83 16 77C8 73 4 66 4 57C4 44 13 34 26 34Z', { grow: 0.05, to: 0.26 }],
            ['violet', 'M26 34H48C61 34 70 44 70 57C70 71 61 80 48 80H34L16 95C17 89 17 83 16 77C8 73 4 66 4 57C4 44 13 34 26 34Z', { from: 0.24, to: 0.33, bevel: 0.03 }],
            ['honey', text('!', 37, 72, 30), { from: 0.28, to: 0.45, bevel: 0.025 }],
        ],
    },
    tutor: {
        metal: 'gold',
        back: { enamel: 'green', at: [50, 47], width: 48 },
        parts: [
            ...RIBBON.map((tail) => ['metal', tail, { grow: 0.045, to: 0.12, bevel: 0.02 }]),
            ...RIBBON.map((tail) => ['red', tail, { from: 0.1, to: 0.2, bevel: 0.015 }]),
            ['metal', circle(50, 47, 29), { to: 0.18 }],
            ...laurel.map((d) => ['metal', d, { grow: 0.04, to: 0.14 }]),
            ...laurel.map((d) => ['green', d, { from: 0.12, to: 0.24, bevel: 0.035 }]),
            ['forest', circle(50, 47, 25), { from: 0.16, to: 0.25 }],
            ['metal', poly([[32.5, 48], [38, 42.5], [46, 50.5], [62, 32.5], [68, 38], [46.3, 62]], 2.5), { from: 0.2, to: 0.38, bevel: 0.02 }],
            ['red', circle(50, 79, 5.5), { from: 0.1, to: 0.32, bevel: 0.05 }],
        ],
    },
    'lettore-attivo': {
        metal: 'silver',
        back: { enamel: 'blue', at: [50, 52], width: 68 },
        parts: [
            ['metal', 'M4 24C20 15 38 17 50 26C62 17 80 15 96 24V84C80 76 62 78 50 87C38 78 20 76 4 84Z', { grow: 0.045, to: 0.12 }],
            ['blue', 'M4 24C20 15 38 17 50 26C62 17 80 15 96 24V84C80 76 62 78 50 87C38 78 20 76 4 84Z', { from: 0.1, to: 0.17 }],
            ['red', poly([[68, 60], [79, 60], [79, 99], [73.5, 93], [68, 99]], 1.6), { from: 0.02, to: 0.21, bevel: 0.015 }],
            ['cream', 'M10 23C24 16 38 18 48.6 27V80C38 72 24 70 10 76Z', { from: 0.14, to: 0.28 }],
            ['cream', 'M90 23C76 16 62 18 51.4 27V80C62 72 76 70 90 76Z', { from: 0.14, to: 0.28 }],
            ...[0, 1, 2].flatMap((i) => [
                ['sky', `M17 ${33 + i * 12}C26 ${30 + i * 12} 34 ${31 + i * 12} 42 ${35 + i * 12}V${39 + i * 12}C34 ${35 + i * 12} 26 ${34 + i * 12} 17 ${37 + i * 12}Z`, { from: 0.26, to: 0.32, bevel: 0.012 }],
                ['sky', `M83 ${33 + i * 12}C74 ${30 + i * 12} 66 ${31 + i * 12} 58 ${35 + i * 12}V${39 + i * 12}C66 ${35 + i * 12} 74 ${34 + i * 12} 83 ${37 + i * 12}Z`, { from: 0.26, to: 0.32, bevel: 0.012 }],
            ]),
        ],
    },
    'maestro-del-ripasso': {
        metal: 'silver',
        back: { enamel: 'indigo', at: [50, 50], width: 70 },
        parts: [
            ['metal', circle(50, 50, 48), { to: 0.15 }],
            ['indigo', ring(50, 50, 45, 35), { from: 0.13, to: 0.2 }],
            ['cream', ring(50, 50, 33, 24), { from: 0.13, to: 0.24 }],
            ['indigo', ring(50, 50, 22, 13), { from: 0.13, to: 0.28 }],
            ['red', circle(50, 50, 11), { from: 0.13, to: 0.32 }],
            ['pencil'],
        ],
    },
};

export const PIN_SLUGS = Object.keys(PINS);

// --- From drawing to geometry ---

const unit = (p) => new Vector2((p.x - 50) / 50, (50 - p.y) / 50);

/** Points along a closed path, as many as its curves need: a tight corner takes fewer than a wide arc. */
function outline({ curves }) {
    const points = curves.flatMap((curve) => (
        curve.getPoints(curve.isLineCurve ? 1 : Math.min(32, Math.ceil(curve.getLength() / 2.5) + 3)).slice(1)
    ));
    const start = curves[0].getPoint(0);
    if (start.distanceTo(points.at(-1)) > 0.001) points.unshift(start); // Closed by a straight line that is not among its curves.
    return points.map(unit);
}

const drawn = new Map();
function shapesOf(d) {
    if (!drawn.has(d)) {
        const { paths } = new SVGLoader().parse(`<svg xmlns="http://www.w3.org/2000/svg"><path d="${d}"/></svg>`);
        drawn.set(d, paths.flatMap((path) => path.toShapes()).map((source) => {
            const shape = new Shape(outline(source));
            shape.holes = source.holes.map((hole) => new Path(outline(hole)));
            return shape;
        }));
    }
    return drawn.get(d);
}

/** Rounded solid between two heights. Flat faces are shaded as a shallow dome around `crown`, like poured enamel. */
function solid(d, { from = 0, to, grow = 0, bevel = 0.045, crown = new Vector2() }) {
    const edge = Math.min(bevel, (to - from) / 2);
    let geometry = new ExtrudeGeometry(shapesOf(d), {
        depth: to - from - edge * 2,
        bevelThickness: edge,
        bevelSize: edge,
        bevelOffset: grow - edge,
        bevelSegments: 4,
    });
    geometry.translate(0, 0, from + edge);
    geometry = toCreasedNormals(geometry, 0.7);

    const { position, normal } = geometry.attributes;
    const [a, b, c, n] = [new Vector3(), new Vector3(), new Vector3(), new Vector3()];
    for (let i = 0; i < position.count; i += 3) {
        a.fromBufferAttribute(position, i);
        b.fromBufferAttribute(position, i + 1);
        c.fromBufferAttribute(position, i + 2);
        n.copy(b).sub(a).cross(c.clone().sub(a)).normalize();
        if (Math.abs(n.z) < 0.999) continue;
        [a, b, c].forEach((p, k) => {
            n.set((p.x - crown.x) * 0.36, (p.y - crown.y) * 0.36, Math.sign(n.z) || 1).normalize();
            normal.setXYZ(i + k, n.x, n.y, n.z);
        });
    }
    return geometry;
}

/** Colours a part from its light to its shade, darker down its sides, where less light gets in. */
function paint(geometry, [light, shade], front = 1) {
    const { position } = geometry.attributes;
    geometry.computeBoundingBox();
    const { min, max } = geometry.boundingBox;
    const [top, bottom, color] = [new Color(light), new Color(shade), new Color()];
    const colors = new Float32Array(position.count * 3);
    for (let i = 0; i < position.count; i++) {
        const height = (position.getZ(i) - min.z) / (max.z - min.z);
        color.lerpColors(bottom, top, (position.getY(i) - min.y) / (max.y - min.y));
        color.multiplyScalar(0.55 + 0.45 * Math.min(1, (front > 0 ? height : 1 - height) * 1.6));
        color.toArray(colors, i * 3);
    }
    geometry.setAttribute('color', new Float32BufferAttribute(colors, 3));
}

function paintRainbow(geometry) {
    const { position } = geometry.attributes;
    const colors = [];
    const color = new Color();
    for (let i = 0; i < position.count; i++) {
        const turn = Math.atan2(position.getY(i), position.getX(i)) / (Math.PI * 2);
        color.setHSL((turn * 2 + 1.55) % 1, 0.8, 0.72);
        colors.push(color.r, color.g, color.b);
    }
    geometry.setAttribute('color', new Float32BufferAttribute(colors, 3));
}

/** The medal as a group facing +z, about 2 units wide. `raw` gives the bare metal of a badge not won yet. */
export function buildPin(slug, { raw = false, engraving = [] } = {}) {
    const { metal: tier, parts, back } = PINS[slug];
    const body = FINISHES[raw ? 'raw' : tier];

    const pin = new Group();
    const add = (geometry, finish, front) => {
        const material = raw || finish === 'metal' ? body : FINISHES.enamel;
        if (material === FINISHES.enamel) paint(geometry, ENAMELS[finish], front);
        if (material === FINISHES.rainbow) paintRainbow(geometry);
        const mesh = new Mesh(geometry, material);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        pin.add(mesh);
        return mesh;
    };

    for (const [finish, shape, options] of parts) {
        if (finish === 'gem') {
            const gem = add(new OctahedronGeometry(0.066, 0), 'sky');
            gem.position.set(0.78 * Math.sin(shape), 0.78 * Math.cos(shape), 0.17);
            gem.rotation.z = -shape;
        } else if (finish === 'pencil') {
            for (const [geometry, tint, distance] of [
                [new ConeGeometry(0.03, 0.08, 6).rotateX(Math.PI), 'night', 0.04],
                [new CylinderGeometry(0.1, 0.03, 0.2, 6), 'cream', 0.18],
                [new CylinderGeometry(0.1, 0.1, 0.62, 6), 'honey', 0.59],
                [new CylinderGeometry(0.105, 0.105, 0.09, 24), 'metal', 0.945],
                [new CylinderGeometry(0.1, 0.1, 0.1, 24), 'rose', 1.04],
            ]) {
                const piece = add(toCreasedNormals(geometry, 0.6), tint);
                piece.quaternion.setFromUnitVectors(new Vector3(0, 1, 0), PENCIL);
                piece.position.copy(PENCIL).multiplyScalar(distance).add(new Vector3(0, 0, 0.3));
            }
        } else if (options.from) {
            add(solid(shape, options), finish);
        } else {
            add(solid(shape, { ...options, from: -BODY }), finish);
            add(solid(shape, { from: -BODY - 0.03, to: -BODY + 0.03, grow: (options.grow ?? 0) - 0.045, bevel: 0.03 }), back.enamel, -1);
        }
    }
    if (engraving.length) {
        const { at: [x, y], width } = back;
        const crown = unit({ x, y: y + width / 4 });
        add(solid(rect(x - width / 2, y - width / 4, width, width / 2, 4), { from: -BODY - 0.08, to: -BODY, bevel: 0.02, crown }), 'metal');
        pin.add(engrave(engraving, unit({ x, y }), width / 50));
    }
    return pin;
}

/** The words on the plate at the back, cut into the metal: dark, with light on their lower edge. */
function engrave(lines, { x, y }, width) {
    const canvas = document.createElement('canvas');
    canvas.width = 768;
    canvas.height = 384;
    const pen = canvas.getContext('2d');
    pen.textAlign = 'center';
    lines.forEach((line, i) => {
        const size = [54, 82, 62][i];
        pen.font = `800 ${size}px Manrope, sans-serif`;
        pen.font = `800 ${size * Math.min(1, 690 / pen.measureText(line).width)}px Manrope, sans-serif`;
        for (const [shift, ink] of [[3, 'rgb(255 255 255 / 0.55)'], [0, '#1b1c2e']]) {
            pen.fillStyle = ink;
            pen.fillText(line, 384, [92, 208, 318][i] + shift);
        }
    });
    const map = new CanvasTexture(canvas);
    map.colorSpace = SRGBColorSpace;
    map.anisotropy = 8;
    const words = new Mesh(new PlaneGeometry(width, width / 2).rotateY(Math.PI), new MeshStandardMaterial({ map, transparent: true, roughness: 0.6 }));
    words.position.set(x, y, -BODY - 0.0815);
    return words;
}
