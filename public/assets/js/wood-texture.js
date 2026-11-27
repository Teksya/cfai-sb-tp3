// Peinture des textures de bois, sans Three.js ni DOM : ce module tourne dans un Web Worker (wood-worker.js)
// pour que le calcul (plusieurs millions de pixels) ne fige jamais la page.

// Teintes claires (bois de printemps) et sombres (bois d'été) de chaque essence, densité des cernes, nœuds.
export const SPECIES = {
    chene: { light: [205, 160, 108], dark: [128, 84, 46], rings: 0.05, knots: 2 },
    noyer: { light: [132, 88, 56], dark: [62, 36, 20], rings: 0.04, knots: 1 },
    hetre: { light: [222, 182, 138], dark: [176, 128, 86], rings: 0.09, knots: 0 },
    merisier: { light: [190, 112, 70], dark: [118, 56, 30], rings: 0.06, knots: 1 },
    chataignier: { light: [196, 148, 92], dark: [112, 76, 38], rings: 0.045, knots: 1 },
    olivier: { light: [214, 184, 128], dark: [104, 80, 44], rings: 0.11, knots: 3 },
    frene: { light: [226, 204, 160], dark: [150, 120, 80], rings: 0.06, knots: 0 },
};

export const TEXTURE_WIDTH = 1024;
export const TEXTURE_HEIGHT = 512;

// Générateur pseudo-aléatoire à graine fixe : une même essence et un même article gardent toujours les mêmes veines.
export function random(seed) {
    let state = Math.max(1, Math.floor(seed * 2654435761) % 2147483647);

    return () => {
        state = (state * 16807) % 2147483647;
        return (state - 1) / 2147483646;
    };
}

// Cernes déformés par le fil, nœuds, fibres, pores et veines plus sombres, pixel par pixel.
// Renvoie la couleur (RGBA) et une carte de relief (les zones sombres sont légèrement creusées, comme le bois brossé).
export function paintWood(speciesName) {
    const species = SPECIES[speciesName];
    const rand = random(Object.keys(SPECIES).indexOf(speciesName) + 17);
    const width = TEXTURE_WIDTH;
    const height = TEXTURE_HEIGHT;
    const color = new Uint8ClampedArray(width * height * 4);
    const bump = new Uint8ClampedArray(width * height * 4);

    const knots = Array.from({ length: species.knots }, () => ({ x: rand() * width, y: rand() * height, r: 14 + rand() * 22 }));
    const waves = Array.from({ length: 3 }, (_, index) => ({ frequency: (0.002 + rand() * 0.004) * (index + 1), amplitude: (26 - index * 8) * rand(), offset: rand() * 6.3 }));
    // Veines sombres irrégulières : une intensité par ligne, lissée.
    const streaks = new Float32Array(height);
    let streak = 0;

    for (let y = 0; y < height; y++) {
        streak = streak * 0.92 + (rand() - 0.5) * 0.5;
        streaks[y] = streak;
    }

    // Les ondulations du fil ne dépendent que de x : calculées une fois par colonne.
    const columnWarp = new Float32Array(width);

    for (let x = 0; x < width; x++) {
        for (const wave of waves) {
            columnWarp[x] += Math.sin(x * wave.frequency + wave.offset) * wave.amplitude;
        }
    }

    for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
            let warp = columnWarp[x];
            let ringBoost = 0;

            for (const knot of knots) {
                const dx = (x - knot.x) / 2.2;
                const dy = y - knot.y;
                const distance = Math.hypot(dx, dy);
                // Autour d'un nœud, les cernes se resserrent et s'enroulent.
                warp += (dy / (distance + 1)) * Math.max(0, knot.r * 3 - distance) * 0.6;
                ringBoost += Math.max(0, 1 - distance / knot.r);
            }

            const ring = ((y + warp) * species.rings) % 1;
            // Bois d'été sombre et étroit, bois de printemps clair et large.
            const late = Math.pow(Math.max(0, Math.sin(ring * Math.PI * 2) * 0.5 + 0.5), 6);
            const fiber = (rand() - 0.5) * 0.06 + Math.sin(x * 0.12 + y * 0.03) * 0.012;
            const pore = rand() < 0.004 ? 0.35 : 0;
            const darkness = Math.min(1, late * 0.85 + ringBoost * 0.9 + Math.max(0, streaks[(y + Math.round(warp * 0.3) + height) % height]) * 0.25 + pore);
            const index = (y * width + x) * 4;

            for (let channel = 0; channel < 3; channel++) {
                color[index + channel] = (species.light[channel] + (species.dark[channel] - species.light[channel]) * darkness) * (1 + fiber);
            }

            bump[index] = bump[index + 1] = bump[index + 2] = (1 - darkness * 0.7 + fiber) * 255;
            color[index + 3] = bump[index + 3] = 255;
        }
    }

    return { color, bump };
}
