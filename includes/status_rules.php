<?php

$STATUS_FLOWS = [
    'disasters' => ['Reported', 'Monitoring', 'Active', 'Response', 'Recovery', 'Closed'],
];

function getNextAllowedStatuses($flowKey, $currentStatus)
{
    global $STATUS_FLOWS;
    $flow = $STATUS_FLOWS[$flowKey] ?? [];
    $idx = array_search($currentStatus, $flow);
    if ($idx === false) return $flow; 
    $next = [];
    if (isset($flow[$idx])) $next[] = $flow[$idx];    
    if (isset($flow[$idx + 1])) $next[] = $flow[$idx + 1]; 
    return $next;
}

function isStatusLocked($flowKey, $currentStatus)
{
    global $STATUS_FLOWS;
    $flow = $STATUS_FLOWS[$flowKey] ?? [];
    return !empty($flow) && end($flow) === $currentStatus;
}
