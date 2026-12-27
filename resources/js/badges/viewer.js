import {
    AmbientLight,
    BoxGeometry,
    Color,
    DirectionalLight,
    Mesh,
    MeshBasicMaterial,
    NeutralToneMapping,
    PerspectiveCamera,
    PMREMGenerator,
    Scene,
    WebGLRenderer,
} from 'three';
import { buildPin } from './pins.js';

// A little to the side, so the thickness shows. The photographs use the same pose: the model
// takes their place without a jump.
const FRONT = -0.35;
const TILT = 0.12;

// The page keeps one WebGL context: browsers only allow a handful.
let stage = null;

/** A small photo studio: these bright panels are what the metal and the enamel reflect. */
function studio(renderer) {
    const room = new Scene();
    room.background = new Color('#565b70');
    for (const [position, size, light, tint] of [
        [[0, 7, 3], [9, 0.2, 6], 9, '#ffffff'],
        [[-7, 2, 4], [0.2, 7, 4], 6, '#ffffff'],
        [[7, 1, 3], [0.2, 6, 1.4], 8, '#ffe9cf'],
        [[0, -7, 3], [12, 0.2, 8], 1.4, '#cfd6ff'],
        [[2.5, 3, 9], [3, 2.4, 0.2], 5, '#ffffff'],
        [[-1, -1, 11], [9, 7, 0.2], 1.1, '#ffffff'],
    ]) {
        const panel = new Mesh(new BoxGeometry(...size), new MeshBasicMaterial({ color: new Color(tint).multiplyScalar(light) }));
        panel.position.set(...position);
        room.add(panel);
    }
    const generator = new PMREMGenerator(renderer);
    const { texture } = generator.fromScene(room, 0.03);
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
    scene.environmentIntensity = 0.85;

    const key = new DirectionalLight('#ffffff', 1.6);
    key.position.set(-2, 3.2, 4);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    key.shadow.radius = 4;
    key.shadow.normalBias = 0.02;
    Object.assign(key.shadow.camera, { left: -1.4, right: 1.4, top: 1.4, bottom: -1.4, near: 1, far: 9 });
    scene.add(key, new AmbientLight('#ffffff', 0.15));

    const camera = new PerspectiveCamera(24, 1, 0.1, 30);
    camera.position.z = 5.6;

    return stage = { renderer, scene, camera };
}

function discard(pin) {
    pin.removeFromParent();
    pin.traverse(({ geometry, material }) => {
        geometry?.dispose();
        material?.map?.dispose();
        material?.dispose();
    });
}

/**
 * Shows a pin inside `host`, free to be turned: drag it, let go and it settles on the nearest face.
 * Throws where WebGL is not available.
 */
export function showPin(host, { slug, raw, engraving, onTurn }) {
    const { renderer, scene, camera } = openStage();
    const canvas = renderer.domElement;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pin = buildPin(slug, { raw, engraving });

    let yaw = calm ? FRONT : FRONT - Math.PI * 2;
    let tilt = TILT;
    let target = FRONT;
    let speed = 0;
    let drag = null;
    let last = 0;

    const frame = (now) => {
        const seconds = Math.min((now - last) / 1000, 0.04);
        last = now;
        if (!drag) {
            // A soft spring: about 1.2 seconds, with a hint of overshoot, like a heavy coin.
            speed += ((target - yaw) * 27 - speed * 8.4) * seconds;
            yaw += speed * seconds;
            tilt += (TILT - tilt) * Math.min(1, seconds * 8);
            if (calm || (Math.abs(target - yaw) < 0.002 && Math.abs(speed) < 0.02)) {
                yaw = target;
                tilt = TILT;
                renderer.setAnimationLoop(null);
            }
        }
        pin.rotation.set(tilt, yaw, 0);
        renderer.render(scene, camera);
    };
    const wake = () => {
        last = performance.now();
        renderer.setAnimationLoop(frame);
    };
    const turnTo = (angle) => {
        target = angle;
        onTurn(Math.round((target - FRONT) / Math.PI) % 2 !== 0);
        wake();
    };

    canvas.onpointerdown = (event) => {
        canvas.setPointerCapture(event.pointerId);
        drag = event;
        speed = 0;
        wake();
    };
    canvas.onpointermove = (event) => {
        if (!drag) return;
        const step = (event.clientX - drag.clientX) * 0.012;
        yaw += step;
        tilt = Math.max(-0.6, Math.min(0.7, tilt + (event.clientY - drag.clientY) * 0.008));
        speed = Math.max(-12, Math.min(12, (step * 1000) / Math.max(event.timeStamp - drag.timeStamp, 8)));
        drag = event;
    };
    canvas.onpointerup = canvas.onpointercancel = (event) => {
        if (!drag) return;
        if (event.timeStamp - drag.timeStamp > 80) speed = 0;
        drag = null;
        turnTo(FRONT + Math.round((yaw + speed * 0.25 - FRONT) / Math.PI) * Math.PI);
    };

    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(host.clientWidth, host.clientHeight, false);
    scene.add(pin);
    host.replaceChildren(canvas);
    renderer.render(scene, camera);
    wake();

    return {
        turn: () => turnTo(target + Math.PI),
        stop() {
            renderer.setAnimationLoop(null);
            discard(pin);
        },
    };
}

/** A still for public/images/badges, drawn four times larger and then reduced. */
export function photograph(slug, size, raw = false) {
    const { renderer, scene, camera } = openStage();
    const pin = buildPin(slug, { raw });
    pin.rotation.set(TILT, FRONT, 0);
    scene.add(pin);
    renderer.setPixelRatio(1);
    renderer.setSize(size * 4, size * 4, false);
    renderer.render(scene, camera);

    const still = document.createElement('canvas');
    still.width = still.height = size;
    const pen = still.getContext('2d');
    pen.imageSmoothingQuality = 'high';
    pen.drawImage(renderer.domElement, 0, 0, size, size);
    discard(pin);
    return still.toDataURL('image/webp', 0.88);
}
