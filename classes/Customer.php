<?php

class Customer
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(string $search = '', string $status = ''): array
    {
        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM rentals r WHERE r.customer_id = c.id AND r.status != 'cancelled') AS rental_count
                FROM customers c
                WHERE 1=1";
        $params = [];

        if (in_array($status, ['active', 'inactive'], true)) {
            $sql .= ' AND c.status = :status';
            $params[':status'] = $status;
        }

        if ($search !== '') {
            $sql .= ' AND (c.customer_code LIKE :s1 OR c.name LIKE :s2 OR c.phone LIKE :s3 OR c.id_card_number LIKE :s4)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
        }

        $sql .= ' ORDER BY c.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getActive(): array
    {
        $stmt = $this->db->query("SELECT * FROM customers WHERE status = 'active' ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getStats(): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM customers')->fetchColumn();
        $active = (int) $this->db->query("SELECT COUNT(*) FROM customers WHERE status = 'active'")->fetchColumn();

        return [
            'total' => $total,
            'active' => $active,
        ];
    }

    public function generateNextCode(): string
    {
        $lastId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM customers')->fetchColumn();
        return 'CUST-' . str_pad((string) ($lastId + 1), 3, '0', STR_PAD_LEFT);
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO customers
                (customer_code, name, phone, email, id_card_number, driver_license, address, status)
                VALUES
                (:customer_code, :name, :phone, :email, :id_card_number, :driver_license, :address, :status)';

        $code = trim($data['customer_code'] ?? '');
        if ($code === '') {
            $code = $this->generateNextCode();
        }

        $this->db->prepare($sql)->execute([
            ':customer_code' => strtoupper($code),
            ':name' => trim($data['name']),
            ':phone' => trim($data['phone']),
            ':email' => trim($data['email'] ?? '') ?: null,
            ':id_card_number' => trim($data['id_card_number']),
            ':driver_license' => in_array($data['driver_license'] ?? 'none', ['none', 'sim_a', 'sim_c', 'sim_b1', 'sim_b2'], true)
                ? $data['driver_license']
                : 'none',
            ':address' => trim($data['address'] ?? '') ?: null,
            ':status' => in_array($data['status'] ?? 'active', ['active', 'inactive'], true)
                ? $data['status']
                : 'active',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE customers
                SET customer_code = :customer_code,
                    name = :name,
                    phone = :phone,
                    email = :email,
                    id_card_number = :id_card_number,
                    driver_license = :driver_license,
                    address = :address,
                    status = :status
                WHERE id = :id';

        return $this->db->prepare($sql)->execute([
            ':customer_code' => strtoupper(trim($data['customer_code'])),
            ':name' => trim($data['name']),
            ':phone' => trim($data['phone']),
            ':email' => trim($data['email'] ?? '') ?: null,
            ':id_card_number' => trim($data['id_card_number']),
            ':driver_license' => in_array($data['driver_license'] ?? 'none', ['none', 'sim_a', 'sim_c', 'sim_b1', 'sim_b2'], true)
                ? $data['driver_license']
                : 'none',
            ':address' => trim($data['address'] ?? '') ?: null,
            ':status' => in_array($data['status'] ?? 'active', ['active', 'inactive'], true)
                ? $data['status']
                : 'active',
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare('DELETE FROM customers WHERE id = :id')
            ->execute([':id' => $id]);
    }
}
