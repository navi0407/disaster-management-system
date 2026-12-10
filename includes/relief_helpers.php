<?php
function relCssPath()
{
    return file_exists(__DIR__ . '/../style.css') ? 'style.css' : 'assets/css/style.css';
}

function relEsc($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function relCurrentUserId()
{
    return (int) ($_SESSION['user_id'] ?? 1);
}

function relQuery($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function relStock($conn, $itemId)
{
    $rows = relQuery(
        $conn,
        "SELECT
            COALESCE((SELECT SUM(quantity) FROM relief_receipts WHERE relief_item_id = ?), 0) -
            COALESCE((SELECT SUM(quantity) FROM distribution_items WHERE relief_item_id = ? AND date_given IS NOT NULL), 0) AS stock",
        'ii',
        [$itemId, $itemId]
    );
    return (int) $rows[0]['stock'];
}

function relExpired($conn, $itemId)
{
    $rows = relQuery(
        $conn,
        "SELECT
            COALESCE((SELECT SUM(quantity) FROM relief_receipts
                      WHERE relief_item_id = ? AND expiration_date IS NOT NULL AND expiration_date < CURDATE()), 0) -
            COALESCE((SELECT SUM(quantity) FROM distribution_items
                      WHERE relief_item_id = ? AND date_given IS NOT NULL), 0) AS expired_left",
        'ii',
        [$itemId, $itemId]
    );
    return max(0, (int) $rows[0]['expired_left']);
}

function relUsable($conn, $itemId)
{
    return relStock($conn, $itemId) - relExpired($conn, $itemId);
}

function relStockLevel($qty, $min)
{
    $qty = (int) $qty;
    $min = (int) $min;
    if ($qty <= 0) return 'Out of Stock';
    if ($qty <= $min) return 'Low Stock';
    return 'In Stock';
}

function relStockClass($level)
{
    if ($level === 'Out of Stock') return 'stock-out';
    if ($level === 'Low Stock') return 'stock-low';
    return 'stock-in';
}

function relGenerateReceiptNumber($conn)
{
    $prefix = 'RCP-' . date('Y') . '-';
    $rows = relQuery(
        $conn,
        "SELECT COALESCE(MAX(CAST(SUBSTRING(receipt_number, ?) AS UNSIGNED)), 0) AS last_no
         FROM relief_receipts WHERE receipt_number LIKE ?",
        'is',
        [strlen($prefix) + 1, $prefix . '%']
    );
    return $prefix . str_pad((string) ((int) $rows[0]['last_no'] + 1), 4, '0', STR_PAD_LEFT);
}

function relValidDate($value)
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

function relReserved($conn, $itemId, $excludeDistId = 0)
{
    $rows = relQuery(
        $conn,
        "SELECT COALESCE(SUM(di.quantity), 0) AS total
         FROM distribution_items di
         JOIN relief_distributions d ON d.distribution_id = di.distribution_id
         WHERE di.relief_item_id = ? AND d.status = 'Approved' AND d.distribution_id <> ?",
        'ii',
        [$itemId, $excludeDistId]
    );
    return (int) $rows[0]['total'];
}

function relAvailable($conn, $itemId, $excludeDistId = 0)
{
    return relUsable($conn, $itemId) - relReserved($conn, $itemId, $excludeDistId);
}

function relGenerateRequestNumber($conn)
{
    $prefix = 'RDR-' . date('Y') . '-';
    $rows = relQuery(
        $conn,
        "SELECT COALESCE(MAX(CAST(SUBSTRING(reference_number, ?) AS UNSIGNED)), 0) AS last_no
         FROM relief_distributions WHERE reference_number LIKE ?",
        'is',
        [strlen($prefix) + 1, $prefix . '%']
    );
    return $prefix . str_pad((string) ((int) $rows[0]['last_no'] + 1), 4, '0', STR_PAD_LEFT);
}
