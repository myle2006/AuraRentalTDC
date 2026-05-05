<?php

class Database
{
    private $host = "localhost"; // Thay bằng Host Name trên host
private $username = "root";        // Thay bằng User Name trên host
private $password = "";    // Thay bằng Password trên host
private $dbname = "aura";    // Thay bằng Database Name chính xác
    public $conn;

    public function __construct()
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->dbname);
            $this->conn->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $e) {
            die("Lỗi kết nối cơ sở dữ liệu: Vui lòng thử lại sau."); 
        }
    }

    private function getTypes($params)
    {
        $types = "";
        foreach ($params as $p) {
            if (is_int($p)) $types .= 'i';
            else if (is_float($p)) $types .= 'd';
            else $types .= 's';
        }
        return $types;
    }

    public function select($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        if (!empty($params)) {
            $types = $this->getTypes($params);
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $results = $stmt->get_result();
        $data = $results ? $results->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $data;
    }

    public function execute($sql, $arg1 = [], $arg2 = [])
    {
        $stmt = $this->conn->prepare($sql);
        $types = "";
        $params = [];

        if (is_string($arg1)) {
            $types = $arg1;
            $params = $arg2;
        } else {
            $params = $arg1;
            $types = $this->getTypes($params);
        }

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        return $affected;
    }

    public function insert_id()
    {
        return $this->conn->insert_id;
    }

    public function close()
    {
        return $this->conn->close();
    }

    public function getConn()
    {
        return $this->conn;
    }
} // <--- KẾT THÚC CLASS DATABASE TẠI ĐÂY

// =========================================================
// HÀM TOÀN CỤC (GLOBAL) ĐỂ GỌI Ở BẤT KỲ FILE NÀO
// =========================================================
if (!function_exists('getColorName')) {
    function getColorName($colorCode) {
        if (!$colorCode) return 'Không xác định';
        
        $colorMap = [
            '#FF0000' => 'Đỏ',
            '#000000' => 'Đen',
            '#FFFFFF' => 'Trắng',
            '#0000FF' => 'Xanh dương',
            '#00FF00' => 'Xanh lá',
            '#FFFF00' => 'Vàng',
            'CL01'    => 'Đỏ rượu (Đỏ đô)',
            'CL02'    => 'Xanh Navy',
            'CL03'    => 'Hồng Pastel'
        ];

        $upperCode = strtoupper(trim($colorCode));
        return isset($colorMap[$upperCode]) ? $colorMap[$upperCode] : $colorCode;
    }
}
