<?php

declare(strict_types=1);

namespace Core;

use Closure;
use RuntimeException;
use Throwable;

// Moteur de templates : des fichiers PHP qui peuvent hériter d'un layout (@extends), remplir ses zones
// (@section … @endsection), les afficher (@yield) et inclure des morceaux communs (@include).
final class View
{
    private array $composers = [];
    private array $sections = [];
    private array $openSections = [];
    private ?string $layout = null;

    public function __construct(private readonly string $viewsPath, private readonly string $cachePath)
    {
    }

    // Données calculées au moment où une vue précise est affichée (ex. l'utilisateur connecté pour le layout).
    public function composer(string $view, Closure $callback): void
    {
        $this->composers[$view] = $callback;
    }

    public function render(string $view, array $data = []): string
    {
        [$sections, $layout] = [$this->sections, $this->layout];
        [$this->sections, $this->layout] = [[], null];

        try {
            $content = $this->evaluate($view, $data);

            while ($this->layout !== null) {
                $parent = $this->layout;
                $this->layout = null;
                $content = $this->evaluate($parent, $data);
            }

            return $content;
        } finally {
            [$this->sections, $this->layout] = [$sections, $layout];
        }
    }

    public function extend(string $layout): void
    {
        $this->layout = $layout;
    }

    public function startSection(string $name): void
    {
        $this->openSections[] = $name;
        ob_start();
    }

    public function stopSection(): void
    {
        $this->sections[array_pop($this->openSections)] = ob_get_clean();
    }

    public function yieldSection(string $name): string
    {
        return $this->sections[$name] ?? '';
    }

    public function include(string $view, array $data): string
    {
        return $this->evaluate($view, array_filter($data, fn (string $key) => !str_starts_with($key, '__'), ARRAY_FILTER_USE_KEY));
    }

    private function evaluate(string $view, array $data): string
    {
        if (isset($this->composers[$view])) {
            $data = ($this->composers[$view])() + $data;
        }

        $level = ob_get_level();
        ob_start();

        try {
            // Fonction statique : les variables du template ne peuvent pas écraser celles du moteur.
            (static function (string $__compiled, array $__data, View $__view): void {
                extract($__data, EXTR_SKIP);
                require $__compiled;
            })($this->compiled($view), $data, $this);
        } catch (Throwable $exception) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $exception;
        }

        return ob_get_clean();
    }

    // Les directives sont traduites en PHP une seule fois ; le résultat est gardé dans storage/tmp/views.
    private function compiled(string $view): string
    {
        $source = $this->viewsPath . '/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($source)) {
            throw new RuntimeException("Vue introuvable : {$view}");
        }

        $compiled = $this->cachePath . '/' . md5($source) . '.php';

        if (!is_file($compiled) || filemtime($compiled) < filemtime($source)) {
            if (!is_dir($this->cachePath)) {
                mkdir($this->cachePath, 0775, true);
            }

            file_put_contents($compiled, $this->compile((string) file_get_contents($source)), LOCK_EX);
        }

        return $compiled;
    }

    private function compile(string $template): string
    {
        return preg_replace_callback(
            "/@(extends|section|yield|include)\('([\w.\/-]+)'\)|@endsection\b/",
            fn (array $match) => match ($match[1] ?? '') {
                'extends' => "<?php \$__view->extend('{$match[2]}'); ?>",
                'section' => "<?php \$__view->startSection('{$match[2]}'); ?>",
                'yield' => "<?= \$__view->yieldSection('{$match[2]}') ?>",
                'include' => "<?= \$__view->include('{$match[2]}', get_defined_vars()) ?>",
                default => '<?php $__view->stopSection(); ?>',
            },
            $template
        );
    }
}
