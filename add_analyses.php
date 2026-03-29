<?php
require_once 'db_connect.php';
require_once 'login.php';

$row = null;
$message = '';
$python_output = '';
$matrix_file = '';
$heatmap_file = '';
$web_heatmap_file = '';

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int) $_GET['analysis_id'];

    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row) {
        $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;

        if (!is_dir($output_path)) {
            mkdir($output_path, 0777, true);
        }

        $alignment_fasta = $output_path . '/aligned.fasta';
        $matrix_file = $output_path . '/identity_matrix.tsv';
        $heatmap_file = $output_path . '/identity_heatmap.png';
        $html_matrix = $output_path . '/identity_matrix.html';

        if (file_exists($alignment_fasta)) {

        $python_cmd = escapeshellarg(__DIR__ . '/myenv/bin/python') . ' ' .
              escapeshellarg(__DIR__ . '/identity_matrix.py') . ' ' .
              escapeshellarg($alignment_fasta) . ' ' .
              escapeshellarg($matrix_file) . ' ' .
              escapeshellarg($heatmap_file) . ' 2>&1';

            $python_output = shell_exec($python_cmd);
            if (file_exists($matrix_file) && file_exists($heatmap_file)) {
                $message = 'Pairwise identity matrix and heatmap created successfully.';

                $checkexist = $pdo->prepare('SELECT * FROM identity_output WHERE analysis_id = ?');
                $checkexist->execute([$analysis_id]);
                $existing = $checkexist->fetch();

                if ($existing) {
                    $update = $pdo->prepare('
                        UPDATE identity_output
                        SET matrix_file_path = ?, heatmap_file_path = ?
                        WHERE analysis_id = ?
                    ');
                    $update->execute([
                        $matrix_file,
                        $heatmap_file,
                        $analysis_id
                    ]);
                } else {
                    $insert = $pdo->prepare('
                        INSERT INTO identity_output
                        (analysis_id, matrix_file_path, heatmap_file_path)
                        VALUES (?, ?, ?)
                    ');
                    $insert->execute([
                        $analysis_id,
                        $matrix_file,
                        $heatmap_file
                    ]);
                }
                 $web_heatmap_file = 'outputs/analysis_' . $analysis_id . '/' . basename($heatmap_file);
            } else {
                $message = 'Pairwise identity analysis failed.';
            }
        } else {
            $message = 'Aligned FASTA file not found.';
        }
    } else {
        $message = 'No analysis found.';
    }
} else {
    $message = 'Invalid analysis_id.';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pairwise Identity Analyses</title>
</head>
<body>

<?php include 'menuf.php'; ?>

<h1>Pairwise Identity Analyses</h1>

<?php if ($row): ?>
    <p><strong>Protein family:</strong> <?php echo htmlspecialchars($row['protein_family']); ?></p>
    <p><strong>Taxonomic group:</strong> <?php echo htmlspecialchars($row['taxonomic_group']); ?></p>
<?php endif; ?>

<p><strong>Status:</strong> <?php echo htmlspecialchars($message); ?></p>

<?php if (!empty($python_output)): ?>
    <h2>Python3 Output</h2>
    <pre><?php echo htmlspecialchars($python_output); ?></pre>
<?php endif; ?>

<?php if (file_exists($html_matrix)): ?>
    <h2>Pairwise Identity Matrix</h2>
    <?php echo file_get_contents($html_matrix); ?>
<?php endif; ?>
 
<?php if ($web_heatmap_file !== ''): ?>
    <h2>Pairwise Identity Heatmap</h2>
    <img src="<?php echo htmlspecialchars($web_heatmap_file); ?>" alt="Pairwise identity heatmap" width="700">
<?php endif; ?>

<a href="motifs.php?analysis_id=<?php echo urlencode($analysis_id); ?>">
    Run Motif Analysis
</a>

</body>
</html>
