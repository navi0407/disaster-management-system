<?php

function dbQueryAll($conn, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conn, $sql);
    if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function countCheckedIn($conn, $centerId)
{
    $rows = dbQueryAll(
        $conn,
        "SELECT COUNT(*) AS total FROM evacuees WHERE center_id = ? AND status = 'Checked-in'",
        'i',
        [$centerId]
    );
    return (int) $rows[0]['total'];
}

function syncCenterOccupancy($conn, $centerId)
{
    $sql = "UPDATE evacuation_centers
            SET current_occupancy = (SELECT COUNT(*) FROM evacuees WHERE center_id = ? AND status = 'Checked-in')
            WHERE center_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'ii', $centerId, $centerId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function getActiveStay($conn, $residentId)
{
    $rows = dbQueryAll(
        $conn,
        "SELECT e.*, c.center_name FROM evacuees e
         LEFT JOIN evacuation_centers c ON e.center_id = c.center_id
         WHERE e.resident_id = ? AND e.status = 'Checked-in' LIMIT 1",
        'i',
        [$residentId]
    );
    return $rows[0] ?? null;
}
