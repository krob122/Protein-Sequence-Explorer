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
        $fasta_file = __DIR__ .'/aves_g6pc_example.fasta';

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
            
            $raw_records = count($records);
            $filtered_records = [];
            foreach ($records as [$header, $sequence]) {
                $header_lower = strtolower($header);
                if (strpos($header_lower, 'partial') !== false) continue;
                if (strpos($header_lower, 'unverified') !== false) continue;
                if (strpos($header_lower, 'low quality') !== false) continue;
                if (strpos($header_lower, 'predicted') !== false) continue;
                
                $filtered_records[] = [$header, $sequence];
            }
            
            if (!empty($row['max_sequences'])) {
                $filtered_records = array_slice($filtered_records, 0, $row['max_sequences']);
            }
            
            $filtered_count = count($filtered_records);
            $records = $filtered_records;
            
            $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;
            $output_fasta = $output_path . '/filtered.fasta';
            
            if (!is_dir($output_path)) {
                die('Output directory does not exist');
            }
            
            $output_fasta = $output_path . '/filtered.fasta';
            
            $fasta_content = '';
            
            foreach ($records as [$header, $sequence]) {
                $fasta_content .= '>' . $header . PHP_EOL;
                $fasta_content .= $sequence . PHP_EOL;
            }
            
            file_put_contents($output_fasta, $fasta_content);
                
                
            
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

<p><strong>Raw sequences:</strong> <?php echo $raw_records; ?></p>
<p><strong>Filtered sequences:</strong> <?php echo $filtered_count; ?></p>
<p><strong>Sequences removed:</strong> <?php echo $raw_records - $filtered_count; ?></p>
<p><strong>Filtered FASTA file:</strong> <?php echo htmlspecialchars($output_fasta); ?></p>

<p>
    <a href='alignment.php?analysis_id=<?php echo urlencode($analysis_id); ?>'>
        Run Clustal Omega analysis
    </a>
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