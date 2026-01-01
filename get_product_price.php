<?php
// ====== get_product_price.php (Improved Version) ======
require_once 'include/connection.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $size = isset($_POST['size']) ? trim($_POST['size']) : '';

    if ($product_id <= 0 || empty($size)) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or size']);
        exit;
    }

    try {
        // جلب بيانات المنتج
        $stmt = $pdo->prepare("SELECT original_price, sale_price, is_on_sale FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }

        // تحقق إن المقاس موجود فعلاً للمنتج ده
        $stmtSize = $pdo->prepare("SELECT stock FROM product_sizes WHERE product_id = ? AND size = ?");
        $stmtSize->execute([$product_id, $size]);
        $sizeData = $stmtSize->fetch(PDO::FETCH_ASSOC);

        if (!$sizeData) {
            echo json_encode(['success' => false, 'message' => 'Invalid size']);
            exit;
        }

        // تحديد السعر حسب حالة التخفيض
        $price = ($product['is_on_sale'] && !empty($product['sale_price']))
            ? (float)$product['sale_price']
            : (float)$product['original_price'];

        echo json_encode([
            'success' => true,
            'price' => number_format($price, 2),
            'on_sale' => (bool)$product['is_on_sale']
        ]);
        exit;

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Server error']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}
