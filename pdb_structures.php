<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'db_connect.php';
require_once 'login.php';$row = null;
$message = '';
$structure_rows = [];

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int) $_GET['analysis_id'];

    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row) {
        $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;
        $filtered_fasta = $output_path . '/filtered.fasta';

        if (!file_exists($filtered_fasta) || filesize($filtered_fasta) === 0) {
            $message = 'Filtered FASTA not found.';
        } else {

            $python = __DIR__ . '/myenv/bin/python';
            $script = __DIR__ . '/check_pdb.py';

            $cmd = escapeshellarg($python) . ' ' .
                   escapeshellarg($script) . ' ' .
                   escapeshellarg($filtered_fasta) . ' 2>&1';

            $json_output = shell_exec($cmd);
            $structure_data = json_decode($json_output, true);

            if (!is_array($structure_data)) {
                $message = 'Failed to retrieve structure data.<br><pre>' . htmlspecialchars($json_output) . '</pre>';
            } else {

                $delete_stmt = $pdo->prepare('DELETE FROM structure_output WHERE analysis_id = ?');
                $delete_stmt->execute([$analysis_id]);

                $insert_stmt = $pdo->prepare('
                    INSERT INTO structure_output
                    (analysis_id, sequence_accession, pdb_id, structure_url, match_status)
                    VALUES (?, ?, ?, ?, ?)
                ');

                foreach ($structure_data as $row_data) {
                    $insert_stmt->execute([
                        $analysis_id,
                        $row_data['sequence_accession'],
                        $row_data['pdb_id'],
                        $row_data['structure_url'],
                        $row_data['match_status']
                    ]);
                }

                $stmt = $pdo->prepare('
                    SELECT sequence_accession, pdb_id, structure_url, match_status
                    FROM structure_output
                    WHERE analysis_id = ?
                    ORDER BY sequence_accession
                ');
                $stmt->execute([$analysis_id]);
                $structure_rows = $stmt->fetchAll();
            }
        }
    } else {
        $message = 'Analysis not found.';
    }
} else {
    $message = 'No valid analysis_id provided.';// Note that this is a match candidate so PDB entry may not be the same protein 
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Protein Data Bank Structures</title> 
</head>
<body>
<?php if (!empty($structure_rows)): ?>
    <h2>Protein Structures</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>Sequence</th>
            <th>Status</th>
            <th>PDB ID</th>
            <th>Link</th>
        </tr>

        <?php foreach ($structure_rows as $row): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['sequence_accession']); ?></td>
                <td><?php echo htmlspecialchars($row['match_status']); ?></td>
                <td><?php echo htmlspecialchars($row['pdb_id'] ?? 'N/A'); ?></td>
                <td>
                    <?php if (!empty($row['structure_url'])): ?>
                        <a href="<?php echo htmlspecialchars($row['structure_url']); ?>" target="_blank">View in PDB</a>
                    <?php else: ?>
                        No structure found
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</body>
</html>