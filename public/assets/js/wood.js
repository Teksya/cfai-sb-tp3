// Bois procédural partagé par la scène de l'atelier et les modèles 3D des articles :
// textures d'essences, matériaux, modèles de meubles et copeaux. Aucune image à télécharger.
import * as THREE from '../vendor/three/three.module.min.js';
import { random, SPECIES, TEXTURE_HEIGHT, TEXTURE_WIDTH } from './wood-texture.js';

export { random };

const textureCache = new Map();
let loading = null;
const progressListeners = new Set();

function dataTexture(pixels, isColor) {
    const texture = new THREE.DataTexture(pixels, TEXTURE_WIDTH, TEXTURE_HEIGHT);
    texture.colorSpace = isColor ? THREE.SRGBColorSpace : THREE.NoColorSpace;
    texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
    texture.magFilter = THREE.LinearFilter;
    texture.minFilter = THREE.LinearMipmapLinearFilter;
    texture.generateMipmaps = true;
    texture.anisotropy = 8;
    texture.needsUpdate = true;

    return texture;
}

// Fait peindre toutes les essences par le Web Worker ; à attendre avant de créer un modèle ou une scène.
// onProgress(fait, total) est appelé à chaque essence terminée (barre de chargement).
export function loadWood(onProgress = null) {
    if (onProgress) {
        progressListeners.add(onProgress);
    }

    loading ??= new Promise((resolve, reject) => {
        const worker = new Worker(new URL('./wood-worker.js', import.meta.url), { type: 'module' });
        let remaining = Object.keys(SPECIES).length;

        worker.addEventListener('message', ({ data }) => {
            textureCache.set(data.name, { map: dataTexture(data.color, true), bumpMap: dataTexture(data.bump, false) });
            remaining--;
            progressListeners.forEach((listener) => listener(Object.keys(SPECIES).length - remaining, Object.keys(SPECIES).length));

            if (remaining === 0) {
                worker.terminate();
                resolve();
            }
        });
        worker.addEventListener('error', reject);
        worker.postMessage(Object.keys(SPECIES));
    });

    return loading;
}

// Textures d'une essence (couleur et relief), peintes une seule fois puis simplement décalées d'une pièce à l'autre.
export function woodMaps(speciesName) {
    if (!textureCache.has(speciesName)) {
        throw new Error(`Texture « ${speciesName} » pas encore peinte : attendre loadWood().`);
    }

    return textureCache.get(speciesName);
}

// Bois fini : huilé, légèrement satiné. La graine décale la texture : deux pièces de même essence n'ont pas les mêmes veines.
export function woodMaterial(speciesName, seed = 1, { roughness = 0.45, clearcoat = 0.35 } = {}) {
    const rand = random(seed);
    const offset = [rand(), rand()];
    const [map, bumpMap] = Object.values(woodMaps(speciesName)).map((texture) => {
        const copy = texture.clone();
        copy.offset.set(...offset);
        return copy;
    });

    return new THREE.MeshPhysicalMaterial({ map, bumpMap, bumpScale: 1.2, roughness, clearcoat, clearcoatRoughness: 0.4 });
}

function part(geometry, material, x = 0, y = 0, z = 0) {
    const mesh = new THREE.Mesh(geometry, material);
    mesh.position.set(x, y, z);
    mesh.castShadow = true;
    mesh.receiveShadow = true;

    return mesh;
}

// Pied fuselé : plus fin en bas qu'en haut, comme un pied raboté à la main.
function taperedLeg(height, top, bottom, material) {
    const geometry = new THREE.CylinderGeometry(top, bottom, height, 4, 1);
    geometry.rotateY(Math.PI / 4);
    geometry.translate(0, height / 2, 0);

    return new THREE.Mesh(geometry, material);
}

// Pièce tournée (pied de lampe, coupe) : profil [rayon, hauteur] tourné autour de l'axe vertical.
function turned(profile, material, segments = 48) {
    return part(new THREE.LatheGeometry(profile.map(([r, y]) => new THREE.Vector2(r, y)), segments), material);
}

const linen = () => new THREE.MeshStandardMaterial({ color: '#efe3cf', roughness: 0.95, side: THREE.DoubleSide, emissive: '#ffcf8a', emissiveIntensity: 0.18 });
const brass = () => new THREE.MeshStandardMaterial({ color: '#c8a25a', metalness: 0.9, roughness: 0.3 });

