// Modèles 3D des articles (cartes, fiche, accueil). Un seul contexte WebGL pour toute la page :
// un canvas fixe, transparent, posé sur la fenêtre, dessine chaque modèle dans le rectangle de son élément [data-model].
// Les navigateurs limitent le nombre de contextes WebGL : un canvas par carte casserait au-delà d'une quinzaine d'articles.
import * as THREE from '../vendor/three/three.module.min.js';
import { loadWood, MODELS } from './wood.js';

const elements = [...document.querySelectorAll('[data-model]')].filter((element) => MODELS[element.dataset.model]);
const APPEAR_SECONDS = 0.8;

function webglAvailable() {
    try {
        return Boolean(document.createElement('canvas').getContext('webgl2'));
    } catch {
        return false;
    }
}

// Sans 3D, l'image ou l'icône de secours remplace l'animation de chargement.
function showFallback() {
    elements.forEach((element) => {
        element.dataset.fallback = '';
    });
}

if (elements.length > 0 && webglAvailable()) {
    start();
} else {
    showFallback();
}

const easeOut = (t) => 1 - (1 - t) ** 3;

function start() {
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canvas = document.createElement('canvas');
    canvas.className = 'pointer-events-none fixed inset-0 z-10 h-full w-full';
    canvas.setAttribute('aria-hidden', 'true');
    document.body.append(canvas);

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.setClearColor(0x000000, 0);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.1;

    // Studio commun : lumière principale chaude, contre-jour, ombre douce au sol.
    const scene = new THREE.Scene();
    scene.add(new THREE.HemisphereLight('#fff3e2', '#6b4a2e', 1.2));
    const key = new THREE.DirectionalLight('#ffe0b8', 2.6);
    key.position.set(2, 4, 3);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    key.shadow.camera.left = key.shadow.camera.bottom = -2;
    key.shadow.camera.right = key.shadow.camera.top = 2;
    key.shadow.radius = 4;
    const rim = new THREE.DirectionalLight('#c9dcff', 1.2);
    rim.position.set(-3, 2, -3);
    scene.add(key, rim);
    const ground = new THREE.Mesh(new THREE.PlaneGeometry(10, 10), new THREE.ShadowMaterial({ opacity: 0.22 }));
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);

    const camera = new THREE.PerspectiveCamera(30, 1, 0.05, 50);
    const box = new THREE.Box3();
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();

    const views = elements.map((element, index) => {
        const view = { element, index, pivot: null, compiled: false, radius: 1, height: 1, yaw: -0.6 + index * 0.4, drag: null, bornAt: 0 };

        if ('modelInteractive' in element.dataset) {
            element.addEventListener('pointerdown', (event) => {
                view.drag = { x: event.clientX, yaw: view.yaw };
                element.setPointerCapture(event.pointerId);
            });
            element.addEventListener('pointermove', (event) => {
                if (view.drag) {
                    view.yaw = view.drag.yaw + (event.clientX - view.drag.x) * 0.01;
                }
            });
            element.addEventListener('pointerup', () => {
                view.drag = null;
            });
        }

        return view;
    });

    // Fabrique le modèle d'un élément, recadré pour remplir son cadre quelle que soit sa taille réelle.
    function build(view) {
        const model = MODELS[view.element.dataset.model](Number(view.element.dataset.seed) || view.index + 1);
        box.setFromObject(model);
        box.getSize(size);
        box.getCenter(center);
        model.position.set(-center.x, -box.min.y, -center.z);
        view.pivot = new THREE.Group();
        view.pivot.add(model);
        view.pivot.visible = false;
        view.radius = size.length() / 2;
        view.height = size.y;
        scene.add(view.pivot);

        // Shaders compilés en arrière-plan avant la première image : l'apparition ne saccade pas.
        renderer.compileAsync(view.pivot, camera, scene).then(() => {
            view.compiled = true;
            view.bornAt = performance.now();
            view.element.dataset.ready = '';
        });
    }

    const isOnScreen = (rect, width, height) => rect.bottom > 0 && rect.top < height && rect.right > 0 && rect.left < width;
    let last = performance.now();
    let woodReady = false;

    // Les textures sont peintes par un Web Worker : la page reste fluide, l'animation de chargement tourne pendant ce temps.
    loadWood().then(() => {
        woodReady = true;
    }, () => {
        canvas.remove();
        showFallback();
    });

    function frame(now) {
        const delta = Math.min(0.05, (now - last) / 1000);
        last = now;
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;

        if (canvas.width !== Math.floor(width * renderer.getPixelRatio()) || canvas.height !== Math.floor(height * renderer.getPixelRatio())) {
            renderer.setSize(width, height, false);
        }

        // Un seul modèle construit par image, en commençant par ceux qui sont à l'écran : la page reste fluide pendant le chargement.
        const pending = woodReady ? views.filter((view) => view.pivot === null) : [];

        if (pending.length > 0) {
            build(pending.find((view) => isOnScreen(view.element.getBoundingClientRect(), width, height)) ?? pending[0]);
        }

        renderer.setScissorTest(false);
        renderer.clear();
        renderer.setScissorTest(true);

        for (const view of views) {
            const rect = view.element.getBoundingClientRect();

            if (!view.compiled || !isOnScreen(rect, width, height)) {
                continue;
            }

            // Rotation lente ; plus rapide au survol de la carte, arrêtée pendant que l'on fait tourner la pièce à la main.
            const hovered = view.element.closest('a, [data-model-interactive]')?.matches(':hover');

            if (!reducedMotion && !view.drag) {
                view.yaw += delta * (hovered ? 0.9 : 0.25);
            }

            for (const other of views) {
                if (other.pivot) {
                    other.pivot.visible = other === view;
                }
            }

            // Apparition : la pièce grandit, monte légèrement et finit un quart de tour.
            const appear = reducedMotion ? 1 : easeOut(Math.min(1, (now - view.bornAt) / 1000 / APPEAR_SECONDS));
            view.pivot.scale.setScalar(0.6 + appear * 0.4);
            view.pivot.position.y = (appear - 1) * view.height * 0.15;
            view.pivot.rotation.y = view.yaw - (1 - appear) * 1.2;

            camera.aspect = rect.width / rect.height;
            const distance = (view.radius / Math.sin(THREE.MathUtils.degToRad(camera.fov / 2))) * (camera.aspect < 1 ? 1.25 / camera.aspect : 0.95);
            camera.position.set(0, view.height * 0.55 + distance * 0.32, distance);
            camera.lookAt(0, view.height * 0.42, 0);
            camera.updateProjectionMatrix();

            const bottom = height - rect.bottom;
            renderer.setViewport(rect.left, bottom, rect.width, rect.height);
            renderer.setScissor(rect.left, bottom, rect.width, rect.height);
            renderer.render(scene, camera);
        }

        requestAnimationFrame(frame);
    }

    requestAnimationFrame(frame);
}
