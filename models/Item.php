<?php
class Item {
    private $db;
    
    public function __construct() {
        require_once 'includes/db_connect.php';
        $this->db = new Database();
    }
    
    public function getAll($limit = null, $offset = 0) {
        $conn = $this->db->getConnection();
        
        $sql = "SELECT * FROM items ORDER BY created_at DESC";
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $limit, $offset);
        } else {
            $stmt = $conn->prepare($sql);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $items = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        $this->db->close();
        
        return $items;
    }
    
    public function getById($id) {
        $conn = $this->db->getConnection();
        
        $sql = "SELECT * FROM items WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $item = $result->fetch_assoc();
        
        $stmt->close();
        $this->db->close();
        
        return $item;
    }
    
    public function create($data) {
        $conn = $this->db->getConnection();
        
        $sql = "INSERT INTO items 
                (item_name, serial_number, category, department, description, 
                 brand_model, `condition`, stock_location, notes, quantity, 
                 status, image) 
                VALUES 
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "sssssssssiss",
            $data['item_name'],
            $data['serial_number'],
            $data['category'],
            $data['department'],
            $data['description'],
            $data['brand_model'],
            $data['condition'],
            $data['stock_location'],
            $data['notes'],
            $data['quantity'],
            $data['status'],
            $data['image']
        );
        
        $success = $stmt->execute();
        $id = $stmt->insert_id;
        
        $stmt->close();
        $this->db->close();
        
        return $success ? $id : false;
    }
    
    public function update($id, $data) {
        $conn = $this->db->getConnection();
        
        $fields = [];
        $params = [];
        $types = "";
        
        $updatable = [
            'item_name', 'serial_number', 'category', 'department', 
            'description', 'brand_model', 'condition', 'stock_location', 
            'notes', 'quantity', 'status', 'image', 'qr_code'
        ];
        
        foreach ($updatable as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
                $types .= "s";
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $params[] = $id;
        $types .= "i";
        
        $sql = "UPDATE items SET " . implode(", ", $fields) . " WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $success = $stmt->execute();
        
        $stmt->close();
        $this->db->close();
        
        return $success;
    }
    
    public function delete($id) {
        $conn = $this->db->getConnection();
        
        $sql = "DELETE FROM items WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        
        $stmt->close();
        $this->db->close();
        
        return $success;
    }
    
    public function getStats() {
        $conn = $this->db->getConnection();
        
        $stats = [];
        
        // Total items
        $result = $conn->query("SELECT COUNT(*) as total FROM items");
        $stats['total_items'] = $result->fetch_assoc()['total'];
        
        // Available items
        $result = $conn->query("SELECT COUNT(*) as available FROM items WHERE status = 'available'");
        $stats['available'] = $result->fetch_assoc()['available'];
        
        // In use items
        $result = $conn->query("SELECT COUNT(*) as in_use FROM items WHERE status = 'in_use'");
        $stats['in_use'] = $result->fetch_assoc()['in_use'];
        
        // Categories count
        $result = $conn->query("SELECT COUNT(DISTINCT category) as categories FROM items WHERE category IS NOT NULL");
        $stats['categories'] = $result->fetch_assoc()['categories'];
        
        $this->db->close();
        
        return $stats;
    }
    
    public function search($keyword) {
        $conn = $this->db->getConnection();
        
        $sql = "SELECT * FROM items 
                WHERE item_name LIKE ? 
                OR serial_number LIKE ? 
                OR description LIKE ? 
                OR category LIKE ? 
                ORDER BY created_at DESC";
        
        $searchTerm = "%$keyword%";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $items = $result->fetch_all(MYSQLI_ASSOC);
        
        $stmt->close();
        $this->db->close();
        
        return $items;
    }
}
?>