<?php
declare(strict_types=1);
namespace App\Services;

use App\Exceptions\ValidationException;
use App\Repositories\Implementations\PdoImageRepository;

/** Secure image uploads: size limit, MIME sniffing (finfo), real-image check, extension allow-list. Stored as BLOBs. */
final class ImageService
{
    public function __construct(private PdoImageRepository $images, private array $allowedMimes, private int $maxBytes) {}

    public function storeUpload(?array $file, string $field = 'image'): int
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException([$field => 'Please choose an image to upload.']);
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > $this->maxBytes) {
            throw new ValidationException([$field => 'The image is too large (max ' . round($this->maxBytes / 1048576) . ' MB).']);
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new ValidationException([$field => 'The upload failed. Please try again.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        if (!isset($this->allowedMimes[$mime]) || !in_array($ext, [$this->allowedMimes[$mime], 'jpeg'], true) || @getimagesize($file['tmp_name']) === false) {
            throw new ValidationException([$field => 'Only JPG, PNG or WebP images are allowed.']);
        }
        return $this->store($mime, (string)file_get_contents($file['tmp_name']));
    }

    public function store(string $mime, string $binary): int
    {
        return $this->images->store($mime, $binary);
    }

    public function remove(int $imageId): void
    {
        $this->images->deleteIfOrphan($imageId);
    }

    public function find(int $id): ?array
    {
        return $this->images->find($id);
    }
}