// Modèles des articles. Les dimensions sont en mètres ; le rendu les recadre de toute façon.
export const MODELS = {
    // Table basse en noyer : plateau épais à 45 cm du sol, pieds fuselés légèrement écartés.
    table(seed) {
        const wood = woodMaterial('noyer', seed);
        const group = new THREE.Group();
        group.add(part(new THREE.BoxGeometry(1.1, 0.04, 0.6), wood, 0, 0.43, 0));

        for (const [x, z] of [[-0.47, -0.23], [0.47, -0.23], [-0.47, 0.23], [0.47, 0.23]]) {
            const leg = taperedLeg(0.41, 0.03, 0.018, wood);
            leg.position.set(x, 0, z);
            leg.rotation.z = Math.sign(x) * -0.08;
            leg.castShadow = true;
            group.add(leg);
        }

        group.add(part(new THREE.BoxGeometry(0.9, 0.06, 0.02), wood, 0, 0.38, -0.22), part(new THREE.BoxGeometry(0.9, 0.06, 0.02), wood, 0, 0.38, 0.22));

        return group;
    },

    chaise(seed) {
        const wood = woodMaterial('hetre', seed);
        const group = new THREE.Group();
        group.add(part(new THREE.BoxGeometry(0.46, 0.04, 0.44), wood, 0, 0.46, 0));

        for (const [x, z, height] of [[-0.2, 0.19, 0.46], [0.2, 0.19, 0.46], [-0.2, -0.19, 0.98], [0.2, -0.19, 0.98]]) {
            const leg = part(new THREE.CylinderGeometry(0.018, 0.016, height, 12), wood, x, height / 2, z);
            group.add(leg);
        }

        for (let index = 0; index < 4; index++) {
            group.add(part(new THREE.CylinderGeometry(0.008, 0.008, 0.38, 8), wood, -0.12 + index * 0.08, 0.68, -0.19));
        }

        group.add(part(new THREE.BoxGeometry(0.44, 0.07, 0.03), wood, 0, 0.92, -0.19));
        group.add(part(new THREE.BoxGeometry(0.4, 0.02, 0.02), wood, 0, 0.16, 0.19), part(new THREE.BoxGeometry(0.4, 0.02, 0.02), wood, 0, 0.16, -0.19));

        return group;
    },

    buffet(seed) {
        const walnut = woodMaterial('noyer', seed);
        const ash = woodMaterial('frene', seed + 1);
        const group = new THREE.Group();
        group.add(part(new THREE.BoxGeometry(1.6, 0.7, 0.45), walnut, 0, 0.5, 0));
        group.add(part(new THREE.BoxGeometry(1.66, 0.035, 0.5), walnut, 0, 0.87, 0));

        for (const x of [-0.4, 0.4]) {
            group.add(part(new THREE.BoxGeometry(0.76, 0.46, 0.02), ash, x, 0.41, 0.232));
            group.add(part(new THREE.SphereGeometry(0.018, 16, 12), walnut, x + (x < 0 ? 0.32 : -0.32), 0.45, 0.25));
        }

        for (const x of [-0.53, 0, 0.53]) {
            group.add(part(new THREE.BoxGeometry(0.5, 0.14, 0.02), ash, x, 0.74, 0.232));
            group.add(part(new THREE.BoxGeometry(0.08, 0.018, 0.02), walnut, x, 0.74, 0.25));
        }

        for (const [x, z] of [[-0.74, -0.18], [0.74, -0.18], [-0.74, 0.18], [0.74, 0.18]]) {
            const leg = taperedLeg(0.15, 0.025, 0.018, walnut);
            leg.position.set(x, 0, z);
            group.add(leg);
        }

        return group;
    },

    lampe(seed) {
        const cherry = woodMaterial('chene', seed);
        const group = new THREE.Group();
        group.add(turned([[0, 0], [0.13, 0], [0.13, 0.025], [0.09, 0.045], [0.03, 0.06], [0.026, 0.2], [0.045, 0.28], [0.026, 0.34], [0.022, 0.5], [0, 0.5]], cherry));
        group.add(part(new THREE.CylinderGeometry(0.11, 0.18, 0.2, 48, 1, true), linen(), 0, 0.56, 0));
        group.add(part(new THREE.SphereGeometry(0.035, 16, 12), new THREE.MeshBasicMaterial({ color: '#ffe2a8' }), 0, 0.53, 0));

        return group;
    },

    suspension(seed) {
        const chestnut = woodMaterial('chataignier', seed, { roughness: 0.6, clearcoat: 0.1 });
        const group = new THREE.Group();

        // Lamelles cintrées à la vapeur, disposées en lanterne autour de l'ampoule.
        for (let index = 0; index < 14; index++) {
            const strip = part(new THREE.TorusGeometry(0.22, 0.004, 3, 48, Math.PI), chestnut, 0, 0.5, 0);
            strip.scale.set(1, 1.15, 6);
            strip.rotation.set(0, (index / 14) * Math.PI, Math.PI / 2);
            group.add(strip);
        }

        group.add(part(new THREE.CylinderGeometry(0.004, 0.004, 0.5, 6), new THREE.MeshStandardMaterial({ color: '#2b2118' }), 0, 0.97, 0));
        group.add(part(new THREE.SphereGeometry(0.05, 16, 12), new THREE.MeshBasicMaterial({ color: '#ffe2a8' }), 0, 0.5, 0));

        return group;
    },

    coupe(seed) {
        const olive = woodMaterial('olivier', seed, { roughness: 0.35, clearcoat: 0.5 });
        const group = new THREE.Group();
        group.add(turned([[0, 0], [0.06, 0], [0.065, 0.008], [0.1, 0.03], [0.14, 0.07], [0.155, 0.105], [0.148, 0.108], [0.132, 0.075], [0.09, 0.04], [0.04, 0.022], [0, 0.02]], olive, 64));

        return group;
    },

    planche(seed) {
        const beech = woodMaterial('hetre', seed);
        const beechEnd = woodMaterial('hetre', seed + 3, { roughness: 0.6, clearcoat: 0.1 });
        const group = new THREE.Group();

        // Bois de bout : bandes de hêtre collées côte à côte, une sur deux tournée pour croiser le fil.
        for (let index = 0; index < 8; index++) {
            group.add(part(new THREE.BoxGeometry(0.05, 0.035, 0.28), index % 2 === 0 ? beech : beechEnd, -0.175 + index * 0.05, 0.03, 0));
        }

        for (const [x, z] of [[-0.17, -0.11], [0.17, -0.11], [-0.17, 0.11], [0.17, 0.11]]) {
            group.add(part(new THREE.CylinderGeometry(0.012, 0.012, 0.012, 16), new THREE.MeshStandardMaterial({ color: '#2b2118', roughness: 0.9 }), x, 0.006, z));
        }

        return group;
    },

    // Étagère murale en châtaignier : trois tablettes sur deux montants, fixées à un dosseret.
    etagere(seed) {
        const chestnut = woodMaterial('chataignier', seed);
        const group = new THREE.Group();
        group.add(part(new THREE.BoxGeometry(0.9, 0.7, 0.015), chestnut, 0, 0.35, -0.1));

        for (const y of [0.04, 0.34, 0.64]) {
            group.add(part(new THREE.BoxGeometry(0.9, 0.025, 0.2), chestnut, 0, y, 0));
        }

        for (const x of [-0.4, 0.4]) {
            group.add(part(new THREE.BoxGeometry(0.025, 0.7, 0.2), chestnut, x, 0.35, 0));
        }

        return group;
    },

    // Tabouret en chêne massif : plateau rond, quatre pieds écartés reliés par des barreaux.
    tabouret(seed) {
        const oak = woodMaterial('chene', seed);
        const group = new THREE.Group();
        group.add(part(new THREE.CylinderGeometry(0.17, 0.165, 0.035, 48), oak, 0, 0.45, 0));

        for (let index = 0; index < 4; index++) {
            const angle = (index / 4) * Math.PI * 2 + Math.PI / 4;
            const leg = part(new THREE.CylinderGeometry(0.016, 0.013, 0.46, 12), oak, Math.cos(angle) * 0.13, 0.22, Math.sin(angle) * 0.13);
            leg.rotation.set(Math.sin(angle) * 0.12, 0, -Math.cos(angle) * 0.12);
            group.add(leg);

            const rung = part(new THREE.CylinderGeometry(0.008, 0.008, 0.19, 8), oak, Math.cos(angle + Math.PI / 4) * 0.097, 0.16, Math.sin(angle + Math.PI / 4) * 0.097);
            // Barreau couché puis tourné le long du bord, entre deux pieds voisins.
            rung.rotation.set(0, -(angle + Math.PI / 4) - Math.PI / 2, Math.PI / 2);
            group.add(rung);
        }

        return group;
    },
};

// Copeau de rabot : ruban qui s'enroule en spirale de plus en plus serrée. Chaque appel donne une forme différente.
export function shavingGeometry(rand) {
    const turns = 0.7 + rand() * 1.8;
    const radius = 0.025 + rand() * 0.035;
    const width = 0.012 + rand() * 0.03;
    const pitch = (rand() - 0.5) * 0.04;
    const steps = 40;
    const positions = [];
    const indices = [];

    for (let step = 0; step <= steps; step++) {
        const t = step / steps;
        const angle = t * turns * Math.PI * 2;
        const r = radius * (1 - t * 0.55);
        const twist = Math.sin(t * Math.PI) * 0.4;
        const x = Math.cos(angle) * r;
        const y = Math.sin(angle) * r;
        const z = t * pitch;
        positions.push(x, y, z - width / 2 + twist * width * 0.2, x, y, z + width / 2 + twist * width * 0.2);

        if (step < steps) {
            const a = step * 2;
            indices.push(a, a + 1, a + 2, a + 1, a + 3, a + 2);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();

    return geometry;
}
