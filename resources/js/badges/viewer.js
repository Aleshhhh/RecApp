/**
 * Draws the medals and turns them. One WebGL context serves every medal of the page (browsers only
 * allow a handful of them): each frame is drawn there and copied to the canvas of its medal, which is
 * an ordinary element, so it scrolls with the page. A medal at rest is not drawn again.
 */
import {
    AmbientLight,
    BackSide,
    BoxGeometry,
    Color,
    DirectionalLight,
    Float32BufferAttribute,
    Mesh,
    MeshBasicMaterial,
    NeutralToneMapping,
    PerspectiveCamera,
    PMREMGenerator,
    Scene,
    SphereGeometry,
    WebGLRenderer,
} from 'three';
import { buildPin, FINISHES } from './pins.js';

// At rest a medal looks a little to the side, so its thickness shows. The photographs use the same
// pose: the model takes their place without a jump.
const REST = { yaw: -0.35, tilt: 0.12 };

const HALF_TURN = Math.PI;
const TOP_SPEED = 34; // Radians a second: more than five turns.
const GLIDE = 0.75; // Seconds of its own speed that a flicked medal keeps travelling for.

let stage = null;

/** What metal and enamel reflect: a sky that darkens towards the horizon, and the lamps of a studio. */
function studio(renderer) {
    const room = new Scene();
    const sky = new SphereGeometry(20, 32, 32);
    const tones = [[-1, '#b5badc', 1], [-0.62, '#4d5278', 0.8], [-0.3, '#8d93ba', 0.95], [0.02, '#dfe4f8', 1.05], [0.4, '#eef1ff', 1.15], [1, '#ffffff', 2]]
        .map(([height, tint, light]) => [height, new Color(tint).multiplyScalar(light)]);
    const colors = [];
    const color = new Color();
    for (let i = 0; i < sky.attributes.position.count; i++) {
        const height = sky.attributes.position.getY(i) / 20;
        const next = Math.max(1, tones.findIndex(([edge]) => edge >= height));
        const [[low, dark], [high, bright]] = [tones[next - 1], tones[next]];
        color.lerpColors(dark, bright, (height - low) / (high - low)).toArray(colors, i * 3);
    }
    sky.setAttribute('color', new Float32BufferAttribute(colors, 3));
    room.add(new Mesh(sky, new MeshBasicMaterial({ vertexColors: true, side: BackSide })));

    for (const [position, size, light, tint] of [
        [[-3.5, 7, 6], [6, 0.2, 5], 14, '#ffffff'],
        [[-9, 2, 4], [0.2, 6, 2.4], 9, '#e8ecff'],
        [[8, 1, 4], [0.2, 7, 1.2], 11, '#ffe6c7'],
        [[1, 6, 12], [9, 3, 0.2], 3.4, '#ffffff'],
        [[6, 4, -8], [5, 5, 0.2], 6, '#b9a8ff'],
        [[-6, 3, -8], [4, 6, 0.2], 6, '#a9d4ff'],
    ]) {
        const lamp = new Mesh(new BoxGeometry(...size), new MeshBasicMaterial({ color: new Color(tint).multiplyScalar(light) }));
        lamp.position.set(...position);
        room.add(lamp);
    }
    const generator = new PMREMGenerator(renderer);
    const { texture } = generator.fromScene(room, 0.02);
    generator.dispose();
    return texture;
}

function openStage() {
    if (stage) return stage;

    const renderer = new WebGLRenderer({ alpha: true, antialias: true });
    renderer.toneMapping = NeutralToneMapping;
    renderer.shadowMap.enabled = true;

    const scene = new Scene();
    scene.environment = studio(renderer);

    const key = new DirectionalLight('#ffffff', 1.7);
    key.position.set(-2, 3.2, 4);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    key.shadow.radius = 4;
    key.shadow.normalBias = 0.02;
    Object.assign(key.shadow.camera, { left: -1.4, right: 1.4, top: 1.4, bottom: -1.4, near: 1, far: 9 });
    scene.add(key, new AmbientLight('#ffffff', 0.1));

    const camera = new PerspectiveCamera(24, 1, 0.1, 30);
    camera.position.z = 5.6;

    return stage = { renderer, scene, camera, size: 0 };
}

