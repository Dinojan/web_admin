<?php
// Model.php
class Model {
    protected $db;
    protected $table;
    protected $primaryKey = 'id';

    public function __construct() {
        $this->db = new Database();
    }

    public function all() {
        $this->db->query("SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC");
        return $this->db->resultSet();
    }

    public function find($id) {
        $this->db->query("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id");
        $this->db->bind(':id', $id);
        return $this->db->single();
    }

    public function create($data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $this->db->query("INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})");
        foreach ($data as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        return $this->db->execute();
    }

    public function update($id, $data) {
        $setClause = '';
        foreach ($data as $key => $value) {
            $setClause .= "{$key} = :{$key}, ";
        }
        $setClause = rtrim($setClause, ', ');
        $this->db->query("UPDATE {$this->table} SET {$setClause} WHERE {$this->primaryKey} = :id");
        foreach ($data as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function delete($id) {
        $this->db->query("DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id");
        $this->db->bind(':id', $id);
        return $this->db->execute();
    }

    public function count($conditions = []) {
        $where = '';
        if (!empty($conditions)) {
            $clauses = [];
            foreach ($conditions as $key => $value) {
                $clauses[] = "{$key} = :{$key}";
            }
            $where = "WHERE " . implode(' AND ', $clauses);
        }
        $this->db->query("SELECT COUNT(*) as total FROM {$this->table} {$where}");
        foreach ($conditions as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }
        $result = $this->db->single();
        return $result['total'];
    }
}