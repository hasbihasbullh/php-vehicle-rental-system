<?php

require_once __DIR__ . '/VehicleFactory.php';

class VehicleManager
{
    public const MAX_IMAGES_PER_VEHICLE = 6;
    public const MAX_IMAGE_SIZE = 2097152; // 2 MB

    private const UPLOAD_REL_DIR = 'public/uploads/vehicles/';
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private PDO $db;
    private string $projectRoot;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->projectRoot = dirname(__DIR__);
    }

    /**
     * @return Vehicle[]
     */
    public function getAll(string $type = '', string $status = '', string $search = ''): array
    {
        $sql = 'SELECT * FROM vehicles WHERE 1=1';
        $params = [];

        if (in_array($type, ['car', 'motorcycle', 'bus'], true)) {
            $sql .= ' AND type = :type';
            $params[':type'] = $type;
        }

        if (in_array($status, ['available', 'rented', 'maintenance'], true)) {
            $sql .= ' AND status = :status';
            $params[':status'] = $status;
        }

        if ($search !== '') {
            $sql .= ' AND (code LIKE :s1 OR name LIKE :s2 OR license_plate LIKE :s3)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
        }

        $sql .= ' ORDER BY FIELD(type, "car", "motorcycle", "bus"), name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $vehicles = [];
        foreach ($stmt->fetchAll() as $row) {
            $vehicles[] = VehicleFactory::create($row);
        }

        $this->attachImages($vehicles);

        return $vehicles;
    }

    /**
     * @return Vehicle[]
     */
    public function getAvailable(): array
    {
        return $this->getAll('', 'available', '');
    }

    public function findById(int $id): ?Vehicle
    {
        $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $vehicle = VehicleFactory::create($row);
        $vehicle->setImages($this->getImagesByVehicleId($id));

        return $vehicle;
    }

    /**
     * Batch-load gallery images for a list of Vehicle objects in 1 SQL query (avoids N+1).
     *
     * @param Vehicle[] $vehicles
     */
    private function attachImages(array $vehicles): void
    {
        if (empty($vehicles)) {
            return;
        }

        $ids = array_map(fn(Vehicle $v) => $v->getId(), $vehicles);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $sql = "SELECT * FROM vehicle_images
                WHERE vehicle_id IN ({$placeholders})
                ORDER BY is_primary DESC, sort_order ASC, id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);

        $grouped = [];
        foreach ($stmt->fetchAll() as $img) {
            $grouped[(int) $img['vehicle_id']][] = $img;
        }

        foreach ($vehicles as $vehicle) {
            $vehicle->setImages($grouped[$vehicle->getId()] ?? []);
        }
    }

    public function getImagesByVehicleId(int $vehicleId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM vehicle_images
             WHERE vehicle_id = :vid
             ORDER BY is_primary DESC, sort_order ASC, id ASC'
        );
        $stmt->execute([':vid' => $vehicleId]);
        return $stmt->fetchAll();
    }

    /**
     * Uploads one or more images for a vehicle with strict MIME, size, and max-count checks.
     *
     * @return array{uploaded: int, errors: string[]}
     */
    public function uploadImages(int $vehicleId, array $files): array
    {
        $vehicle = $this->findById($vehicleId);
        if (!$vehicle) {
            throw new RuntimeException(__('msg.vehicle_not_found'));
        }

        $normalized = $this->normalizeFilesArray($files);
        if (empty($normalized)) {
            return ['uploaded' => 0, 'errors' => []];
        }

        $existingImages = $vehicle->getImages();
        $currentCount = count($existingImages);
        $hasPrimary = false;
        $maxSort = 0;

        foreach ($existingImages as $img) {
            if (!empty($img['is_primary'])) {
                $hasPrimary = true;
            }
            if ((int) $img['sort_order'] > $maxSort) {
                $maxSort = (int) $img['sort_order'];
            }
        }

        $uploadAbsDir = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::UPLOAD_REL_DIR);
        if (!is_dir($uploadAbsDir) && !mkdir($uploadAbsDir, 0755, true) && !is_dir($uploadAbsDir)) {
            throw new RuntimeException(__('msg.image_upload_dir_error'));
        }

        $uploaded = 0;
        $errors = [];

        foreach ($normalized as $file) {
            $origName = (string) ($file['name'] ?? 'image');

            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($currentCount >= self::MAX_IMAGES_PER_VEHICLE) {
                $errors[] = __('msg.image_limit_reached', ['max' => self::MAX_IMAGES_PER_VEHICLE]);
                break;
            }

            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errors[] = __('msg.image_upload_failed', ['name' => $origName]);
                continue;
            }

            $size = (int) ($file['size'] ?? 0);
            if ($size <= 0 || $size > self::MAX_IMAGE_SIZE) {
                $errors[] = __('msg.image_too_large', ['name' => $origName]);
                continue;
            }

            $tmpPath = (string) ($file['tmp_name'] ?? '');
            if ($tmpPath === '' || !is_file($tmpPath)) {
                $errors[] = __('msg.image_upload_failed', ['name' => $origName]);
                continue;
            }

            $mime = $this->detectMimeType($tmpPath);
            if (!isset(self::ALLOWED_MIMES[$mime])) {
                $errors[] = __('msg.image_invalid_type', ['name' => $origName]);
                continue;
            }

            $ext = self::ALLOWED_MIMES[$mime];
            $filename = 'veh_' . $vehicleId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $destAbs = $uploadAbsDir . $filename;
            $destRel = self::UPLOAD_REL_DIR . $filename;

            $moved = is_uploaded_file($tmpPath)
                ? move_uploaded_file($tmpPath, $destAbs)
                : @rename($tmpPath, $destAbs);

            if (!$moved) {
                $errors[] = __('msg.image_upload_failed', ['name' => $origName]);
                continue;
            }

            $isPrimary = !$hasPrimary ? 1 : 0;
            $maxSort++;

            $stmt = $this->db->prepare(
                'INSERT INTO vehicle_images (vehicle_id, image_path, is_primary, sort_order)
                 VALUES (:vid, :path, :primary, :sort)'
            );
            $stmt->execute([
                ':vid' => $vehicleId,
                ':path' => $destRel,
                ':primary' => $isPrimary,
                ':sort' => $maxSort,
            ]);

            if ($isPrimary === 1) {
                $hasPrimary = true;
            }
            $currentCount++;
            $uploaded++;
        }

        return [
            'uploaded' => $uploaded,
            'errors' => $errors,
        ];
    }

    public function setPrimaryImage(int $vehicleId, int $imageId): void
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM vehicle_images WHERE id = :id AND vehicle_id = :vid LIMIT 1'
        );
        $stmt->execute([':id' => $imageId, ':vid' => $vehicleId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException(__('msg.image_not_found'));
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE vehicle_images SET is_primary = 0 WHERE vehicle_id = :vid')
                ->execute([':vid' => $vehicleId]);

            $this->db->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE id = :id AND vehicle_id = :vid')
                ->execute([':id' => $imageId, ':vid' => $vehicleId]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteImage(int $vehicleId, int $imageId): void
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM vehicle_images WHERE id = :id AND vehicle_id = :vid LIMIT 1'
        );
        $stmt->execute([':id' => $imageId, ':vid' => $vehicleId]);
        $image = $stmt->fetch();

        if (!$image) {
            throw new RuntimeException(__('msg.image_not_found'));
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare('DELETE FROM vehicle_images WHERE id = :id')
                ->execute([':id' => $imageId]);

            // Promote next image if the deleted one was primary
            if (!empty($image['is_primary'])) {
                $nextStmt = $this->db->prepare(
                    'SELECT id FROM vehicle_images WHERE vehicle_id = :vid ORDER BY sort_order ASC, id ASC LIMIT 1'
                );
                $nextStmt->execute([':vid' => $vehicleId]);
                $nextId = $nextStmt->fetchColumn();
                if ($nextId) {
                    $this->db->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE id = :id')
                        ->execute([':id' => (int) $nextId]);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $this->unlinkImageFile((string) $image['image_path']);
    }

    private function normalizeFilesArray(array $files): array
    {
        if (!isset($files['name'])) {
            return [];
        }

        if (!is_array($files['name'])) {
            return [$files];
        }

        $normalized = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $normalized[] = [
                'name' => $files['name'][$i] ?? '',
                'type' => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$i] ?? 0,
            ];
        }

        return $normalized;
    }

    private function detectMimeType(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) finfo_file($finfo, $path);
                finfo_close($finfo);
                if ($mime !== '') {
                    return $mime;
                }
            }
        }

        $info = @getimagesize($path);
        return is_array($info) && isset($info['mime']) ? (string) $info['mime'] : '';
    }

    private function unlinkImageFile(string $relPath): void
    {
        if (!str_starts_with($relPath, self::UPLOAD_REL_DIR)) {
            return;
        }

        $absPath = $this->projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
        if (is_file($absPath)) {
            @unlink($absPath);
        }
    }

    public function getStats(): array
    {
        $rows = $this->db->query('SELECT status, COUNT(*) AS cnt FROM vehicles GROUP BY status')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        return [
            'total' => (int) array_sum($rows),
            'available' => (int) ($rows['available'] ?? 0),
            'rented' => (int) ($rows['rented'] ?? 0),
            'maintenance' => (int) ($rows['maintenance'] ?? 0),
        ];
    }

    public function getTypeBreakdown(): array
    {
        $sql = "SELECT type,
                       COUNT(*) AS total,
                       SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
                       SUM(CASE WHEN status = 'rented' THEN 1 ELSE 0 END) AS rented,
                       SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) AS maintenance,
                       MIN(daily_rate) AS min_rate
                FROM vehicles
                GROUP BY type
                ORDER BY FIELD(type, 'car', 'motorcycle', 'bus')";

        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO vehicles
                (code, name, type, license_plate, year, daily_rate, capacity, status, notes)
                VALUES
                (:code, :name, :type, :license_plate, :year, :daily_rate, :capacity, :status, :notes)';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':code' => strtoupper(trim($data['code'])),
            ':name' => trim($data['name']),
            ':type' => $data['type'],
            ':license_plate' => strtoupper(trim($data['license_plate'])),
            ':year' => (int) $data['year'],
            ':daily_rate' => (int) $data['daily_rate'],
            ':capacity' => (int) $data['capacity'],
            ':status' => in_array($data['status'] ?? 'available', ['available', 'maintenance'], true)
                ? $data['status']
                : 'available',
            ':notes' => trim($data['notes'] ?? '') ?: null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return false;
        }

        // Never overwrite 'rented' status manually through the edit modal
        $status = $existing->isRented()
            ? 'rented'
            : (in_array($data['status'] ?? 'available', ['available', 'maintenance'], true)
                ? $data['status']
                : 'available');

        $sql = 'UPDATE vehicles
                SET code = :code,
                    name = :name,
                    type = :type,
                    license_plate = :license_plate,
                    year = :year,
                    daily_rate = :daily_rate,
                    capacity = :capacity,
                    status = :status,
                    notes = :notes
                WHERE id = :id';

        return $this->db->prepare($sql)->execute([
            ':code' => strtoupper(trim($data['code'])),
            ':name' => trim($data['name']),
            ':type' => $data['type'],
            ':license_plate' => strtoupper(trim($data['license_plate'])),
            ':year' => (int) $data['year'],
            ':daily_rate' => (int) $data['daily_rate'],
            ':capacity' => (int) $data['capacity'],
            ':status' => $status,
            ':notes' => trim($data['notes'] ?? '') ?: null,
            ':id' => $id,
        ]);
    }

    public function setMaintenance(int $id, bool $underMaintenance): string
    {
        $vehicle = $this->findById($id);
        if (!$vehicle) {
            throw new RuntimeException(__('msg.vehicle_not_found'));
        }

        if ($vehicle->isRented()) {
            throw new RuntimeException(__('msg.vehicle_maintenance_blocked'));
        }

        $newStatus = $underMaintenance ? 'maintenance' : 'available';
        $this->db->prepare('UPDATE vehicles SET status = :status WHERE id = :id')
            ->execute([':status' => $newStatus, ':id' => $id]);

        return $newStatus;
    }

    public function delete(int $id): bool
    {
        $images = $this->getImagesByVehicleId($id);

        $deleted = $this->db->prepare('DELETE FROM vehicles WHERE id = :id')
            ->execute([':id' => $id]);

        if ($deleted) {
            foreach ($images as $img) {
                $this->unlinkImageFile((string) $img['image_path']);
            }
        }

        return $deleted;
    }
}
