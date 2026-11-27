<?php

declare(strict_types=1);

namespace App\Services;

use finfo;
use InvalidArgumentException;

// Images des articles envoyées depuis le panel, rangées dans public/assets/img/articles (servies par le site).
final class ImageStore
{
    // Préfixe des fichiers envoyés : seuls eux peuvent être supprimés, jamais les images livrées avec le site.
    private const PREFIX = 'upload-';

    // Vérifie le fichier envoyé (type réel, taille, image lisible) et le range sous un nom aléatoire ; renvoie ce nom.
    public function store(array $file): string
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
                ? "L'image est trop lourde."
                : "L'envoi de l'image a échoué, réessayez.");
        }

        if ($file['size'] > config('admin.upload_max_bytes')) {
            throw new InvalidArgumentException('L\'image dépasse ' . humanSize(config('admin.upload_max_bytes')) . '.');
        }

        // Le type est lu dans le contenu du fichier, pas dans son nom : un .php renommé en .jpg est refusé.
        $extension = config('admin.upload_types')[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])] ?? null;

        if ($extension === null || getimagesize($file['tmp_name']) === false) {
            throw new InvalidArgumentException('Format d\'image refusé : JPEG, PNG ou WebP uniquement.');
        }

        $name = self::PREFIX . bin2hex(random_bytes(8)) . ".{$extension}";

        if (!move_uploaded_file($file['tmp_name'], $this->folder() . "/{$name}")) {
            throw new InvalidArgumentException("L'image n'a pas pu être enregistrée.");
        }

        return $name;
    }

    public function delete(?string $name): void
    {
        $path = $this->folder() . '/' . basename((string) $name);

        if ($name !== null && str_starts_with($name, self::PREFIX) && is_file($path)) {
            unlink($path);
        }
    }

    private function folder(): string
    {
        return app()->basePath('public/assets/img/articles');
    }
}
