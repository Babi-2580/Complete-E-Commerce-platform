<?php
// ============================================
// ERROR REPORTING (Remove in production)
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// CORS HEADERS (Allow React to connect)
// ============================================
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
  http_response_code(200);
  exit();
}

// ============================================
// GET ACTION FROM URL
// ============================================
$action = isset($_GET['action']) ? $_GET['action'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : null;

// ============================================
// DATABASE CONNECTION (Port 3306)
// ============================================
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'ecommerce_db';
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);

if ($conn->connect_error) {
  die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

// ============================================
// PRODUCT ROUTES
// ============================================

// Get all products or single product
if ($action == 'products') {
  if ($id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    echo json_encode(['success' => true, 'product' => $product]);
  } else {
    $result = $conn->query("SELECT * FROM products ORDER BY id DESC");
    $products = [];
    while ($row = $result->fetch_assoc()) {
      $products[] = $row;
    }
    echo json_encode(['success' => true, 'products' => $products]);
  }
}
// Add new product
elseif ($action == 'add_product') {
  $input = json_decode(file_get_contents('php://input'), true);

  $name = $input['name'] ?? '';
  $price = $input['price'] ?? 0;
  $stock = $input['stock'] ?? 0;
  $description = $input['description'] ?? '';
  $category = $input['category'] ?? '';
  $image = $input['image'] ?? 'https://picsum.photos/id/10/300/300';

  if (empty($name)) {
    echo json_encode(['success' => false, 'message' => 'Product name is required']);
    exit();
  }

  $stmt = $conn->prepare("INSERT INTO products (name, price, stock, description, category, image) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("sdiss", $name, $price, $stock, $description, $category, $image);

  if ($stmt->execute()) {
    $newId = $conn->insert_id;
    echo json_encode([
      'success' => true,
      'message' => 'Product added successfully',
      'product' => [
        'id' => $newId,
        'name' => $name,
        'price' => $price,
        'stock' => $stock,
        'description' => $description,
        'category' => $category,
        'image' => $image
      ]
    ]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to add product: ' . $conn->error]);
  }
}
// Update product
elseif ($action == 'update_product') {
  $input = json_decode(file_get_contents('php://input'), true);

  $name = $input['name'] ?? '';
  $price = $input['price'] ?? 0;
  $stock = $input['stock'] ?? 0;
  $description = $input['description'] ?? '';
  $category = $input['category'] ?? '';
  $image = $input['image'] ?? '';

  $stmt = $conn->prepare("UPDATE products SET name=?, price=?, stock=?, description=?, category=?, image=? WHERE id=?");
  $stmt->bind_param("sdissi", $name, $price, $stock, $description, $category, $image, $id);

  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to update product: ' . $conn->error]);
  }
}
// Delete product
elseif ($action == 'delete_product') {
  $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
  $stmt->bind_param("i", $id);
  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete product']);
  }
}

// ============================================
// USER ROUTES (Admin)
// ============================================

// Get all users
elseif ($action == 'users') {
  $result = $conn->query("SELECT id, name, email, role, phone, address, created_at FROM users");
  $users = [];
  while ($row = $result->fetch_assoc()) {
    $users[] = $row;
  }
  echo json_encode(['success' => true, 'users' => $users]);
}
// Update user role (make admin/user)
elseif ($action == 'update_user_role') {
  $input = json_decode(file_get_contents('php://input'), true);
  $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
  $stmt->bind_param("si", $input['role'], $id);
  echo json_encode(['success' => $stmt->execute()]);
}
// Delete user (cannot delete admin)
elseif ($action == 'delete_user') {
  $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
  $stmt->bind_param("i", $id);
  echo json_encode(['success' => $stmt->execute()]);
}
// Update user profile (admin can update own profile)
elseif ($action == 'update_profile') {
  $input = json_decode(file_get_contents('php://input'), true);
  $name = $input['name'] ?? '';
  $email = $input['email'] ?? '';
  $phone = $input['phone'] ?? '';
  $address = $input['address'] ?? '';

  $stmt = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, address=? WHERE id=?");
  $stmt->bind_param("ssssi", $name, $email, $phone, $address, $id);

  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to update profile']);
  }
}

// ============================================
// ORDER ROUTES (Admin)
// ============================================

