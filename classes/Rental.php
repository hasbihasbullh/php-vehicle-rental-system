<?php

require_once __DIR__ . '/VehicleFactory.php';

class Rental
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function generateRentalCode(string $rentalDate): string
    {
        $prefix = 'RNT-' . date('Ym', strtotime($rentalDate)) . '-';
        $stmt = $this->db->prepare('SELECT rental_code FROM rentals WHERE rental_code LIKE :prefix ORDER BY id DESC LIMIT 1');
        $stmt->execute([':prefix' => $prefix . '%']);
        $lastCode = $stmt->fetchColumn();

        $nextSeq = 1;
        if ($lastCode) {
            $parts = explode('-', (string) $lastCode);
            $nextSeq = ((int) end($parts)) + 1;
        }

        return $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Records a new rental. Cost & adjustment are computed polymorphically by the Vehicle object.
     */
    public function createRental(
        int $vehicleId,
        int $customerId,
        string $rentalDate,
        int $durationDays,
        string $notes = ''
    ): array {
        $this->db->beginTransaction();

        try {
            // Lock the vehicle row to prevent concurrent double-booking
            $stmt = $this->db->prepare('SELECT * FROM vehicles WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $vehicleId]);
            $vehicleRow = $stmt->fetch();

            if (!$vehicleRow) {
                throw new RuntimeException(__('msg.vehicle_not_found'));
            }

            $vehicle = VehicleFactory::create($vehicleRow);
            if (!$vehicle->isAvailable()) {
                throw new RuntimeException(__('msg.vehicle_unavailable'));
            }

            $custStmt = $this->db->prepare("SELECT id FROM customers WHERE id = :id AND status = 'active' LIMIT 1");
            $custStmt->execute([':id' => $customerId]);
            if (!$custStmt->fetch()) {
                throw new RuntimeException(__('msg.customer_not_found'));
            }

            $baseCost = $vehicle->calculateBaseCost($durationDays);
            $rentalCost = $vehicle->calculateCost($durationDays); // Polymorphic call
            $adjustment = $rentalCost - $baseCost;
            $dueDate = (new DateTimeImmutable($rentalDate))
                ->modify('+' . $durationDays . ' days')
                ->format('Y-m-d');
            $rentalCode = $this->generateRentalCode($rentalDate);

            $sql = "INSERT INTO rentals
                    (rental_code, vehicle_id, customer_id, rental_date, duration_days, due_date,
                     daily_rate_snapshot, base_cost, adjustment_amount, rental_cost, late_days, late_fee, total_cost, status, notes)
                    VALUES
                    (:rental_code, :vehicle_id, :customer_id, :rental_date, :duration_days, :due_date,
                     :daily_rate_snapshot, :base_cost, :adjustment_amount, :rental_cost, 0, 0, :total_cost, 'ongoing', :notes)";

            $this->db->prepare($sql)->execute([
                ':rental_code' => $rentalCode,
                ':vehicle_id' => $vehicleId,
                ':customer_id' => $customerId,
                ':rental_date' => $rentalDate,
                ':duration_days' => $durationDays,
                ':due_date' => $dueDate,
                ':daily_rate_snapshot' => $vehicle->getDailyRate(),
                ':base_cost' => $baseCost,
                ':adjustment_amount' => $adjustment,
                ':rental_cost' => $rentalCost,
                ':total_cost' => $rentalCost,
                ':notes' => trim($notes) ?: null,
            ]);

            $rentalId = (int) $this->db->lastInsertId();

            $this->db->prepare("UPDATE vehicles SET status = 'rented' WHERE id = :id")
                ->execute([':id' => $vehicleId]);

            $this->db->commit();

            return [
                'id' => $rentalId,
                'rental_code' => $rentalCode,
                'rental_cost' => $rentalCost,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Records a vehicle return. Late fees are computed polymorphically by the Vehicle object.
     */
    public function returnVehicle(int $rentalId, string $returnDate, string $returnNotes = ''): array
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('SELECT * FROM rentals WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $rentalId]);
            $rental = $stmt->fetch();

            if (!$rental || $rental['status'] !== 'ongoing') {
                throw new RuntimeException(__('msg.rental_not_found'));
            }

            if ($returnDate < $rental['rental_date']) {
                throw new RuntimeException(__('msg.return_date_invalid'));
            }

            $vStmt = $this->db->prepare('SELECT * FROM vehicles WHERE id = :id LIMIT 1');
            $vStmt->execute([':id' => (int) $rental['vehicle_id']]);
            $vehicleRow = $vStmt->fetch();

            if (!$vehicleRow) {
                throw new RuntimeException(__('msg.vehicle_not_found'));
            }

            // Use snapshot rate for accurate historical late-fee calculation
            $vehicleRow['daily_rate'] = (int) $rental['daily_rate_snapshot'];
            $vehicle = VehicleFactory::create($vehicleRow);

            $dueDateObj = new DateTimeImmutable($rental['due_date']);
            $returnDateObj = new DateTimeImmutable($returnDate);
            $lateDays = $returnDateObj > $dueDateObj ? (int) $dueDateObj->diff($returnDateObj)->days : 0;
            $lateFee = $lateDays > 0 ? $vehicle->calculateLateFee($lateDays) : 0; // Polymorphic call
            $totalCost = (int) $rental['rental_cost'] + $lateFee;

            $combinedNotes = trim((string) ($rental['notes'] ?? ''));
            $extraNotes = trim($returnNotes);
            if ($extraNotes !== '') {
                $combinedNotes = $combinedNotes !== '' ? $combinedNotes . "\n[Return] " . $extraNotes : $extraNotes;
            }

            $sql = "UPDATE rentals
                    SET return_date = :return_date,
                        late_days = :late_days,
                        late_fee = :late_fee,
                        total_cost = :total_cost,
                        status = 'completed',
                        notes = :notes
                    WHERE id = :id";

            $this->db->prepare($sql)->execute([
                ':return_date' => $returnDate,
                ':late_days' => $lateDays,
                ':late_fee' => $lateFee,
                ':total_cost' => $totalCost,
                ':notes' => $combinedNotes ?: null,
                ':id' => $rentalId,
            ]);

            $this->db->prepare("UPDATE vehicles SET status = 'available' WHERE id = :id")
                ->execute([':id' => (int) $rental['vehicle_id']]);

            $this->db->commit();

            return [
                'late_days' => $lateDays,
                'late_fee' => $lateFee,
                'total_cost' => $totalCost,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelRental(int $rentalId): void
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('SELECT * FROM rentals WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $rentalId]);
            $rental = $stmt->fetch();

            if (!$rental || $rental['status'] !== 'ongoing') {
                throw new RuntimeException(__('msg.rental_not_found'));
            }

            $this->db->prepare("UPDATE rentals SET status = 'cancelled' WHERE id = :id")
                ->execute([':id' => $rentalId]);

            $this->db->prepare("UPDATE vehicles SET status = 'available' WHERE id = :id")
                ->execute([':id' => (int) $rental['vehicle_id']]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getHistory(string $status = '', string $type = '', string $search = ''): array
    {
        $sql = "SELECT r.*,
                       v.code AS vehicle_code,
                       v.name AS vehicle_name,
                       v.type AS vehicle_type,
                       v.license_plate,
                       v.year AS vehicle_year,
                       v.capacity AS vehicle_capacity,
                       c.customer_code,
                       c.name AS customer_name,
                       c.phone AS customer_phone
                FROM rentals r
                JOIN vehicles v ON v.id = r.vehicle_id
                JOIN customers c ON c.id = r.customer_id
                WHERE 1=1";
        $params = [];

        if ($status === 'overdue') {
            $sql .= " AND r.status = 'ongoing' AND r.due_date < CURDATE()";
        } elseif (in_array($status, ['ongoing', 'completed', 'cancelled'], true)) {
            $sql .= ' AND r.status = :status';
            $params[':status'] = $status;
        }

        if (in_array($type, ['car', 'motorcycle', 'bus'], true)) {
            $sql .= ' AND v.type = :type';
            $params[':type'] = $type;
        }

        if ($search !== '') {
            $sql .= ' AND (r.rental_code LIKE :s1 OR c.name LIKE :s2 OR v.name LIKE :s3 OR v.license_plate LIKE :s4)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
        }

        $sql .= ' ORDER BY r.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT r.*,
                       v.code AS vehicle_code,
                       v.name AS vehicle_name,
                       v.type AS vehicle_type,
                       v.license_plate,
                       v.year AS vehicle_year,
                       v.daily_rate AS current_daily_rate,
                       v.capacity AS vehicle_capacity,
                       v.status AS vehicle_status,
                       c.customer_code,
                       c.name AS customer_name,
                       c.phone AS customer_phone,
                       c.email AS customer_email,
                       c.id_card_number,
                       c.driver_license,
                       c.address AS customer_address
                FROM rentals r
                JOIN vehicles v ON v.id = r.vehicle_id
                JOIN customers c ON c.id = r.customer_id
                WHERE r.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getDashboardMetrics(): array
    {
        $ongoingCount = (int) $this->db->query("SELECT COUNT(*) FROM rentals WHERE status = 'ongoing'")->fetchColumn();
        $overdueCount = (int) $this->db->query("SELECT COUNT(*) FROM rentals WHERE status = 'ongoing' AND due_date < CURDATE()")->fetchColumn();
        $activeTxCount = (int) $this->db->query("SELECT COUNT(*) FROM rentals WHERE status IN ('ongoing', 'completed')")->fetchColumn();
        $totalRevenue = (int) $this->db->query("SELECT COALESCE(SUM(total_cost), 0) FROM rentals WHERE status IN ('ongoing', 'completed')")->fetchColumn();

        $recentRentals = $this->db->query(
            "SELECT r.*,
                    v.name AS vehicle_name, v.type AS vehicle_type, v.license_plate,
                    c.name AS customer_name, c.phone AS customer_phone
             FROM rentals r
             JOIN vehicles v ON v.id = r.vehicle_id
             JOIN customers c ON c.id = r.customer_id
             ORDER BY r.id DESC
             LIMIT 6"
        )->fetchAll();

        $monthlyRevenue = $this->db->query(
            "SELECT DATE_FORMAT(rental_date, '%Y-%m') AS month_key,
                    DATE_FORMAT(rental_date, '%b %Y') AS month_label,
                    COUNT(*) AS tx_count,
                    COALESCE(SUM(total_cost), 0) AS total_revenue
             FROM rentals
             WHERE status IN ('ongoing', 'completed')
             GROUP BY month_key, month_label
             ORDER BY month_key DESC
             LIMIT 6"
        )->fetchAll();

        return [
            'ongoing_count' => $ongoingCount,
            'overdue_count' => $overdueCount,
            'active_tx_count' => $activeTxCount,
            'total_revenue' => $totalRevenue,
            'recent_rentals' => $recentRentals,
            'monthly_revenue' => $monthlyRevenue,
        ];
    }

    public function getReport(
        string $startDate = '',
        string $endDate = '',
        string $type = '',
        string $status = ''
    ): array {
        $where = ' WHERE 1=1';
        $params = [];

        if ($startDate !== '') {
            $where .= ' AND r.rental_date >= :start_date';
            $params[':start_date'] = $startDate;
        }
        if ($endDate !== '') {
            $where .= ' AND r.rental_date <= :end_date';
            $params[':end_date'] = $endDate;
        }
        if (in_array($type, ['car', 'motorcycle', 'bus'], true)) {
            $where .= ' AND v.type = :type';
            $params[':type'] = $type;
        }
        if (in_array($status, ['ongoing', 'completed', 'cancelled'], true)) {
            $where .= ' AND r.status = :status';
            $params[':status'] = $status;
        }

        $sql = "SELECT r.*,
                       v.code AS vehicle_code,
                       v.name AS vehicle_name,
                       v.type AS vehicle_type,
                       v.license_plate,
                       c.customer_code,
                       c.name AS customer_name,
                       c.phone AS customer_phone
                FROM rentals r
                JOIN vehicles v ON v.id = r.vehicle_id
                JOIN customers c ON c.id = r.customer_id
                {$where}
                ORDER BY r.rental_date DESC, r.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $recapSql = "SELECT COUNT(*) AS total_transactions,
                            COALESCE(SUM(CASE WHEN r.status != 'cancelled' THEN r.rental_cost ELSE 0 END), 0) AS total_rental_revenue,
                            COALESCE(SUM(CASE WHEN r.status != 'cancelled' THEN r.late_fee ELSE 0 END), 0) AS total_late_revenue,
                            COALESCE(SUM(CASE WHEN r.status != 'cancelled' THEN r.total_cost ELSE 0 END), 0) AS grand_revenue
                     FROM rentals r
                     JOIN vehicles v ON v.id = r.vehicle_id
                     {$where}";

        $recapStmt = $this->db->prepare($recapSql);
        $recapStmt->execute($params);
        $recap = $recapStmt->fetch();

        return [
            'rows' => $rows,
            'recap' => $recap,
        ];
    }
}
