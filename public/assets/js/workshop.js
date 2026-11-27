// Accueil immersif : une planche de chêne brute est rabotée puis assemblée en table, puis la caméra traverse
// la salle d'exposition où chaque création disponible est présentée sur son socle.
// Tout dépend de la position dans la page, mesurée en « étapes » (1 étape ≈ un écran de défilement) :
// 0 → 4 le travail du bois, 4 → 4 + n les n créations, puis la conclusion. Remonter rejoue tout à l'envers.
import * as THREE from '../vendor/three/three.module.min.js';
import { loadWood, MODELS, random, shavingGeometry, woodMaps } from './wood.js';

const section = document.querySelector('[data-workshop]');
const canvas = section?.querySelector('canvas');
const captions = [...(section?.querySelectorAll('[data-step]') ?? [])];
const showcaseCaptions = [...(section?.querySelectorAll('[data-showcase]') ?? [])];
const progressBar = section?.querySelector('[data-progress]');
const fade = section?.querySelector('[data-fade]');
const playButton = section?.querySelector('[data-play]');
const loader = section?.querySelector('[data-tour-loader]');
const loaderBar = section?.querySelector('[data-tour-loader-bar]');
const WORKSHOP_STEPS = 4;
const SCREENS_PER_STEP = 0.9;
const SECONDS_PER_STEP = 0.5;

function webglAvailable() {
    try {
        return Boolean(document.createElement('canvas').getContext('webgl2'));
    } catch {
        return false;
    }
}

if (section && (matchMedia('(prefers-reduced-motion: reduce)').matches || !webglAvailable())) {
    section.hidden = true;
} else if (section) {
    // La présentation de l'atelier passe dans la visite : ses sections classiques ne restent qu'en secours.
    const fallbacks = document.querySelectorAll('[data-tour-fallback]');
    fallbacks.forEach((element) => {
        element.hidden = true;
    });
    // Hauteur fixée tout de suite (elle dépend du nombre de créations) ; la scène se construit quand les textures sont prêtes.
    section.style.height = `${(Number(section.dataset.units) * SCREENS_PER_STEP + 1) * 100}vh`;
    // La barre avance avec les essences peintes (90 %), les derniers 10 % pendant la compilation des shaders.
    loadWood((done, total) => {
        loaderBar.style.transform = `scaleX(${(done / total) * 0.9})`;
    }).then(start, () => {
        section.hidden = true;
        fallbacks.forEach((element) => {
            element.hidden = false;
        });
    });
}

const clamp = (value, min = 0, max = 1) => Math.min(max, Math.max(min, value));
const smooth = (value) => value * value * (3 - 2 * value);
// Progression locale d'une étape : 0 avant « from », 1 après « to ».
const phase = (progress, from, to) => smooth(clamp((progress - from) / (to - from)));
const mix = (a, b, t) => a + (b - a) * t;

function box(width, height, depth, material) {
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(width, height, depth), material);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    return mesh;
}

