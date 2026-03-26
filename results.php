<?php
require_once 'db_connect.php';
require_once 'login.php';

$row = null;
$records = [];

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int)$_GET['analysis_id'];

    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row && $row['use_example'] == 1) {
        $fasta_file = 'aves_g6pc_example.fasta';

        if (file_exists($fasta_file)) {
            $lines = file($fasta_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            $header = null;
            $sequence = '';

            foreach ($lines as $line) {
                if (str_starts_with($line, '>')) {
                    if ($header !== null) {
                        $records[] = [$header, $sequence];
                    }
                    $header = substr($line, 1);
                    $sequence = '';
                } else {
                    $sequence .= trim($line);
                }
            }

            if ($header !== null) {
                $records[] = [$header, $sequence];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analysis Results</title>
</head>
<body>

<?php include 'menuf.php'; ?>

<h1>Analysis Results</h1>

<?php if ($row): ?>

<p><strong>Protein family:</strong> <?php echo htmlspecialchars($row['protein_family']); ?></p>

<p><strong>Taxonomic group:</strong> <?php echo htmlspecialchars($row['taxonomic_group']); ?></p>

<p><strong>Use example dataset?</strong> <?php echo $row['use_example'] ? 'Yes' : 'No'; ?></p>

<p><strong>Maximum number of sequences:</strong>
    <?php echo $row['max_sequences'] !== null ? htmlspecialchars($row['max_sequences']) : 'Not set'; ?>
</p>

<p><strong>Minimum sequence length:</strong>
    <?php echo $row['min_length'] !== null ? htmlspecialchars($row['min_length']) : 'Not set'; ?>
</p>

<p><strong>Maximum sequence length:</strong>
    <?php echo $row['max_length'] !== null ? htmlspecialchars($row['max_length']) : 'Not set'; ?>
</p>

<?php if ($row['use_example'] == 1): ?>
    <h2>Example Sequences</h2>

    <?php if (!empty($records)): ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <tr>
                <th>Accession</th>
                <th>Protein Name</th>
                <th>Organism</th>
                <th>Sequence Length</th>
            </tr>

            <?php foreach ($records as [$header, $sequence]): ?>
                <?php
                preg_match('/^(\S+)\s+(.*)\s+\[([^\]]+)\]$/', $header, $matches);

                $accession = $matches[1] ?? 'Unknown';
                $protein_name = $matches[2] ?? $header;
                $organism = $matches[3] ?? 'Unknown';
                $sequence_length = strlen($sequence);
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($accession); ?></td>
                    <td><?php echo htmlspecialchars($protein_name); ?></td>
                    <td><?php echo htmlspecialchars($organism); ?></td>
                    <td><?php echo htmlspecialchars($sequence_length); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No FASTA records found.</p>
    <?php endif; ?>

<?php else: ?>
    <p>Live retrieval not yet implemented.</p>
<?php endif; ?>

<?php else: ?>
    <p>No analysis found.</p>
<?php endif; ?>

</body>
</html>