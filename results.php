<?php
require_once 'db_connect.php';
require_once 'login.php';

function fetch_ncbi_protein_fasta(string $protein_family, string $taxonomic_group, string $output_file, int $retmax = 50): bool
{
    global $ncbi_api_key;

    $query = $protein_family . ' AND ' . $taxonomic_group . '[Organism]';

    $esearch = '/home/s2223599/edirect/esearch';
    $efetch = '/home/s2223599/edirect/efetch';

    $uid_command = 'bash -lc ' . escapeshellarg(
        'export HOME=/home/s2223599; ' .
        'export NCBI_API_KEY=' . escapeshellarg($ncbi_api_key) . '; ' .
        $esearch . ' -db protein -query ' . escapeshellarg($query) .
        ' | ' . $efetch . ' -format uid' .
        ' | head -n ' . (int)$retmax .
        ' | paste -sd, -'
    );

    $ids = trim(shell_exec($uid_command) ?? '');

    
    if ($ids === '') {
        return false;
    }

   
    $fetch_command = 'bash -lc ' . escapeshellarg(
        'export HOME=/home/s2223599; ' .
        'export NCBI_API_KEY=' . escapeshellarg($ncbi_api_key) . '; ' .
        $efetch . ' -db protein -id ' . escapeshellarg($ids) .
        ' -format fasta'
    ) . ' > ' . escapeshellarg($output_file) . ' 2>&1';

    shell_exec($fetch_command);

    if (!file_exists($output_file) || filesize($output_file) === 0) {
        return false;
    }

    $handle = fopen($output_file, 'r');
    $first_line = $handle ? fgets($handle) : false;

    if ($handle) {
        fclose($handle);
    }

    return $first_line !== false && str_starts_with($first_line, '>');
}

$row = null;
$records = [];
$raw_records = 0;
$filtered_count = 0;
$output_fasta = '';
$raw_fasta = '';
$message = '';

if (isset($_GET['analysis_id']) && is_numeric($_GET['analysis_id'])) {
    $analysis_id = (int) $_GET['analysis_id'];

    $stmt = $pdo->prepare('SELECT * FROM analyses WHERE analysis_id = ?');
    $stmt->execute([$analysis_id]);
    $row = $stmt->fetch();

    if ($row) {
        $output_path = __DIR__ . '/outputs/analysis_' . $analysis_id;
        $raw_fasta = $output_path . '/raw.fasta';
        $output_fasta = $output_path . '/filtered.fasta';

        if (!is_dir($output_path)) {
            mkdir($output_path, 0777, true);
        }

        if (!file_exists($raw_fasta) || filesize($raw_fasta) === 0) {
            if ((int)$row['use_example'] === 1) {
                $example_fasta = __DIR__ . '/aves_g6pc_example.fasta';

                if (file_exists($example_fasta)) {
                    copy($example_fasta, $raw_fasta);
                    $message = 'Example dataset loaded.';
                } else {
                    $message = 'Example FASTA file not found.';
                }
            } else {
              $retmax = $row['max_sequences'] ?? 50;

              $ok = fetch_ncbi_protein_fasta(
    $row['protein_family'],
    $row['taxonomic_group'],
    $raw_fasta,
    (int)$retmax
);

                if ($ok) {
                    $message = 'NCBI FASTA retrieved successfully.';
                } else {
                    $message = 'No FASTA sequences were retrieved from NCBI.';
                }
            }
        } else {
            $message = 'Existing raw FASTA found.';
        }

        if (file_exists($raw_fasta) && filesize($raw_fasta) > 0) {
            $lines = file($raw_fasta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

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
                $sequence_length = strlen($sequence);

                if (strpos($header_lower, 'partial') !== false) continue;
                if (strpos($header_lower, 'unverified') !== false) continue;
                if (strpos($header_lower, 'low quality') !== false) continue;
                if (strpos($header_lower, 'predicted') !== false) continue;

                if ($row['min_length'] !== null && $sequence_length < (int)$row['min_length']) continue;
                if ($row['max_length'] !== null && $sequence_length > (int)$row['max_length']) continue;

                $filtered_records[] = [$header, $sequence];
            }

            if ($row['max_sequences'] !== null) {
                $filtered_records = array_slice($filtered_records, 0, (int)$row['max_sequences']);
            }

            $filtered_count = count($filtered_records);
            $records = $filtered_records;

            $fasta_content = '';

            foreach ($records as [$header, $sequence]) {
                $fasta_content .= '>' . $header . PHP_EOL;
                $fasta_content .= $sequence . PHP_EOL;
            }

            file_put_contents($output_fasta, $fasta_content);
        }
    } else {
        $message = 'No analysis found.';
    }
} else {
    $message = 'Invalid analysis_id.';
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

<p><strong>Use example dataset?</strong> <?php echo (int)$row['use_example'] === 1 ? 'Yes' : 'No'; ?></p>

<p><strong>Maximum number of sequences:</strong>
    <?php echo $row['max_sequences'] !== null ? htmlspecialchars($row['max_sequences']) : 'Not set'; ?>
</p>

<p><strong>Minimum sequence length:</strong>
    <?php echo $row['min_length'] !== null ? htmlspecialchars($row['min_length']) : 'Not set'; ?>
</p>

<p><strong>Maximum sequence length:</strong>
    <?php echo $row['max_length'] !== null ? htmlspecialchars($row['max_length']) : 'Not set'; ?>
</p>

<p><strong>Status:</strong> <?php echo htmlspecialchars($message); ?></p>
<p><strong>Raw FASTA file:</strong> <?php echo htmlspecialchars($raw_fasta); ?></p>
<p><strong>Filtered FASTA file:</strong> <?php echo htmlspecialchars($output_fasta); ?></p>
<p><strong>Raw sequences:</strong> <?php echo htmlspecialchars((string)$raw_records); ?></p>
<p><strong>Filtered sequences:</strong> <?php echo htmlspecialchars((string)$filtered_count); ?></p>
<p><strong>Sequences removed:</strong> <?php echo htmlspecialchars((string)($raw_records - $filtered_count)); ?></p>

<p>
    <a href="alignment.php?analysis_id=<?php echo urlencode((string)$analysis_id); ?>">
        Run Clustal Omega analysis
    </a>
</p>

<h2>Retrieved Sequences</h2>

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
                <td><?php echo htmlspecialchars((string)$sequence_length); ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>No FASTA records found.</p>
<?php endif; ?>

<?php else: ?>
    <p><?php echo htmlspecialchars($message); ?></p>
<?php endif; ?>

<a href="pdb_structures.php?analysis_id=<?php echo urlencode($analysis_id); ?>">
    Check Protein Structures (PDB)
</a>

</body>
</html>