// Get all orders with customer names
elseif ($action == 'orders') {
  $result = $conn->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id DESC");
  $orders = [];
  while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
  }
  echo json_encode(['success' => true, 'orders' => $orders]);
}
// Update order status
elseif ($action == 'update_order_status') {
  $input = json_decode(file_get_contents('php://input'), true);
  $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
  $stmt->bind_param("si", $input['status'], $id);
  echo json_encode(['success' => $stmt->execute()]);
}
// Create sample/test order
elseif ($action == 'create_order') {
  $input = json_decode(file_get_contents('php://input'), true);
  $orderNumber = 'ORD-' . date('Ymd') . '-' . rand(1000, 9999);
  $userId = $input['user_id'] ?? 1;
  $total = $input['total'] ?? 99.99;
  $status = $input['status'] ?? 'pending';

  $stmt = $conn->prepare("INSERT INTO orders (order_number, user_id, total, status) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("sids", $orderNumber, $userId, $total, $status);

  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Order created successfully', 'order_number' => $orderNumber]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to create order: ' . $conn->error]);
  }
}
// Delete order
elseif ($action == 'delete_order') {
  $stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
  $stmt->bind_param("i", $id);
  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Order deleted successfully']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete order']);
  }
}

// ============================================
// STATS ROUTES (Dashboard Analytics)
// ============================================
elseif ($action == 'stats') {
  $totalProducts = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
  $totalUsers = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
  $totalOrders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
  $totalRevenue = $conn->query("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE status != 'cancelled'")->fetch_assoc()['total'];
  $lowStock = $conn->query("SELECT COUNT(*) as count FROM products WHERE stock < 5")->fetch_assoc()['count'];

  // Pending orders
  $pendingOrders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch_assoc()['count'];

  // Recent orders (last 5)
  $recentOrders = [];
  $recentResult = $conn->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5");
  while ($row = $recentResult->fetch_assoc()) {
    $recentOrders[] = $row;
  }

  // Top products
  $topProducts = [];
  $topResult = $conn->query("SELECT id, name, price, stock, image FROM products ORDER BY id DESC LIMIT 5");
  while ($row = $topResult->fetch_assoc()) {
    $topProducts[] = $row;
  }

  echo json_encode([
    'success' => true,
    'stats' => [
      'totalProducts' => $totalProducts,
      'totalUsers' => $totalUsers,
      'totalOrders' => $totalOrders,
      'totalRevenue' => (float)$totalRevenue,
      'lowStock' => $lowStock,
      'pendingOrders' => $pendingOrders,
      'recentOrders' => $recentOrders,
      'topProducts' => $topProducts
    ]
  ]);
}

// ============================================
// AUTH ROUTES (Login & Register)
// ============================================

// Login user
elseif ($action == 'login') {
  $input = json_decode(file_get_contents('php://input'), true);
  $email = $input['email'] ?? '';
  $password = $input['password'] ?? '';

  $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();
  $user = $result->fetch_assoc();

  // Using MD5 for password verification (simple for demo)
  if ($user && md5($password) == $user['password']) {
    echo json_encode([
      'success' => true,
      'token' => bin2hex(random_bytes(32)),
      'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'phone' => $user['phone'] ?? '',
        'address' => $user['address'] ?? ''
      ]
    ]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
  }
}
// Test login endpoint
elseif ($action == 'test_login') {
  echo json_encode([
    'success' => true,
    'message' => 'Login endpoint is working',
    'posted_data' => json_decode(file_get_contents('php://input'), true)
  ]);
}
// Register new user
elseif ($action == 'register') {
  $input = json_decode(file_get_contents('php://input'), true);
  $hashedPassword = md5($input['password']);
  $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
  $stmt->bind_param("sss", $input['name'], $input['email'], $hashedPassword);

  if ($stmt->execute()) {
    echo json_encode([
      'success' => true,
      'user' => [
        'id' => $conn->insert_id,
        'name' => $input['name'],
        'email' => $input['email'],
        'role' => 'user'
      ]
    ]);
  } else {
    echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $conn->error]);
  }
}
// Get categories
elseif ($action == 'categories') {
  $result = $conn->query("SELECT * FROM categories");
  $categories = [];
  while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
  }
  echo json_encode(['success' => true, 'categories' => $categories]);
}
// Add category (admin)
elseif ($action == 'add_category') {
  $input = json_decode(file_get_contents('php://input'), true);
  $name = $input['name'] ?? '';
  $slug = strtolower(str_replace(' ', '-', $name));

  $stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
  $stmt->bind_param("ss", $name, $slug);

  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Category added successfully']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to add category']);
  }
}
// Default response
else {
  echo json_encode(['success' => true, 'message' => 'API Working', 'action' => $action]);
}

// Close connection
$conn->close();
