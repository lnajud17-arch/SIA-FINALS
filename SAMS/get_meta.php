<?php
header('Content-Type: application/json; charset=utf-8');
include 'db_connection.php';

try {
    // Colleges
    $colleges = [];
    $res = $conn->query("SELECT id, name FROM colleges ORDER BY name");
    if ($res) {
        $colleges = $res->fetch_all(MYSQLI_ASSOC);
    }

    // Sections (with college_id and year_level)
    $sections = [];
    $res2 = $conn->query("SELECT id, college_id, name, year_level FROM sections ORDER BY name");
    if ($res2) {
        $sections = $res2->fetch_all(MYSQLI_ASSOC);
    }

    // Year levels (distinct from sections table)
    $year_levels = [];
    $res3 = $conn->query("SELECT DISTINCT year_level FROM sections WHERE year_level IS NOT NULL AND year_level <> '' ORDER BY year_level");
    if ($res3) {
        while ($r = $res3->fetch_assoc()) {
            $year_levels[] = $r['year_level'];
        }
    }

    echo json_encode(['success' => true, 'colleges' => $colleges, 'sections' => $sections, 'year_levels' => $year_levels]);
} catch (Exception $e) {
    error_log("get_meta.php error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
$conn->close();
?>