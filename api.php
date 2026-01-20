<?php
// Allow requests from your React app
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, DELETE, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit;
}

// Database Connection Details from your image
$servername = "sql100.infinityfree.com";
$username = "if0_40946438"; 
$password = "3sJAdvMhDa"; 
$dbname = "if0_40946438_citulocaldirectory";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $sql = "SELECT * FROM offices ORDER BY name ASC";
        $result = $conn->query($sql);
        if($result) {
            $offices = [];
            while($row = $result->fetch_assoc()) {
                $offices[] = $row;
            }
            echo json_encode($offices);
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Failed to fetch offices: " . $conn->error]);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        if(!empty($data->name) && !empty($data->number)) {
            $name = $conn->real_escape_string($data->name);
            $number = $conn->real_escape_string($data->number);
            $contact = isset($data->contact) ? $conn->real_escape_string($data->contact) : '';
            
            $sql = "INSERT INTO offices (name, number, contact) VALUES ('$name', '$number', '$contact')";
            if($conn->query($sql)) {
                echo json_encode(["id" => $conn->insert_id, "message" => "Office added"]);
            } else {
                http_response_code(500);
                echo json_encode(["error" => "Failed to add office: " . $conn->error]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Name and number are required"]);
        }
        break;

    case 'DELETE':
        if(isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $sql = "DELETE FROM offices WHERE id = $id";
            if($conn->query($sql)) {
                if($conn->affected_rows > 0) {
                    echo json_encode(["message" => "Office deleted successfully"]);
                } else {
                    http_response_code(404);
                    echo json_encode(["error" => "Office not found"]);
                }
            } else {
                http_response_code(500);
                echo json_encode(["error" => "Failed to delete office: " . $conn->error]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "ID parameter is required"]);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents("php://input"));
        if(!empty($data->id) && !empty($data->name) && !empty($data->number)) {
            $id = intval($data->id);
            $name = $conn->real_escape_string($data->name);
            $number = $conn->real_escape_string($data->number);
            $contact = isset($data->contact) ? $conn->real_escape_string($data->contact) : '';
            
            $sql = "UPDATE offices SET name='$name', number='$number', contact='$contact' WHERE id=$id";
            if($conn->query($sql)) {
                if($conn->affected_rows > 0) {
                    echo json_encode(["message" => "Office updated successfully"]);
                } else {
                    http_response_code(404);
                    echo json_encode(["error" => "Office not found"]);
                }
            } else {
                http_response_code(500);
                echo json_encode(["error" => "Failed to update office: " . $conn->error]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["error" => "ID, name, and number are required"]);
        }
        break;
}

$conn->close();
?>