/** Draws `pin` on the canvas behind `pen`, `size` pixels wide. */
function draw(pin, pen, size) {
    const { renderer, scene, camera } = openStage();
    if (size > stage.size) renderer.setSize(stage.size = size, size, false);
    renderer.setViewport(0, 0, size, size);
    scene.add(pin);
    renderer.render(scene, camera);
    scene.remove(pin);
    pen.globalCompositeOperation = 'copy';
    pen.drawImage(renderer.domElement, 0, stage.size - size, size, size, 0, 0, pen.canvas.width, pen.canvas.height);
}

/** Frees a medal that is not shown any more. The finishes stay: every medal shares them. */
function discard(pin) {
    pin.traverse(({ geometry, material }) => {
        geometry?.dispose();
        if (!material?.map) return;
        material.map.dispose();
        material.dispose();
    });
}

/** Prepares lights and materials ahead of time, without blocking the page: then the first touch is answered at once. */
export async function warmUp() {
    const { renderer, scene, camera } = openStage();
    const sample = buildPin('primo-contributo', { engraving: ['RecApp'] });
    sample.add(...Object.values(FINISHES).map((finish) => new Mesh(new BoxGeometry(), finish)));
    await renderer.compileAsync(sample, camera, scene);
    draw(sample, document.createElement('canvas').getContext('2d'), 1);
}

/** A still for public/images/badges, drawn four times larger and then reduced. */
export function photograph(slug, size, { raw = false, engraving = [], yaw = REST.yaw, tilt = REST.tilt } = {}) {
    const still = document.createElement('canvas');
    still.width = still.height = size;
    const pen = still.getContext('2d');
    pen.imageSmoothingQuality = 'high';
    const pin = buildPin(slug, { raw, engraving });
    pin.rotation.set(tilt, yaw, 0);
    draw(pin, pen, size * 4);
    discard(pin);
    return still.toDataURL('image/webp', 0.88);
}

// --- Turning ---

const turning = new Set(); // One function per medal on the move; each says whether it still has to go on.
let frame = 0;
let before = 0;

function tick(now) {
    const seconds = Math.min((now - before) / 1000, 0.05);
    before = now;
    turning.forEach((step) => step(seconds) || turning.delete(step));
    frame = turning.size ? requestAnimationFrame(tick) : 0;
}

function wake(step) {
    turning.add(step);
    if (frame) return;
    before = performance.now();
    frame = requestAnimationFrame(tick);
}

/**
 * Puts a medal on `canvas`, free to be turned: it follows the mouse, a drag turns it, a flick makes it
 * spin like a heavy coin that always comes to rest on one of its two faces. `handle` is the element that
 * feels the pointer, `spins` the turns it makes when it appears. Throws where WebGL is not available.
 */
