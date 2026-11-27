// Web Worker : peint les textures de bois en arrière-plan et renvoie les pixels sans copie (transfert de mémoire).
import { paintWood } from './wood-texture.js';

self.addEventListener('message', ({ data: speciesNames }) => {
    for (const name of speciesNames) {
        const { color, bump } = paintWood(name);
        self.postMessage({ name, color, bump }, [color.buffer, bump.buffer]);
    }
});
