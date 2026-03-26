<?php
require_once 'login.php';
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Revisit Previous Analyses</title>
</head>
<body>

<?php include 'menuf.php'; ?>

<?php
if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int)$_GET['analysis_id'];

    $stmt = $pdo->prepare("
        SELECT analysis_id, protein_family, taxonomic_group, use_example,
               max_sequences, min_length, max_length
        FROM analyses
        WHERE analysis_id = ?
    ");
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row) {
        echo "<h1>Details for Analysis " . htmlspecialchars($row['analysis_id']) . "</h1>";
        echo "<table border='1' cellpadding='6' cellspacing='0'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>Protein family</td><td>" . htmlspecialchars($row['protein_family']) . "</td></tr>";
        echo "<tr><td>Taxonomic group</td><td>" . htmlspecialchars($row['taxonomic_group']) . "</td></tr>";
        echo "<tr><td>Use example dataset</td><td>" . ($row['use_example'] ? 'Yes' : 'No') . "</td></tr>";
        echo "<tr><td>Maximum number of sequences</td><td>" . ($row['max_sequences'] !== null ? htmlspecialchars($row['max_sequences']) : 'Not set') . "</td></tr>";
        echo "<tr><td>Minimum sequence length</td><td>" . ($row['min_length'] !== null ? htmlspecialchars($row['min_length']) : 'Not set') . "</td></tr>";
        echo "<tr><td>Maximum sequence length</td><td>" . ($row['max_length'] !== null ? htmlspecialchars($row['max_length']) : 'Not set') . "</td></tr>";
        echo "</table>";
    } else {
        echo "<p>No analysis found for that ID.</p>";
    }

} else {
    echo "<p>No analysis selected.</p>";
}
?>

</body>
</html>