function start() {
    const totalSteps = Number(section.dataset.units);

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.25;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color('#1a120c');
    scene.fog = new THREE.Fog('#1a120c', 7, 18);
    const camera = new THREE.PerspectiveCamera(38, 1, 0.1, 80);

    // L'atelier : parquet en noyer, mur, étagère, établi. Le sol et le mur se prolongent dans la salle d'exposition.
    const [floorMap, floorBump] = Object.values(woodMaps('noyer')).map((texture) => {
        const copy = texture.clone();
        copy.repeat.set(8, 12);
        return copy;
    });
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(90, 30), new THREE.MeshStandardMaterial({ map: floorMap, bumpMap: floorBump, bumpScale: 1.5, color: '#8c7564', roughness: 0.85 }));
    floor.rotation.x = -Math.PI / 2;
    floor.position.x = 30;
    floor.receiveShadow = true;
    scene.add(floor);

    const wall = new THREE.Mesh(new THREE.PlaneGeometry(90, 10), new THREE.MeshStandardMaterial({ color: '#4a3526', roughness: 1 }));
    wall.position.set(30, 5, -2.2);
    wall.receiveShadow = true;
    scene.add(wall);

    const benchWood = new THREE.MeshStandardMaterial({ ...woodMaps('hetre'), bumpScale: 2, color: '#9a7a5c', roughness: 0.8 });
    const bench = new THREE.Group();
    bench.add(box(3.4, 0.14, 1.1, benchWood).translateY(0.93));

    for (const [x, z] of [[-1.5, -0.4], [1.5, -0.4], [-1.5, 0.4], [1.5, 0.4]]) {
        bench.add(box(0.12, 0.86, 0.12, benchWood).translateX(x).translateY(0.43).translateZ(z));
    }

    bench.add(box(3.1, 0.06, 0.9, benchWood).translateY(0.25));
    bench.position.z = -1.1;
    scene.add(bench);

    const shelfWood = new THREE.MeshStandardMaterial({ color: '#5c4029', roughness: 0.85 });
    const shelf = box(2.6, 0.06, 0.35, shelfWood);
    shelf.position.set(-0.6, 2.3, -2.02);
    scene.add(shelf);
    const boardsRand = random(19);

    for (let index = 0; index < 7; index++) {
        const height = 0.5 + boardsRand() * 0.5;
        const board = box(0.08 + boardsRand() * 0.12, height, 0.28, new THREE.MeshStandardMaterial({ color: new THREE.Color().setHSL(0.07 + boardsRand() * 0.03, 0.5, 0.25 + boardsRand() * 0.2), roughness: 0.8 }));
        board.position.set(-1.7 + index * 0.33, 2.33 + height / 2, -2.02);
        board.rotation.z = (boardsRand() - 0.5) * 0.12;
        scene.add(board);
    }

    // La planche : brute et grisée au départ, elle s'éclaircit sous le rabot puis reçoit l'huile.
    const plankMaterial = new THREE.MeshPhysicalMaterial({ ...woodMaps('chene'), bumpScale: 3, roughness: 1, clearcoat: 0, clearcoatRoughness: 0.35 });
    const plankColorRough = new THREE.Color('#a8998a');
    const plankColorPlaned = new THREE.Color('#ffffff');
    const plankColorOiled = new THREE.Color('#e9b98a');
    const plank = box(2.4, 0.1, 0.7, plankMaterial);
    scene.add(plank);

    const legs = [-1.05, 1.05].flatMap((x) => [-0.28, 0.28].map((z) => {
        const leg = box(0.09, 0.72, 0.09, plankMaterial);
        leg.geometry.translate(0, 0.36, 0);
        leg.position.set(x, 0, 1.2 + z);
        scene.add(leg);

        return leg;
    }));

    // Le rabot : semelle en hêtre, poignée, lame d'acier.
    const plane = new THREE.Group();
    const beech = new THREE.MeshStandardMaterial({ color: '#b07a45', roughness: 0.6 });
    plane.add(box(0.42, 0.1, 0.13, beech).translateY(0.05));
    plane.add(box(0.08, 0.14, 0.05, beech).translateX(0.12).translateY(0.17));
    plane.add(box(0.05, 0.12, 0.1, new THREE.MeshStandardMaterial({ color: '#9aa1a8', metalness: 0.9, roughness: 0.3 })).translateX(-0.02).translateY(0.13).rotateZ(-0.6));
    scene.add(plane);

    // Copeaux : chacun a sa forme (enroulement, largeur, longueur) et une teinte du chêne fraîchement raboté,
    // et suit une trajectoire fixe selon le scroll.
    const shavingMaterials = ['#ecc896', '#e2b47a', '#d9a56a', '#f2d7ad'].map((color) => new THREE.MeshStandardMaterial({ color, roughness: 0.65, side: THREE.DoubleSide }));
    const shavingsRand = random(99);
    const shavings = Array.from({ length: 110 }, () => {
        const mesh = new THREE.Mesh(shavingGeometry(shavingsRand), shavingMaterials[Math.floor(shavingsRand() * shavingMaterials.length)]);
        mesh.scale.setScalar(0.8 + shavingsRand() * 0.9);
        mesh.castShadow = true;
        scene.add(mesh);

        return {
            mesh,
            spawn: 0.12 + shavingsRand() * 0.26,
            pass: shavingsRand(),
            land: new THREE.Vector3((shavingsRand() - 0.5) * 3, 0, -1.1 + (shavingsRand() - 0.5) * 0.9),
            onFloor: shavingsRand() < 0.35,
            spin: new THREE.Vector3(shavingsRand() * 9, shavingsRand() * 9, shavingsRand() * 9),
            lift: 0.25 + shavingsRand() * 0.35,
        };
    });

    // Salle d'exposition : un socle en hêtre par création, à droite de l'atelier, modèle recadré à une taille commune.
    const plinthWood = new THREE.MeshStandardMaterial({ ...woodMaps('frene'), bumpScale: 1, roughness: 0.7 });
    const bounds = new THREE.Box3();
    const size = new THREE.Vector3();
    const center = new THREE.Vector3();
    const exhibits = showcaseCaptions.map((caption, index) => {
        const position = new THREE.Vector3(6 + index * 3.4, 0, 0.4);
        const plinth = box(1.3, 0.4, 1.3, plinthWood);
        plinth.position.set(position.x, 0.2, position.z);
        scene.add(plinth);

        const turntable = new THREE.Group();
        turntable.position.set(position.x, 0.4, position.z);
        scene.add(turntable);

        if (MODELS[caption.dataset.showcase]) {
            const model = MODELS[caption.dataset.showcase](Number(caption.dataset.seed) || index + 1);
            bounds.setFromObject(model);
            bounds.getSize(size);
            bounds.getCenter(center);
            const scale = 1.25 / Math.max(size.x, size.y, size.z);
            model.scale.setScalar(scale);
            model.position.set(-center.x * scale, -bounds.min.y * scale, -center.z * scale);
            turntable.add(model);
            turntable.userData.height = size.y * scale;
        }

        return { position, turntable, height: turntable.userData.height ?? 1 };
    });

    // Poussière qui flotte dans le faisceau de la lampe.
    const dustRand = random(5);
    const dustPositions = new Float32Array(400 * 3).map((_, index) => {
        const axis = index % 3;
        return axis === 1 ? dustRand() * 3.2 : (dustRand() - 0.5) * (axis === 0 ? 4 : 3);
    });
    const dustGeometry = new THREE.BufferGeometry();
    dustGeometry.setAttribute('position', new THREE.BufferAttribute(dustPositions, 3));
    const dust = new THREE.Points(dustGeometry, new THREE.PointsMaterial({ color: '#ffd9a8', size: 0.012, transparent: true, opacity: 0.55, depthWrite: false }));
    dust.position.z = -0.6;
    scene.add(dust);

    // Lumières : lampe d'atelier au-dessus de l'établi, fenêtre froide, projecteur de la table, projecteur de l'exposition.
    scene.add(new THREE.HemisphereLight('#ffe2bf', '#2a1a10', 0.6));
    const lamp = new THREE.SpotLight('#ffd29a', 110, 12, 0.6, 0.55, 2);
    lamp.position.set(0.2, 4.2, 0.4);
    lamp.target.position.set(0, 0.9, -0.6);
    lamp.castShadow = true;
    lamp.shadow.mapSize.set(2048, 2048);
    lamp.shadow.bias = -0.0004;
    scene.add(lamp, lamp.target);
    const windowLight = new THREE.DirectionalLight('#bcd4ff', 0.6);
    windowLight.position.set(-5, 4, 3);
    scene.add(windowLight);
    const tableLight = new THREE.SpotLight('#ffcf94', 0, 10, 0.6, 0.7, 2);
    tableLight.position.set(1.8, 3.6, 3.2);
    tableLight.target.position.set(0, 0.7, 1.2);
    tableLight.castShadow = true;
    scene.add(tableLight, tableLight.target);
    const showLight = new THREE.SpotLight('#ffd7a3', 0, 9, 0.5, 0.6, 2);
    showLight.castShadow = true;
    showLight.shadow.mapSize.set(1024, 1024);
    scene.add(showLight, showLight.target);

    // Trajet de la caméra dans l'atelier : vue d'ensemble, gros plan sur le rabot, recul vers la table, tour de la table finie.
    const shots = [
        { at: 0, position: [3.6, 2.6, 4.6], target: [0, 1, -0.9] },
        { at: 0.12, position: [1.6, 1.9, 1.4], target: [0, 1, -1.1] },
        { at: 0.38, position: [-1.4, 1.7, 1.3], target: [0.2, 0.95, -1.1] },
        { at: 0.68, position: [2.6, 1.8, 4.4], target: [0, 0.6, 0.8] },
        { at: 1, position: [-2.6, 1.5, 4.0], target: [0, 0.6, 1.2] },
    ];

    function workshopShot(work, position, target) {
        const next = shots.findIndex((shot) => shot.at >= work);
        const to = shots[Math.max(1, next)];
        const from = shots[Math.max(0, Math.max(1, next) - 1)];
        const t = smooth(clamp((work - from.at) / (to.at - from.at)));
        position.set(...from.position).lerp(new THREE.Vector3(...to.position), t);
        target.set(...from.target).lerp(new THREE.Vector3(...to.target), t);
    }

    // Devant une création : la caméra tourne doucement autour de son socle pendant toute l'étape.
    function exhibitShot(index, t, position, target) {
        const exhibit = exhibits[index];
        const angle = mix(-0.5, 0.5, t);
        target.set(exhibit.position.x, 0.4 + exhibit.height * 0.5, exhibit.position.z);
        position.set(target.x + Math.sin(angle) * 3.3, target.y + 0.9, target.z + Math.cos(angle) * 3.3);
    }

    // Plan final : recul en hauteur, toute la salle d'exposition dans le champ.
    function outroShot(position, target) {
        const middle = exhibits.length > 0 ? (exhibits[0].position.x + exhibits[exhibits.length - 1].position.x) / 2 : 0;
        target.set(middle, 0.6, 0);
        position.set(middle - 2, 4.5, 4 + exhibits.length * 1.3);
    }

    const position = new THREE.Vector3();
    const target = new THREE.Vector3();
    const nextPosition = new THREE.Vector3();
    const nextTarget = new THREE.Vector3();

    function placeCamera(steps, time) {
        const showcase = steps - WORKSHOP_STEPS;

        if (showcase <= 0 || exhibits.length === 0) {
            workshopShot(clamp(steps / WORKSHOP_STEPS), position, target);
        } else {
            const index = Math.min(Math.floor(showcase), exhibits.length);
            const t = showcase - index;

            if (index >= exhibits.length) {
                outroShot(position, target);
            } else {
                exhibitShot(index, t, position, target);
            }

            // Entrée dans la salle depuis la table, puis passage d'un socle au suivant, et enfin le plan final.
            if (index === 0 && t < 0.3) {
                workshopShot(1, nextPosition, nextTarget);
                position.lerp(nextPosition, 1 - phase(t, 0, 0.3));
                target.lerp(nextTarget, 1 - phase(t, 0, 0.3));
            }

            if (index < exhibits.length && t > 0.7) {
                if (index + 1 < exhibits.length) {
                    exhibitShot(index + 1, 0, nextPosition, nextTarget);
                } else {
                    outroShot(nextPosition, nextTarget);
                }

                position.lerp(nextPosition, phase(t, 0.7, 1));
                target.lerp(nextTarget, phase(t, 0.7, 1));
            }
        }

        // Léger mouvement de respiration, pour que la scène vive même à l'arrêt.
        position.y += Math.sin(time * 0.6) * 0.02;
        camera.position.copy(position);
        camera.lookAt(target);
    }

    const benchTop = 0.93 + 0.07;
    const shavingPoint = new THREE.Vector3();

    function update(steps, time) {
        const work = clamp(steps / WORKSHOP_STEPS);
        const planing = phase(work, 0.1, 0.4);
        const assembly = phase(work, 0.42, 0.7);
        const finishing = phase(work, 0.72, 0.95);

        // Rabotage : trois passes d'un bout à l'autre de la planche.
        const pass = planing * 3;
        const stroke = pass % 1;
        const direction = Math.floor(pass) % 2 === 0 ? 1 : -1;
        const planeX = planing >= 1 ? 1.4 : direction * mix(-1.05, 1.05, stroke);
        plane.position.set(planeX, benchTop + 0.05 + mix(0.6, 0, phase(work, 0.05, 0.12)), -1.1);
        plane.position.y += assembly * 0.5;
        plane.position.x += assembly * 0.6;
        plane.visible = assembly < 0.98;

        plankMaterial.color.copy(plankColorRough).lerp(plankColorPlaned, planing).lerp(plankColorOiled, finishing);
        plankMaterial.roughness = mix(mix(1, 0.6, planing), 0.28, finishing);
        plankMaterial.clearcoat = finishing * 0.8;
        // Le relief des fibres arrachées s'efface sous le rabot.
        plankMaterial.bumpScale = mix(3, 0.4, planing);

        // Assemblage : la planche quitte l'établi pour devenir le plateau, les pieds sortent du sol.
        plank.position.set(0, mix(benchTop + 0.05, 0.77, assembly) + Math.sin(assembly * Math.PI) * 0.45, mix(-1.1, 1.2, assembly));
        plank.rotation.y = Math.sin(assembly * Math.PI) * 0.5;
        plank.scale.set(mix(1, 1.05, assembly), mix(1, 0.9, assembly), mix(1, 1.15, assembly));

        legs.forEach((leg, index) => {
            const grow = phase(work, 0.5 + index * 0.04, 0.68 + index * 0.01);
            leg.scale.set(1, Math.max(grow, 0.001), 1);
            leg.visible = grow > 0.001;
        });

        for (const shaving of shavings) {
            const flight = clamp((work - shaving.spawn) / 0.05);
            shaving.mesh.visible = flight > 0;

            if (!shaving.mesh.visible) {
                continue;
            }

            // Le copeau part de la lame du rabot, décrit une petite parabole, puis se pose sur l'établi ou au sol.
            const startX = mix(-1.05, 1.05, shaving.pass);
            const landY = shaving.onFloor ? 0.02 : benchTop + 0.01;
            shavingPoint.set(
                mix(startX, shaving.land.x, flight),
                mix(benchTop + 0.12, landY, flight) + Math.sin(flight * Math.PI) * shaving.lift,
                mix(-1.1, shaving.onFloor ? shaving.land.z + 1.1 : shaving.land.z, flight),
            );
            shaving.mesh.position.copy(shavingPoint);
            shaving.mesh.rotation.set(shaving.spin.x * flight, shaving.spin.y * flight, shaving.spin.z * flight);
        }

        lamp.intensity = mix(110, 60, finishing);
        tableLight.intensity = assembly * 80 + finishing * 50;
        dust.rotation.y = time * 0.02;
        dust.position.y = Math.sin(time * 0.3) * 0.05;

        // Le projecteur de l'exposition suit la création présentée ; chaque pièce tourne lentement sur son socle.
        const showcase = steps - WORKSHOP_STEPS;
        const current = exhibits[clamp(Math.round(showcase - 0.5), 0, exhibits.length - 1)];

        if (current) {
            showLight.position.set(current.position.x + 1, 4.2, current.position.z + 1.6);
            showLight.target.position.copy(current.position);
            showLight.intensity = phase(showcase, -0.4, 0.2) * 90;
        }

        exhibits.forEach((exhibit, index) => {
            exhibit.turntable.rotation.y = time * 0.25 + index;
        });

        placeCamera(steps, time);
    }

    function resize() {
        const { clientWidth, clientHeight } = canvas;
        renderer.setSize(clientWidth, clientHeight, false);
        camera.aspect = clientWidth / clientHeight;
        // Sur mobile, on recule un peu pour garder la planche entière dans le cadre.
        camera.fov = clientWidth < clientHeight ? 55 : 38;
        camera.updateProjectionMatrix();
    }

    function scrollSteps() {
        const rect = section.getBoundingClientRect();
        return clamp(-rect.top / (rect.height - innerHeight)) * totalSteps;
    }

    let visible = false;
    let steps = 0;

    function frame(now) {
        if (!visible) {
            return;
        }

        // La scène rattrape doucement le scroll : pas d'à-coups avec une molette crantée.
        steps += (scrollSteps() - steps) * 0.2;
        update(steps, now / 1000);
        renderer.render(scene, camera);

        captions.forEach((caption) => {
            const [from, to] = caption.dataset.step.split(':').map(Number);
            const opacity = Math.min(phase(steps, from, from + 0.15), 1 - phase(steps, to - 0.15, to));
            caption.style.opacity = String(opacity);
            // Une légende transparente ne doit pas intercepter les clics destinés à celle qui est affichée.
            caption.style.visibility = opacity > 0.01 ? 'visible' : 'hidden';
            caption.style.transform = `translateY(${(1 - opacity) * 24}px)`;
        });
        progressBar.style.transform = `scaleX(${steps / totalSteps})`;
        // Fin de la visite : la scène se fond dans le fond de page, la suite de l'accueil prend le relais.
        fade.style.opacity = String(phase(steps, totalSteps - 0.35, totalSteps));

        requestAnimationFrame(frame);
    }

    // « Faites défiler » : la page descend toute seule jusqu'à la fin de la visite. Molette, toucher ou clavier reprennent la main.
    playButton.addEventListener('click', () => {
        const from = scrollY;
        const to = section.getBoundingClientRect().top + scrollY + section.offsetHeight - innerHeight;
        const duration = totalSteps * SECONDS_PER_STEP * 1000;
        const startedAt = performance.now();
        const stop = new AbortController();

        for (const type of ['wheel', 'touchstart', 'keydown', 'pointerdown']) {
            addEventListener(type, () => stop.abort(), { passive: true, signal: stop.signal });
        }

        function step(now) {
            const t = clamp((now - startedAt) / duration);

            if (stop.signal.aborted) {
                return;
            }

            // Départ et arrivée en douceur, vitesse constante entre les deux.
            scrollTo(0, mix(from, to, t < 0.05 ? smooth(t / 0.05) * 0.05 : t));

            if (t < 1) {
                requestAnimationFrame(step);
            } else {
                stop.abort();
            }
        }

        requestAnimationFrame(step);
    });

    resize();
    update(0, 0);

    // Tous les shaders sont compilés avant la première image : pas d'à-coup au premier défilement.
    renderer.compileAsync(scene, camera).then(() => {
        canvas.classList.add('opacity-100');
        loaderBar.style.transform = 'scaleX(1)';
        loader.classList.add('opacity-0', 'pointer-events-none');
        loader.addEventListener('transitionend', () => loader.remove(), { once: true });
        new ResizeObserver(resize).observe(canvas);
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;

            if (visible) {
                frame(performance.now());
            }
        }).observe(section);
    });
}
