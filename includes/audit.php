<?php

function logAudit($conn, $userId, $activity, $affectedTable, $oldValue = null, $newValue = null, $referenceNumber = null)
{
    $sql = "INSERT INTO audit_logs (user_id, activity, affected_table, old_value, new_value, reference_number, log_datetime)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'isssss', $userId, $activity, $affectedTable, $oldValue, $newValue, $referenceNumber);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