export function livePin(canvas, handle, { slug, raw, engraving, spins = 0, onTurn = () => {} }) {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pen = canvas.getContext('2d');
    const pin = buildPin(slug, { raw, engraving });
    const listening = new AbortController();

    let yaw = 0; // How far it has turned: every half turn it shows a face.
    let goal = 0; // The face it is going to.
    let speed = 0;
    let glide = null; // A spin that dies out exactly on the goal.
    let hold = null; // The pointer that holds it.
    let dragged = false;
    let aim = REST; // Where it looks, on top of the turning.
    const look = { ...REST };

    const step = (seconds) => {
        if (glide) {
            glide.time += seconds;
            const left = Math.max(0, 1 - glide.time / glide.length);
            yaw = goal - glide.way * left ** 3;
            speed = (3 * glide.way * left ** 2) / glide.length;
            if (!left) glide = null;
        } else if (!hold) {
            speed += ((goal - yaw) * 40 - speed * 10) * seconds;
            yaw += speed * seconds;
        }
        const pull = 1 - Math.exp(-seconds * 12);
        look.yaw += (aim.yaw - look.yaw) * pull;
        look.tilt += (aim.tilt - look.tilt) * pull;

        const settled = !hold && !glide && Math.max(
            Math.abs(goal - yaw), Math.abs(speed) / 10, Math.abs(aim.yaw - look.yaw), Math.abs(aim.tilt - look.tilt),
        ) < 0.002;
        if (settled || (calm && !hold)) {
            yaw = goal;
            speed = 0;
            Object.assign(look, aim);
        }
        pin.rotation.set(look.tilt, yaw + look.yaw, 0);
        draw(pin, pen, canvas.width);
        return !settled && !(calm && !hold);
    };

    const go = (face) => {
        goal = face * HALF_TURN;
        onTurn(face % 2 !== 0);
        wake(step);
    };

    const release = ({ timeStamp }) => {
        if (!hold) return;
        const recent = hold.trail.filter(({ time }) => timeStamp - time < 100);
        const [first, last] = [recent[0], recent.at(-1)];
        speed = recent.length > 1 && !calm ? (last.yaw - first.yaw) / Math.max((last.time - first.time) / 1000, 0.008) : 0;
        speed = Math.max(-TOP_SPEED, Math.min(TOP_SPEED, speed));
        hold = null;
        aim = REST;

        const travel = speed * GLIDE;
        go(Math.round((yaw + travel) / HALF_TURN));
        const way = goal - yaw;
        if (Math.abs(travel) > HALF_TURN / 2 && way * speed > 0) glide = { way, time: 0, length: (3 * way) / speed };
    };

    const listeners = {
        pointerdown(event) {
            if (event.button || hold) return;
            hold = { x: event.clientX, y: event.clientY, yaw, trail: [] };
            dragged = false;
            glide = null;
            speed = 0;
            wake(step);
        },
        pointermove(event) {
            const box = canvas.getBoundingClientRect();
            if (hold) {
                const [x, y] = [event.clientX - hold.x, event.clientY - hold.y];
                if (!dragged && Math.hypot(x, y) > 6) {
                    dragged = true;
                    handle.setPointerCapture(event.pointerId);
                }
                yaw = hold.yaw + (x / box.width) * 3.4;
                aim = { yaw: REST.yaw, tilt: Math.max(-0.7, Math.min(0.9, REST.tilt + (y / box.height) * 1.6)) };
                hold.trail.push({ time: event.timeStamp, yaw });
            } else if (event.pointerType === 'mouse' && !calm) {
                const reach = (from, size, at) => Math.max(-1, Math.min(1, ((at - from) / size) * 2 - 1));
                aim = { yaw: reach(box.left, box.width, event.clientX) * 0.55, tilt: reach(box.top, box.height, event.clientY) * 0.4 };
                wake(step);
            }
        },
        pointerup: release,
        pointercancel: release,
        pointerleave() {
            if (hold) return;
            aim = REST;
            wake(step);
        },
        dragstart(event) {
            event.preventDefault();
        },
    };
    for (const [name, listener] of Object.entries(listeners)) handle.addEventListener(name, listener, { signal: listening.signal });
    // A drag is not a click: without this, letting go would open the link under the medal.
    handle.addEventListener('click', (event) => {
        if (!dragged || !event.detail) return;
        event.preventDefault();
        event.stopPropagation();
    }, { capture: true, signal: listening.signal });

    canvas.width = canvas.height = Math.min(960, Math.round(canvas.clientWidth * Math.max(2, Math.min(3, window.devicePixelRatio))));
    if (spins && !calm) {
        yaw = -spins * 2 * HALF_TURN;
        glide = { way: -yaw, time: 0, length: 1.8 };
    }
    step(0);
    wake(step);

    return {
        turn: () => {
            glide = null;
            go(Math.round(goal / HALF_TURN) + 1);
        },
        stop() {
            listening.abort();
            turning.delete(step);
            discard(pin);
        },
    };
}
