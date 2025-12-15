<?php
// Workflow enforcement functions

function canModifyRecords($teacher_id, $class_id, $quarter, $db) {
    // Check if records are already submitted and not returned for this specific subject
    $stmt = $db->prepare("
        SELECT status FROM quarter_packages 
        WHERE teacher_id = ? AND subject_id = (SELECT subject_id FROM teacher_loads WHERE id = ?) 
        AND section_id = (SELECT section_id FROM teacher_loads WHERE id = ?) AND quarter = ?
    ");
    $stmt->execute([$teacher_id, $class_id, $class_id, $quarter]);
    $package = $stmt->fetch();
    
    // Allow modification only if no package exists (Draft) or if returned by admin/adviser
    return !$package || in_array($package['status'], ['Draft', 'Returned']);
}

function hideGradesFromStudents($student_id, $subject_id, $quarter, $db) {
    // Check if grades are released by admin
    $stmt = $db->prepare("
        SELECT qp.status 
        FROM quarter_packages qp
        JOIN grades g ON qp.id = g.quarter_package_id
        WHERE g.student_id = ? AND qp.subject_id = ? AND qp.quarter = ?
    ");
    $stmt->execute([$student_id, $subject_id, $quarter]);
    $package = $stmt->fetch();
    
    // Only show grades if status is 'Released'
    return $package && $package['status'] === 'Released';
}
?>